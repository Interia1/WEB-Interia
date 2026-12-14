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
        remove() { this.removed = true; },
        contains(target) { return target === this || this.children.some(child => child.contains(target)); },
        setAttribute(key, value) { this.attributes[key] = value; },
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
    const document = {
        activeElement: null,
        body: { append(node) { node.removed = false; } },
        elementFromPoint() { return image; },
        createElement(tag) { return element(tag === 'div' ? 'viewer' : 'status'); },
        addEventListener(type, handler) {
            const key = `document:${type}`;
            handlers.set(key, [...(handlers.get(key) || []), handler]);
        },
    };
    const image = element('image');
    image.setPointerCapture = () => {};
    const window = { addEventListener() {} };
    vm.runInNewContext(script, { document, window, Image: function () { return image; } });
    const viewer = image.parentElement;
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
