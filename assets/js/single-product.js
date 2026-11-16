/**
 * Single Product PDP interactive tabs and gallery enhancements.
 *
 * @package ErfanSanat\Theme
 */
document.addEventListener('DOMContentLoaded', function() {
    const tabBtns = document.querySelectorAll('.es-pdp-tab-btn');
    const panels  = document.querySelectorAll('.es-tab-panel');

    if (!tabBtns.length) return;

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const target = this.dataset.tabTarget;

            tabBtns.forEach(b => {
                b.classList.remove('bg-emerald-800', 'text-white', 'shadow-sm');
                b.classList.add('text-slate-600', 'hover:bg-emerald-100/60', 'hover:text-emerald-900');
            });
            this.classList.add('bg-emerald-800', 'text-white', 'shadow-sm');
            this.classList.remove('text-slate-600', 'hover:bg-emerald-100/60', 'hover:text-emerald-900');

            panels.forEach(p => {
                p.classList.add('hidden');
                p.classList.remove('block');
            });
            const activePanel = document.getElementById('tab-panel-' + target);
            if (activePanel) {
                activePanel.classList.remove('hidden');
                activePanel.classList.add('block');
            }
        });
    });
});
