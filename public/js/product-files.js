(() => {
    let active;
    const position = menu => {
        const { left, width } = menu.getBoundingClientRect();
        menu.style.setProperty('--files-center', `${left + width / 2}px`);
        const panel = menu.querySelector('.shop-product-files-panel');
        const bounds = panel.getBoundingClientRect();
        const rightSpace = document.documentElement.clientWidth - bounds.right;
        const openLeft = rightSpace < bounds.width && bounds.left > rightSpace;
        panel.classList.toggle('files-open-left', openLeft);
        panel.style.setProperty('--files-space', `${Math.max(0, openLeft ? bounds.left : rightSpace)}px`);
    };
    document.addEventListener('toggle', event => {
        if (!event.target.matches('.shop-product-files')) return;
        if (event.target.open) position(event.target);
        else delete event.target.dataset.previewMenu;
    }, true);
    window.addEventListener('resize', () => {
        if (active?.open) position(active);
    });
    const close = () => {
        if (!active) return;
        delete active.dataset.previewMenu;
        active.querySelectorAll('details[open]').forEach(group => { group.open = false; });
        active.open = false;
        active = null;
    };

    document.addEventListener('pointerover', event => {
        if (event.pointerType !== 'mouse') return;
        const summary = event.target.closest('.shop-product-files summary');
        if (!summary || summary.contains(event.relatedTarget)) return;
        const menu = summary.closest('.shop-product-files');
        if (active !== menu) {
            if (!pinned) hide();
            close();
        }
        active = menu;
        const details = summary.parentElement;
        if (details !== menu) {
            menu.querySelectorAll('details[open]').forEach(group => { group.open = group === details; });
        }
        details.open = true;
    });

    document.addEventListener('pointerout', event => {
        if (event.pointerType !== 'mouse' || !active?.contains(event.target)) return;
        if (!active.contains(event.relatedTarget) && !viewer.contains(event.relatedTarget)) {
            if (!pinned) hide();
            if (!active.contains(document.activeElement)) close();
        }
    });

    document.addEventListener('click', event => {
        if (viewer.contains(event.target)) return;
        if (source && !source.contains(event.target)) hide();
        const menu = event.target.closest('.shop-product-files');
        if (menu !== active) close();
        active = menu;
        const thumbnail = event.target.closest('a[data-product-image]');
        if (thumbnail) {
            event.preventDefault();
            if (source !== thumbnail) show(thumbnail);
            pinned = true;
            dismiss.focus({ preventScroll: true });
        }
    });

    document.addEventListener('focusout', event => {
        if (active?.contains(event.target) && !active.hasAttribute('data-preview-menu') && !active.contains(event.relatedTarget)) close();
    });

    document.addEventListener('keydown', event => {
        if (photos.length > 1 && ['ArrowLeft', 'ArrowRight'].includes(event.key) &&
            (viewer.contains(event.target) || source.contains(event.target) || event.target === document.body)) {
            event.preventDefault();
            selectPhoto(photoIndex + (event.key === 'ArrowLeft' ? -1 : 1));
            return;
        }
        if (event.key !== 'Escape') return;
        clearTimeout(openTimer);
        if (source) {
            dismissPreview();
        } else if (active?.open) {
            active.querySelector('summary').focus();
            close();
        }
    });
    const viewer = document.createElement('div');
    viewer.className = 'shop-file-preview';
    const image = new Image();
    image.draggable = false;
    image.referrerPolicy = 'no-referrer';
    const status = document.createElement('span');
    status.setAttribute('role', 'status');
    const stage = document.createElement('div');
    stage.className = 'shop-preview-stage';
    stage.append(image, status);
    viewer.append(stage);
    const controls = document.createElement('nav');
    controls.className = 'shop-gallery-controls';
    controls.setAttribute('aria-label', 'Fotogaléria produktu');
    const button = (text, label, action) => {
        const control = document.createElement('button');
        control.type = 'button';
        control.className = 'btn btn-light';
        control.textContent = text;
        control.setAttribute('aria-label', label);
        control.addEventListener('click', action);
        return control;
    };
    const previous = button('←', 'Predchádzajúci obrázok', () => selectPhoto(photoIndex - 1));
    const next = button('→', 'Nasledujúci obrázok', () => selectPhoto(photoIndex + 1));
    previous.className += ' shop-gallery-arrow';
    next.className += ' shop-gallery-arrow';
    const counter = document.createElement('output');
    const dismiss = button('Zavrieť', 'Zavrieť náhľad', () => dismissPreview());
    const original = document.createElement('a');
    original.textContent = 'Otvoriť PDF';
    original.target = '_blank';
    original.rel = 'noopener noreferrer';
    const strip = document.createElement('div');
    strip.className = 'shop-gallery-thumbnails';
    controls.append(previous, counter, next, dismiss, original, strip);
    viewer.append(controls);
    let photos = [], photoIndex = 0;
    let source, pinned, drag, moved, scale, x, y, leaveTimer;
    let pdfTask, revision = 0;
    const releasePdf = () => {
        revision++;
        if (pdfTask) {
            pdfTask.destroy();
            pdfTask = null;
        }
    };
    const previewPdf = async (url, current) => {
        try {
            const pdfjs = await import('./pdfjs-5.4.624/build/pdf.min.mjs');
            if (current !== revision) return;
            pdfjs.GlobalWorkerOptions.workerSrc = '/js/pdfjs-5.4.624/build/pdf.worker.min.mjs';
            pdfTask = pdfjs.getDocument({
                url, isEvalSupported: false, disableFontFace: true,
                standardFontDataUrl: '/js/pdfjs-5.4.624/standard_fonts/',
            });
            const pdf = await pdfTask.promise;
            const page = await pdf.getPage(1);
            if (current !== revision) return;
            const size = page.getViewport({ scale: 1 });
            const viewport = page.getViewport({ scale: 2000 / Math.max(size.width, size.height) });
            const canvas = document.createElement('canvas');
            canvas.width = Math.ceil(viewport.width);
            canvas.height = Math.ceil(viewport.height);
            await page.render({ canvas, viewport }).promise;
            if (current === revision) image.src = canvas.toDataURL('image/png');
        } catch (error) {
            if (current === revision) {
                console.warn('Náhľad PDF sa nepodarilo vytvoriť.', error);
                status.textContent = 'Náhľad PDF nie je dostupný. Otvorte pôvodný súbor.';
            }
        } finally {
            if (current === revision) releasePdf();
        }
    };
    const draw = () => {
        image.style.transform = `translate(${x}px, ${y}px) scale(${scale})`;
    };
    const reset = () => {
        scale = 1;
        x = y = 0;
        draw();
    };
    let openTimer;
    const hide = () => {
        clearTimeout(openTimer);
        clearTimeout(leaveTimer);
        releasePdf();
        viewer.remove();
        strip.replaceChildren();
        image.removeAttribute('src');
        const menu = source?.closest('.shop-product-files');
        if (menu) delete menu.dataset.previewMenu;
        source = drag = null;
        photos = [];
        pinned = false;
    };
    const dismissPreview = () => {
        const trigger = source;
        const restoreFocus = viewer.contains(document.activeElement);
        hide();
        if (restoreFocus) trigger?.focus({ preventScroll: true });
    };
    const selectPhoto = index => {
        strip.children[photoIndex]?.removeAttribute('aria-current');
        photoIndex = (index + photos.length) % photos.length;
        const current = strip.children[photoIndex];
        if (current) {
            current.setAttribute('aria-current', 'true');
            current.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
        reset();
        status.textContent = 'Načítava sa obrázok…';
        counter.textContent = `${photoIndex + 1} / ${photos.length}`;
        const { url, pdf } = photos[photoIndex];
        releasePdf();
        original.hidden = !pdf;
        if (pdf) {
            original.href = url;
            image.removeAttribute('src');
            status.textContent = 'Načítava sa prvá strana PDF…';
            previewPdf(url, revision);
        } else {
            image.src = url;
        }
    };
    image.addEventListener('load', () => {
        status.textContent = '';
    });
    image.addEventListener('error', () => {
        if (source && image.hasAttribute('src')) status.textContent = 'Obrázok sa nepodarilo načítať.';
    });

    const show = link => {
        hide();
        source = link;
        active = link.closest('.shop-product-files');
        if (active) active.dataset.previewMenu = '';
        const isGallery = link.hasAttribute('data-product-image');
        viewer.classList.toggle('shop-product-image-preview', isGallery);
        controls.hidden = !isGallery;
        reset();
        image.alt = link.getAttribute('aria-label') || link.textContent.trim();
        if (isGallery) {
            photos = JSON.parse(link.dataset.photos);
            previous.hidden = next.hidden = counter.hidden = photos.length < 2;
            strip.hidden = photos.length < 2;
            if (!strip.hidden) {
                photos.forEach(({ url, pdf }, index) => {
                    const activate = () => { if (index !== photoIndex) selectPhoto(index); };
                    const tile = button(pdf ? 'PDF' : '', `${pdf ? 'PDF' : 'Obrázok'} ${index + 1} z ${photos.length}`, activate);
                    tile.addEventListener('pointerenter', event => {
                        if (event.pointerType === 'mouse') activate();
                    });
                    tile.className = 'shop-gallery-thumbnail';
                    if (!pdf) {
                        const preview = document.createElement('img');
                        preview.alt = '';
                        preview.loading = 'lazy';
                        preview.referrerPolicy = 'no-referrer';
                        preview.src = url;
                        tile.append(preview);
                    }
                    strip.append(tile);
                });
            }
            selectPhoto(0);
        } else if (link.hasAttribute('data-file-pdf')) {
            status.textContent = 'Načítava sa prvá strana PDF…';
            previewPdf(link.href, revision);
        } else {
            status.textContent = 'Načítava sa obrázok…';
            image.src = link.href;
        }
        document.body.append(viewer);
    };

    document.addEventListener('pointerover', event => {
        const link = event.target.closest('a[data-file-image], a[data-file-pdf], a[data-product-image]');
        if (event.pointerType !== 'mouse' || !link || pinned) return;
        clearTimeout(leaveTimer);
        if (link === source || link.contains(event.relatedTarget)) return;
        if (link.hasAttribute('data-product-image') && link.closest('[data-live-catalog]')) {
            if (source) hide();
            clearTimeout(openTimer);
            openTimer = setTimeout(() => {
                if (link.isConnected) show(link);
            }, 500);
        } else {
            show(link);
        }
    });
    document.addEventListener('pointerout', event => {
        const thumbnail = event.target.closest('a[data-product-image]');
        if (thumbnail && !thumbnail.contains(event.relatedTarget)) clearTimeout(openTimer);
        if (!source?.hasAttribute('data-product-image') || !source.contains(event.target) ||
            source.contains(event.relatedTarget) || viewer.contains(event.relatedTarget) || pinned) return;
        leaveTimer = setTimeout(hide, 500);
    });
    viewer.addEventListener('pointerenter', () => clearTimeout(leaveTimer));

    const leaveViewer = target => {
        if (pinned || drag) return;
        hide();
        if (active && !active.contains(target) && !active.contains(document.activeElement)) close();
    };
    viewer.addEventListener('pointerleave', event => {
        if (event.pointerType === 'mouse') leaveViewer(event.relatedTarget);
    });
    viewer.addEventListener('wheel', event => {
        if (controls.contains(event.target)) return;
        event.preventDefault();
        const next = Math.max(1, Math.min(12, scale * (event.deltaY < 0 ? 1.2 : 1 / 1.2)));
        const bounds = stage.getBoundingClientRect();
        const dx = event.clientX - bounds.left - bounds.width / 2;
        const dy = event.clientY - bounds.top - bounds.height / 2;
        x = dx - (dx - x) * next / scale;
        y = dy - (dy - y) * next / scale;
        scale = next;
        draw();
    }, { passive: false });
    viewer.addEventListener('pointerdown', event => {
        if (event.button === 1) {
            event.preventDefault();
            reset();
        } else if (event.button === 0) {
            moved = false;
            if (event.target === image) {
                drag = { id: event.pointerId, left: event.clientX - x, top: event.clientY - y };
                image.setPointerCapture(event.pointerId);
            }
        }
    });
    image.addEventListener('pointermove', event => {
        if (drag?.id !== event.pointerId) return;
        if (x !== event.clientX - drag.left || y !== event.clientY - drag.top) moved = true;
        x = event.clientX - drag.left;
        y = event.clientY - drag.top;
        draw();
    });
    image.addEventListener('pointerup', event => {
        if (event.pointerId !== drag?.id) return;
        drag = null;
        const target = document.elementFromPoint(event.clientX, event.clientY);
        if (!viewer.contains(target)) leaveViewer(target);
    });
    image.addEventListener('lostpointercapture', () => { drag = null; });
    viewer.addEventListener('click', () => { if (source && !moved) pinned = true; });
})();
