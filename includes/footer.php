<?php ?>
    <footer class="main-footer">
        <div>
            <strong style="color:var(--sys-text2);font-weight:600;">TECNO SUR S.A.</strong>
            <span style="margin:0 6px;opacity:.4;">&middot;</span>
            <span>&copy; <?= date('Y') ?> Programa de Empleabilidad Profesional</span>
        </div>
        <div class="d-none d-sm-flex align-items-center" style="gap:8px;">
            <span style="display:inline-flex;align-items:center;justify-content:center;background:#fff;padding:2px 6px;border-radius:6px;border:1px solid rgba(45,212,191,.3);">
                <img src="/TalentTrack/logo.png" alt="TS" style="height:16px;width:auto;object-fit:contain;display:block;">
            </span>
            <span style="font-size:.73rem;font-weight:600;color:var(--sys-text2);">TalentTrack</span>
            <span style="font-size:.66rem;padding:2px 7px;border-radius:99px;background:var(--sys-bg3);border:1px solid var(--sys-border);color:var(--sys-accent);font-weight:600;">v1.0</span>
        </div>
    </footer>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
<script src="https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.10.25/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/js/adminlte.min.js"></script>
<?php if (!empty($extra_js)): ?>
<?= $extra_js ?>
<?php endif; ?>
<script>
function showBlockedModal(prereq,modulo){
    var e=document.querySelector('.tt-overlay');if(e)e.remove();
    var o=document.createElement('div');
    o.className='tt-overlay';
    o.style.cssText='position:fixed;inset:0;background:rgba(4,12,15,.80);backdrop-filter:blur(6px);z-index:99999;display:flex;align-items:center;justify-content:center;padding:16px;';
    o.innerHTML='<div style="background:#0d171c;border-radius:18px;padding:34px 30px 28px;max-width:410px;width:100%;text-align:center;border:1px solid rgba(45,212,191,.24);box-shadow:0 24px 64px rgba(2,10,14,.68);position:relative;">'+
        '<div style="width:56px;height:56px;margin:0 auto 16px;border-radius:14px;background:rgba(45,212,191,.12);border:1px solid rgba(45,212,191,.30);display:flex;align-items:center;justify-content:center;"><i class="fas fa-lock" style="color:#2dd4bf;font-size:1.3rem;"></i></div>'+
        '<div style="font-size:1.08rem;font-weight:800;color:#f0f9fa;margin:0 0 6px;font-family:\'Plus Jakarta Sans\',Inter,sans-serif;">M\u00f3dulo bloqueado</div>'+
        '<p style="font-size:.82rem;color:#94b2b8;margin:0 0 22px;line-height:1.5;">Completa el paso previo de tu ruta para habilitar este m\u00f3dulo.</p>'+
        '<div style="display:flex;flex-direction:column;align-items:center;gap:6px;margin-bottom:24px;">'+
            '<div style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:11px;width:100%;border:1px solid rgba(16,185,129,.25);background:#132229;">'+
                '<div style="width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.72rem;background:rgba(16,185,129,.12);color:#34d399;"><i class="fas fa-check-circle"></i></div>'+
                '<div style="font-size:.78rem;font-weight:600;color:#f0f9fa;text-align:left;line-height:1.3;">'+prereq+'<span style="display:block;font-weight:500;font-size:.66rem;color:#648288;margin-top:1px;">Requisito previo</span></div></div>'+
            '<div style="color:#456066;font-size:.62rem;padding:1px 0;"><i class="fas fa-arrow-down"></i></div>'+
            '<div style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:11px;width:100%;border:1px solid rgba(148,210,215,.12);background:#132229;">'+
                '<div style="width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.72rem;background:rgba(45,212,191,.12);color:#2dd4bf;"><i class="fas fa-lock"></i></div>'+
                '<div style="font-size:.78rem;font-weight:600;color:#cfe6e8;text-align:left;line-height:1.3;">'+modulo+'<span style="display:block;font-weight:500;font-size:.66rem;color:#648288;margin-top:1px;">Se desbloquea al completar</span></div></div></div>'+
        '<button style="width:100%;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 24px;border-radius:10px;border:1px solid rgba(94,234,212,.38);background:linear-gradient(135deg,#0f766e,#0d9488,#0891b2);color:#ffffff;font-weight:700;font-size:.82rem;cursor:pointer;">Entendido <i class="fas fa-arrow-right" style="font-size:.72rem;"></i></button></div>';
    document.body.appendChild(o);
    o.addEventListener('click',function(e){if(e.target===o)o.remove();});
    o.querySelector('button').onclick=function(){o.remove();};
}

// Global theme synchronization across Dashboard & all modules
(function(){
    var saved = localStorage.getItem('tec_sur_theme') || 'dark';
    document.documentElement.setAttribute('data-theme', saved);
    function syncThemeIcon(t){
        var icon = document.getElementById('themeIcon');
        if (icon) icon.className = t === 'dark' ? 'fas fa-moon' : 'fas fa-sun';
    }
    document.addEventListener('DOMContentLoaded', function(){
        var current = localStorage.getItem('tec_sur_theme') || 'dark';
        syncThemeIcon(current);
        var btn = document.getElementById('themeToggle');
        if (btn && !btn.dataset.ttThemeBound) {
            btn.dataset.ttThemeBound = '1';
            btn.addEventListener('click', function(){
                current = (document.documentElement.getAttribute('data-theme') || 'dark') === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', current);
                localStorage.setItem('tec_sur_theme', current);
                syncThemeIcon(current);
            });
        }
    });
})();

function fixScrollJump() {
    document.body.style.setProperty('padding-right', '0px', 'important');
}
$(document).on('show.bs.modal shown.bs.modal hide.bs.modal hidden.bs.modal', fixScrollJump);
(function () {
    var observer = new MutationObserver(function (mutations) {
        mutations.forEach(function (m) {
            if (m.type === 'attributes' && m.attributeName === 'style') {
                var pr = document.body.style.paddingRight;
                if (pr && pr !== '0px') {
                    document.body.style.setProperty('padding-right', '0px', 'important');
                }
            }
            if (m.type === 'attributes' && m.attributeName === 'class') {
                fixScrollJump();
            }
        });
    });
    observer.observe(document.body, { attributes: true, attributeFilter: ['style', 'class'] });
})();

// Fix stacking context de AdminLTE layout-fixed
$(document).ready(function() {
    function fixAdminLTEOverflow() {
        var wrapper = document.querySelector('.wrapper');
        var cw = document.querySelector('.content-wrapper');
        if (wrapper) wrapper.style.setProperty('overflow', 'visible', 'important');
        if (cw) cw.style.setProperty('overflow', 'visible', 'important');
    }
    fixAdminLTEOverflow();

    $('[id$="Modal"], .modal').each(function() {
        if (this.parentNode !== document.body) {
            document.body.appendChild(this);
        }
    });

    $(document).on('show.bs.modal', '.modal', function() {
        fixAdminLTEOverflow();
        setTimeout(function() {
            $('.modal-backdrop').css('z-index', '2000');
        }, 10);
    });
});
</script>
</body>
</html>
