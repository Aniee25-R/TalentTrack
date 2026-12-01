<?php
session_start();
if (isset($_SESSION['id_usuario'])) { header("Location: dashboard.php"); exit; }
require_once '../conf/database.php';
$conexion = $pdo;
$error_message = '';

$swal_logout = null;
if (isset($_COOKIE['swal_logout'])) {
    $data = json_decode($_COOKIE['swal_logout'], true);
    if (is_array($data)) $swal_logout = $data;
    setcookie('swal_logout', '', time() - 3600, '/');
}

require_once '../conf/google_config.php';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email === '' || $password === '') {
        $error_message = "Por favor, ingrese su correo y contraseña.";
    } else {
        try {
            $stmt = $conexion->prepare("SELECT id_usuario, clave, nombre_completo, email, estado, especialidad FROM usuarios WHERE email = :e AND estado = 1 LIMIT 1");
            $stmt->execute([':e' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($usuario && $usuario['clave'] !== '' && password_verify($password, $usuario['clave'])) {
                session_regenerate_id(false);
                $_SESSION['id_usuario']      = $usuario['id_usuario'];
                $_SESSION['nombre_completo'] = $usuario['nombre_completo'];
                $_SESSION['email']           = $usuario['email'];
                $_SESSION['especialidad']    = $usuario['especialidad'];

                $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = ?")->execute([$usuario['id_usuario']]);

                $_SESSION['swal_login'] = ['nombre' => $usuario['nombre_completo']];
                session_write_close();
                header("Location: dashboard.php"); exit;
            } else {
                $error_message = "Credenciales inválidas. Verifique su correo y contraseña.";
            }
        } catch (PDOException $e) {
            error_log("Error BD login: " . $e->getMessage());
            $error_message = "Error interno del servidor. Intente más tarde.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Acceso | TalentTrack — TECNO SUR S.A.</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --bg:#070f12;
  --surface:#0c171c;
  --surface2:#132229;
  --border:rgba(148,210,215,.12);
  --border-hi:rgba(45,212,191,.45);
  --text1:#f0f9fa;
  --text2:#94b2b8;
  --text3:#648288;
  --accent:#2dd4bf;
  --accent-hi:#5eead4;
}
html,body{height:100%;font-family:'Inter',-apple-system,sans-serif;background:var(--bg);color:var(--text1);-webkit-font-smoothing:antialiased;}
.login-wrapper{display:flex;min-height:100vh;width:100%;}

/* Left Architectural Brand Panel */
.panel-left{
  flex:1.15;
  position:relative;
  overflow:hidden;
  background:radial-gradient(ellipse 75% 55% at 18% 10%, rgba(20,184,166,.16), transparent 60%),
             radial-gradient(ellipse 55% 45% at 85% 92%, rgba(6,182,212,.11), transparent 55%),
             #060d10;
  display:flex;
  flex-direction:column;
  justify-content:space-between;
  padding:48px 56px;
  border-right:1px solid var(--border);
}
.panel-left::before{
  content:'';
  position:absolute;
  inset:0;
  background-image:linear-gradient(rgba(45,212,191,.05) 1px, transparent 1px),
                   linear-gradient(90deg, rgba(45,212,191,.05) 1px, transparent 1px);
  background-size:48px 48px;
  mask-image:radial-gradient(circle at 40% 45%, #000 28%, transparent 78%);
  -webkit-mask-image:radial-gradient(circle at 40% 45%, #000 28%, transparent 78%);
  pointer-events:none;
}
.brand-top{position:relative;z-index:2;display:flex;align-items:center;gap:14px;}
.brand-top-logo{
  height:46px;padding:6px 12px;border-radius:12px;
  background:#ffffff;
  border:1px solid rgba(45,212,191,.45);
  box-shadow:0 4px 18px rgba(20,184,166,.18);
  display:flex;align-items:center;justify-content:center;
}
.brand-top-logo img{height:100%;width:auto;object-fit:contain;}
.brand-top-name strong{display:block;font-family:'Plus Jakarta Sans',sans-serif;font-size:.95rem;font-weight:800;letter-spacing:.06em;color:#f0f9fa;}
.brand-top-name span{font-size:.73rem;color:var(--accent);letter-spacing:.03em;opacity:.9;}

.hero-copy{position:relative;z-index:2;max-width:500px;margin:auto 0;padding:32px 0;}
.hero-kicker{
  display:inline-flex;align-items:center;gap:8px;
  padding:5px 12px;border-radius:99px;
  background:rgba(45,212,191,.10);border:1px solid rgba(45,212,191,.28);
  color:#5eead4;font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
  margin-bottom:20px;
}
.hero-copy h1{
  font-family:'Plus Jakarta Sans',sans-serif;
  font-size:2.35rem;font-weight:800;line-height:1.15;letter-spacing:-.03em;
  color:#f0f9fa;margin-bottom:14px;
}
.hero-copy h1 span{
  background:linear-gradient(135deg,#99f6e4 0%,#2dd4bf 55%,#06b6d4 100%);
  -webkit-background-clip:text;-webkit-text-fill-color:transparent;
}
.hero-copy p{color:var(--text2);font-size:.92rem;line-height:1.65;margin-bottom:32px;}

.feature-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.feature-card{
  background:rgba(13,23,28,.78);
  border:1px solid var(--border);
  border-radius:13px;
  padding:14px 16px;
  display:flex;align-items:flex-start;gap:12px;
  backdrop-filter:blur(8px);
  transition:border-color .2s, transform .2s;
}
.feature-card:hover{border-color:rgba(45,212,191,.36);transform:translateY(-2px);}
.fc-icon{
  width:34px;height:34px;border-radius:9px;flex-shrink:0;
  background:rgba(45,212,191,.11);border:1px solid rgba(45,212,191,.24);
  display:flex;align-items:center;justify-content:center;
  color:#2dd4bf;font-size:.82rem;
}
.fc-text strong{display:block;font-size:.8rem;font-weight:700;color:#f0f9fa;margin-bottom:2px;}
.fc-text span{display:block;font-size:.72rem;color:var(--text3);line-height:1.4;}

.panel-left-footer{
  position:relative;z-index:2;
  display:flex;align-items:center;justify-content:space-between;
  font-size:.74rem;color:var(--text3);
  border-top:1px solid var(--border);padding-top:18px;
}

/* Right Executive Auth Panel */
.panel-right{
  width:480px;flex-shrink:0;
  background:var(--surface);
  display:flex;flex-direction:column;justify-content:center;
  padding:48px 52px;position:relative;
}
.panel-right::before{
  content:'';position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,transparent,rgba(45,212,191,.85),rgba(6,182,212,.65),transparent);
}
.auth-box{width:100%;max-width:376px;margin:0 auto;}
.mobile-brand{display:none;align-items:center;gap:10px;margin-bottom:28px;}
.mobile-brand img{height:36px;width:auto;border-radius:9px;object-fit:contain;background:#ffffff;padding:4px 8px;border:1px solid rgba(45,212,191,.4);}
.mobile-brand strong{font-family:'Plus Jakarta Sans',sans-serif;font-size:.95rem;color:#f0f9fa;}

.form-header{margin-bottom:28px;}
.form-header h2{font-family:'Plus Jakarta Sans',sans-serif;font-size:1.55rem;font-weight:800;color:#f0f9fa;letter-spacing:-.02em;margin-bottom:6px;}
.form-header p{color:var(--text2);font-size:.84rem;line-height:1.5;}

.alert-error{
  width:100%;background:rgba(239,68,68,.09);
  border:1px solid rgba(239,68,68,.26);border-left:3px solid #ef4444;
  border-radius:10px;padding:12px 14px;margin-bottom:20px;
  display:flex;align-items:flex-start;gap:10px;
}
.alert-error i{color:#f87171;font-size:.92rem;margin-top:2px;flex-shrink:0;}
.alert-error span{color:#fca5a5;font-size:.82rem;line-height:1.45;}

.field-group{margin-bottom:18px;}
.field-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:7px;}
.field-group label{display:block;font-size:.73rem;font-weight:600;color:#cfe6e8;letter-spacing:.02em;}
.forgot-link{font-size:.74rem;font-weight:600;color:var(--accent);text-decoration:none;}
.forgot-link:hover{color:var(--accent-hi);text-decoration:underline;}

.field-wrap{position:relative;}
.field-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text3);font-size:.84rem;pointer-events:none;transition:color .2s;}
.field-wrap input{
  width:100%;padding:12px 42px 12px 40px;
  border:1px solid var(--border);border-radius:10px;
  font-size:.88rem;font-family:'Inter',sans-serif;
  color:var(--text1);background:var(--surface2);
  outline:none;transition:border-color .2s, box-shadow .2s, background .2s;
}
.field-wrap input::placeholder{color:var(--text3);}
.field-wrap input:focus{border-color:var(--accent);background:#0f1d23;box-shadow:0 0 0 3px rgba(45,212,191,.16);}
.field-wrap:focus-within .field-icon{color:var(--accent);}
.btn-toggle-pass{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text3);font-size:.85rem;padding:4px;transition:color .2s;}
.btn-toggle-pass:hover{color:var(--accent);}

.btn-login{
  width:100%;padding:12.5px 18px;margin-top:6px;
  background:linear-gradient(135deg,#0f766e 0%,#0d9488 55%,#0891b2 100%);
  color:#ffffff;border:1px solid rgba(94,234,212,.38);border-radius:10px;
  font-size:.9rem;font-weight:700;font-family:'Inter',sans-serif;
  cursor:pointer;display:flex;align-items:center;justify-content:center;gap:9px;
  box-shadow:0 4px 18px rgba(13,148,136,.30);
  transition:transform .15s, box-shadow .2s, filter .2s;
}
.btn-login:hover{filter:brightness(1.09);box-shadow:0 8px 26px rgba(13,148,136,.42);transform:translateY(-1px);}
.btn-login:active{transform:translateY(0);}
.btn-login.loading{opacity:.75;pointer-events:none;}
.btn-login .spinner{display:none;width:17px;height:17px;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;}
@keyframes spin{to{transform:rotate(360deg);}}

.divider{display:flex;align-items:center;gap:12px;margin:22px 0;color:var(--text3);font-size:.73rem;font-weight:500;}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border);}

.btn-google{
  width:100%;padding:11px 16px;border-radius:10px;
  background:var(--surface2);color:var(--text1);
  border:1px solid var(--border);
  font-size:.85rem;font-weight:600;text-decoration:none;
  display:flex;align-items:center;justify-content:center;gap:10px;
  transition:background .2s, border-color .2s;
}
.btn-google:hover{background:#182c35;border-color:rgba(45,212,191,.35);}
.btn-google.disabled-google{color:var(--text3);opacity:.75;}

.register-prompt{
  text-align:center;margin-top:26px;padding-top:20px;
  border-top:1px solid var(--border);
  font-size:.8rem;color:var(--text2);
}
.register-prompt a{color:var(--accent);font-weight:700;text-decoration:none;margin-left:4px;}
.register-prompt a:hover{color:var(--accent-hi);text-decoration:underline;}

@media(max-width:960px){
  .panel-left{display:none;}
  .panel-right{width:100%;padding:32px 24px;}
  .mobile-brand{display:flex;}
}
</style>
</head>
<body>
<div class="login-wrapper">
  <div class="panel-left">
    <div class="brand-top">
      <div class="brand-top-logo"><img src="/TalentTrack/logo.png" alt="TECNO SUR"></div>
      <div class="brand-top-name">
        <strong>TECNO SUR S.A.</strong>
        <span>TalentTrack · Suite de Empleabilidad</span>
      </div>
    </div>

    <div class="hero-copy">
      <div class="hero-kicker"><i class="fas fa-award"></i> Programa de Desarrollo Profesional</div>
      <h1>Impulsa tu carrera técnica con <span>precisión estratégica</span></h1>
      <p>Una plataforma integral diseñada para evaluar tus competencias, consolidar tu marca personal y proyectar tu crecimiento profesional a 3 y 5 años.</p>
      <div class="feature-grid">
        <div class="feature-card">
          <div class="fc-icon"><i class="fas fa-clipboard-check"></i></div>
          <div class="fc-text"><strong>Autodiagnóstico</strong><span>Evaluación especializada por carrera técnica</span></div>
        </div>
        <div class="feature-card">
          <div class="fc-icon"><i class="fas fa-file-alt"></i></div>
          <div class="fc-text"><strong>CV ATS & LinkedIn</strong><span>Currículum exportable en PDF profesional</span></div>
        </div>
        <div class="feature-card">
          <div class="fc-icon"><i class="fas fa-microphone"></i></div>
          <div class="fc-text"><strong>Elevator Pitch</strong><span>Estructura tu presentación de alto impacto</span></div>
        </div>
        <div class="feature-card">
          <div class="fc-icon"><i class="fas fa-road"></i></div>
          <div class="fc-text"><strong>Plan de Carrera</strong><span>Metas SMART y hoja de ruta a mediano plazo</span></div>
        </div>
      </div>
    </div>

    <div class="panel-left-footer">
      <span><i class="fas fa-map-marker-alt" style="margin-right:6px;color:var(--accent);"></i>Lima, Perú</span>
      <span>&copy; <?php echo date('Y'); ?> TECNO SUR S.A.</span>
    </div>
  </div>

  <div class="panel-right">
    <div class="auth-box">
      <div class="mobile-brand">
        <img src="/TalentTrack/logo.png" alt="TECNO SUR">
        <strong>TECNO SUR · TalentTrack</strong>
      </div>

      <div class="form-header">
        <h2>Iniciar sesión</h2>
        <p>Accede a tu cuenta para continuar con tu ruta de empleabilidad.</p>
      </div>

      <?php if (!empty($error_message)): ?>
      <div class="alert-error" id="alertError">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo htmlspecialchars($error_message); ?></span>
      </div>
      <?php endif; ?>

      <form action="login.php" method="POST" id="loginForm" autocomplete="off">
        <div class="field-group">
          <div class="field-top">
            <label for="email">Correo electrónico</label>
          </div>
          <div class="field-wrap">
            <i class="fas fa-envelope field-icon"></i>
            <input type="email" id="email" name="email" placeholder="nombre@correo.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required autofocus autocomplete="email">
          </div>
        </div>

        <div class="field-group">
          <div class="field-top">
            <label for="password">Contraseña</label>
            <a href="forgot_password.php" class="forgot-link">¿Olvidaste tu contraseña?</a>
          </div>
          <div class="field-wrap">
            <i class="fas fa-lock field-icon"></i>
            <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" required autocomplete="current-password">
            <button type="button" class="btn-toggle-pass" id="togglePass" title="Mostrar/ocultar"><i class="fas fa-eye" id="eyeIcon"></i></button>
          </div>
        </div>

        <button type="submit" class="btn-login" id="btnLogin">
          <div class="spinner" id="loginSpinner"></div>
          <i class="fas fa-sign-in-alt" id="loginIcon"></i>
          <span id="loginText">Ingresar al Sistema</span>
        </button>
      </form>

      <div class="divider">o continúa con</div>

      <?php if (GOOGLE_CLIENT_ID !== ''): ?>
      <a href="https://accounts.google.com/o/oauth2/v2/auth?client_id=<?= GOOGLE_CLIENT_ID ?>&redirect_uri=<?= urlencode(GOOGLE_REDIRECT_URI) ?>&response_type=code&scope=email%20profile" class="btn-google">
        <i class="fab fa-google" style="color:#ea4335;"></i> Continuar con Google
      </a>
      <?php else: ?>
      <a href="#" onclick="event.preventDefault(); Swal.fire({icon:'info',title:'Google OAuth no configurado',text:'Agrega tus credenciales en conf/google_config.php o inicia sesión con correo y contraseña.',background:'#0d171c',color:'#f0f9fa',confirmButtonColor:'#0d9488'});" class="btn-google disabled-google">
        <i class="fab fa-google" style="color:#ea4335;"></i> Continuar con Google
      </a>
      <?php endif; ?>

      <div class="register-prompt">
        ¿Aún no tienes una cuenta?<a href="register.php">Crear cuenta</a>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('togglePass').addEventListener('click', function(){
  var inp = document.getElementById('password');
  var icon = document.getElementById('eyeIcon');
  if(inp.type==='password'){ inp.type='text'; icon.classList.replace('fa-eye','fa-eye-slash'); }
  else { inp.type='password'; icon.classList.replace('fa-eye-slash','fa-eye'); }
});
document.getElementById('loginForm').addEventListener('submit', function(){
  var btn = document.getElementById('btnLogin');
  var spinner = document.getElementById('loginSpinner');
  var icon = document.getElementById('loginIcon');
  var text = document.getElementById('loginText');
  btn.classList.add('loading');
  spinner.style.display = 'block';
  icon.style.display = 'none';
  text.textContent = 'Verificando...';
});
var alertEl = document.getElementById('alertError');
if(alertEl){
  setTimeout(function(){
    alertEl.style.transition = 'opacity .4s, transform .4s';
    alertEl.style.opacity = '0';
    alertEl.style.transform = 'translateY(-6px)';
    setTimeout(function(){ alertEl.remove(); }, 400);
  }, 5500);
}
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
<?php if ($swal_logout): ?>
  Swal.fire({
    icon: 'success',
    title: 'Sesión finalizada',
    html: '<span style="color:#94a3b8;font-size:.86rem;">Hasta pronto, <strong style="color:#f1f5f9;"><?= addslashes(htmlspecialchars($swal_logout['nombre'] ?? '')) ?></strong>. Tu sesión se cerró de forma segura.</span>',
    confirmButtonText: 'Entendido',
    confirmButtonColor: '#0d9488',
    background: '#0d171c',
    color: '#f0f9fa'
  });
<?php endif; ?>
});
</script>
</body>
</html>
