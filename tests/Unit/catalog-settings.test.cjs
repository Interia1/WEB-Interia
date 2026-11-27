const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');
const source = readFileSync(new URL('../../public/js/catalog-settings.js', `file://${__filename}`), 'utf8');

test('filter visibility warnings follow type, options, range and display settings', () => {
    const field = values => ({
        ...values,
        handlers: {},
        addEventListener(event, callback) { this.handlers[event] = callback; },
    });
    const type = field({ value: 'number' });
    const range = field({ checked: false });
    const filterable = field({ checked: true });
    const options = field({ value: '' });
    const rangeOption = {};
    const numberWarning = {};
    const selectWarning = {};
    const fields = {
        '[data-range-filter-option]': rangeOption,
        'input[name="range_filterable"]': range,
        'input[name="filterable"]': filterable,
        'textarea[name="options_text"]': options,
        '[data-filter-warning="number"]': numberWarning,
        '[data-filter-warning="select"]': selectWarning,
    };
    type.closest = () => ({ querySelector: selector => fields[selector] });
    const classes = new Set();
    const form = field({
        elements: { type },
        classList: { add: name => classes.add(name), remove: name => classes.delete(name) },
        matches: selector => selector === ':hover',
    });
    const settings = {
        querySelectorAll: () => [form],
        addEventListener() {},
    };
    vm.runInNewContext(source, {
        document: { querySelector: () => settings },
        window: { addEventListener() {} },
    });

    assert.equal(numberWarning.hidden, false);
    range.checked = true;
    range.handlers.change();
    assert.equal(numberWarning.hidden, true);
    range.checked = false;
    filterable.checked = false;
    filterable.handlers.change();
    assert.equal(numberWarning.hidden, true);
    filterable.checked = true;
    type.value = 'select';
    type.handlers.change();
    assert.equal(rangeOption.hidden, true);
    assert.equal(numberWarning.hidden, true);
    assert.equal(selectWarning.hidden, false);
    options.value = '  0  ';
    options.handlers.input();
    assert.equal(selectWarning.hidden, true);
    options.value = ' \n ';
    options.handlers.input();
    assert.equal(selectWarning.hidden, false);
    type.value = 'boolean';
    type.handlers.change();
    assert.equal(selectWarning.hidden, true);
    form.handlers.input();
    form.handlers.focusout();
    assert.equal(classes.has('is-edited'), true);
    form.handlers.pointerleave();
    assert.equal(classes.has('is-edited'), false);
    assert.equal(classes.has('pointer-left'), true);
});

test('saving a filter prevents navigation and reports the result in place', async () => {
    const heading = { textContent: 'Farba' };
    const status = { classList: { remove() {}, add() {} } };
    let submit;
    const settings = {
        querySelectorAll: () => [],
        addEventListener(event, handler) { if (event === 'submit') submit = handler; },
    };
    let busy = false;
    const form = {
        action: '/filter/1', matches: () => true, hasAttribute: () => busy,
        setAttribute() { busy = true; }, removeAttribute() { busy = false; },
        querySelector: selector => selector === '[data-save-status]' ? status : heading,
    };
    let success = true;
    vm.runInNewContext(source, {
        document: { querySelector: () => settings }, window: { addEventListener() {} },
        FormData: class {},
        fetch: async () => ({
            ok: success, headers: { get: () => 'application/json' },
            json: async () => success ? { message: 'Uložené', name: 'Odtieň' } : { errors: { name: ['Neplatný názov'] } },
        }),
    });
    let prevented = 0;
    const event = { target: form, preventDefault() { prevented++; } };
    await submit(event);
    assert.equal(heading.textContent, 'Odtieň');
    assert.equal(status.textContent, 'Uložené');
    success = false;
    await submit(event);
    assert.match(status.textContent, /Neplatný názov/);
    assert.equal(prevented, 2);
    assert.equal(busy, false);
});
