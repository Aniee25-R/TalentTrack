<?php
$id_usuario_actual = $_SESSION['id_usuario'] ?? 0;
$nombre_completo   = $_SESSION['nombre_completo'] ?? 'Usuario';
$especialidad_side = $_SESSION['especialidad'] ?? 'Participante';
$url_actual = $_SERVER['REQUEST_URI'] ?? '';

$side_parts = preg_split('/\s+/', trim($nombre_completo));
$side_init  = strtoupper(mb_substr($side_parts[0] ?? 'U', 0, 1) . (isset($side_parts[1]) ? mb_substr($side_parts[1], 0, 1) : ''));

if (!function_exists('esActivo')) {
    function esActivo(string $ruta, string $url): string {
        $url_limpia = strtok($url, '?');
        return (substr($url_limpia, -strlen($ruta)) === $ruta || strpos($url_limpia, $ruta) !== false) ? 'active' : '';
    }
}
if (!function_exists('menuAbierto')) {
    function menuAbierto(array $rutas, string $url): string {
        $url_limpia = strtok($url, '?');
        foreach ($rutas as $ruta) {
            if (strpos($url_limpia, $ruta) !== false) return 'menu-open';
        }
        return '';
    }
}
if (!function_exists('padreActivo')) {
    function padreActivo(array $rutas, string $url): string {
        $url_limpia = strtok($url, '?');
        foreach ($rutas as $ruta) {
            if (strpos($url_limpia, $ruta) !== false) return 'active';
        }
        return '';
    }
}
require_once __DIR__ . '/../conf/database.php';

$orden = ordenModulos();
$modos = modulosLista();
$prog_side = [];
try {
    $st = $pdo->prepare("SELECT modulo, completado FROM progreso_modulo WHERE id_usuario = ?");
    $st->execute([$id_usuario_actual]);
    while ($r = $st->fetch()) $prog_side[$r['modulo']] = $r['completado'];
} catch (PDOException $e) { $prog_side = []; }

$side_done = 0;
foreach ($orden as $k => $pos) {
    if (!empty($prog_side[$k])) $side_done++;
}
$side_total = count($orden);
$side_pct   = $side_total > 0 ? round(($side_done / $side_total) * 100) : 0;
?>
<aside class="main-sidebar tt-sidebar">
    <a href="/TalentTrack/public/dashboard.php" class="brand-link tt-brand-link">
        <div class="tt-brand-logo-wrap">
            <img src="/TalentTrack/logo.png" alt="TECNO SUR" class="tt-brand-logo">
        </div>
        <span class="brand-text tt-brand-text">
            <strong>TECNO SUR</strong>
            <small>TalentTrack Suite</small>
        </span>
    </a>

    <div class="sidebar tt-sidebar-body">
        <div class="user-panel tt-user-panel d-flex align-items-center">
            <div class="image" style="flex-shrink:0;">
                <div class="tt-side-avatar"><?= htmlspecialchars($side_init) ?></div>
            </div>
            <div class="info" style="min-width:0;overflow:hidden;padding-left:10px;">
                <a href="/TalentTrack/public/dashboard.php" class="d-block tt-side-name" title="<?= htmlspecialchars($nombre_completo) ?>">
                    <?= htmlspecialchars($nombre_completo) ?>
                </a>
                <small class="tt-side-role" title="<?= htmlspecialchars($especialidad_side) ?>"><?= htmlspecialchars($especialidad_side) ?></small>
            </div>
        </div>

        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <li class="sidebar-section-label">GENERAL</li>
                <li class="nav-item">
                    <a href="/TalentTrack/public/dashboard.php" class="nav-link <?= esActivo('dashboard.php', $url_actual) ?>">
                        <i class="nav-icon fas fa-th-large"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                <li class="sidebar-section-label" style="margin-top:14px;">RUTA DE EMPLEABILIDAD</li>
                <?php
                foreach ($orden as $key => $pos):
                    $m = $modos[$key];
                    $completado = !empty($prog_side[$key]);
                    $bloqueado = moduloBloqueado($pdo, $id_usuario_actual, $key);
                    $ant_key = $bloqueado ? moduloAnterior($key) : null;
                    $ant_label = $ant_key ? ($modos[$ant_key]['label'] ?? $ant_key) : '';
                ?>
                <li class="nav-item">
                    <a href="<?= $bloqueado ? 'javascript:void(0)' : moduloUrl($key) ?>"
                       class="nav-link <?= esActivo('/'.$key.'/', $url_actual) ?> <?= $bloqueado ? 'disabled-link' : '' ?>"
                       title="<?= $bloqueado ? 'Completa «'.htmlspecialchars($ant_label).'» primero' : $m['label'] ?>"
                       <?php if ($bloqueado): ?>onclick="showBlockedModal('<?= htmlspecialchars($ant_label, ENT_QUOTES) ?>','<?= htmlspecialchars($m['label'], ENT_QUOTES) ?>')"<?php endif; ?>>
                        <i class="nav-icon <?= $m['icon'] ?>"></i>
                        <p>
                            <span class="tt-nav-label"><?= $m['label'] ?></span>
                            <?php if ($completado): ?>
                                <i class="fas fa-check-circle tt-status-icon done"></i>
                            <?php elseif ($bloqueado): ?>
                                <i class="fas fa-lock tt-status-icon locked"></i>
                            <?php else: ?>
                                <span class="tt-status-dot"></span>
                            <?php endif; ?>
                        </p>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="tt-sidebar-progress sidebar-section-label">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                <span style="font-size:.68rem;font-weight:600;color:#94b2b8;text-transform:none;letter-spacing:0;">Progreso del programa</span>
                <span style="font-size:.7rem;font-weight:700;color:#2dd4bf;"><?= $side_pct ?>%</span>
            </div>
            <div class="tt-sp-track">
                <div class="tt-sp-fill" style="width:<?= $side_pct ?>%;"></div>
            </div>
            <div style="font-size:.64rem;color:#648288;margin-top:6px;text-transform:none;letter-spacing:0;"><?= $side_done ?> de <?= $side_total ?> módulos completados</div>
        </div>
    </div>
