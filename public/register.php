<?php
session_start();
require_once '../conf/database.php';
$conexion = $pdo;
$error_message = '';
$success_message = '';

$es_google = isset($_GET['google']) && $_GET['google'] === '1';
$es_complete = isset($_GET['complete']) && $_GET['complete'] === '1';

if ($es_google) {
    $nombre_google = $_SESSION['google_temp_name'] ?? '';
    $email_google = $_SESSION['google_temp_email'] ?? '';
    if (empty($nombre_google) || empty($email_google)) {
        header("Location: login.php"); exit;
    }
}

if ($es_complete) {
    $id_complete = $_SESSION['id_usuario'] ?? 0;
    if (!$id_complete) { header("Location: login.php"); exit; }
    $st = $pdo->prepare("SELECT nombre_completo, email, especialidad, telefono, institucion FROM usuarios WHERE id_usuario = ?");
    $st->execute([$id_complete]);
    $user_complete = $st->fetch();
    if (!$user_complete) { header("Location: login.php"); exit; }
}

if (!$es_google && !$es_complete) {
    if (isset($_SESSION['id_usuario'])) { header("Location: dashboard.php"); exit; }
}

$carreras = [
    'Electricidad Industrial',
    'Automatización Industrial',
    'Electrónica',
    'Mecánica de Mantenimiento',
    'Electromecánica',
    'Instrumentación Industrial',
    'Energías Renovables',
    'Soldadura Industrial',
    'Refrigeración y Climatización',
    'Redes y Telecomunicaciones',
    'Ingeniería de Software',
];

