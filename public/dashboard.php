<?php
require_once '../conf/verificar_acceso.php';
require_once '../conf/database.php';
verificar_acceso();

$conexion = $pdo;
$id_usuario = (int)($_SESSION['id_usuario'] ?? 0);
$nombre = $_SESSION['nombre_completo'] ?? 'Usuario';
$especialidad = $_SESSION['especialidad'] ?? 'Especialidad Técnica';
$primer_nombre = explode(' ', trim($nombre))[0] ?? $nombre;

$orden = ordenModulos();
$modulos_base = modulosLista();
$modulos = [];
foreach ($orden as $key => $pos) {
    $m = $modulos_base[$key];
    $m['url'] = moduloUrl($key);
    $modulos[$key] = $m;
}
$pg = preguntasGuia();

$progresos = [];
try {
    $st = $conexion->prepare("SELECT modulo, completado, fecha_completado FROM progreso_modulo WHERE id_usuario = ?");
    $st->execute([$id_usuario]);
    while ($r = $st->fetch()) {
        $progresos[$r['modulo']] = $r;
    }
} catch (PDOException $e) {}

$completados = 0;
foreach ($modulos as $key => $m) {
    if (!empty($progresos[$key]['completado'])) $completados++;
}
$total_modulos = count($modulos);
$porcentaje = $total_modulos > 0 ? round(($completados / $total_modulos) * 100) : 0;

$proximo_key = null;
$proximo_label = 'Programa completado';
foreach ($modulos as $k => $m) {
    if (empty($progresos[$k]['completado'])) {
        $proximo_key = $k;
        $proximo_label = $m['label'];
        break;
    }
}

$recientes = [];
foreach ($progresos as $k => $p) {
    if (!empty($p['completado']) && !empty($p['fecha_completado'])) {
        $mx = $modulos[$k] ?? [];
        $recientes[] = [
            'key'   => $k,
            'label' => $mx['label'] ?? $k,
            'icon'  => $mx['icon'] ?? 'fas fa-circle',
            'color' => $mx['color'] ?? 'teal',
            'fecha' => $p['fecha_completado'],
        ];
    }
}
usort($recientes, function($a, $b) { return strtotime($b['fecha']) - strtotime($a['fecha']); });
$recientes = array_slice($recientes, 0, 4);

$mc = [
    'teal'   => '#2dd4bf',
    'blue'   => '#22d3ee',
    'purple' => '#38bdf8',
    'cyan'   => '#06b6d4',
    'green'  => '#34d399',
    'orange' => '#5eead4',
    'indigo' => '#2dd4bf',
];

$dias_es  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
$meses_es = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$fecha_es = $dias_es[date('w')].', '.date('d').' de '.$meses_es[(int)date('n')].' de '.date('Y');

$extra_css = '<style>
.dash-wrap{max-width:1280px;margin:0 auto;padding:24px 28px 36px;}
@media(max-width:767.98px){.dash-wrap{padding:18px 16px 28px;}}

