/* Layout behaviour: dark mode, off-canvas sidebar on phones, and labels for the "table -> cards" view. */
(function () {
    const root = document.documentElement;

    document.addEventListener('DOMContentLoaded', function () {
        // ---------------------------------------------------------------- dark mode
        const themeBtn = document.getElementById('themeToggle');
        if (themeBtn) {
            const icon = themeBtn.querySelector('i');
            const sync = () => { icon.className = root.getAttribute('data-bs-theme') === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars'; };
            sync();
            themeBtn.addEventListener('click', () => {
                const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-bs-theme', next);
                try { localStorage.setItem('theme', next); } catch (e) { /* private mode */ }
                sync();
            });
        }

        // ------------------------------------------------------------ sidebar (phones)
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const open = () => { sidebar.classList.add('open'); backdrop.classList.add('show'); document.body.style.overflow = 'hidden'; };
        const close = () => { sidebar.classList.remove('open'); backdrop.classList.remove('show'); document.body.style.overflow = ''; };

        document.querySelectorAll('[data-sidebar-toggle]').forEach((b) => b.addEventListener('click', () => (sidebar.classList.contains('open') ? close() : open())));
        if (backdrop) backdrop.addEventListener('click', close);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
        window.addEventListener('resize', () => { if (window.innerWidth >= 992) close(); });

        // ------------------------------------------- tables -> stacked cards on phones
        document.querySelectorAll('table.table-stack').forEach((table) => {
            const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());

            table.querySelectorAll('tbody tr').forEach((tr) => {
                const cells = [...tr.children];

                if (cells.length !== heads.length) {      // "no results" / batch header rows that span all columns
                    tr.classList.add('stack-full');
                    return;
                }

                cells.forEach((td, i) => {
                    const h = heads[i];
                    if (!h || /^actions$/i.test(h)) td.classList.add('stack-actions');
                    else td.setAttribute('data-label', h);
                });
            });
        });
    });
})();