$carreras_data = [
    'Electricidad Industrial'     => ['icon' => 'fa-bolt', 'desc' => 'Instalaciones, mantenimiento y proyectos eléctricos industriales'],
    'Automatización Industrial'   => ['icon' => 'fa-robot', 'desc' => 'PLC, SCADA, robótica y control de procesos'],
    'Electrónica'                 => ['icon' => 'fa-microchip', 'desc' => 'Circuitos, microcontroladores y equipos electrónicos'],
    'Mecánica de Mantenimiento'   => ['icon' => 'fa-cogs', 'desc' => 'Mantenimiento predictivo, preventivo y correctivo'],
    'Electromecánica'             => ['icon' => 'fa-industry', 'desc' => 'Sistemas eléctricos y mecánicos integrados'],
    'Instrumentación Industrial'  => ['icon' => 'fa-sliders-h', 'desc' => 'Medición, control y calibración de instrumentos'],
    'Energías Renovables'         => ['icon' => 'fa-solar-panel', 'desc' => 'Energía solar, eólica y eficiencia energética'],
    'Soldadura Industrial'        => ['icon' => 'fa-fire', 'desc' => 'Procesos de soldadura y certificación AWS'],
    'Refrigeración y Climatización' => ['icon' => 'fa-snowflake', 'desc' => 'Sistemas HVAC, refrigeración comercial e industrial'],
    'Redes y Telecomunicaciones'  => ['icon' => 'fa-network-wired', 'desc' => 'Redes, fibra óptica y comunicaciones'],
    'Ingeniería de Software'      => ['icon' => 'fa-code', 'desc' => 'Desarrollo, cloud, bases de datos y metodologías ágiles'],
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($es_google) {
        $nombre   = $_SESSION['google_temp_name'] ?? '';
        $email    = $_SESSION['google_temp_email'] ?? '';
        $telefono = trim($_POST['telefono'] ?? '');
        $especialidad = trim($_POST['especialidad'] ?? '');
        $institucion = trim($_POST['institucion'] ?? '');
        $password   = $_POST['password'] ?? '';
        $confirmar  = $_POST['confirmar_password'] ?? '';

        if ($especialidad === '') {
            $error_message = "Selecciona tu especialidad.";
        } elseif (!in_array($especialidad, $carreras)) {
            $error_message = "Seleccione una especialidad válida.";
        } elseif ($password !== '' && strlen($password) < 6) {
            $error_message = "La contraseña debe tener al menos 6 caracteres.";
        } elseif ($password !== '' && $password !== $confirmar) {
            $error_message = "Las contraseñas no coinciden.";
        } else {
            try {
                $hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : '';
                $check = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE email = :e LIMIT 1");
                $check->execute([':e' => $email]);
                $existing = $check->fetch();
                if ($existing) {
                    $sql = "UPDATE usuarios SET especialidad = :es, telefono = :t, institucion = :ins" . ($hash !== '' ? ", clave = :c" : "") . " WHERE id_usuario = :id";
                    $params = [':es' => $especialidad, ':t' => $telefono ?: null, ':ins' => $institucion ?: null, ':id' => $existing['id_usuario']];
                    if ($hash !== '') $params[':c'] = $hash;
                    $upd = $conexion->prepare($sql);
                    $upd->execute($params);
                    session_regenerate_id(false);
                    $_SESSION['id_usuario'] = (int)$existing['id_usuario'];
                    $_SESSION['nombre_completo'] = $nombre;
                    $_SESSION['email'] = $email;
                    $_SESSION['especialidad'] = $especialidad;
                    unset($_SESSION['google_temp_name'], $_SESSION['google_temp_email']);
                    $_SESSION['swal_login'] = ['nombre' => $nombre];
                    session_write_close();
                    header("Location: dashboard.php"); exit;
                } else {
                    $stmt = $conexion->prepare("INSERT INTO usuarios (nombre_completo, email, clave, telefono, especialidad, institucion, estado, fecha_registro) VALUES (:n, :e, :c, :t, :es, :ins, 1, NOW())");
                    $stmt->execute([':n' => $nombre, ':e' => $email, ':c' => $hash, ':t' => $telefono ?: null, ':es' => $especialidad, ':ins' => $institucion ?: null]);
                    $id = $pdo->lastInsertId();
                    session_regenerate_id(false);
                    $_SESSION['id_usuario'] = (int)$id;
                    $_SESSION['nombre_completo'] = $nombre;
                    $_SESSION['email'] = $email;
                    $_SESSION['especialidad'] = $especialidad;
                    unset($_SESSION['google_temp_name'], $_SESSION['google_temp_email']);
                    $_SESSION['swal_login'] = ['nombre' => $nombre];
                    session_write_close();
                    header("Location: dashboard.php"); exit;
                }
            } catch (PDOException $e) {
                error_log("Error BD registro: " . $e->getMessage());
                $error_message = "Error interno del servidor. Intente más tarde.";
            }
        }
    } elseif ($es_complete) {
        $telefono = trim($_POST['telefono'] ?? '');
        $especialidad = trim($_POST['especialidad'] ?? '');
        $institucion = trim($_POST['institucion'] ?? '');
        $password   = $_POST['password'] ?? '';
        $confirmar  = $_POST['confirmar_password'] ?? '';

        if (!in_array($especialidad, $carreras)) {
            $error_message = "Seleccione una especialidad válida.";
        } elseif ($password !== '' && strlen($password) < 6) {
            $error_message = "La contraseña debe tener al menos 6 caracteres.";
        } elseif ($password !== '' && $password !== $confirmar) {
            $error_message = "Las contraseñas no coinciden.";
        } else {
            $hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : '';
            $sql = "UPDATE usuarios SET especialidad = :es, telefono = :t, institucion = :ins" . ($hash !== '' ? ", clave = :c" : "") . " WHERE id_usuario = :id";
            $params = [':es' => $especialidad, ':t' => $telefono ?: null, ':ins' => $institucion ?: null, ':id' => $id_complete];
            if ($hash !== '') $params[':c'] = $hash;
            $upd = $pdo->prepare($sql);
            $upd->execute($params);
            $_SESSION['especialidad'] = $especialidad;
            $_SESSION['swal_login'] = ['nombre' => $_SESSION['nombre_completo'] ?? 'Usuario'];
            header("Location: dashboard.php"); exit;
        }
    } else {
        $nombre     = trim($_POST['nombre_completo'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $password   = $_POST['password'] ?? '';
        $confirmar  = $_POST['confirmar_password'] ?? '';
        $telefono   = trim($_POST['telefono'] ?? '');
        $especialidad = trim($_POST['especialidad'] ?? '');
        $institucion = trim($_POST['institucion'] ?? '');

        if ($nombre === '' || $email === '' || $password === '' || $especialidad === '') {
            $error_message = "Todos los campos obligatorios deben estar llenos.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Ingrese un correo electrónico válido.";
        } elseif (strlen($password) < 6) {
            $error_message = "La contraseña debe tener al menos 6 caracteres.";
        } elseif ($password !== $confirmar) {
            $error_message = "Las contraseñas no coinciden.";
        } elseif (!in_array($especialidad, $carreras)) {
            $error_message = "Seleccione una especialidad válida.";
        } else {
            try {
                $check = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE email = :e LIMIT 1");
                $check->execute([':e' => $email]);
                if ($check->fetch()) {
                    $error_message = "El correo electrónico ya está registrado.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conexion->prepare("INSERT INTO usuarios (nombre_completo, email, clave, telefono, especialidad, institucion, estado, fecha_registro) VALUES (:n, :e, :c, :t, :es, :ins, 1, NOW())");
                    $stmt->execute([
                        ':n'   => $nombre,
                        ':e'   => $email,
                        ':c'   => $hash,
                        ':t'   => $telefono ?: null,
                        ':es'  => $especialidad,
                        ':ins' => $institucion ?: null,
                    ]);
                    $success_message = "Registro exitoso. Ahora puedes iniciar sesión.";
                    $_POST = [];
                }
            } catch (PDOException $e) {
                error_log("Error BD registro: " . $e->getMessage());
                $error_message = "Error interno del servidor. Intente más tarde.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registro | TalentTrack — TECNO SUR S.A.</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --bg:#070f12;
  --surface:#0d171c;
  --surface2:#132229;
  --border:rgba(148,210,215,.12);
  --border2:rgba(148,210,215,.22);
  --text1:#f0f9fa;
  --text2:#94b2b8;
  --text3:#648288;
  --accent:#2dd4bf;
  --accent-hi:#5eead4;
}
html,body{
  min-height:100%;
  font-family:'Inter',-apple-system,sans-serif;
  background:radial-gradient(ellipse 75% 50% at 50% 0%, rgba(20,184,166,.14), transparent 60%), #070f12;
  color:var(--text1);
  -webkit-font-smoothing:antialiased;
}
.register-wrapper{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:28px 16px;}
.register-card{
  width:620px;max-width:100%;
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:18px;
  overflow:hidden;
  box-shadow:0 24px 70px rgba(2,10,14,.68), inset 0 1px 0 rgba(255,255,255,.04);
  position:relative;
}
.register-card::before{
  content:'';position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,transparent,rgba(45,212,191,.85),rgba(6,182,212,.6),transparent);
}
.register-header{padding:28px 34px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:14px;}
.register-header .brand-icon{
  width:46px;height:46px;border-radius:12px;
  background:rgba(45,212,191,.11);border:1px solid rgba(45,212,191,.28);
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
  color:var(--accent);font-size:1.15rem;
}
.register-header h2{font-family:'Plus Jakarta Sans',sans-serif;font-size:1.3rem;font-weight:800;color:#f0f9fa;margin:0 0 3px;}
.register-header p{color:var(--text2);font-size:.82rem;margin:0;}
.register-body{padding:24px 34px 28px;}

.form-row-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
@media(max-width:600px){
  .form-row-grid{grid-template-columns:1fr;}
  .register-header,.register-body{padding-left:20px;padding-right:20px;}
}

.field-group{margin-bottom:14px;}
.field-group label{display:block;font-size:.73rem;font-weight:600;color:#cfe6e8;margin-bottom:6px;letter-spacing:.01em;}
.field-wrap{position:relative;}
.field-wrap input{
  width:100%;padding:10.5px 14px 10.5px 38px;
  border:1px solid var(--border);border-radius:10px;
  font-size:.86rem;font-family:'Inter',sans-serif;
  color:var(--text1);background:var(--surface2);
  outline:none;transition:border-color .2s, box-shadow .2s, background .2s;
}
.field-wrap input::placeholder{color:var(--text3);}
.field-wrap input:focus{border-color:var(--accent);background:#0f1d23;box-shadow:0 0 0 3px rgba(45,212,191,.15);}
.field-wrap input:disabled{opacity:.6;cursor:not-allowed;}
.field-icon{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--text3);font-size:.8rem;pointer-events:none;transition:color .2s;}
.field-wrap:focus-within .field-icon{color:var(--accent);}

.info-badge{
  background:rgba(45,212,191,.08);border:1px solid rgba(45,212,191,.22);
  border-radius:10px;padding:11px 14px;margin-bottom:18px;
  display:flex;align-items:flex-start;gap:10px;font-size:.79rem;color:#cfe6e8;line-height:1.45;
}
.info-badge i{color:var(--accent);font-size:.9rem;margin-top:2px;}

.alert-box{margin-bottom:16px;padding:11px 14px;border-radius:10px;display:flex;align-items:flex-start;gap:10px;font-size:.82rem;}
.alert-error{background:rgba(239,68,68,.09);border:1px solid rgba(239,68,68,.26);border-left:3px solid #ef4444;color:#fca5a5;}
.alert-success{background:rgba(16,185,129,.10);border:1px solid rgba(16,185,129,.28);border-left:3px solid #10b981;color:#6ee7b7;}

.btn-carrera-select{
  width:100%;padding:10.5px 14px;border:1px solid var(--border);border-radius:10px;
  font-size:.86rem;font-family:'Inter',sans-serif;color:var(--text3);background:var(--surface2);
  cursor:pointer;display:flex;align-items:center;gap:10px;text-align:left;
  transition:border-color .2s, background .2s, box-shadow .2s;outline:none;
}
.btn-carrera-select:hover{border-color:rgba(45,212,191,.36);background:#182c35;}
.btn-carrera-select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(45,212,191,.15);}
#carreraSelectedText{flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}

.btn-register{
  width:100%;padding:12.5px 18px;margin-top:6px;
  background:linear-gradient(135deg,#0f766e 0%,#0d9488 55%,#0891b2 100%);
  color:#ffffff;border:1px solid rgba(94,234,212,.38);border-radius:10px;
  font-size:.9rem;font-weight:700;font-family:'Inter',sans-serif;
  cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;
  box-shadow:0 4px 18px rgba(13,148,136,.30);transition:filter .2s, transform .15s;
}
.btn-register:hover{filter:brightness(1.09);transform:translateY(-1px);}

.divider{display:flex;align-items:center;gap:12px;margin:20px 0 14px;color:var(--text3);font-size:.73rem;}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border);}
.form-footer{text-align:center;font-size:.82rem;}
.form-footer a{color:var(--accent);font-weight:600;text-decoration:none;}
.form-footer a:hover{text-decoration:underline;color:var(--accent-hi);}

/* Professional Turquoise Dark Modal Carreras */
.modal-backdrop.show{opacity:.80!important;background:#040c0f!important;}
.modal-carreras-content{border:1px solid rgba(45,212,191,.24);border-radius:16px;overflow:hidden;background:var(--surface);box-shadow:0 24px 64px rgba(2,10,14,.72);}
.modal-carreras-header{border-bottom:1px solid var(--border);padding:18px 22px 14px;background:var(--surface);}
.modal-carreras-body{padding:14px 18px;max-height:58vh;overflow-y:auto;background:var(--surface);}
.modal-carreras-footer{border-top:1px solid var(--border);padding:12px 18px;background:var(--surface);display:flex;gap:8px;justify-content:flex-end;}
.carreras-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;}
@media(max-width:576px){.carreras-grid{grid-template-columns:1fr;}}
.carrera-option{
  display:flex;align-items:center;gap:10px;padding:10px 12px;
  border:1px solid var(--border);border-radius:10px;background:var(--surface2);
  cursor:pointer;text-align:left;transition:all .18s;font-family:'Inter',sans-serif;width:100%;
}
.carrera-option:hover{border-color:rgba(45,212,191,.42);background:#182c35;}
.carrera-option.selected{border-color:var(--accent);background:rgba(45,212,191,.13);}
.carrera-option.selected .co-check{opacity:1;}
.carrera-option .co-icon{width:34px;height:34px;border-radius:8px;background:rgba(45,212,191,.12);border:1px solid rgba(45,212,191,.24);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.carrera-option .co-icon i{color:var(--accent);font-size:.78rem;}
.carrera-option .co-text{flex:1;min-width:0;}
.carrera-option .co-title{font-size:.78rem;font-weight:700;color:var(--text1);margin-bottom:1px;}
.carrera-option .co-desc{font-size:.66rem;color:var(--text3);line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.carrera-option .co-check{color:var(--accent);font-size:.9rem;opacity:0;transition:opacity .2s;flex-shrink:0;}
.btn-cancelar{background:transparent;border:1px solid var(--border);color:var(--text2);font-size:.8rem;font-weight:600;cursor:pointer;padding:8px 16px;border-radius:8px;}
.btn-cancelar:hover{background:var(--surface2);color:var(--text1);}
.btn-confirmar{background:linear-gradient(135deg,#0f766e,#0d9488,#0891b2);color:#ffffff;border:1px solid rgba(94,234,212,.38);font-weight:700;font-size:.8rem;border-radius:8px;padding:8px 20px;cursor:pointer;}
.btn-confirmar:hover{filter:brightness(1.09);}
</style>
</head>
<body>
<div class="register-wrapper">
  <div class="register-card">
    <div class="register-header">
      <div class="brand-icon"><i class="fas fa-user-plus"></i></div>
      <div>
        <h2><?= $es_google || $es_complete ? 'Completar perfil profesional' : 'Crear cuenta' ?></h2>
        <p>Programa de Empleabilidad y Desarrollo Profesional · TECNO SUR S.A.</p>
      </div>
    </div>

    <div class="register-body">
      <?php if (!empty($error_message)): ?>
      <div class="alert-box alert-error"><i class="fas fa-exclamation-circle" style="margin-top:2px;"></i><span><?= htmlspecialchars($error_message) ?></span></div>
      <?php endif; ?>
      <?php if (!empty($success_message)): ?>
      <div class="alert-box alert-success"><i class="fas fa-check-circle" style="margin-top:2px;"></i><span><?= htmlspecialchars($success_message) ?></span></div>
      <?php endif; ?>

      <?php if ($es_google || $es_complete): ?>
      <div class="info-badge"><i class="fab fa-google" style="color:#ea4335;"></i><span>Autenticado con Google. Selecciona tu especialidad para habilitar el programa personalizado.</span></div>
      <form action="register.php<?= $es_google ? '?google=1' : '?complete=1' ?>" method="POST" autocomplete="off">
        <div class="form-row-grid">
          <div class="field-group">
            <label>Nombre completo</label>
            <div class="field-wrap">
              <i class="fas fa-user field-icon"></i>
              <input type="text" value="<?= htmlspecialchars($es_google ? $nombre_google : $user_complete['nombre_completo']) ?>" disabled>
            </div>
          </div>
          <div class="field-group">
            <label>Correo electrónico</label>
            <div class="field-wrap">
              <i class="fas fa-envelope field-icon"></i>
              <input type="email" value="<?= htmlspecialchars($es_google ? $email_google : $user_complete['email']) ?>" disabled>
            </div>
          </div>
        </div>
      <?php else: ?>
      <div class="info-badge"><i class="fas fa-briefcase"></i><span>Completa tus datos y elige tu <strong style="color:#f1f5f9;">especialidad técnica</strong> para personalizar el autodiagnóstico y los recursos.</span></div>
      <form action="register.php" method="POST" autocomplete="off">
        <div class="form-row-grid">
          <div class="field-group">
            <label>Nombre completo *</label>
            <div class="field-wrap">
              <i class="fas fa-user field-icon"></i>
              <input type="text" name="nombre_completo" placeholder="Ej: Juan Pérez López" value="<?= htmlspecialchars($_POST['nombre_completo'] ?? '') ?>" required>
            </div>
          </div>
          <div class="field-group">
            <label>Correo electrónico *</label>
            <div class="field-wrap">
              <i class="fas fa-envelope field-icon"></i>
              <input type="email" name="email" placeholder="correo@ejemplo.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
          </div>
        </div>
      <?php endif; ?>

        <div class="field-group">
          <label>Teléfono</label>
          <div class="field-wrap">
            <i class="fas fa-phone field-icon"></i>
            <input type="text" name="telefono" placeholder="Ej: 987654321" value="<?= htmlspecialchars($_POST['telefono'] ?? ($es_complete ? ($user_complete['telefono'] ?? '') : '')) ?>">
          </div>
        </div>

        <div class="form-row-grid">
          <div class="field-group">
            <label>Carrera / Especialidad *</label>
            <input type="hidden" name="especialidad" id="especialidad_input" value="<?= htmlspecialchars($_POST['especialidad'] ?? ($es_complete ? ($user_complete['especialidad'] ?? '') : '')) ?>" required>
            <button type="button" id="btnSeleccionarCarrera" class="btn-carrera-select" onclick="$('#modalCarreras').modal('show');">
              <i class="fas fa-microchip" style="color:var(--text3);font-size:.84rem;"></i>
              <span id="carreraSelectedText">Selecciona tu especialidad...</span>
              <i class="fas fa-chevron-down" style="color:var(--text3);font-size:.68rem;"></i>
            </button>
            <div id="carreraError" style="display:none;color:#f87171;font-size:.72rem;margin-top:5px;">Debes seleccionar una especialidad.</div>
          </div>

          <div class="field-group">
            <label>Institución</label>
            <div class="field-wrap">
              <i class="fas fa-graduation-cap field-icon"></i>
              <input type="text" name="institucion" placeholder="Ej: SENATI, TECSUP, SENCICO" value="<?= htmlspecialchars($_POST['institucion'] ?? ($es_complete ? ($user_complete['institucion'] ?? '') : '')) ?>">
            </div>
          </div>
        </div>

        <div class="form-row-grid">
          <div class="field-group">
            <label>Contraseña<?= !$es_google && !$es_complete ? ' *' : '' ?></label>
            <div class="field-wrap">
              <i class="fas fa-lock field-icon"></i>
              <input type="password" name="password" placeholder="Mínimo 6 caracteres" <?= !$es_google && !$es_complete ? 'required' : '' ?>>
            </div>
          </div>
          <div class="field-group">
            <label>Confirmar contraseña<?= !$es_google && !$es_complete ? ' *' : '' ?></label>
            <div class="field-wrap">
              <i class="fas fa-check-circle field-icon"></i>
              <input type="password" name="confirmar_password" placeholder="Repite la contraseña" <?= !$es_google && !$es_complete ? 'required' : '' ?>>
            </div>
          </div>
        </div>

        <button type="submit" class="btn-register">
          <i class="fas <?= $es_google || $es_complete ? 'fa-check' : 'fa-user-plus' ?>"></i>
          <?= $es_google || $es_complete ? 'Guardar y Acceder' : 'Crear Cuenta' ?>
        </button>
      </form>

      <div class="divider"><?= $es_google || $es_complete ? '¿No eres tú?' : '¿Ya tienes cuenta?' ?></div>
      <div class="form-footer">
        <?php if ($es_google || $es_complete): ?>
        <a href="logout.php"><i class="fas fa-sign-out-alt mr-1"></i>Cerrar sesión y usar otra cuenta</a>
        <?php else: ?>
        <a href="login.php"><i class="fas fa-arrow-left mr-1"></i>Volver al inicio de sesión</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modal Carreras -->
<div class="modal fade" id="modalCarreras" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content modal-carreras-content">
      <div class="modal-header modal-carreras-header">
        <div>
          <h5 class="font-weight-bold mb-0" style="font-size:1rem;color:#f8fafc;font-family:'Plus Jakarta Sans',sans-serif;">
            <i class="fas fa-th-large mr-2" style="color:var(--accent);"></i>Selecciona tu Especialidad
          </h5>
          <p style="font-size:.75rem;color:var(--text3);margin:3px 0 0;">Elige la carrera técnica que estudiaste o ejerces</p>
        </div>
        <button type="button" class="close" data-dismiss="modal" style="font-size:1.35rem;color:var(--text2);opacity:1;text-shadow:none;">&times;</button>
      </div>
      <div class="modal-body modal-carreras-body">
        <div class="carreras-grid">
          <?php foreach ($carreras_data as $carrera => $data): ?>
          <button type="button" class="carrera-option" data-value="<?= htmlspecialchars($carrera) ?>" onclick="seleccionarCarrera('<?= htmlspecialchars($carrera, ENT_QUOTES) ?>', this)">
            <div class="co-icon"><i class="fas <?= $data['icon'] ?>"></i></div>
            <div class="co-text">
              <div class="co-title"><?= htmlspecialchars($carrera) ?></div>
              <div class="co-desc"><?= htmlspecialchars($data['desc']) ?></div>
            </div>
            <i class="fas fa-check-circle co-check"></i>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="modal-footer modal-carreras-footer">
        <button type="button" class="btn-cancelar" data-dismiss="modal">Cancelar</button>
        <button type="button" class="btn-confirmar" id="btnConfirmarCarrera"><i class="fas fa-check mr-1"></i>Confirmar</button>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
var carreraSeleccionada = '<?= htmlspecialchars(addslashes($_POST['especialidad'] ?? ($es_complete ? ($user_complete['especialidad'] ?? '') : '')), ENT_QUOTES) ?>';

function seleccionarCarrera(valor, btn) {
    document.querySelectorAll('.carrera-option').forEach(function(el) { el.classList.remove('selected'); });
    btn.classList.add('selected');
    carreraSeleccionada = valor;
}

function actualizarInputCarrera() {
    var input = document.getElementById('especialidad_input');
    var text  = document.getElementById('carreraSelectedText');
    var err   = document.getElementById('carreraError');
    if (carreraSeleccionada) {
        input.value = carreraSeleccionada;
        text.textContent = carreraSeleccionada;
        text.style.color = '#f1f5f9';
        err.style.display = 'none';
    } else {
        input.value = '';
        text.textContent = 'Selecciona tu especialidad...';
        text.style.color = '#64748b';
    }
}

document.getElementById('btnConfirmarCarrera').addEventListener('click', function() {
    actualizarInputCarrera();
    $('#modalCarreras').modal('hide');
});

document.querySelector('form').addEventListener('submit', function(e) {
    if (!carreraSeleccionada) {
        e.preventDefault();
        document.getElementById('carreraError').style.display = 'block';
        document.getElementById('btnSeleccionarCarrera').style.borderColor = '#ef4444';
    }
});

window.addEventListener('DOMContentLoaded', function() {
    if (carreraSeleccionada) {
        actualizarInputCarrera();
        document.querySelectorAll('.carrera-option').forEach(function(el) {
            if (el.getAttribute('data-value') === carreraSeleccionada) el.classList.add('selected');
        });
    }
});
</script>
</body>
</html>
