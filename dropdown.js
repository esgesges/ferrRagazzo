// Custom dropdown behavior
(function() {
    const dropdown = document.getElementById('menuP');
    if (!dropdown) return;
    const toggle = dropdown.querySelector('.dropdown-toggle');
    const menu = dropdown.querySelector('.dropdown-menu');
    if (!toggle || !menu) return;

    function closeMenu() {
        dropdown.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function(e) {
        e.stopPropagation();
        const open = dropdown.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    menu.addEventListener('click', function(e) {
        const item = e.target.closest('.dropdown-item');
        if (!item) return;
        const label = item.textContent.trim();
        const href = item.getAttribute('data-href');
        const labelEl = toggle.querySelector('.dropdown-label');
        if (labelEl) labelEl.textContent = label;
        else toggle.textContent = label;
        closeMenu();
        if (href) {
            window.location.href = href;
        }
    });

    document.addEventListener('click', function() {
        closeMenu();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMenu();
        }
    });
})();
