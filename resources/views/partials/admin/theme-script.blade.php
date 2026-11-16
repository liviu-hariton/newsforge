{{-- Applies the saved theme before first paint (no flash); resources/js/admin/theme.js keeps it in sync. --}}
<script>
    (() => {
        let choice = 'auto';
        try { choice = localStorage.getItem('nf-theme') ?? 'auto'; } catch {}
        const dark = choice === 'dark' || (choice === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    })();
</script>
