const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');

test('selecting a surcharge suggests its price without replacing an existing product price on load', () => {
    const field = value => ({ value, addEventListener(event, handler) { this[event] = handler; } });
    const name = field('Dovoz'), amount = field('12'), currency = field('EUR');
    const form = { elements: { surcharge_name: name, surcharge_net: amount, currency }, addEventListener() {} };
    const document = {
        querySelector: selector => ({
            '[data-product-form]': form, '[data-product-parameters]': { querySelectorAll: () => [] },
            '#surcharge-types': { dataset: { prices: '{"Dovoz":{"EUR":50}}' } },
        })[selector],
        getElementById: () => field(''),
    };
    const source = readFileSync(new URL('../../public/js/product-parameters.js', `file://${__filename}`), 'utf8');
    vm.runInNewContext(source, { document });
    assert.equal(amount.value, '12');
    name.input();
    assert.equal(amount.value, '50');
    currency.value = 'USD';
    currency.change();
    assert.equal(amount.value, '');
    amount.value = '42';
    amount.input();
    name.value = 'Vlastný druh';
    name.input();
    assert.equal(amount.value, '42');
});

test('browser validation explains missing fields and clears the message when corrected', () => {
    const listeners = {};
    const form = {
        addEventListener(name, callback, capture) { listeners[name] = { callback, capture }; },
    };
    const container = { querySelectorAll: () => [] };
    const category = { value: 'hinges', addEventListener() {} };
    const document = {
        querySelector(selector) {
            if (selector === '[data-product-parameters]') return container;
            if (selector === '[data-product-form]') return form;
            return null;
        },
        getElementById: () => category,
        createElement: () => ({
            setAttribute(name, value) { this[name] = value; },
            remove() { this.removed = true; },
        }),
    };
    const source = readFileSync(new URL('../../public/js/product-parameters.js', `file://${__filename}`), 'utf8');
    vm.runInNewContext(source, { document });
    const field = {
        name: 'parameters[1]',
        labels: [{ textContent: 'Farba *' }],
        validity: { valueMissing: true, valid: false },
        insertAdjacentElement(position, message) { this.message = message; },
        setAttribute(name, value) { this[name] = value; },
        removeAttribute(name) { delete this[name]; },
    };
    assert.equal(listeners.invalid.capture, true);
    listeners.invalid.callback({ target: field });
    assert.equal(field.message.textContent, 'Produkt sa neuložil. Vyplňte povinný údaj: Farba.');
    assert.equal(field['aria-invalid'], 'true');
    field.validity = { valueMissing: false, valid: true };
    listeners.change.callback({ target: field });
    assert.equal(field.message.removed, true);
    assert.equal(field['aria-invalid'], undefined);
});
