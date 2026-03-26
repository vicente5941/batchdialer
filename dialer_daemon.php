#!/usr/bin/env php
<?php
// ============================================================
// dialer_daemon.php - Script automático de marcación
// Ejecutar: php dialer_daemon.php
// O con cron: * * * * * php /ruta/batchdialer/dialer_daemon.php >> /logs/dialer.log 2>&1
// ============================================================

// Evitar ejecución simultánea con lockfile
$lockFile = sys_get_temp_dir() . '/batchdialer_daemon.lock';
$fp = fopen($lockFile, 'c');
if (!flock($fp, LOCK_EX | LOCK_NB)) {
    echo "[" . date('Y-m-d H:i:s') . "] Dialer ya está ejecutándose. Saliendo.\n";
    exit(0);
}

// Cargar config (ajustar ruta si es necesario)
define('CLI_MODE', true);
require_once __DIR__ . '/config.php';

echo "╔══════════════════════════════════════╗\n";
echo "║   BatchDialer Pro - Daemon v1.0      ║\n";
echo "╚══════════════════════════════════════╝\n";
echo "[" . date('Y-m-d H:i:s') . "] Dialer iniciado\n";
echo "[INFO] Intervalo: " . DIALER_INTERVAL . " segundos\n";
echo "[INFO] Max llamadas: " . MAX_CONCURRENT_CALLS . "\n\n";

$iteration = 0;

while (true) {
    $iteration++;
    $timestamp = date('Y-m-d H:i:s');

    try {
        // Verificar horario de negocio
        if (!Dialer::isBusinessHours()) {
            echo "[{$timestamp}] Fuera de horario. Esperando...\n";
            sleep(60);
            continue;
        }

        // Ejecutar ciclo de marcación
        $result = Dialer::runCycle();

        if ($result['calls'] > 0) {
            echo "[{$timestamp}] ✓ Llamadas iniciadas: {$result['calls']}\n";
            foreach ($result['log'] ?? [] as $logLine) {
                echo "  → {$logLine}\n";
            }
        } else {
            // Solo mostrar cada 10 iteraciones para no saturar el log
            if ($iteration % 10 === 0) {
                echo "[{$timestamp}] ⏳ Sin llamadas ({$result['message']})\n";
            }
        }

        // Procesar callbacks pendientes
        self_processCallbacks();

    } catch (\Throwable $e) {
        echo "[{$timestamp}] ERROR: " . $e->getMessage() . "\n";
        echo $e->getTraceAsString() . "\n";
    }

    sleep(DIALER_INTERVAL);
}

// -------------------------------------------------------
// Procesar callbacks programados que ya vencieron
// -------------------------------------------------------
function self_processCallbacks(): void {
    $callbacks = Database::fetchAll(
        "SELECT cb.*, l.phone, l.campaign_id, c.caller_id, c.dial_timeout
         FROM callbacks cb
         JOIN leads l ON l.id = cb.lead_id
         JOIN campaigns c ON c.id = cb.campaign_id
         WHERE cb.status = 'pending'
           AND cb.scheduled_at <= NOW()
           AND c.status = 'active'
         LIMIT 5"
    );

    foreach ($callbacks as $cb) {
        $agent = Database::fetchOne(
            "SELECT u.*, ags.status AS agent_status
             FROM users u
             JOIN agent_sessions ags ON ags.agent_id = u.id
             WHERE u.id = ? AND ags.status = 'available'",
            [$cb['agent_id']]
        );

        if (!$agent) continue;

        $lead     = Database::fetchOne("SELECT * FROM leads WHERE id = ?", [$cb['lead_id']]);
        $campaign = Database::fetchOne("SELECT * FROM campaigns WHERE id = ?", [$cb['campaign_id']]);

        if ($lead && $campaign) {
            $result = Dialer::dial($lead, $campaign, $agent);
            if ($result['success']) {
                Database::execute(
                    "UPDATE callbacks SET status = 'completed' WHERE id = ?",
                    [$cb['id']]
                );
                echo "[" . date('Y-m-d H:i:s') . "] Callback ejecutado: Lead #{$cb['lead_id']}\n";
            }
        }
    }
}

flock($fp, LOCK_UN);
fclose($fp);
