const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');

const script = readFileSync(new URL('../../public/js/product-files.js', `file://${__filename}`), 'utf8');

function setup() {
    const handlers = new Map();
    const element = name => ({
        name, dataset: {}, style: { setProperty() {} }, classList: { toggle() {} }, children: [], attributes: {},
        addEventListener(type, handler) { handlers.set(`${name}:${type}`, handler); },
        append(...children) { this.children.push(...children); children.forEach(child => { child.parentElement = this; }); },
        replaceChildren() { this.children = []; },
        scrollIntoView() {},
        remove() { this.removed = true; },
        contains(target) { return target === this || this.children.some(child => child.contains(target)); },
        setAttribute(key, value) { this.attributes[key] = value; },
        getAttribute(key) { return this.attributes[key] ?? null; },
        focus() { document.activeElement = this; },
        removeAttribute(key) { delete this.attributes[key]; },
        hasAttribute(key) { return key === 'data-preview-menu' ? 'previewMenu' in this.dataset : key in this.attributes; },
        matches() { return false; },
        closest() { return null; },
    });
    const menu = element('menu');
    const group = element('group');
    const summary = element('summary');
    const link = element('link');
    const otherLink = element('otherLink');
    const outside = element('outside');
    menu.append(group);
    group.append(summary, link, otherLink);
    menu.querySelectorAll = () => group.open ? [group] : [];
    menu.querySelector = () => summary;
    summary.closest = selector => selector === '.shop-product-files summary' ? summary : (selector === '.shop-product-files' ? menu : null);
    for (const item of [link, otherLink]) {
        item.closest = selector => selector.startsWith('a[') ? item : (selector === '.shop-product-files' ? menu : null);
        item.hasAttribute = key => key === 'data-file-image';
        item.href = `/${item.name}.png`;
        item.textContent = item.name;
    }
    let buttonIndex = 0;
    const document = {
        activeElement: null,
        body: { append(node) { node.removed = false; } },
        elementFromPoint() { return image; },
        createElement(tag) { return element(tag === 'div' ? 'viewer' : tag === 'button' ? `button${buttonIndex++}` : tag); },
        addEventListener(type, handler) {
            const key = `document:${type}`;
            handlers.set(key, [...(handlers.get(key) || []), handler]);
        },
    };
    const image = element('image');
    image.setPointerCapture = () => {};
    const window = { addEventListener() {} };
    vm.runInNewContext(script, { document, window, clearTimeout, setTimeout, Image: function () { return image; } });
    const viewer = image.parentElement.parentElement;
    const fire = (name, type, event = {}) => {
        const callbacks = handlers.get(`${name}:${type}`);
        for (const callback of Array.isArray(callbacks) ? callbacks : [callbacks]) {
            callback({ pointerType: 'mouse', relatedTarget: null, ...event });
        }
    };
    const open = () => {
        menu.open = true;
        fire('document', 'pointerover', { target: summary });
        fire('document', 'pointerover', { target: link });
    };
    return { menu, group, summary, link, otherLink, outside, viewer, image, fire, open };
}

test('leaving the preview for the menu hides only the preview and allows another selection', () => {
    const app = setup();
    app.open();
    app.fire('document', 'pointerout', { target: app.link, relatedTarget: app.viewer });
    assert.equal(app.menu.open, true);
    app.fire('viewer', 'pointerleave', { relatedTarget: app.summary });
    assert.equal(app.viewer.removed, true);
    assert.equal(app.menu.open, true);
    assert.equal(app.menu.hasAttribute('data-preview-menu'), false);
    app.fire('document', 'pointerover', { target: app.otherLink });
    assert.equal(app.viewer.removed, false);
    app.fire('document', 'pointerout', { target: app.otherLink, relatedTarget: app.outside });
    assert.equal(app.viewer.removed, true);
    assert.equal(app.menu.open, false);
});

test('catalog thumbnail opens after a sustained hover, but a quick pass does not open it', t => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const app = setup();
    const thumb = app.link;
    thumb.closest = selector => selector.startsWith('a[') || selector === '[data-live-catalog]' ? thumb : null;
    thumb.hasAttribute = key => key === 'data-product-image';
    thumb.isConnected = true;
    thumb.dataset.photos = JSON.stringify([{ url: '/one.jpg' }]);
    app.fire('document', 'pointerover', { target: thumb });
    t.mock.timers.tick(499);
    assert.equal(app.image.src, undefined);
    app.fire('document', 'pointerout', { target: thumb, relatedTarget: app.outside });
    t.mock.timers.tick(500);
    assert.equal(app.image.src, undefined);
    app.fire('document', 'pointerover', { target: thumb });
    t.mock.timers.tick(500);
    assert.equal(app.image.src, '/one.jpg');
    app.fire('document', 'keydown', { key: 'Escape' });
    app.fire('document', 'pointerover', { target: thumb });
    app.fire('document', 'click', { target: thumb, preventDefault() {} });
    assert.equal(app.viewer.removed, false);
});

