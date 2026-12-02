/**
 * The field control of the test application's fact field type (tests/Application/Field/Fact.php), a field type whose
 * values hold a binding inside them, as a project writes one: a custom element, loaded as an ES module from
 * setono_sylius_cms.builder.scripts. The builder sets .value, .field, .locale and .builder on it, and it dispatches a
 * bubbling cms-change event with the new value in detail.value. See "Field controls" in docs/spec/extending.md
 *
 * One locale's value is {label: 'Material', value: 'Cotton'}, or with a binding in place of the value: {label: 'Price',
 * value: {$bind: 'product.price', $params: {}, $fallback: 'Ask us'}}, whose fallback is what the value would otherwise
 * be. It's null for none. The value can show one of the properties .builder.bindableProperties() lists instead.
 */
function isBinding(value) {
    return typeof value === 'object' && value !== null && typeof value.$bind === 'string';
}

class FactControl extends HTMLElement {
    #value = null;
    #field = null;
    #builder = null;
    #labelInput = document.createElement('input');
    #valueInput = document.createElement('input');
    #valueName = document.createElement('span');
    #shows = document.createElement('select');

    constructor() {
        super();
        for (const input of [this.#labelInput, this.#valueInput]) {
            input.type = 'text';
            input.addEventListener('input', () => this.#change());
        }
        this.#shows.addEventListener('change', () => this.#change());
    }

    get value() {
        return this.#value;
    }

    set value(value) {
        this.#value = value ?? null;
        this.#render();
    }

    get field() {
        return this.#field;
    }

    set field(field) {
        this.#field = field;
        this.#render();
    }

    // The builder gives the edited locale's value of a translatable field, so the locale isn't used
    locale = null;

    get builder() {
        return this.#builder;
    }

    set builder(builder) {
        this.#builder = builder;
        this.#render();
    }

    connectedCallback() {
        this.#render();
    }

    #render() {
        if (!this.isConnected || this.#field === null || this.#builder === null) {
            return;
        }

        const strings = this.#field['x-cms-options']?.strings ?? {};
        const stored = this.#value?.value ?? null;
        const binding = isBinding(stored) ? stored : null;

        this.#labelInput.value = this.#value?.label ?? '';
        this.#valueInput.value = (binding === null ? stored : binding.$fallback) ?? '';

        // What the value shows instead of what's typed: one of the properties that fit here, listed by the builder
        const offered = this.#builder.bindableProperties();
        this.#shows.replaceChildren(new Option('—', ''), ...offered.map(({ binding: property, label }) => new Option(label, property)));
        // A binding of a property that isn't offered here, such as one the code no longer has, stays shown
        if (binding !== null && !offered.some(({ binding: property }) => property === binding.$bind)) {
            this.#shows.append(new Option(binding.$bind, binding.$bind));
        }
        this.#shows.value = binding?.$bind ?? '';

        this.replaceChildren(
            this.#labelled(strings.label ?? 'Label', this.#labelInput),
            this.#labelled(this.#builder.trans('setono_sylius_cms.builder.binding.pick'), this.#shows),
            this.#labelled(this.#valueName, this.#valueInput),
        );
        this.#nameValue();
    }

    #labelled(name, control) {
        const label = document.createElement('label');
        label.style.display = 'flex';
        label.style.gap = '0.25rem';
        label.append(name, control);

        return label;
    }

    /** The value's input holds the value, or a bound value's fallback. */
    #nameValue() {
        const strings = this.#field['x-cms-options']?.strings ?? {};
        this.#valueName.textContent = this.#shows.value === '' ? (strings.value ?? 'Value') : this.#builder.trans('setono_sylius_cms.builder.binding.fallback');
    }

    /** Reads the fact from the inputs and tells the builder. What was typed is a bound value's fallback. */
    #change() {
        const label = this.#labelInput.value;
        const typed = this.#valueInput.value;
        const property = this.#shows.value;
        const kept = isBinding(this.#value?.value) && this.#value.value.$bind === property ? this.#value.value : null;
        const value = property === '' ? typed : { $bind: property, $params: kept?.$params ?? {}, $fallback: typed === '' ? null : typed };

        this.#value = label === '' && value === '' ? null : { label, value };
        this.dispatchEvent(new CustomEvent('cms-change', { bubbles: true, detail: { value: this.#value } }));
        // The builder doesn't set back a value the control just gave, so it names the value's input itself, and leaves
        // the inputs, and the focus, as they are
        this.#nameValue();
    }
}

customElements.define('app-fact', FactControl);