/* Professional Turquoise Executive Hero */
.exec-hero{
  background:radial-gradient(ellipse 65% 95% at 92% 8%, rgba(45,212,191,.18), transparent 60%),
             radial-gradient(ellipse 45% 70% at 10% 100%, rgba(6,182,212,.11), transparent 55%),
             linear-gradient(135deg, #09151a 0%, #10242c 100%);
  border:1px solid rgba(45,212,191,.24);
  border-radius:16px;
  padding:28px 30px;
  margin-bottom:22px;
  position:relative;
  overflow:hidden;
  box-shadow:var(--sys-shadow), inset 0 1px 0 rgba(255,255,255,.05);
}
.exec-hero::before{
  content:"";position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg, #2dd4bf, #06b6d4 55%, transparent 88%);
}
.hero-top-meta{
  display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;
  margin-bottom:14px;
}
.hero-chip{
  display:inline-flex;align-items:center;gap:7px;
  padding:4px 12px;border-radius:99px;
  background:rgba(45,212,191,.13);border:1px solid rgba(45,212,191,.30);
  color:#5eead4;font-size:.71rem;font-weight:700;letter-spacing:.03em;
}
.hero-clock{
  display:inline-flex;align-items:center;gap:8px;
  padding:5px 12px;border-radius:99px;
  background:rgba(7,15,18,.65);border:1px solid rgba(148,210,215,.14);
  color:#cfe6e8;font-size:.74rem;font-weight:500;
}
.hero-clock #reloj-header{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:700;color:#f0f9fa;}
.hero-main{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:18px;}
.exec-hero h1{
  font-family:"Plus Jakarta Sans","Inter",sans-serif;
  font-size:1.6rem;font-weight:800;color:#f0f9fa;margin:0 0 6px;letter-spacing:-.025em;
}
.exec-hero p{color:#94b2b8;font-size:.87rem;margin:0;max-width:620px;line-height:1.55;}
.hero-cta{
  display:inline-flex;align-items:center;gap:9px;
  padding:11px 20px;border-radius:10px;
  background:linear-gradient(135deg,#0f766e 0%,#0d9488 55%,#0891b2 100%);
  border:1px solid rgba(94,234,212,.42);
  color:#ffffff !important;font-size:.83rem;font-weight:700;text-decoration:none !important;
  box-shadow:0 4px 18px rgba(13,148,136,.32);transition:filter .2s, transform .15s;white-space:nowrap;
}
.hero-cta:hover{filter:brightness(1.09);transform:translateY(-1px);}

/* KPI Row */
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;}
@media(max-width:991.98px){.kpi-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:575.98px){.kpi-grid{grid-template-columns:1fr;}}
.kpi-card{
  background:var(--sys-card);border:1px solid var(--sys-border);border-radius:14px;
  padding:18px 20px;display:flex;align-items:center;gap:14px;
  box-shadow:var(--sys-shadow), var(--sys-inset);
  transition:border-color .2s, transform .2s;
}
.kpi-card:hover{border-color:var(--sys-border-hi);transform:translateY(-2px);}
.kpi-icon{
  width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;
  flex-shrink:0;font-size:1rem;border:1px solid transparent;
}
.kpi-val{
  font-family:"Plus Jakarta Sans","Inter",sans-serif;
  font-size:1.55rem;font-weight:800;line-height:1.1;color:var(--sys-text1);
  font-variant-numeric:tabular-nums;
}
.kpi-lbl{font-size:.73rem;color:var(--sys-text2);margin-top:3px;font-weight:500;}

/* Panel Headers */
.panel-card{
  background:var(--sys-card);border:1px solid var(--sys-border);border-radius:15px;
  box-shadow:var(--sys-shadow), var(--sys-inset);height:100%;display:flex;flex-direction:column;
}
.panel-hdr{
  padding:15px 20px;border-bottom:1px solid var(--sys-border);
  display:flex;align-items:center;justify-content:space-between;gap:10px;
}
.panel-title{
  margin:0;font-size:.86rem;font-weight:700;color:var(--sys-text1);
  display:flex;align-items:center;gap:9px;
}
.panel-title-ico{
  width:28px;height:28px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;
  font-size:.75rem;
}
.panel-body{padding:18px 20px;flex:1;}

/* Progress Ring */
.progress-ring{width:146px;height:146px;position:relative;margin:8px auto 16px;}
.progress-ring svg{transform:rotate(-90deg);}
.progress-ring .ring-bg{fill:none;stroke:var(--sys-bg4);stroke-width:9;}
.progress-ring .ring-fg{fill:none;stroke:url(#ttRingGrad);stroke-width:9;stroke-linecap:round;stroke-dasharray:389.557;transition:stroke-dashoffset 1s ease;}
.progress-ring .ring-pct{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;}
.progress-ring .ring-num{font-family:"Plus Jakarta Sans",sans-serif;font-size:2.1rem;font-weight:800;color:var(--sys-text1);line-height:1;font-variant-numeric:tabular-nums;}
.progress-ring .ring-lbl{font-size:.66rem;color:var(--sys-accent);font-weight:700;text-transform:uppercase;letter-spacing:.08em;margin-top:4px;}

/* Learning Path Steps */
.path-list{display:flex;flex-direction:column;gap:8px;}
.path-item{
  display:flex;align-items:center;gap:13px;padding:11px 14px;border-radius:11px;
  background:var(--sys-bg3);border:1px solid var(--sys-border);
  text-decoration:none !important;transition:all .18s ease;
}
.path-item:not(.is-locked):hover{border-color:var(--sys-border-hi);background:var(--sys-bg4);transform:translateX(2px);}
.path-item.is-locked{opacity:.5;cursor:pointer;}
.path-step{
  width:30px;height:30px;border-radius:9px;display:flex;align-items:center;justify-content:center;
  flex-shrink:0;font-size:.73rem;font-weight:800;
}
.path-step.done{background:rgba(16,185,129,.14);color:#34d399;border:1px solid rgba(16,185,129,.28);}
.path-step.active{background:rgba(45,212,191,.14);color:#2dd4bf;border:1px solid rgba(45,212,191,.32);}
.path-step.locked{background:rgba(100,130,136,.14);color:#648288;border:1px solid rgba(100,130,136,.22);}
.path-pill{
  font-size:.67rem;font-weight:700;padding:3px 10px;border-radius:99px;flex-shrink:0;
}
.path-pill.done{background:rgba(16,185,129,.12);color:#34d399;}
.path-pill.active{background:rgba(45,212,191,.14);color:#2dd4bf;}
.path-pill.locked{background:rgba(100,130,136,.14);color:#94b2b8;}

/* Section Divider */
.sec-lbl{
  font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.14em;
  color:var(--sys-text3);margin:6px 0 14px;display:flex;align-items:center;gap:10px;
}
.sec-lbl::after{content:"";flex:1;height:1px;background:var(--sys-border);}

/* Status List */
.mod-row{
  display:flex;align-items:center;gap:11px;padding:10px 0;
  border-bottom:1px solid var(--sys-border);
}
.mod-row:last-child{border-bottom:none;padding-bottom:0;}
.mod-row:first-child{padding-top:2px;}

/* Next Step Box */
.next-step-box{
  display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;
  background:var(--sys-accent-soft);border:1px solid rgba(45,212,191,.26);
}
</style>';

$ruta_base = '../';
include '../includes/header.php';
?>
<div class="content-wrapper">
  <div class="dash-wrap">

    <!-- Executive Hero -->
    <div class="exec-hero">
      <div class="hero-top-meta">
        <span class="hero-chip"><i class="fas fa-microchip"></i> <?= htmlspecialchars($especialidad ?: 'Programa Técnico') ?></span>
        <div class="hero-clock">
          <i class="far fa-calendar-alt" style="color:var(--sys-accent);"></i>
          <span><?= $fecha_es ?></span>
          <span style="opacity:.35;">|</span>
          <span id="reloj-header"><?= date('H:i:s') ?></span>
        </div>
      </div>
      <div class="hero-main">
        <div>
          <h1>Bienvenido(a), <?= htmlspecialchars($primer_nombre) ?></h1>
          <p>Gestiona tu ruta de empleabilidad profesional en TECNO SUR S.A. Completa cada módulo de forma secuencial para consolidar tu perfil técnico.</p>
        </div>
        <?php if ($proximo_key): ?>
        <a href="<?= $modulos[$proximo_key]['url'] ?>" class="hero-cta">
          <span>Continuar: <?= htmlspecialchars($proximo_label) ?></span>
          <i class="fas fa-arrow-right" style="font-size:.76rem;"></i>
        </a>
        <?php else: ?>
        <a href="<?= $modulos['recursos']['url'] ?? '#' ?>" class="hero-cta">
          <i class="fas fa-trophy"></i>
          <span>Programa Completado</span>
        </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-icon" style="background:rgba(45,212,191,.13);border-color:rgba(45,212,191,.28);color:#2dd4bf;">
          <i class="fas fa-layer-group"></i>
        </div>
        <div>
          <div class="kpi-val"><?= $completados ?><span style="font-size:1rem;color:var(--sys-text3);font-weight:600;">/<?= $total_modulos ?></span></div>
          <div class="kpi-lbl">Módulos completados</div>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon" style="background:rgba(16,185,129,.12);border-color:rgba(16,185,129,.26);color:#34d399;">
          <i class="fas fa-chart-pie"></i>
        </div>
        <div>
          <div class="kpi-val"><?= $porcentaje ?>%</div>
          <div class="kpi-lbl">Avance del programa</div>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon" style="background:rgba(6,182,212,.13);border-color:rgba(6,182,212,.28);color:#22d3ee;">
          <i class="fas fa-hourglass-half"></i>
        </div>
        <div>
          <div class="kpi-val"><?= $total_modulos - $completados ?></div>
          <div class="kpi-lbl">Módulos pendientes</div>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon" style="background:rgba(56,189,248,.12);border-color:rgba(56,189,248,.26);color:#38bdf8;">
          <i class="fas fa-compass"></i>
        </div>
        <div>
          <div class="kpi-val">3–5 <span style="font-size:.9rem;color:var(--sys-text3);font-weight:600;">años</span></div>
          <div class="kpi-lbl">Horizonte de carrera</div>
        </div>
      </div>
    </div>

    <!-- Main Grid: Progress + Learning Path -->
    <div class="row mb-4">
      <div class="col-lg-4 mb-3">
        <div class="panel-card">
          <div class="panel-hdr">
            <h6 class="panel-title">
              <span class="panel-title-ico" style="background:rgba(45,212,191,.13);color:#2dd4bf;"><i class="fas fa-bullseye"></i></span>
              Resumen de Avance
            </h6>
          </div>
          <div class="panel-body d-flex flex-column align-items-center justify-content-center text-center">
            <div class="progress-ring">
              <svg width="146" height="146" viewBox="0 0 146 146">
                <defs>
                  <linearGradient id="ttRingGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#0d9488"/>
                    <stop offset="55%" stop-color="#2dd4bf"/>
                    <stop offset="100%" stop-color="#06b6d4"/>
                  </linearGradient>
                </defs>
                <circle class="ring-bg" cx="73" cy="73" r="62"/>
                <circle class="ring-fg" id="progressCircle" cx="73" cy="73" r="62" style="stroke-dashoffset:<?= 389.557 - ($porcentaje / 100) * 389.557 ?>;"/>
              </svg>
              <div class="ring-pct">
                <div class="ring-num"><?= $porcentaje ?>%</div>
                <div class="ring-lbl">Completado</div>
              </div>
            </div>
            <h6 style="margin:0 0 6px;font-weight:700;color:var(--sys-text1);font-size:.92rem;">Programa de Empleabilidad</h6>
            <p style="font-size:.77rem;color:var(--sys-text2);margin:0 0 18px;max-width:240px;line-height:1.5;">
              Fortalecimiento de marca personal, CV ATS y proyección profesional.
            </p>
            <div style="width:100%;padding-top:14px;border-top:1px solid var(--sys-border);display:flex;justify-content:space-around;text-align:center;">
              <div>
                <div style="font-size:.95rem;font-weight:800;color:#34d399;"><?= $completados ?></div>
                <div style="font-size:.67rem;color:var(--sys-text3);">Finalizados</div>
              </div>
              <div style="width:1px;background:var(--sys-border);"></div>
              <div>
                <div style="font-size:.95rem;font-weight:800;color:#2dd4bf;"><?= $total_modulos - $completados ?></div>
                <div style="font-size:.67rem;color:var(--sys-text3);">Restantes</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-8 mb-3">
        <div class="panel-card">
          <div class="panel-hdr">
            <h6 class="panel-title">
              <span class="panel-title-ico" style="background:rgba(45,212,191,.13);color:#2dd4bf;"><i class="fas fa-route"></i></span>
              Ruta de Aprendizaje Secuencial
            </h6>
            <span style="font-size:.72rem;color:var(--sys-text3);font-weight:600;"><?= $completados ?> de <?= $total_modulos ?> pasos</span>
          </div>
          <div class="panel-body">
            <div class="path-list">
              <?php $stepNum = 1; foreach ($modulos as $key => $m):
                $completado = !empty($progresos[$key]['completado']);
                $bloqueado = moduloBloqueado($conexion, $id_usuario, $key);
                $ant_key = $bloqueado ? moduloAnterior($key) : null;
                $ant_label = $ant_key ? ($modulos[$ant_key]['label'] ?? $ant_key) : '';
                $state = $bloqueado ? 'locked' : ($completado ? 'done' : 'active');
              ?>
              <a href="<?= $bloqueado ? 'javascript:void(0)' : $m['url'] ?>"
                 class="path-item <?= $bloqueado ? 'is-locked' : '' ?>"
                 <?php if ($bloqueado): ?>onclick="showBlockedModal('<?= htmlspecialchars($ant_label, ENT_QUOTES) ?>','<?= htmlspecialchars($m['label'], ENT_QUOTES) ?>')"<?php endif; ?>>
                <div class="path-step <?= $state ?>">
                  <?= $bloqueado ? '<i class="fas fa-lock"></i>' : ($completado ? '<i class="fas fa-check"></i>' : $stepNum) ?>
                </div>
                <div style="flex:1;min-width:0;">
                  <div style="font-size:.84rem;font-weight:700;color:var(--sys-text1);"><?= $m['label'] ?></div>
                  <div style="font-size:.73rem;color:var(--sys-text2);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= $m['desc'] ?></div>
                </div>
                <span class="path-pill <?= $state ?>">
                  <?= $bloqueado ? 'Bloqueado' : ($completado ? 'Completado' : 'Disponible') ?>
                </span>
                <i class="fas fa-<?= $bloqueado ? 'lock' : 'chevron-right' ?>" style="color:var(--sys-text3);font-size:.68rem;"></i>
              </a>
              <?php $stepNum++; endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="sec-lbl"><span>Seguimiento y Actividad</span></div>

    <div class="row mb-4">
      <div class="col-lg-7 mb-3">
        <div class="panel-card">
          <div class="panel-hdr">
            <h6 class="panel-title">
              <span class="panel-title-ico" style="background:rgba(16,185,129,.12);color:#34d399;"><i class="fas fa-chart-line"></i></span>
              Estado por Módulo
            </h6>
          </div>
          <div class="panel-body">
            <?php foreach ($modulos as $key => $m):
              $comp = !empty($progresos[$key]['completado']);
              $bloq = moduloBloqueado($conexion, $id_usuario, $key);
              $fecha = $comp && !empty($progresos[$key]['fecha_completado']) ? date('d/m/Y', strtotime($progresos[$key]['fecha_completado'])) : '';
              $c = $mc[$m['color']] ?? '#2dd4bf';
            ?>
            <div class="mod-row">
              <div style="width:7px;height:7px;border-radius:50%;flex-shrink:0;background:<?= $comp ? '#34d399' : ($bloq ? '#456066' : '#2dd4bf') ?>;"></div>
              <i class="<?= $m['icon'] ?>" style="width:18px;font-size:.82rem;color:<?= $c ?>;flex-shrink:0;text-align:center;"></i>
              <span style="flex:1;font-size:.81rem;font-weight:600;color:var(--sys-text1);"><?= $m['label'] ?></span>
              <span style="font-size:.68rem;font-weight:700;padding:3px 10px;border-radius:99px;background:<?= $comp ? 'rgba(16,185,129,.12)' : ($bloq ? 'rgba(100,130,136,.14)' : 'rgba(45,212,191,.14)') ?>;color:<?= $comp ? '#34d399' : ($bloq ? '#94b2b8' : '#2dd4bf') ?>;">
                <?= $comp ? ($fecha ?: 'Completado') : ($bloq ? 'Bloqueado' : 'Pendiente') ?>
              </span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-5 mb-3">
        <div class="panel-card">
          <div class="panel-hdr">
            <h6 class="panel-title">
              <span class="panel-title-ico" style="background:rgba(6,182,212,.14);color:#22d3ee;"><i class="fas fa-history"></i></span>
              Actividad Reciente
            </h6>
          </div>
          <div class="panel-body d-flex flex-column justify-content-between">
            <div>
              <?php if (empty($recientes)): ?>
              <div style="text-align:center;padding:24px 0;color:var(--sys-text3);">
                <i class="fas fa-inbox" style="font-size:1.8rem;opacity:.45;margin-bottom:8px;display:block;"></i>
                <div style="font-size:.82rem;font-weight:600;color:var(--sys-text2);">Sin actividad registrada aún</div>
                <div style="font-size:.73rem;margin-top:3px;">Completa tu primer módulo para ver tu historial.</div>
              </div>
              <?php else: ?>
              <div style="display:flex;flex-direction:column;gap:12px;">
                <?php foreach ($recientes as $r):
                  $c = $mc[$r['color']] ?? '#2dd4bf';
                  $dias = floor((time() - strtotime($r['fecha'])) / 86400);
                  $hace = $dias === 0 ? 'Hoy' : ($dias === 1 ? 'Ayer' : "Hace $dias días");
                ?>
                <div style="display:flex;align-items:center;gap:12px;">
                  <div style="width:34px;height:34px;border-radius:9px;background:rgba(45,212,191,.12);border:1px solid rgba(45,212,191,.24);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="<?= $r['icon'] ?>" style="font-size:.78rem;color:<?= $c ?>;"></i>
                  </div>
                  <div style="flex:1;min-width:0;">
                    <div style="font-size:.81rem;font-weight:600;color:var(--sys-text1);"><?= $r['label'] ?></div>
                    <div style="font-size:.7rem;color:var(--sys-text3);">Completado &middot; <?= $hace ?></div>
                  </div>
                  <i class="fas fa-check-circle" style="color:#34d399;font-size:.8rem;"></i>
                </div>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            </div>

            <div style="margin-top:18px;padding-top:14px;border-top:1px solid var(--sys-border);">
              <div class="next-step-box">
                <div style="width:36px;height:36px;border-radius:10px;background:rgba(45,212,191,.16);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <i class="fas fa-arrow-right" style="color:#2dd4bf;font-size:.82rem;"></i>
                </div>
                <div style="flex:1;min-width:0;">
                  <div style="font-size:.66rem;color:var(--sys-text3);font-weight:700;letter-spacing:.08em;">SIGUIENTE HITO</div>
                  <div style="font-size:.84rem;font-weight:700;color:var(--sys-text1);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($proximo_label) ?></div>
                </div>
                <?php if ($proximo_key): ?>
                <a href="<?= $modulos[$proximo_key]['url'] ?? '#' ?>" style="font-size:.73rem;font-weight:700;color:#ffffff;text-decoration:none;padding:6px 14px;border-radius:8px;background:linear-gradient(135deg,#0f766e,#0d9488,#0891b2);white-space:nowrap;">
                  Ir <i class="fas fa-chevron-right" style="font-size:.6rem;margin-left:3px;"></i>
                </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php if (!empty($progresos['plan_carrera']['completado'])): ?>
    <div style="background:linear-gradient(135deg,rgba(45,212,191,.12),rgba(6,182,212,.07));border:1px solid rgba(45,212,191,.32);border-radius:15px;padding:20px 24px;display:flex;align-items:center;gap:16px;">
      <div style="width:48px;height:48px;border-radius:12px;background:rgba(45,212,191,.16);border:1px solid rgba(45,212,191,.35);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <i class="fas fa-trophy" style="color:#5eead4;font-size:1.25rem;"></i>
      </div>
      <div>
        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:.96rem;color:#5eead4;">Programa de Empleabilidad Completado</div>
        <div style="font-size:.82rem;color:var(--sys-text2);margin-top:3px;">Tu marca profesional, CV optimizado y plan de carrera están listos para impulsar tu crecimiento en TECNO SUR S.A. y el mercado laboral.</div>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>

<?php
ob_start();
?>
<script>
document.addEventListener('DOMContentLoaded', function(){
  setInterval(function(){
    var el = document.getElementById('reloj-header');
    if (!el) return;
    var d = new Date();
    el.textContent = String(d.getHours()).padStart(2,'0') + ':' + String(d.getMinutes()).padStart(2,'0') + ':' + String(d.getSeconds()).padStart(2,'0');
  }, 1000);
  <?php if (isset($_SESSION['swal_login'])): ?>
  Swal.fire({
    icon: 'success',
    title: '¡Bienvenido(a), <?= addslashes(htmlspecialchars($_SESSION['swal_login']['nombre'] ?? '')) ?>!',
    text: 'Has iniciado sesión correctamente en TECNO SUR S.A.',
    timer: 2800,
    timerProgressBar: true,
    showConfirmButton: false
  });
  <?php unset($_SESSION['swal_login']); endif; ?>
  <?php if (isset($_GET['error'])): ?>
  Swal.fire({icon:'error',title:'Acceso denegado',text:'No tienes permiso para acceder a esta sección.',confirmButtonColor:'#0d9488'});
  <?php endif; ?>
  <?php if (isset($_SESSION['error_modulo'])): ?>
  Swal.fire({icon:'warning',title:'Módulo bloqueado',text:'<?= addslashes($_SESSION['error_modulo']) ?>',confirmButtonColor:'#0d9488'});
  <?php unset($_SESSION['error_modulo']); endif; ?>
});
</script>
<?php
$extra_js = ob_get_clean();
include '../includes/footer.php';
?>
