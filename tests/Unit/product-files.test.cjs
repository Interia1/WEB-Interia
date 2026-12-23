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
        dispatchEvent() {},
        closest() { return null; },
    });
    const menu = element('menu');
    const group = element('group');
    const otherGroup = element('otherGroup');
    const summary = element('summary');
    const link = element('link');
    const otherLink = element('otherLink');
    const outside = element('outside');
    menu.append(group, otherGroup);
    group.append(summary, link);
    otherGroup.append(otherLink);
    menu.querySelectorAll = selector => selector.startsWith('a[') ? [link, otherLink] : [group, otherGroup].filter(item => item.open);
    menu.querySelector = () => summary;
    summary.closest = selector => selector === '.shop-product-files summary' ? summary : (selector === '.shop-product-files' ? menu : null);
    for (const item of [link, otherLink]) {
        item.closest = selector => selector === 'details' ? item.parentElement : selector.startsWith('a[') ? item : (selector === '.shop-product-files' ? menu : null);
        item.hasAttribute = key => key === 'data-file-image';
        item.href = `/${item.name}.png`;
        item.textContent = item.name;
    }
    let buttonIndex = 0;
    const document = {
        querySelector(selector) { return selector === '.site-nav' ? { getBoundingClientRect: () => ({ height: 68 }) } : null; },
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
    vm.runInNewContext(script, { document, window, Event, clearTimeout, setTimeout, Image: function () { return image; } });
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
    let codeLeft = 372.5;
    const row = { querySelector: () => ({ getBoundingClientRect: () => ({ left: codeLeft }) }) };
    app.viewer.style.setProperty = (key, value) => { app.viewer.style[key] = value; };
    thumb.closest = selector => selector === '.shop-product-row' ? row : selector.startsWith('a[') || selector === '[data-live-catalog]' ? thumb : null;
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
    assert.equal(app.viewer.style['--product-code-left'], '372.5px');
    assert.equal(app.viewer.style['--gallery-nav-height'], '68px');
    const second = app.otherLink;
    codeLeft = 401;
    second.closest = selector => selector === '.shop-product-row' ? row : selector.startsWith('a[') || selector === '[data-live-catalog]' ? second : null;
    second.hasAttribute = thumb.hasAttribute;
    second.dataset.photos = JSON.stringify([{ url: '/second-product.jpg' }]);
    app.fire('document', 'pointerout', { target: thumb, relatedTarget: app.outside });
    app.fire('document', 'pointerover', { target: second });
    assert.equal(app.image.src, '/second-product.jpg');
    assert.equal(app.viewer.style['--product-code-left'], '401px');
    t.mock.timers.tick(500);
    assert.equal(app.viewer.removed, false);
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
    assert.ok(previous.disabled && next.disabled);
    assert.equal(counter.textContent, '1 / 1');
    assert.equal(strip.children[0].children[0].src, '/only.jpg');
});

test('leaving the preview outside the menu closes both, including while loading', () => {
    const app = setup();
    app.open();
    app.fire('viewer', 'pointerleave', { relatedTarget: app.outside });
    assert.equal(app.viewer.removed, true);
    assert.equal(app.menu.open, false);
});

test('a non-previewable attachment opens a configurable window with the original link', () => {
    const app = setup();
    const events = [];
    app.viewer.dispatchEvent = event => events.push(event.type);
    app.link.hasAttribute = key => key === 'data-file-other';
    app.link.href = '/model.step';
    app.link.textContent = 'model.step';
    app.fire('document', 'click', { target: app.link, preventDefault() {} });
    assert.deepEqual(events, ['catalog:preview-open']);
    const [stage, controls] = app.viewer.children;
    assert.match(stage.children[1].textContent, /model\.step/);
    assert.equal(controls.children[4].href, '/model.step');
    assert.equal(controls.children[4].hidden, false);
    assert.equal(controls.children[5].children.length, 2);
    app.fire(controls.children[2].name, 'click');
    assert.equal(app.image.src, app.otherLink.href);
    assert.equal(controls.children[4].href, app.otherLink.href);
    assert.equal(controls.children[1].textContent, '2 / 2');
    app.fire('viewer', 'pointerleave', { relatedTarget: app.outside });
    assert.equal(app.viewer.removed, false);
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

test('document thumbnail hover and arrow navigation select the matching menu group and file', () => {
    const app = setup();
    app.open();
    const [previous, , , dismiss, , strip] = app.viewer.children[1].children;
    app.fire(strip.children[1].name, 'pointerenter');
    assert.equal(app.image.src, app.otherLink.href);
    assert.equal(app.group.open, false);
    assert.equal(app.otherLink.parentElement.open, true);
    assert.equal(app.link.getAttribute('aria-current'), null);
    assert.equal(app.otherLink.getAttribute('aria-current'), 'true');
    app.fire(previous.name, 'click');
    assert.equal(app.group.open, true);
    assert.equal(app.otherLink.parentElement.open, false);
    assert.equal(app.otherLink.getAttribute('aria-current'), null);
    assert.equal(app.link.getAttribute('aria-current'), 'true');
    app.fire(dismiss.name, 'click');
    assert.equal(app.link.getAttribute('aria-current'), null);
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

test('a pinned document keeps its menu and group open until the preview is dismissed', () => {
    const app = setup();
    app.open();
    app.fire('viewer', 'pointerdown', { button: 0, target: app.viewer });
    app.fire('viewer', 'click', { target: app.viewer });
    app.fire('viewer', 'pointerleave', { relatedTarget: app.summary });
    app.fire('document', 'pointerout', { target: app.summary, relatedTarget: app.outside });
    app.fire('document', 'focusout', { target: app.link, relatedTarget: app.outside });
    assert.equal(app.menu.open, true);
    assert.equal(app.group.open, true);
    assert.equal(app.viewer.removed, false);
    app.fire('document', 'keydown', { key: 'Escape' });
    assert.equal(app.menu.open, false);
    assert.equal(app.group.open, false);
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
