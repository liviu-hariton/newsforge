{{-- Opens and closes the menu groups as this person left them, before first paint; resources/js/admin/menu-groups.js saves the choice. The current page's group stays open. --}}
<script>
    (() => {
        let saved = {};
        try { saved = JSON.parse(localStorage.getItem('nf-menu') ?? '{}') ?? {}; } catch {}
        for (const group of document.querySelectorAll('[data-nf-menu-group]:not([data-nf-here])')) {
            const open = saved[group.dataset.nfMenuGroup];
            if (typeof open === 'boolean') group.open = open;
        }
        // A menu taller than the window starts at the current page.
        const current = document.querySelector('.nf-frame [aria-current="page"]');
        const scroller = current?.closest('.navbar-collapse');
        const below = current ? current.getBoundingClientRect().bottom - scroller.getBoundingClientRect().bottom : 0;
        if (below > 0) scroller.scrollTop += below + 16;
    })();
</script>
