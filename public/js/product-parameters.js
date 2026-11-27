(() => {
    const container = document.querySelector('[data-product-parameters]');
    const category = document.getElementById('category');
    if (!container || !category) return;

    const form = document.querySelector('[data-product-form]');
    if (form) {
        const types = document.querySelector('#surcharge-types');
        if (types) {
            const prices = new Map(Object.entries(JSON.parse(types.dataset.prices)));
            const { surcharge_name: name, surcharge_net: amount, currency } = form.elements;
            let suggested = null;
            const suggest = () => {
                const price = prices.get(name.value)?.[currency.value.trim().toUpperCase()];
                if (price != null) {
                    amount.value = String(price);
                    suggested = amount.value;
                } else if (suggested !== null && amount.value === suggested) {
                    amount.value = '';
                    suggested = null;
                }
            };
            name.addEventListener('input', suggest);
            currency.addEventListener('change', suggest);
            amount.addEventListener('input', () => { suggested = null; });
        }
        const messages = new WeakMap();
        form.addEventListener('invalid', event => {
            const field = event.target;
            let message = messages.get(field);
            if (!message) {
                message = document.createElement('span');
                message.className = 'd-block small text-danger';
                message.setAttribute('role', 'alert');
                field.insertAdjacentElement('afterend', message);
                messages.set(field, message);
            }
            const label = field.labels?.[0]?.textContent.trim().replace(/\s*\*$/, '') || field.name;
            message.textContent = field.validity.valueMissing
                ? `Produkt sa neuložil. Vyplňte povinný údaj: ${label}.`
                : `Produkt sa neuložil. ${label}: ${field.validationMessage}`;
            field.setAttribute('aria-invalid', 'true');
        }, true);
        const clearValidMessage = event => {
            const field = event.target;
            const message = messages.get(field);
            if (!message || !field.validity.valid) return;
            message.remove();
            messages.delete(field);
            field.removeAttribute('aria-invalid');
        };
        form.addEventListener('input', clearValidMessage);
        form.addEventListener('change', clearValidMessage);
    }

    const update = () => {
        container.querySelectorAll('[data-parameter-category]').forEach(fieldset => {
            const active = fieldset.dataset.parameterCategory === category.value;
            fieldset.hidden = !active;
            fieldset.disabled = !active;
            if (active) {
                const label = document.getElementById('category_label');
                if (label) label.value = fieldset.dataset.categoryLabel;
            }
        });
    };
    category.addEventListener('input', update);
    category.addEventListener('change', update);
    document.querySelector('[data-select-products]')?.addEventListener('change', event => {
        document.querySelectorAll('input[name="product_ids[]"]').forEach(checkbox => {
            checkbox.checked = event.target.checked;
        });
    });
    update();
})();