<script>
    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-menu-toggle]');
        document.querySelectorAll('[data-menu]').forEach((m) => {
            const panel = m.querySelector('[data-menu-panel]');
            const btn = m.querySelector('[data-menu-toggle]');
            const open = toggle && m.contains(toggle) && panel.classList.contains('hidden');
            panel.classList.toggle('hidden', !open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
</script>
