const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');

test('help opens by click, fits the screen and closes outside or with Escape', () => {
    const handlers = {};
    const popup = {
        style: {},
        getBoundingClientRect: () => ({ left: -20, right: 260, top: 100, bottom: 180, height: 80 }),
    };
    const help = { querySelector: () => popup, contains: target => target === button };
    const button = {
        attributes: { 'aria-expanded': 'false' },
        setAttribute(name, value) { this.attributes[name] = value; },
        closest(selector) { return selector === '[data-field-help-toggle]' ? this : help; },
        focus() { this.focused = true; },
    };
    const source = readFileSync(new URL('../../public/js/internal-field-help.js', `file://${__filename}`), 'utf8');
    vm.runInNewContext(source, {
        document: { addEventListener(name, callback) { handlers[name] = callback; } },
        window: { innerWidth: 320, innerHeight: 600, requestAnimationFrame: callback => callback() },
    });
    handlers.pointerover({ target: button, relatedTarget: null, pointerType: 'mouse' });
    assert.equal(popup.style.transform, 'translateX(28px)');
    handlers.click({ target: button });
    assert.equal(button.attributes['aria-expanded'], 'true');
    handlers.keydown({ key: 'Escape' });
    assert.equal(button.attributes['aria-expanded'], 'false');
    assert.equal(button.focused, true);
    handlers.click({ target: button });
    handlers.click({ target: { closest: () => null } });
    assert.equal(button.attributes['aria-expanded'], 'false');
});
