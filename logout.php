<?php
// logout.php
require_once __DIR__ . '/config.php';
Auth::logout();
header('Location: ' . APP_BASE . '/login.php');
exit;
