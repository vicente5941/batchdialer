<?php
// ============================================================
// config.php - Configuración central del sistema
// ============================================================

// Buffer de salida: evita "headers already sent" cuando el HTML
// aparece antes de session_start() o header()
if (!ob_get_level()) {
    ob_start();
}

define('APP_NAME', 'BatchDialer Pro');
define('APP_VERSION', '1.0.0');

// ---- RUTA BASE DE LA APLICACIÓN ----
// Si está en /htdocs/batchdialer/ → APP_BASE = '/batchdialer'
// Si está en /htdocs/           → APP_BASE = ''
define('APP_BASE', '/batchdialer');

// ---- BASE DE DATOS ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'batchdialer');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ---- SIGNALWIRE ----
// Obtener desde: https://yourspace.signalwire.com/credentials
define('SW_PROJECT_ID',  getenv('SW_PROJECT_ID')  ?: 'TU_PROJECT_ID');
define('SW_API_TOKEN',   getenv('SW_API_TOKEN')    ?: 'TU_API_TOKEN');
define('SW_SPACE_URL',   getenv('SW_SPACE_URL')    ?: 'yourspace.signalwire.com');

// URL base de la API REST de SignalWire
define('SW_API_BASE', 'https://' . SW_SPACE_URL . '/api/laml/2010-04-01/Accounts/' . SW_PROJECT_ID);

// ---- NGROK / URL PÚBLICA ----
// Actualizar cada vez que reinicies ngrok
define('PUBLIC_URL', getenv('PUBLIC_URL') ?: 'https://pinkish-liane-unboasted.ngrok-free.dev/batchdialer');

// ---- RUTAS WEBHOOK ----
define('WEBHOOK_URL',         PUBLIC_URL . APP_BASE . '/api/webhook.php');
define('STATUS_CALLBACK_URL', PUBLIC_URL . APP_BASE . '/api/status_callback.php');

// ---- SESIONES ----
define('SESSION_NAME', 'batchdialer_session');
define('SESSION_LIFETIME', 28800); // 8 horas

// ---- DIALER ----
define('DIALER_INTERVAL', 10);       // segundos entre ciclos
define('DIAL_TIMEOUT', 30);          // segundos timbre máximo
define('MAX_CONCURRENT_CALLS', 5);   // llamadas simultáneas totales

// ---- ZONA HORARIA ----
date_default_timezone_set('America/Mexico_City');

// ---- INICIO DE SESIÓN PHP ----
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => false, // true en producción con HTTPS real
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---- AUTOLOAD HELPERS ----
require_once __DIR__ . '/lib/Database.php';
require_once __DIR__ . '/lib/SignalWire.php';
require_once __DIR__ . '/lib/Auth.php';
require_once __DIR__ . '/lib/Dialer.php';
require_once __DIR__ . '/lib/helpers.php';
