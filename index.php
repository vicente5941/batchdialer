<?php
// index.php - Redirección inteligente
require_once __DIR__ . '/config.php';

if (Auth::check()) {
    if (Auth::isAdmin()) {
        header('Location: ' . APP_BASE . '/admin/dashboard.php');
    } else {
        header('Location: ' . APP_BASE . '/agent/dashboard.php');
    }
} else {
    header('Location: ' . APP_BASE . '/login.php');
}
exit;