</aside>

<style>
    .main-sidebar.tt-sidebar,
    .main-sidebar.tt-sidebar .sidebar {
        background: #081115 !important;
    }
    .main-sidebar.tt-sidebar {
        position: fixed !important;
        top: 0;
        left: 0;
        bottom: 0;
        width: 256px !important;
        height: 100vh !important;
        overflow-y: auto;
        overflow-x: hidden;
        z-index: 1038;
        border-right: 1px solid rgba(148, 210, 215, 0.11) !important;
        box-shadow: 4px 0 28px rgba(2, 10, 14, 0.45) !important;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .main-sidebar.tt-sidebar::-webkit-scrollbar { display: none; }

    .tt-brand-link {
        display: flex !important;
        align-items: center;
        gap: 11px;
        padding: 12px 15px !important;
        min-height: 60px;
        background: rgba(45, 212, 191, 0.03) !important;
        border-bottom: 1px solid rgba(148, 210, 215, 0.11) !important;
        text-decoration: none !important;
    }
    .tt-brand-logo-wrap {
        width: 44px;
        height: 34px;
        border-radius: 9px;
        background: #ffffff;
        border: 1px solid rgba(45, 212, 191, 0.45);
        box-shadow: 0 2px 10px rgba(45, 212, 191, 0.16);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        padding: 3px 5px;
    }
    .tt-brand-logo {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .tt-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.2;
    }
    .tt-brand-text strong {
        color: #f0f9fa;
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: .88rem;
        font-weight: 800;
        letter-spacing: 0.05em;
    }
    .tt-brand-text small {
        color: #2dd4bf;
        font-size: .65rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        opacity: .9;
    }

    .tt-sidebar-body {
        padding: 10px 10px 20px !important;
    }

    .tt-user-panel {
        padding: 10px 10px !important;
        margin: 4px 2px 12px !important;
        border-radius: 11px;
        background: rgba(45, 212, 191, 0.04);
        border: 1px solid rgba(148, 210, 215, 0.11) !important;
        border-bottom: 1px solid rgba(148, 210, 215, 0.11) !important;
    }
    .tt-side-avatar {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: linear-gradient(135deg, #0f766e 0%, #06b6d4 100%);
        border: 1px solid rgba(94, 234, 212, 0.45);
        color: #ffffff;
        font-size: .74rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        letter-spacing: .03em;
    }
    .tt-side-name {
        color: #f0f9fa !important;
        font-size: .78rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.25;
    }
    .tt-side-role {
        color: #648288;
        font-size: .67rem;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }

    .sidebar-section-label {
        font-size: .61rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: #4b6970;
        padding: 4px 10px 6px;
        list-style: none;
    }

    .main-sidebar.tt-sidebar .nav-sidebar .nav-link {
        color: #94b2b8 !important;
        border-radius: 9px;
        margin: 2px 0;
        padding: 9px 11px;
        display: flex;
        align-items: center;
        position: relative;
        border: 1px solid transparent;
        transition: all .18s ease;
    }
    .main-sidebar.tt-sidebar .nav-sidebar .nav-link:hover {
        background: rgba(45, 212, 191, 0.07) !important;
        color: #f0f9fa !important;
    }
    .main-sidebar.tt-sidebar .nav-sidebar .nav-link.active {
        background: rgba(45, 212, 191, 0.13) !important;
        border-color: rgba(45, 212, 191, 0.30) !important;
        color: #f0f9fa !important;
        box-shadow: none !important;
    }
    .main-sidebar.tt-sidebar .nav-sidebar .nav-link.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 7px;
        bottom: 7px;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: linear-gradient(180deg, #5eead4, #06b6d4);
    }
    .main-sidebar.tt-sidebar .nav-sidebar .nav-icon {
        width: 18px;
        font-size: .82rem;
        color: #5f8087 !important;
        margin-right: 10px;
        text-align: center;
        flex-shrink: 0;
    }
    .main-sidebar.tt-sidebar .nav-link:hover .nav-icon {
        color: #99f6e4 !important;
    }
    .main-sidebar.tt-sidebar .nav-link.active .nav-icon {
        color: #2dd4bf !important;
    }
    .main-sidebar.tt-sidebar .nav-sidebar .nav-link p {
        color: inherit;
        font-weight: 500;
        font-size: .82rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex: 1;
        min-width: 0;
        margin: 0;
    }
    .main-sidebar.tt-sidebar .nav-sidebar .nav-link.active p {
        font-weight: 600;
    }
    .tt-nav-label {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding-right: 6px;
    }
    .tt-status-icon {
        font-size: .7rem;
        flex-shrink: 0;
    }
    .tt-status-icon.done { color: #34d399; }
    .tt-status-icon.locked { color: #456066; font-size: .64rem; }
    .tt-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #2dd4bf;
        flex-shrink: 0;
    }

    .nav-sidebar .nav-link.disabled-link {
        opacity: .44;
        cursor: pointer;
    }
    .nav-sidebar .nav-link.disabled-link:hover {
        background: rgba(45, 212, 191, 0.04) !important;
        color: #94b2b8 !important;
    }

    .tt-sidebar-progress {
        margin: 18px 2px 4px;
        padding: 12px !important;
        border-radius: 11px;
        background: rgba(45, 212, 191, 0.05);
        border: 1px solid rgba(45, 212, 191, 0.16);
    }
    .tt-sp-track {
        width: 100%;
        height: 5px;
        border-radius: 99px;
        background: rgba(148, 210, 215, 0.14);
        overflow: hidden;
    }
    .tt-sp-fill {
        height: 100%;
        border-radius: 99px;
        background: linear-gradient(90deg, #0d9488, #2dd4bf, #06b6d4);
        transition: width .5s ease;
    }

    @media (min-width: 992px) {
        body:not(.sidebar-collapse) .content-wrapper,
        body:not(.sidebar-collapse) .main-footer,
        body:not(.sidebar-collapse) .main-header {
            margin-left: 256px !important;
        }
    }
    .sidebar-collapse .main-sidebar.tt-sidebar .nav-sidebar .nav-link.active::before {
        display: none;
    }
</style>
