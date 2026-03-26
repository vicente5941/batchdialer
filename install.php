#!/usr/bin/env php
<?php
// ============================================================
// install.php - Script de instalación y configuración inicial
// Ejecutar UNA VEZ desde el navegador o CLI:
//   http://localhost/batchdialer/install.php
//   php install.php
// ============================================================

// Cargar solo DB y helpers (sin sesión)
define('DB_HOST',    'localhost');
define('DB_NAME',    'batchdialer');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');
define('APP_BASE',   '/batchdialer');

$isCli = PHP_SAPI === 'cli';

function out(string $msg, string $type = 'info'): void {
    global $isCli;
    if ($isCli) {
        $prefix = ['info' => '  ', 'ok' => '✓ ', 'error' => '✗ ', 'title' => ''];
        echo ($prefix[$type] ?? '') . $msg . "\n";
    } else {
        $colors = ['ok'=>'#00d68f','error'=>'#fc4a4a','title'=>'#00e5ff','info'=>'#e2e8f0'];
        $color  = $colors[$type] ?? '#e2e8f0';
        echo "<div style='color:{$color};font-family:monospace;padding:2px 0'>{$msg}</div>";
    }
}

if (!$isCli) {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>
    <title>BatchDialer Install</title>
    <style>
      body{background:#0a0c0f;color:#e2e8f0;font-family:monospace;padding:40px;max-width:700px;margin:0 auto}
      h1{color:#00e5ff;margin-bottom:24px} .box{background:#111318;border:1px solid #1e2229;padding:20px;border-radius:4px;margin-bottom:20px}
      input{background:#0a0c0f;border:1px solid #1e2229;color:#e2e8f0;padding:8px 12px;width:100%;margin-bottom:10px;border-radius:2px}
      label{display:block;font-size:11px;color:#4a5568;margin-bottom:4px;margin-top:10px;text-transform:uppercase;letter-spacing:1px}
      button{background:#00e5ff;color:#0a0c0f;border:none;padding:10px 24px;font-weight:700;cursor:pointer;border-radius:2px;font-size:13px;margin-top:10px}
      .log{margin-top:20px}
    </style></head><body><h1>📞 BatchDialer Pro — Instalación</h1>";
}

// ---- PASO 1: Conectar a MySQL ----
out("", 'title');
out("══════════════════════════════════════", 'title');
out("  BatchDialer Pro — Script de Install ", 'title');
out("══════════════════════════════════════", 'title');
out("");

$dbHost = $_POST['db_host'] ?? DB_HOST;
$dbUser = $_POST['db_user'] ?? DB_USER;
$dbPass = $_POST['db_pass'] ?? DB_PASS;
$dbName = $_POST['db_name'] ?? DB_NAME;

$adminEmail    = $_POST['admin_email']    ?? 'admin@batchdialer.local';
$adminPassword = $_POST['admin_password'] ?? 'Admin123!';
$adminName     = $_POST['admin_name']     ?? 'Administrador';

$doInstall = isset($_POST['install']) || $isCli;

if (!$isCli && !$doInstall) {
    // Mostrar formulario
    echo "<div class='box'>
        <h3 style='color:#00e5ff;margin-top:0'>Configuración de base de datos</h3>
        <form method='POST'>
        <label>Host MySQL</label><input name='db_host' value='localhost'>
        <label>Usuario MySQL</label><input name='db_user' value='root'>
        <label>Password MySQL</label><input name='db_pass' type='password'>
        <label>Nombre de la base de datos</label><input name='db_name' value='batchdialer'>
        <h3 style='color:#00e5ff;margin-top:20px'>Cuenta de Administrador</h3>
        <label>Nombre</label><input name='admin_name' value='Administrador'>
        <label>Email</label><input name='admin_email' value='admin@batchdialer.local'>
        <label>Contraseña</label><input name='admin_password' type='password' value='Admin123!'>
        <br><button name='install' value='1'>🚀 Instalar BatchDialer Pro</button>
        </form>
    </div></body></html>";
    exit;
}

if (!$isCli) echo "<div class='box log'>";

// ---- CONECTAR ----
out("Conectando a MySQL ({$dbHost})...");
try {
    $dsn = "mysql:host={$dbHost};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    out("Conexión exitosa", 'ok');
} catch (PDOException $e) {
    out("Error de conexión: " . $e->getMessage(), 'error');
    exit(1);
}

// ---- CREAR BASE DE DATOS ----
out("Creando base de datos '{$dbName}'...");
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$dbName}`");
out("Base de datos lista", 'ok');

// ---- EJECUTAR SQL ----
out("Importando esquema de tablas...");
$sqlFile = __DIR__ . '/database.sql';
if (!file_exists($sqlFile)) {
    out("No se encontró database.sql", 'error');
    exit(1);
}

$sql = file_get_contents($sqlFile);

// Remover los INSERT de usuarios del SQL (los crearemos con hash correcto)
$sql = preg_replace('/-- Usuario administrador.*?;\n/s', '', $sql);
$sql = preg_replace('/-- NOTA:.*?\n/', '', $sql);
$sql = preg_replace('/-- Agente de prueba.*?;\n/s', '', $sql);
$sql = preg_replace('/INSERT INTO agent_sessions.*?;\n/s', '', $sql);

// Ejecutar tabla por tabla
$statements = array_filter(array_map('trim', explode(';', $sql)));
$tables = 0;
foreach ($statements as $stmt) {
    if (empty($stmt) || str_starts_with(ltrim($stmt), '--')) continue;
    try {
        $pdo->exec($stmt);
        if (stripos($stmt, 'CREATE TABLE') !== false) $tables++;
    } catch (PDOException $e) {
        // Ignorar errores de "table already exists"
        if ($e->getCode() != '42S01') {
            out("Warning: " . $e->getMessage(), 'error');
        }
    }
}
out("{$tables} tablas creadas/verificadas", 'ok');

// ---- CREAR ADMIN CON HASH CORRECTO ----
out("Creando usuario administrador...");
$adminHash = password_hash($adminPassword, PASSWORD_BCRYPT, ['cost' => 10]);

// Verificar si ya existe
$existing = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$existing->execute([$adminEmail]);
if ($existing->fetch()) {
    $stmt = $pdo->prepare("UPDATE users SET password = ?, name = ? WHERE email = ?");
    $stmt->execute([$adminHash, $adminName, $adminEmail]);
    out("Admin actualizado: {$adminEmail}", 'ok');
} else {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)");
    $stmt->execute([$adminName, $adminEmail, $adminHash, 'admin']);
    out("Admin creado: {$adminEmail}", 'ok');
}

// ---- CREAR AGENTE DE DEMO ----
out("Creando agente de demo...");
$demoHash  = password_hash('Demo1234!', PASSWORD_BCRYPT, ['cost' => 10]);
$demoEmail = 'agente@batchdialer.local';
$existDemo = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$existDemo->execute([$demoEmail]);
if (!$existDemo->fetch()) {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, phone_number) VALUES (?,?,?,?,?)");
    $stmt->execute(['Agente Demo', $demoEmail, $demoHash, 'agent', '+15551234567']);
    $agentId = $pdo->lastInsertId();
    $pdo->exec("INSERT IGNORE INTO agent_sessions (agent_id, status) VALUES ({$agentId}, 'offline')");
    out("Agente demo creado: {$demoEmail} / Demo1234!", 'ok');
} else {
    out("Agente demo ya existe", 'ok');
}

// ---- CONFIGURAR settings TABLE ----
out("Configurando ajustes por defecto...");
$defaults = [
    'ngrok_url'              => 'https://abc123.ngrok-free.app',
    'signalwire_project_id'  => '',
    'signalwire_api_token'   => '',
    'signalwire_space_url'   => '',
    'dialer_interval'        => '10',
    'max_concurrent_calls'   => '5',
    'business_hours_start'   => '09:00',
    'business_hours_end'     => '18:00',
];
foreach ($defaults as $k => $v) {
    $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?,?)")->execute([$k, $v]);
}
out("Ajustes configurados", 'ok');

// ---- VERIFICAR PERMISOS DIRECTORIO LOGS ----
out("Verificando directorio de logs...");
$logsDir = __DIR__ . '/logs';
if (!is_dir($logsDir)) {
    mkdir($logsDir, 0755, true);
}
if (is_writable($logsDir)) {
    out("Directorio logs/ con permisos correctos", 'ok');
} else {
    out("ADVERTENCIA: logs/ no tiene permisos de escritura. Ejecutar: chmod 755 logs/", 'error');
}

// ---- RESUMEN ----
out("");
out("══════════════════════════════════════", 'title');
out("  ✓ INSTALACIÓN COMPLETADA           ", 'ok');
out("══════════════════════════════════════", 'title');
out("");
out("Credenciales de acceso:");
out("  Admin:  {$adminEmail}  /  {$adminPassword}");
out("  Agente: {$demoEmail}  /  Demo1234!");
out("");
out("Próximos pasos:");
out("  1. Abrir http://localhost" . APP_BASE . "/");
out("  2. Ir a Admin > Ajustes y configurar SignalWire + ngrok");
out("  3. Crear una campaña y subir leads (CSV)");
out("  4. Iniciar el dialer: php dialer_daemon.php");
out("");
out("  ⚠  ELIMINAR este archivo install.php después de instalar");
out("");

if (!$isCli) {
    echo "</div>";
    echo "<div style='margin-top:20px'>
        <a href='<?= APP_BASE ?>/login.php' style='background:#00e5ff;color:#0a0c0f;padding:12px 24px;text-decoration:none;font-weight:700;border-radius:2px;font-family:monospace'>
            → Ir al Login
        </a>
        &nbsp;&nbsp;
        <a href='<?= APP_BASE ?>/admin/settings.php' style='background:transparent;color:#00e5ff;padding:12px 24px;text-decoration:none;font-weight:700;border-radius:2px;font-family:monospace;border:1px solid #00e5ff'>
            ⚙ Configurar SignalWire
        </a>
    </div></body></html>";
}
