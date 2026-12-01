(() => {
    const toggle = document.querySelector('[data-nav-toggle]');
    const panel = document.querySelector('[data-nav-panel]');
    const backdrop = document.querySelector('[data-nav-backdrop]');
    const notifWraps = [...document.querySelectorAll('[data-notif-wrap]')];
    const desktopQuery = window.matchMedia('(min-width: 851px)');

    function closeNotifs(except = null) {
        notifWraps.forEach((wrap) => {
            if (wrap === except) return;
            const btn = wrap.querySelector('[data-notif-toggle]');
            const drop = wrap.querySelector('[data-notif-panel]');
            if (btn) btn.setAttribute('aria-expanded', 'false');
            if (drop) drop.hidden = true;
        });
    }

    function setNavOpen(open) {
        if (!toggle || !panel) return;
        if (open) closeNotifs();
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        panel.hidden = !open;
        if (backdrop) backdrop.hidden = !open;
    }

    if (toggle && panel) {
        toggle.addEventListener('click', () => {
            setNavOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });

        backdrop?.addEventListener('click', () => setNavOpen(false));

        panel.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                setNavOpen(false);
            }
        });
    }

    notifWraps.forEach((wrap) => {
        const btn = wrap.querySelector('[data-notif-toggle]');
        const drop = wrap.querySelector('[data-notif-panel]');
        if (!btn || !drop) return;

        btn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            const willOpen = drop.hidden;
            setNavOpen(false);
            closeNotifs(willOpen ? wrap : null);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            drop.hidden = !willOpen;
            document.querySelectorAll('.sitehead details.menu[open]').forEach((d) => {
                d.open = false;
            });
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-notif-wrap]')) {
            closeNotifs();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        let closedNotif = false;
        notifWraps.forEach((wrap) => {
            const btn = wrap.querySelector('[data-notif-toggle]');
            const drop = wrap.querySelector('[data-notif-panel]');
            if (btn && drop && !drop.hidden) {
                btn.setAttribute('aria-expanded', 'false');
                drop.hidden = true;
                btn.focus();
                closedNotif = true;
            }
        });
        if (!closedNotif && toggle && toggle.getAttribute('aria-expanded') === 'true') {
            setNavOpen(false);
            toggle.focus();
        }
    });

    desktopQuery.addEventListener('change', (event) => {
        closeNotifs();
        if (event.matches) setNavOpen(false);
    });
})();
