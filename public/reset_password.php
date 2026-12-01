<?php
session_start();
if (isset($_SESSION['id_usuario'])) { header("Location: dashboard.php"); exit; }
require_once '../conf/database.php';
$mensaje = ''; $error = ''; $exito = false;
$email = trim($_GET['email'] ?? $_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resetear'])) {
    $codigo = trim($_POST['codigo'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';
    if ($email === '') { $error = 'Falta el correo. Vuelve a iniciar el proceso.'; }
    elseif ($codigo === '') { $error = 'Ingresa el código de verificación.'; }
    elseif (strlen($password) < 6) { $error = 'La contraseña debe tener al menos 6 caracteres.'; }
    elseif ($password !== $confirmar) { $error = 'Las contraseñas no coinciden.'; }
    else {
        $st = $pdo->prepare("SELECT id FROM password_reset_codes WHERE email = :e AND codigo = :c AND usado = 0 AND expira > NOW() ORDER BY id DESC LIMIT 1");
        $st->execute([':e' => $email, ':c' => $codigo]);
        $row = $st->fetch();
        if (!$row) {
            $error = 'Código inválido o expirado. Solicita uno nuevo.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE usuarios SET clave = :c WHERE email = :e");
            $upd->execute([':c' => $hash, ':e' => $email]);
            $pdo->prepare("UPDATE password_reset_codes SET usado = 1 WHERE id = :id")->execute([':id' => $row['id']]);
            $exito = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Nueva Contraseña | TECNO SUR S.A.</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{--bg:#070f12;--surface:#0d171c;--surface2:#132229;--border:rgba(148,210,215,.13);--text1:#f0f9fa;--text2:#94b2b8;--text3:#648288;--accent:#2dd4bf;}
html,body{height:100%;font-family:'Inter',sans-serif;background:radial-gradient(ellipse 75% 50% at 50% 0%, rgba(20,184,166,.14), transparent 60%), #070f12;color:var(--text1);}
.wrapper{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;}
.card{
  background:var(--surface);border:1px solid var(--border);border-radius:18px;
  padding:36px 34px;max-width:430px;width:100%;
  box-shadow:0 24px 70px rgba(2,10,14,.68), inset 0 1px 0 rgba(255,255,255,.04);position:relative;overflow:hidden;
}
.card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,rgba(45,212,191,.85),rgba(6,182,212,.6),transparent);}
.icon-box{width:48px;height:48px;border-radius:12px;background:rgba(45,212,191,.11);border:1px solid rgba(45,212,191,.28);display:flex;align-items:center;justify-content:center;color:var(--accent);font-size:1.15rem;margin-bottom:18px;}
.card h2{font-family:'Plus Jakarta Sans',sans-serif;font-size:1.3rem;font-weight:800;color:#f0f9fa;margin-bottom:6px;}
.card p{color:var(--text2);font-size:.84rem;margin-bottom:22px;line-height:1.55;}
.field-wrap{margin-bottom:16px;}
.field-wrap label{display:block;font-size:.74rem;font-weight:600;color:#cfe6e8;margin-bottom:6px;}
.field-wrap input{
  width:100%;padding:12px 15px;border:1px solid var(--border);border-radius:10px;
  font-size:.88rem;font-family:'Inter',sans-serif;color:var(--text1);background:var(--surface2);outline:none;transition:border-color .2s, box-shadow .2s;
}
.field-wrap input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(45,212,191,.16);}
.btn{
  width:100%;padding:12.5px;background:linear-gradient(135deg,#0f766e,#0d9488,#0891b2);color:#ffffff;
  border:1px solid rgba(94,234,212,.38);border-radius:10px;font-size:.88rem;font-weight:700;
  font-family:'Inter',sans-serif;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;
  box-shadow:0 4px 18px rgba(13,148,136,.30);transition:filter .2s, transform .15s;margin-top:4px;
}
.btn:hover{filter:brightness(1.09);transform:translateY(-1px);}
.alert{padding:11px 14px;border-radius:10px;font-size:.82rem;margin-bottom:16px;display:flex;align-items:flex-start;gap:10px;}
.alert-success{background:rgba(16,185,129,.10);border:1px solid rgba(16,185,129,.26);border-left:3px solid #10b981;color:#6ee7b7;}
.alert-error{background:rgba(239,68,68,.09);border:1px solid rgba(239,68,68,.26);border-left:3px solid #ef4444;color:#fca5a5;}
.back-link{display:block;text-align:center;margin-top:14px;color:var(--text2);font-size:.8rem;text-decoration:none;}
.back-link:hover{color:var(--accent);}
.success-icon{width:56px;height:56px;border-radius:14px;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.28);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;color:#34d399;font-size:1.4rem;}
</style>
</head>
<body>
<div class="wrapper">
  <div class="card">
  <?php if ($exito): ?>
    <div class="success-icon"><i class="fas fa-check-circle"></i></div>
    <h2 style="text-align:center;">Contraseña actualizada</h2>
    <p style="text-align:center;">Tu contraseña se restableció correctamente. Ya puedes iniciar sesión.</p>
    <a href="login.php" class="btn"><i class="fas fa-sign-in-alt"></i> Iniciar sesión</a>
  <?php else: ?>
    <div class="icon-box"><i class="fas fa-lock"></i></div>
    <h2>Nueva contraseña</h2>
    <p>Ingresa el código de 6 dígitos que recibiste y define tu nueva contraseña.</p>
    <?php if ($mensaje): ?><div class="alert alert-success"><i class="fas fa-check-circle" style="margin-top:2px;"></i><span><?= htmlspecialchars($mensaje) ?></span></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle" style="margin-top:2px;"></i><span><?= htmlspecialchars($error) ?></span></div><?php endif; ?>
    <form method="POST">
      <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
      <div class="field-wrap">
        <label>Código de verificación</label>
        <input type="text" name="codigo" placeholder="000000" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" value="<?= htmlspecialchars($_POST['codigo'] ?? '') ?>" required autofocus style="text-align:center;font-size:1.4rem;font-weight:800;letter-spacing:8px;font-family:monospace;">
      </div>
      <div class="field-wrap">
        <label>Nueva contraseña</label>
        <input type="password" name="password" placeholder="Mínimo 6 caracteres" minlength="6" required>
      </div>
      <div class="field-wrap">
        <label>Confirmar contraseña</label>
        <input type="password" name="confirmar" placeholder="Repite la contraseña" minlength="6" required>
      </div>
      <button type="submit" name="resetear" class="btn"><i class="fas fa-save"></i> Cambiar contraseña</button>
    </form>
    <a href="forgot_password.php" class="back-link"><i class="fas fa-arrow-left" style="margin-right:6px;"></i>Solicitar nuevo código</a>
    <a href="login.php" class="back-link" style="margin-top:8px;">Volver al inicio de sesión</a>
  <?php endif; ?>
  </div>
</div>
</body>
</html>
