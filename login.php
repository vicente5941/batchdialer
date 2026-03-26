<?php 
session_start();
require_once __DIR__.'/config.php';

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BatchDialer Pro — Login</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap');

  :root {
    --bg: #0a0c0f;
    --surface: #111318;
    --border: #1e2229;
    --accent: #00e5ff;
    --accent2: #7c3aed;
    --text: #e2e8f0;
    --muted: #4a5568;
    --danger: #fc4a4a;
    --success: #00d68f;
  }

  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: 'Syne', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
  }

  body::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
      radial-gradient(ellipse 600px 400px at 20% 50%, rgba(0,229,255,.06) 0%, transparent 70%),
      radial-gradient(ellipse 400px 600px at 80% 30%, rgba(124,58,237,.08) 0%, transparent 70%);
    pointer-events: none;
  }

  .grid-bg {
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(rgba(0,229,255,.03) 1px, transparent 1px),
      linear-gradient(90deg, rgba(0,229,255,.03) 1px, transparent 1px);
    background-size: 60px 60px;
  }

  .card {
    position: relative;
    width: 420px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 4px;
    padding: 48px 40px;
    box-shadow: 0 0 0 1px rgba(0,229,255,.05), 0 40px 80px rgba(0,0,0,.6);
  }

  .card::before {
    content: '';
    position: absolute;
    top: 0; left: 40px; right: 40px;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--accent), transparent);
    opacity: 0.6;
  }

  .logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 40px;
  }

  .logo-icon {
    width: 40px; height: 40px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 4px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
  }

  .logo-text {
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -0.5px;
  }

  .logo-text span { color: var(--accent); }

  h2 {
    font-size: 14px;
    font-weight: 600;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 28px;
    font-family: 'Space Mono', monospace;
  }

  .form-group { margin-bottom: 20px; }

  label {
    display: block;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
    font-family: 'Space Mono', monospace;
  }

  input {
    width: 100%;
    background: var(--bg);
    border: 1px solid var(--border);
    color: var(--text);
    padding: 12px 16px;
    font-size: 14px;
    font-family: 'Space Mono', monospace;
    border-radius: 2px;
    transition: border-color .2s, box-shadow .2s;
    outline: none;
  }

  input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(0,229,255,.1);
  }

  .btn {
    width: 100%;
    background: var(--accent);
    color: var(--bg);
    border: none;
    padding: 14px;
    font-size: 13px;
    font-weight: 700;
    font-family: 'Space Mono', monospace;
    letter-spacing: 2px;
    text-transform: uppercase;
    cursor: pointer;
    border-radius: 2px;
    margin-top: 8px;
    transition: opacity .2s, transform .1s;
  }

  .btn:hover { opacity: 0.85; }
  .btn:active { transform: scale(0.99); }

  .alert {
    padding: 12px 16px;
    border-radius: 2px;
    margin-bottom: 20px;
    font-size: 13px;
    font-family: 'Space Mono', monospace;
  }
  .alert-error { background: rgba(252,74,74,.1); border: 1px solid rgba(252,74,74,.3); color: var(--danger); }
  .alert-success { background: rgba(0,214,143,.1); border: 1px solid rgba(0,214,143,.3); color: var(--success); }

  .footer-note {
    margin-top: 24px;
    text-align: center;
    font-size: 11px;
    color: var(--muted);
    font-family: 'Space Mono', monospace;
  }
</style>
</head>
<body>
<div class="grid-bg"></div>

<?php

$error = '';
$success = '';


?>

<div class="card">
  <div class="logo">
    <div class="logo-icon">📞</div>
    <div class="logo-text">Batch<span>Dialer</span> Pro</div>
  </div>

  <h2>Acceso al sistema</h2>

  <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="<?= APP_BASE ?>/login.php">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" placeholder="admin@empresa.com"
             value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
    </div>

    <div class="form-group">
      <label>Contraseña</label>
      <input type="password" name="password" placeholder="••••••••" required>
    </div>

    <button type="submit" class="btn">→ Ingresar</button>
  </form>

  <div class="footer-note">
    BatchDialer Pro v1.0 · Powered by SignalWire
  </div>
</div>
</body>
</html>
