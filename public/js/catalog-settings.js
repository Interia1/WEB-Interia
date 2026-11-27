(() => {
    const settings = document.querySelector('[data-catalog-settings]');
    if (!settings) return;
    const storageKey = 'catalog-settings-position';
    const initEditor = form => {
        const type = form.elements.type;
        const row = type.closest('.row');
        const option = row.querySelector('[data-range-filter-option]');
        const range = row.querySelector('input[name="range_filterable"]');
        const filterable = row.querySelector('input[name="filterable"]');
        const options = row.querySelector('textarea[name="options_text"]');
        const numberWarning = row.querySelector('[data-filter-warning="number"]');
        const selectWarning = row.querySelector('[data-filter-warning="select"]');
        const sync = () => {
            option.hidden = type.value !== 'number';
            numberWarning.hidden = !(filterable.checked && type.value === 'number' && !range.checked);
            selectWarning.hidden = !(filterable.checked && type.value === 'select' && !options.value.trim());
        };
        type.addEventListener('change', sync);
        range.addEventListener('change', sync);
        filterable.addEventListener('change', sync);
        options.addEventListener('input', sync);
        const markEdited = () => {
            form.classList.remove('pointer-left');
            form.classList.add('is-edited');
        };
        form.addEventListener('input', markEdited);
        form.addEventListener('change', markEdited);
        form.addEventListener('pointerleave', () => {
            form.classList.remove('is-edited');
            form.classList.add('pointer-left');
        });
        form.addEventListener('focusin', () => form.classList.remove('pointer-left'));
        form.addEventListener('focusout', () => {
            if (!form.matches(':hover')) form.classList.remove('is-edited');
        });
        sync();
    };
    settings.querySelectorAll('.admin-filter-editor').forEach(initEditor);

    settings.addEventListener('submit', async event => {
        const form = event.target;
        if (form.matches('.admin-filter-editor')) {
            event.preventDefault();
            if (form.hasAttribute('aria-busy')) return;
            form.setAttribute('aria-busy', 'true');
            const status = form.querySelector('[data-save-status]');
            const data = new FormData(form);
            status.classList.remove('text-danger');
            status.textContent = 'Ukladá sa…';
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: data, headers: { Accept: 'application/json' },
                });
                if (!response.headers.get('content-type')?.includes('application/json')) {
                    throw new Error('Nepodarilo sa potvrdiť uloženie. Skontrolujte prihlásenie.');
                }
                const result = await response.json();
                if (!response.ok) throw new Error(Object.values(result.errors ?? {}).flat().join(' ') || result.message || `Chyba HTTP ${response.status}`);
                if (result.editor) {
                    const category = form.closest('.admin-catalog-category');
                    category.insertAdjacentHTML('beforeend', result.editor);
                    initEditor(category.lastElementChild);
                    const count = category.querySelectorAll(':scope > .admin-filter-editor').length;
                    category.querySelector('[data-filter-count]').textContent = `(${count})`;
                    if (new URLSearchParams(new FormData(form)).toString() === new URLSearchParams(data).toString()) {
                        form.reset();
                        form.elements.position.value = count;
                        form.elements.type.dispatchEvent(new Event('change'));
                    }
                } else {
                    form.querySelector('.admin-divider-name').textContent = result.name;
                }
                status.textContent = result.message;
            } catch (error) {
                status.classList.add('text-danger');
                status.textContent = `Uloženie nepotvrdené: ${error.message}`;
            } finally {
                form.removeAttribute('aria-busy');
            }
            return;
        }
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({
                path: location.pathname,
                top: window.scrollY,
                open: [...settings.querySelectorAll('details[open][id]')].map(panel => panel.id),
            }));
        } catch (error) {
            console.warn('Could not remember the catalog settings position.', error);
        }
    });

    window.addEventListener('pageshow', event => {
        let saved;
        try {
            saved = JSON.parse(sessionStorage.getItem(storageKey));
            sessionStorage.removeItem(storageKey);
        } catch (error) {
            console.warn('Could not restore the catalog settings position.', error);
            return;
        }
        if (!saved || event.persisted || saved.path !== location.pathname) return;
        if (!Number.isFinite(saved.top) || saved.top < 0 || !Array.isArray(saved.open) ||
            !saved.open.every(id => typeof id === 'string')) {
            console.warn('Invalid saved catalog settings position.');
            return;
        }
        for (const panel of settings.querySelectorAll('details[id]')) {
            panel.open = saved.open.includes(panel.id);
        }
        window.requestAnimationFrame(() => {
            window.scrollTo({ top: saved.top, left: 0, behavior: 'instant' });
        });
    });
})();