test('product gallery opens on hover or click and cycles photos without carrying zoom across slides', () => {
    const app = setup();
    const thumb = app.link;
    thumb.closest = selector => selector.startsWith('a[') ? thumb : null;
    thumb.hasAttribute = key => key === 'data-product-image';
    thumb.dataset.photos = JSON.stringify([{ url: '/one.jpg' }, { url: '/two.jpg' }]);
    app.fire('document', 'pointerover', { target: thumb });
    assert.equal(app.image.src, '/one.jpg');
    const controls = app.viewer.children[1];
    const [previous, counter, next, dismiss] = controls.children;
    const strip = controls.children[5];
    assert.deepEqual(strip.children.map(tile => tile.children[0].src), ['/one.jpg', '/two.jpg']);
    app.fire(strip.children[1].name, 'pointerenter', { pointerType: 'touch' });
    assert.equal(app.image.src, '/one.jpg');
    app.fire(strip.children[1].name, 'pointerenter', { pointerType: 'mouse' });
    assert.equal(app.image.src, '/two.jpg');
    assert.equal(counter.textContent, '2 / 2');
    assert.equal(strip.children[1].getAttribute('aria-current'), 'true');
    app.fire(strip.children[0].name, 'click');
    assert.equal(strip.children[1].getAttribute('aria-current'), null);
    assert.equal(counter.textContent, '1 / 2');
    app.fire('document', 'click', { target: thumb, preventDefault() {} });
    app.fire('viewer', 'pointerleave', { relatedTarget: app.outside });
    assert.equal(app.viewer.removed, false);
    app.image.parentElement.getBoundingClientRect = () => ({ left: 0, top: 0, width: 100, height: 100 });
    app.fire('viewer', 'wheel', { preventDefault() {}, deltaY: -1, clientX: 50, clientY: 50 });
    app.fire(next.name, 'click');
    assert.equal(app.image.src, '/two.jpg');
    assert.equal(app.image.style.transform, 'translate(0px, 0px) scale(1)');
    assert.equal(counter.textContent, '2 / 2');
    app.fire('document', 'keydown', { target: dismiss, key: 'ArrowRight', preventDefault() {} });
    assert.equal(app.image.src, '/one.jpg');
    app.fire(previous.name, 'click');
    assert.equal(app.image.src, '/two.jpg');
    app.fire(dismiss.name, 'click');
    assert.equal(app.viewer.removed, true);
    thumb.dataset.photos = JSON.stringify([{ url: '/only.jpg' }]);
    app.fire('document', 'click', { target: thumb, preventDefault() {} });
    assert.equal(app.image.src, '/only.jpg');
    assert.ok(previous.hidden && next.hidden && counter.hidden);
    assert.ok(strip.hidden);
    assert.equal(strip.children.length, 0);
});

test('leaving the preview outside the menu closes both, including while loading', () => {
    const app = setup();
    app.open();
    app.fire('viewer', 'pointerleave', { relatedTarget: app.outside });
    assert.equal(app.viewer.removed, true);
    assert.equal(app.menu.open, false);
});

test('clicking the preview pins it until a click elsewhere', () => {
    const app = setup();
    app.open();
    app.fire('viewer', 'pointerdown', { button: 0, target: app.viewer });
    app.fire('viewer', 'click', { target: app.viewer });
    app.fire('document', 'click', { target: app.viewer });
    app.fire('viewer', 'pointerleave', { relatedTarget: app.outside });
    assert.equal(app.viewer.removed, false);
    app.fire('document', 'click', { target: app.outside });
    assert.equal(app.viewer.removed, true);
    assert.equal(app.menu.open, false);
});

test('clicking the image pins the preview after pointer capture', () => {
    const app = setup();
    app.open();
    app.fire('viewer', 'pointerdown', { button: 0, target: app.image, pointerId: 1, clientX: 10, clientY: 10 });
    app.fire('image', 'pointerup', { pointerId: 1, clientX: 10, clientY: 10 });
    app.fire('viewer', 'click', { target: app.image });
    app.fire('viewer', 'pointerleave', { relatedTarget: app.outside });
    assert.equal(app.viewer.removed, false);
    app.fire('document', 'click', { target: app.outside });
    assert.equal(app.viewer.removed, true);
});

test('crossing the menu from a file to the preview keeps both open', () => {
    const app = setup();
    app.open();
    app.fire('document', 'pointerout', { target: app.link, relatedTarget: app.summary });
    assert.equal(app.viewer.removed, false);
    assert.equal(app.menu.open, true);
    app.fire('document', 'pointerout', { target: app.summary, relatedTarget: app.viewer });
    assert.equal(app.viewer.removed, false);
    assert.equal(app.menu.open, true);
});
