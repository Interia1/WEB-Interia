(() => {
    let open;
    const close = () => {
        if (!open) return;
        open.setAttribute('aria-expanded', 'false');
        open = null;
    };
    const fit = help => {
        const popup = help.querySelector('.admin-field-help-popup');
        popup.style.transform = '';
        popup.style.top = '';
        popup.style.bottom = '';
        window.requestAnimationFrame(() => {
            const bounds = popup.getBoundingClientRect();
            const shift = Math.max(0, 8 - bounds.left) - Math.max(0, bounds.right - window.innerWidth + 8);
            popup.style.transform = `translateX(${shift}px)`;
            if (bounds.bottom > window.innerHeight - 8 && bounds.height < bounds.top) {
                popup.style.top = 'auto';
                popup.style.bottom = '100%';
            }
        });
    };

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-field-help-toggle]');
        if (!button) {
            if (!event.target.closest('[data-field-help]')) close();
            return;
        }
        const wasOpen = open === button;
        close();
        if (!wasOpen) {
            open = button;
            button.setAttribute('aria-expanded', 'true');
            fit(button.closest('[data-field-help]'));
        }
    });
    document.addEventListener('pointerover', event => {
        if (event.pointerType !== 'mouse') return;
        const help = event.target.closest('[data-field-help]');
        if (help && !help.contains(event.relatedTarget)) fit(help);
    });
    document.addEventListener('focusin', event => {
        const help = event.target.closest('[data-field-help]');
        if (help) fit(help);
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !open) return;
        const button = open;
        close();
        button.focus();
    });
})();
