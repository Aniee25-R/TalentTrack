<?php
session_start();
if (isset($_SESSION['id_usuario'])) { header("Location: dashboard.php"); exit; }
require_once '../conf/database.php';
require_once '../conf/mail.php';
$mensaje = ''; $error = ''; $email_enviado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if ($email === '') {
        $error = 'Ingresa tu correo electrónico.';
    } else {
        $st = $pdo->prepare("SELECT id_usuario, nombre_completo, email FROM usuarios WHERE email = :e LIMIT 1");
        $st->execute([':e' => $email]);
        $user = $st->fetch();
        if (!$user) {
            $error = 'El correo ingresado no está registrado en el sistema.';
        } else {
            $st = $pdo->prepare("DELETE FROM password_reset_codes WHERE email = :e AND expira < NOW()");
            $st->execute([':e' => $email]);
            $st = $pdo->prepare("SELECT COUNT(*) FROM password_reset_codes WHERE email = :e AND usado = 0 AND expira > NOW()");
            $st->execute([':e' => $email]);
            $activos = (int)$st->fetchColumn();
            if ($activos >= 3) {
                $error = 'Ya tienes 3 códigos activos. Espera a que expiren o úsalos antes de solicitar otro.';
            } else {
                $codigo = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $expira = date('Y-m-d H:i:s', strtotime('+20 minutes'));
                $st = $pdo->prepare("INSERT INTO password_reset_codes (email, codigo, expira) VALUES (:e, :c, :ex)");
                $st->execute([':e' => $email, ':c' => $codigo, ':ex' => $expira]);
                $html = '
                <div style="font-family:Inter,sans-serif;max-width:520px;margin:0 auto;">
                    <div style="text-align:center;padding:24px 0;background:linear-gradient(135deg,#090c12,#0c4a6e);border-radius:16px 16px 0 0;">
                        <div style="width:68px;height:68px;margin:0 auto;background:rgba(56,189,248,.14);border-radius:50%;display:flex;align-items:center;justify-content:center;border:2px solid rgba(56,189,248,.4);">
                            <span style="color:#fff;font-size:1.6rem;font-weight:900;">TS</span>
                        </div>
                        <h2 style="color:#fff;margin:12px 0 0;font-size:1.2rem;">Restablecer Contraseña</h2>
                    </div>
                    <div style="padding:28px 24px;background:#fff;border:1px solid #e5e7eb;border-top:none;border-radius:0 0 16px 16px;">
                        <p style="color:#374151;font-size:.92rem;margin:0 0 16px;">Hola <strong>'.htmlspecialchars($user['nombre_completo']).'</strong>,</p>
                        <p style="color:#6b7280;font-size:.84rem;margin:0 0 20px;">Recibimos una solicitud para restablecer tu contraseña en <strong>TECNO SUR S.A.</strong> Usa el siguiente código de verificación:</p>
                        <div style="text-align:center;padding:18px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:12px;margin-bottom:20px;">
                            <span style="font-size:2rem;font-weight:800;letter-spacing:8px;color:#0c4a6e;font-family:monospace;">'.$codigo.'</span>
                        </div>
                        <p style="color:#6b7280;font-size:.78rem;margin:0 0 20px;">Este código expira en <strong>20 minutos</strong>. Si no solicitaste este cambio, ignora este mensaje.</p>
                        <hr style="border:none;border-top:1px solid #e5e7eb;margin:16px 0;">
                        <p style="color:#9ca3af;font-size:.72rem;margin:0;text-align:center;">&copy; '.date('Y').' TECNO SUR S.A. &mdash; Empleabilidad Profesional</p>
                    </div>
                </div>';
                if (enviarCorreo($email, $user['nombre_completo'], 'Código de verificación - TECNO SUR S.A.', $html)) {
                    $email_enviado = $email;
                    $mensaje = 'Hemos enviado un código de verificación a tu correo.';
                } else {
                    $error = 'Error al enviar el correo. Intenta de nuevo.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Recuperar Contraseña | TECNO SUR S.A.</title>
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
.field-wrap{margin-bottom:18px;}
.field-wrap label{display:block;font-size:.74rem;font-weight:600;color:#cfe6e8;margin-bottom:7px;}
.field-wrap input{
  width:100%;padding:12px 15px;border:1px solid var(--border);border-radius:10px;
  font-size:.88rem;font-family:'Inter',sans-serif;color:var(--text1);background:var(--surface2);outline:none;transition:border-color .2s, box-shadow .2s;
}
.field-wrap input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(45,212,191,.16);}
.btn{
  width:100%;padding:12.5px;background:linear-gradient(135deg,#0f766e,#0d9488,#0891b2);color:#ffffff;
  border:1px solid rgba(94,234,212,.38);border-radius:10px;font-size:.88rem;font-weight:700;
  font-family:'Inter',sans-serif;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;
  box-shadow:0 4px 18px rgba(13,148,136,.30);transition:filter .2s, transform .15s;
}
.btn:hover{filter:brightness(1.09);transform:translateY(-1px);}
.alert{padding:11px 14px;border-radius:10px;font-size:.82rem;margin-bottom:16px;display:flex;align-items:flex-start;gap:10px;}
.alert-success{background:rgba(16,185,129,.10);border:1px solid rgba(16,185,129,.26);border-left:3px solid #10b981;color:#6ee7b7;}
.alert-error{background:rgba(239,68,68,.09);border:1px solid rgba(239,68,68,.26);border-left:3px solid #ef4444;color:#fca5a5;}
.back-link{display:block;text-align:center;margin-top:18px;color:var(--text2);font-size:.8rem;text-decoration:none;}
.back-link:hover{color:var(--accent);}
.success-icon{width:56px;height:56px;border-radius:14px;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.28);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;color:#34d399;font-size:1.4rem;}
</style>
</head>
<body>
<div class="wrapper">
  <div class="card">
  <?php if ($email_enviado): ?>
    <div class="success-icon"><i class="fas fa-envelope-open-text"></i></div>
    <h2 style="text-align:center;">Revisa tu correo</h2>
    <p style="text-align:center;">Enviamos un código de 6 dígitos a <strong style="color:#f1f5f9;"><?= htmlspecialchars($email_enviado) ?></strong>.</p>
    <a href="reset_password.php?email=<?= urlencode($email_enviado) ?>" class="btn">Ingresar código <i class="fas fa-arrow-right"></i></a>
    <div style="text-align:center;margin-top:14px;">
      <a href="forgot_password.php" style="color:var(--accent);font-size:.78rem;text-decoration:none;font-weight:600;">¿No lo recibiste? Reenviar código</a>
    </div>
    <a href="login.php" class="back-link"><i class="fas fa-arrow-left" style="margin-right:6px;"></i>Volver al inicio de sesión</a>
  <?php else: ?>
    <div class="icon-box"><i class="fas fa-key"></i></div>
    <h2>Recuperar contraseña</h2>
    <p>Ingresa tu correo electrónico registrado y te enviaremos un código de verificación.</p>
    <?php if ($mensaje): ?><div class="alert alert-success"><i class="fas fa-check-circle" style="margin-top:2px;"></i><span><?= htmlspecialchars($mensaje) ?></span></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle" style="margin-top:2px;"></i><span><?= htmlspecialchars($error) ?></span></div><?php endif; ?>
    <form method="POST">
      <div class="field-wrap">
        <label>Correo electrónico</label>
        <input type="email" name="email" placeholder="nombre@correo.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
      </div>
      <button type="submit" class="btn"><i class="fas fa-paper-plane"></i> Enviar código</button>
    </form>
    <a href="login.php" class="back-link"><i class="fas fa-arrow-left" style="margin-right:6px;"></i>Volver al inicio de sesión</a>
  <?php endif; ?>
  </div>
</div>
</body>
</html>
