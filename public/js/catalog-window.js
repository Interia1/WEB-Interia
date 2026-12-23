(() => {
    const key = 'shop-gallery-window';
    const template = document.getElementById('catalog-window-tools');
    if (!template) {
        if (!/^\/eshop(?:\/|$)/.test(location.pathname)) {
            try {
                sessionStorage.removeItem(key);
            } catch (error) {
                console.warn('Dočasné nastavenie galérie sa nepodarilo odstrániť.', error);
            }
        }
        return;
    }

    const owner = template.dataset.user;
    const saved = JSON.parse(template.dataset.saved);
    let windows = {};
    try {
        const visit = JSON.parse(sessionStorage.getItem(key));
        if (visit?.owner === owner && visit.windows) windows = visit.windows;
    } catch (error) {
        console.warn('Dočasné nastavenie galérie sa nepodarilo načítať.', error);
    }

    const clamp = (value, min, max) => Math.max(Math.min(min, max), Math.min(max, Math.round(value)));
    const fit = rect => {
        const w = document.documentElement.clientWidth;
        const h = document.documentElement.clientHeight;
        const width = clamp(rect.width, 340, w);
        const height = clamp(rect.height, 300, h);
        return { left: clamp(rect.left, 0, w - width), top: clamp(rect.top, 0, h - height), width, height };
    };
    const apply = (viewer, rect) => {
        for (const [name, value] of Object.entries(rect)) viewer.style.setProperty(`--gallery-${name}`, `${value}px`);
        viewer.classList.add('catalog-window-custom');
    };
    const remember = () => {
        try {
            sessionStorage.setItem(key, JSON.stringify({ owner, windows }));
        } catch (error) {
            console.warn('Nastavenie galérie sa zachová iba na tejto stránke.', error);
        }
    };
    document.addEventListener('catalog:preview-open', ({ target: viewer }) => {
        const currentType = () => viewer.classList.contains('shop-product-image-preview') ? 'gallery' : 'document';
        const currentGeometry = () => windows[currentType()] ?? saved[currentType()];
        const geometry = currentGeometry();
        if (geometry) apply(viewer, fit(geometry));
        else viewer.classList.remove('catalog-window-custom');
        const status = viewer.querySelector('.catalog-window-tools [role="status"]');
        if (status) status.textContent = '';
        if (viewer.querySelector('.catalog-window-tools')) return;
        const tools = template.content.firstElementChild.cloneNode(true);
        viewer.prepend(tools);
        const save = tools.querySelector('[data-window-save]');
        const reset = tools.querySelector('[data-window-reset]');
        const message = tools.querySelector('[role="status"]');
        let gesture;
        tools.addEventListener('pointerdown', event => {
            const handle = event.target.closest('[data-window-move], [data-window-resize]');
            if (!handle || event.button !== 0 || gesture) return;
            event.preventDefault();
            gesture = { id: event.pointerId, x: event.clientX, y: event.clientY, rect: viewer.getBoundingClientRect(), resize: handle.dataset.windowResize };
            handle.setPointerCapture(event.pointerId);
        });
        tools.addEventListener('pointermove', event => {
            if (gesture?.id !== event.pointerId) return;
            const { rect, resize } = gesture;
            const dx = event.clientX - gesture.x;
            const dy = event.clientY - gesture.y;
            const left = resize === 'left' ? clamp(rect.left + dx, 0, Math.max(0, rect.right - 340)) : rect.left;
            const geometry = fit(resize ? {
                left, top: rect.top,
                width: resize === 'left' ? rect.right - left : Math.min(rect.width + dx, document.documentElement.clientWidth - left),
                height: Math.min(rect.height + dy, document.documentElement.clientHeight - rect.top),
            } : { left: rect.left + dx, top: rect.top + dy, width: rect.width, height: rect.height });
            windows[currentType()] = geometry;
            apply(viewer, geometry);
            if (message) message.textContent = '';
        });
        tools.addEventListener('lostpointercapture', event => {
            if (gesture?.id !== event.pointerId) return;
            gesture = null;
            remember();
        });
        window.addEventListener('resize', () => {
            const geometry = currentGeometry();
            if (geometry && viewer.isConnected) apply(viewer, fit(geometry));
        });
        const updateSettings = async restoring => {
            const type = currentType();
            const rect = restoring ? null : fit(viewer.getBoundingClientRect());
            reset.disabled = true;
            if (save) save.disabled = true;
            try {
                if (save) {
                    const response = await fetch(save.dataset.windowSave, {
                        method: restoring ? 'DELETE' : 'PUT',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': save.dataset.token },
                        body: JSON.stringify({ type, ...rect }),
                    });
                    if (response.status !== 204) throw new Error(`HTTP ${response.status}`);
                }
                saved[type] = rect;
                if (restoring) {
                    delete windows[type];
                    remember();
                    if (currentType() === type) viewer.classList.remove('catalog-window-custom');
                }
                if (currentType() === type) message.textContent = restoring ? 'Predvolené nastavenie obnovené.' : 'Uložené do účtu.';
            } catch (error) {
                console.warn('Zmena nastavenia okna zlyhala.', error);
                if (currentType() === type) message.textContent = 'Zmena zlyhala. Skontrolujte prihlásenie a skúste znova.';
            } finally {
                reset.disabled = false;
                if (save) save.disabled = false;
            }
        };
        save?.addEventListener('click', () => updateSettings(false));
        reset.addEventListener('click', () => updateSettings(true));
    });
})();
