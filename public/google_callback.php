<?php
session_start();
if (isset($_SESSION['id_usuario'])) { header("Location: dashboard.php"); exit; }
require_once '../conf/database.php';
require_once '../conf/google_config.php';

$error_msg = '';

if (GOOGLE_CLIENT_ID === '') {
    $error_msg = 'El inicio de sesión con Google no está configurado. Contacta al administrador.';
} elseif (!isset($_GET['code'])) {
    $error_msg = 'No se recibió el código de autorización.';
} else {
    $token_url = 'https://oauth2.googleapis.com/token';
    $post_data = [
        'code'          => $_GET['code'],
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'grant_type'    => 'authorization_code',
    ];
    $ch = curl_init($token_url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($post_data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($http_code !== 200) {
        $error_msg = 'Error al obtener el token de Google.';
    } else {
        $token_data = json_decode($response, true);
        $access_token = $token_data['access_token'] ?? '';
        if ($access_token === '') {
            $error_msg = 'No se pudo obtener el token de acceso.';
        } else {
            $ch2 = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
            curl_setopt_array($ch2, [
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $access_token],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT => 15,
            ]);
            $user_info = curl_exec($ch2);
            curl_close($ch2);
            $google_user = json_decode($user_info, true);
            $email = $google_user['email'] ?? '';
            $nombre = $google_user['name'] ?? $google_user['given_name'] ?? '';
            if ($email === '') {
                $error_msg = 'No se pudo obtener la información del usuario.';
            } else {
                $st = $pdo->prepare("SELECT id_usuario, nombre_completo, email, especialidad, estado FROM usuarios WHERE email = :e LIMIT 1");
                $st->execute([':e' => $email]);
                $user = $st->fetch();
                if ($user) {
                    if (!$user['estado']) {
                        $error_msg = 'Tu cuenta está desactivada. Contacta al administrador.';
                    } else {
                        session_regenerate_id(false);
                        $_SESSION['id_usuario'] = $user['id_usuario'];
                        $_SESSION['nombre_completo'] = $user['nombre_completo'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['especialidad'] = $user['especialidad'] ?? '';
                        $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = ?")->execute([$user['id_usuario']]);
                        session_write_close();
                        $dest = empty($user['especialidad']) ? 'register.php?complete=1' : 'dashboard.php';
                        header("Location: $dest"); exit;
                    }
                } else {
                    $_SESSION['google_temp_name'] = $nombre;
                    $_SESSION['google_temp_email'] = $email;
                    session_write_close();
                    header("Location: register.php?google=1"); exit;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Google Login | TECNO SUR S.A.</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;background:radial-gradient(ellipse 75% 50% at 50% 0%, rgba(20,184,166,.14), transparent 60%), #070f12;color:#f0f9fa;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;}
.card{background:#0d171c;border:1px solid rgba(45,212,191,.24);border-radius:18px;padding:36px 32px;max-width:410px;width:100%;text-align:center;box-shadow:0 24px 70px rgba(2,10,14,.68);}
.card .icon{width:54px;height:54px;border-radius:14px;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.28);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;}
.card .icon i{color:#f87171;font-size:1.4rem;}
.card h2{font-family:'Plus Jakarta Sans',sans-serif;font-size:1.2rem;font-weight:800;color:#f0f9fa;margin-bottom:8px;}
.card p{color:#94b2b8;font-size:.84rem;margin-bottom:22px;line-height:1.5;}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 28px;border-radius:10px;background:linear-gradient(135deg,#0f766e,#0d9488,#0891b2);border:1px solid rgba(94,234,212,.38);color:#ffffff;font-weight:700;font-size:.86rem;text-decoration:none;}
.btn:hover{filter:brightness(1.09);}
</style>
</head>
<body>
<div class="card">
<div class="icon"><i class="fas fa-exclamation-circle"></i></div>
<h2>Error de autenticación</h2>
<p><?= htmlspecialchars($error_msg ?: 'Error desconocido.') ?></p>
<a href="login.php" class="btn"><i class="fas fa-arrow-left"></i> Volver al login</a>
</div>
</body>
</html>
