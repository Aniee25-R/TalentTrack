<?php
if (!isset($ruta_base)) {
    $ruta_base = '../';
}
$hdr_nombre = $_SESSION['nombre_completo'] ?? 'Usuario';
$hdr_esp    = $_SESSION['especialidad'] ?? 'Participante';
$hdr_parts  = preg_split('/\s+/', trim($hdr_nombre));
$hdr_init   = strtoupper(mb_substr($hdr_parts[0] ?? 'U', 0, 1) . (isset($hdr_parts[1]) ? mb_substr($hdr_parts[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TalentTrack | TECNO SUR S.A.</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.25/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="/TalentTrack/public/css/theme.css">
    <?php if (!empty($extra_css)): ?>
    <?= $extra_css ?>
    <?php endif; ?>
    <style>
        .main-sidebar, .main-sidebar .sidebar { transition: width .28s cubic-bezier(.4,0,.2,1), margin-left .28s cubic-bezier(.4,0,.2,1) !important; }
        .content-wrapper, .main-footer, .main-header { transition: margin-left .28s cubic-bezier(.4,0,.2,1) !important; }
        .sidebar-collapse .main-sidebar { width: 4.6rem !important; }
        .sidebar-collapse .main-sidebar .brand-text,
        .sidebar-collapse .main-sidebar .nav-sidebar .nav-link p,
        .sidebar-collapse .main-sidebar .user-panel .info,
        .sidebar-collapse .main-sidebar .nav-sidebar .nav-link .right,
        .sidebar-collapse .main-sidebar .sidebar-section-label { display: none !important; opacity: 0 !important; width: 0 !important; overflow: hidden !important; }
        .sidebar-collapse .main-sidebar .nav-sidebar .nav-link { padding: 9px !important; display: flex !important; justify-content: center !important; }
        .sidebar-collapse .main-sidebar .nav-icon { margin-right: 0 !important; }
        .sidebar-collapse .main-sidebar .brand-link { justify-content: center !important; padding: 12px 10px !important; }
        .sidebar-collapse .main-sidebar .user-panel { justify-content: center !important; padding: 10px 6px !important; }
        .sidebar-collapse .content-wrapper, .sidebar-collapse .main-footer { margin-left: 4.6rem !important; }
        /* ── Modal fix: evitar stacking context de AdminLTE ── */
        .modal { overflow-y: auto !important; z-index: 2010 !important; }
        .modal-dialog { margin: 1.75rem auto !important; }
        .modal-backdrop { z-index: 2000 !important; background: #02040a !important; }
        .modal-backdrop.show { opacity: .78 !important; }
        html { overflow-y: scroll !important; }
        body.modal-open { overflow: hidden !important; padding-right: 0 !important; }
        .content-wrapper { overflow: visible !important; height: auto !important; min-height: 0 !important; transform: none !important; filter: none !important; flex: 1 0 auto; }
        .wrapper { overflow: visible !important; transform: none !important; filter: none !important; display: flex; flex-direction: column; min-height: 100vh; }
        .main-sidebar { z-index: 1038 !important; }
        .main-header { z-index: 1039 !important; }
        .main-footer { position: relative !important; bottom: auto !important; z-index: 100; }
    </style>
    <script>(function(){var t=localStorage.getItem('tec_sur_theme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <nav class="main-header navbar navbar-expand">
        <ul class="navbar-nav align-items-center" style="gap:12px;">
            <li class="nav-item">
                <a class="nav-link nav-hamburger" data-widget="pushmenu" href="#" role="button" title="Contraer menú">
                    <i class="fas fa-bars" style="font-size:.85rem;"></i>
                </a>
            </li>
            <li class="nav-item d-none d-md-flex align-items-center">
                <span class="nav-context-pill">
                    <span class="dot"></span>
                    <span>TECNO SUR S.A.</span>
                    <span style="opacity:.4;">/</span>
                    <span style="color:var(--sys-text1);">TalentTrack</span>
                </span>
            </li>
        </ul>
        <ul class="navbar-nav ml-auto align-items-center" style="gap:10px;">
            <li class="nav-item">
                <button type="button" class="theme-btn" id="themeToggle" title="Cambiar tema claro/oscuro">
                    <i class="fas fa-moon" id="themeIcon"></i>
                </button>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link nav-user-trigger" data-toggle="dropdown" href="#" role="button">
                    <span class="nav-user-avatar"><?= htmlspecialchars($hdr_init) ?></span>
                    <div class="d-none d-lg-block" style="line-height:1.2;text-align:left;max-width:170px;">
                        <div style="font-size:.77rem;font-weight:700;color:var(--sys-text1);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($hdr_nombre) ?></div>
                        <div style="font-size:.66rem;color:var(--sys-text3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($hdr_esp) ?></div>
                    </div>
                    <i class="fas fa-chevron-down d-none d-lg-inline" style="font-size:.62rem;color:var(--sys-text3);margin-left:2px;"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right" style="min-width:230px;">
                    <div style="padding:10px 12px;border-bottom:1px solid var(--sys-border);margin-bottom:6px;">
                        <div style="font-size:.82rem;font-weight:700;color:var(--sys-text1);"><?= htmlspecialchars($hdr_nombre) ?></div>
                        <div style="font-size:.7rem;color:var(--sys-text3);margin-top:2px;"><?= htmlspecialchars($hdr_esp) ?></div>
                    </div>
                    <a href="/TalentTrack/public/dashboard.php" class="dropdown-item">
                        <i class="fas fa-th-large mr-2" style="color:var(--sys-accent);width:16px;"></i>Panel Principal
                    </a>
                    <div style="height:1px;background:var(--sys-border);margin:6px 0;"></div>
                    <a href="/TalentTrack/public/logout.php" class="dropdown-item" style="color:#f87171 !important;">
                        <i class="fas fa-sign-out-alt mr-2" style="width:16px;"></i>Cerrar Sesión
                    </a>
                </div>
            </li>
        </ul>
    </nav>
    <?php include __DIR__ . '/sidebar.php'; ?>
