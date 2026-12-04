# Adding a field type and its field control

A [field type](../../GLOSSARY.md#content-structure) is a pair, like a Symfony constraint and its validator: an attribute
class that fields are declared with, and a handler service that describes, checks and hydrates its values. Editors fill
a field of a project's own field type in its [field control](../../GLOSSARY.md#content-structure), a custom element the
builder loads from the project's script.

Use the shipped field types when they fit ([Shipped field types](../spec/extending.md#shipped-field-types)): a block type
made of them needs no JavaScript. This guide adds a star rating, from 1 to 5.

## The attribute

```php
// src/CMS/Field/Rating.php
namespace App\CMS\Field;

use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Field\Field;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
#[FieldType(code: 'app_rating', translatable: false, bindable: [], control: 'app-rating')]
final class Rating extends Field
{
    public function __construct(
        string $label,
        public readonly int $max = 5,
        ?string $help = null,
        bool $required = false,
    ) {
        parent::__construct($label, $help, $required);
    }
}
```

- **It extends `Setono\SyliusCMSPlugin\Field\Field`**, whose options are `label`, `help`, `required` and `translatable`.
  Its own options, such as `max`, are public readonly properties.
- **`#[FieldType]`** declares its `code`, unique and never changed once content uses it, whether its fields are
  `translatable` by default, which [binding types](bindable-properties.md) it accepts (`bindable`, a list of
  `BindingType` cases, empty for none) and its field control's tag name (`control`), which is required for a project's
  own field type.
- **The handler** is the service whose id is the attribute's class name plus `Handler`, here
  `App\CMS\Field\RatingHandler`. Override `handledBy()` to name another.

## The handler

```php
// src/CMS/Field/RatingHandler.php
namespace App\CMS\Field;

use Setono\SyliusCMSPlugin\Field\Field;
use Setono\SyliusCMSPlugin\Field\FitCheckingFieldHandlerInterface;
use Setono\SyliusCMSPlugin\Field\HydrationContext;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Stores a rating as a whole number from 1 to the field's max
 */
final class RatingHandler implements FitCheckingFieldHandlerInterface
{
    public function schema(Field $field): array
    {
        return [
            'type' => 'integer',
            'minimum' => 1,
            'maximum' => self::max($field),
            // What the field control reads from .field['x-cms-options']
            'x-cms-options' => ['max' => self::max($field)],
        ];
    }

    public function hydrate(Field $field, mixed $value, HydrationContext $context): ?int
    {
        return $this->fits($field, $value) ? $value : null;
    }

    public function references(Field $field, mixed $value): iterable
    {
        return [];
    }

    public function validate(Field $field, mixed $value, ExecutionContextInterface $context): void
    {
        if (null !== $value && !$this->fits($field, $value)) {
            $context->buildViolation('app.cms.rating.out_of_range')
                ->setParameter('%max%', (string) self::max($field))
                ->addViolation()
            ;
        }
    }

    /**
     * @phpstan-assert-if-true int $value
     */
    public function fits(Field $field, mixed $value): bool
    {
        return is_int($value) && $value >= 1 && $value <= self::max($field);
    }

    private static function max(Field $field): int
    {
        return $field instanceof Rating ? $field->max : 5;
    }
}
```

| Method | Does |
| --- | --- |
| `schema()` | The JSON Schema of one value, one locale's for a translatable field. The plugin adds the `x-cms-*` keywords the builder reads, such as the label, and the handler adds its own options in `x-cms-options`. |
| `hydrate()` | Turns a stored value into what templates get, lazily. `null` means it's missing, also for a stored value that doesn't fit. Records it refers to are in `$context->references`, loaded before rendering. |
| `references()` | The records a value refers to, as `Setono\SyliusCMSPlugin\Field\Reference`s, such as `new Reference('media_item', $uuid, true)`. They're loaded with every other reference on the page, kept in the media usage index, and brought along by an export when the third argument says it depends on them. |
| `validate()` | Adds a violation for a value that doesn't fit, which refuses the publish. Messages are in the `validators` domain. |
| `fits()` | Whether a stored value fits the field type, from `FitCheckingFieldHandlerInterface`, which is optional ([below](#taking-part-in-the-plugins-checks)). |

Autoconfiguration tags a service that implements `FieldHandlerInterface`, so the handler can take dependencies, such as
the translator to translate its field control's own strings into `x-cms-options`.

## The field control

A field control is a custom element. The builder sets four properties on it, and listens for a `cms-change` event:

```js
// public/cms/rating.js
class RatingControl extends HTMLElement {
    #value = null;
    #field = null;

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

    // A rating is the same in every locale, and needs nothing of the builder
    locale = null;
    builder = null;

    connectedCallback() {
        this.#render();
    }

    #render() {
        if (!this.isConnected || this.#field === null) {
            return;
        }

        const select = document.createElement('select');
        select.setAttribute('aria-label', this.#field['x-cms-label']);
        select.append(new Option('–', ''));
        for (let stars = 1; stars <= (this.#field['x-cms-options']?.max ?? 5); stars++) {
            select.append(new Option('★'.repeat(stars), String(stars)));
        }
        select.value = this.#value === null ? '' : String(this.#value);
        select.addEventListener('change', () => {
            this.#value = select.value === '' ? null : Number(select.value);
            this.dispatchEvent(new CustomEvent('cms-change', { bubbles: true, detail: { value: this.#value } }));
        });

        this.replaceChildren(select);
    }
}

customElements.define('app-rating', RatingControl);
```

- **`.value`** is the stored value, the current locale's for a translatable field, or `null`. **`.field`** is the
  field's schema, with its label in `x-cms-label` and the handler's options in `x-cms-options`. **`.locale`** is the
  locale being edited, and **`.builder`** has `search(kind, query)`, `pickMedia({kinds, multiple})` and
  `trans(key, params)`.
- **Dispatch a bubbling `cms-change` event** with the new value in `detail.value` whenever it changes. `null`, `''` or
  `[]` removes the value. The builder doesn't set back a value the element just gave it, so the element keeps its focus.

Load the script in the builder, as an asset path that Symfony's `asset()` resolves:

```yaml
# config/packages/setono_sylius_cms.yaml
setono_sylius_cms:
    builder:
        scripts: ['cms/rating.js']
```

Scripts load as ES modules before the builder app, in the order listed. A project whose build versions its files lists
the asset path its manifest knows, such as `build/app/cms/controls.js`.

## Using it

```php
// src/CMS/Block/Review.php
namespace App\CMS\Block;

use App\CMS\Field\Rating;
use Setono\SyliusCMSPlugin\Attribute\BlockType;
use Setono\SyliusCMSPlugin\Field\Textarea;

#[BlockType(code: 'app_review', label: 'app.cms.block_type.review', template: 'cms/block/review.html.twig')]
final class Review
{
    #[Textarea(label: 'app.cms.field.quote')]
    public ?string $quote = null;

    #[Rating(label: 'app.cms.field.rating', required: true)]
    public ?int $rating = null;
}
```

```twig
{# templates/cms/block/review.html.twig #}
{% set rating = cms_value(block, 'rating') %}
<figure class="app-review{{ view.styleClass ? ' ' ~ view.styleClass }}">
    {% if rating is not null %}
        <p class="app-review__rating" role="img" aria-label="{{ rating }}">{% for star in 1..rating %}★{% endfor %}</p>
    {% endif %}
    <blockquote>{{ cms_field(block, 'quote') }}</blockquote>
</figure>
```

The container build checks every field type that the block types, layouts, content types, sources and condition kinds
use: a code used twice, a code that isn't `^[a-z][a-z0-9_]*$`, and a project's own field type without a valid `control`
fail it.

## Taking part in the plugin's checks

Three optional interfaces, in `Setono\SyliusCMSPlugin\Field`, let a handler say more about its values. Each extends
`FieldHandlerInterface`, so the handler implements them in its place.

**Whether a value fits.** A value that doesn't fit its field type counts as missing, and the admin flags it as an error,
which `setono:cms:lint` reports. Without `FitCheckingFieldHandlerInterface`, a value fits when its JSON type is the
schema's, so any integer would be a rating. The rating handler implements it, so a 7 is flagged.

`fits()` gets one value that isn't missing. `validate()` still refuses a value that doesn't fit, with a message saying
why, and `hydrate()` still gives `null` for it. A value that renders but that publish should refuse fits, as a Number
field's number outside its range does.

**Whether a value holds nothing.** `null`, `''` and `[]` are missing. A field type whose values are objects can hold
nothing in another shape, such as an empty rich text document. `EmptinessCheckingFieldHandlerInterface::isEmpty()` says
so, and such a value counts as missing: a required field refuses it, and a translatable field falls back past it. The
test application's opening hours call a week without hours or a photo empty:

```php
public function isEmpty(Field $field, mixed $value): bool
{
    return ['days' => []] === $value;
}
```

**What's saved.** `SanitizingFieldHandlerInterface::sanitize()` cleans up each value the builder's autosave saves, such
as rich text dropping what its schema doesn't have. The opening hours leave out a day without hours and keep the
photo's UUID in lowercase. A draft saves even when it's invalid, so give back a value you can't clean up as it is, and
let publish refuse it:

```php
public function sanitize(Field $field, mixed $value): mixed
{
    if (!$this->fits($field, $value)) {
        return $value;
    }

    if (isset($value['days'])) {
        $value['days'] = array_filter($value['days'], static fn (mixed $hours): bool => null !== $hours && ['opens' => '', 'closes' => ''] !== $hours);
    }

    if (isset($value['photo'])) {
        $value['photo'] = strtolower($value['photo']);
    }

    return $value;
}
```

A handler whose values hold bindings inside them implements one more, `InnerBindingFieldHandlerInterface`
([Bindings inside a value](#bindings-inside-a-value)). A link target has optional interfaces of its own, which every
Link field and rich text use ([Adding a link target](link-targets.md)).

## Bindings inside a value

A field of a bindable field type, such as Text, can show a [binding](bindable-properties.md) as its whole value: the
builder puts ⚡ beside it. A field type whose values are objects can hold a binding in one part of the value instead, as
a Link holds one in its `ref` and keeps its own label. Its handler implements
`Setono\SyliusCMSPlugin\Field\InnerBindingFieldHandlerInterface`, resolves the binding when it hydrates the value and
checks it on publish, and its field control lets the editor bind that part. This adds a fact, a label and its value,
such as "Material: Cotton", whose value can show a property of the page's product instead.

```php
// src/CMS/Field/Fact.php
namespace App\CMS\Field;

use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Binding\BindingType;
use Setono\SyliusCMSPlugin\Field\Field;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
#[FieldType(code: 'app_fact', translatable: true, bindable: [BindingType::Text, BindingType::Number], control: 'app-fact')]
final class Fact extends Field
{
}
```

`bindable` lists the binding types any part of the value accepts. The handler reads them from the field it's given,
`$field->fieldType()->bindable`, so they're declared in one place. It gets one value at a time, a translatable
field's value in one locale, such as `{"label": "Price", "value": "Ask us"}`. A bound value holds a binding in place of
its `value`, whose fallback is what it would otherwise hold:
`{"label": "Price", "value": {"$bind": "product.price", "$params": {}, "$fallback": "Ask us"}}`.

```php
// src/CMS/Field/FactHandler.php
namespace App\CMS\Field;

use App\CMS\Value\Fact as FactValue;
use Setono\SyliusCMSPlugin\Binding\BindingResolverInterface;
use Setono\SyliusCMSPlugin\Binding\BindingValidatorInterface;
use Setono\SyliusCMSPlugin\Binding\StoredBinding;
use Setono\SyliusCMSPlugin\Field\Field;
use Setono\SyliusCMSPlugin\Field\HydrationContext;
use Setono\SyliusCMSPlugin\Field\InnerBindingFieldHandlerInterface;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class FactHandler implements InnerBindingFieldHandlerInterface
{
    public function __construct(
        private BindingResolverInterface $bindings,
        private BindingValidatorInterface $bindingValidator,
        private TranslatorInterface $translator,
    ) {
    }

    public function schema(Field $field): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'label' => ['type' => 'string'],
                // A text, or a binding in its place
                'value' => ['oneOf' => [['type' => 'string'], ['type' => 'object', 'required' => [StoredBinding::BIND, StoredBinding::PARAMS, StoredBinding::FALLBACK]]]],
            ],
            'required' => ['label', 'value'],
            'additionalProperties' => false,
            // The field control's own strings, translated in the admin user's locale. It takes the builder's own strings,
            // such as "Fallback", from .builder.trans()
            'x-cms-options' => [
                'strings' => [
                    'label' => $this->translator->trans('app.cms.fact.label'),
                    'value' => $this->translator->trans('app.cms.fact.value'),
                ],
            ],
        ];
    }

    public function hydrate(Field $field, mixed $value, HydrationContext $context): ?FactValue
    {
        if (!self::isFact($value)) {
            return null;
        }

        // The property's value, or the fallback when it's empty, such as on a page without a product
        $binding = StoredBinding::fromValue($value['value']);
        $shown = null === $binding ? $value['value'] : $this->bindings->resolve($binding, $field->fieldType()->bindable, $context) ?? $binding->fallback;

        return is_string($shown) || is_int($shown) || is_float($shown) ? new FactValue($value['label'], (string) $shown) : null;
    }

    public function bindings(Field $field, mixed $value): iterable
    {
        $binding = is_array($value) ? StoredBinding::fromValue($value['value'] ?? null) : null;

        return null === $binding ? [] : [$binding];
    }

    public function references(Field $field, mixed $value): iterable
    {
        return [];
    }

    public function validate(Field $field, mixed $value, ExecutionContextInterface $context): void
    {
        if (null === $value) {
            return;
        }

        if (!self::isFact($value)) {
            $context->buildViolation('app.cms.fact.invalid')->addViolation();

            return;
        }

        $binding = StoredBinding::fromValue($value['value']);
        if (null !== $binding) {
            $this->bindingValidator->validate($binding, $field->fieldType()->bindable, $context);
        }
    }

    /**
     * A label, and a text or a binding whose fallback is a text or null, and nothing else
     *
     * @phpstan-assert-if-true array{label: string, value: string|array<string, mixed>} $value
     */
    private static function isFact(mixed $value): bool
    {
        if (!is_array($value) || !is_string($value['label'] ?? null) || [] !== array_diff(array_keys($value), ['label', 'value'])) {
            return false;
        }

        $shown = $value['value'] ?? null;
        if (!StoredBinding::isBinding($shown)) {
            return is_string($shown);
        }

        $binding = StoredBinding::fromValue($shown);

        return null !== $binding && (null === $binding->fallback || is_string($binding->fallback));
    }
}
```

| Method | Does |
| --- | --- |
| `bindings()` | The bindings a value holds, as `StoredBinding`s. The plugin checks them as it checks a bound field's: publish refuses one of a property whose context the entry doesn't provide, such as the product's price on a page, and the admin flags one of a property the code no longer has. |
| `BindingResolverInterface::resolve()` | The property's value, for the binding types the part of the value accepts, or `null` when it's empty: the page has no product, a guest has no first name, or the property is gone. The handler shows the fallback then. |
| `BindingValidatorInterface::validate()` | Refuses a property the code doesn't have, one of a type the part doesn't accept, and a missing or unfitting parameter. The handler checks the fallback itself, as it checks a value that isn't bound. |

Inject both services by their interfaces, as autowiring does. `StoredBinding::fromValue()` reads a binding from a stored
value, and gives `null` for anything else, so a text value and a binding never get mixed up.

The field control binds the value with `.builder.bindableProperties()`, which lists the properties that fit here, as
`[{binding, label, type}]`: of the field's binding types, whose context the entry provides or the snippet declares.
The builder sets `.builder` again when that changes, such as when a snippet declares a product, so a control that
renders in its `builder` setter keeps its list current. Store the property picked as a binding, and what was typed as
its fallback:

```js
// public/cms/fact.js, inside the custom element's class
#change() {
    const property = this.#shows.value; // a <select> of this.builder.bindableProperties(), or '' for the typed value
    const typed = this.#valueInput.value;
    const value = property === '' ? typed : { $bind: property, $params: {}, $fallback: typed === '' ? null : typed };

    this.#value = { label: this.#labelInput.value, value };
    this.dispatchEvent(new CustomEvent('cms-change', { bubbles: true, detail: { value: this.#value } }));
}
```

Properties with parameters, such as `product.attribute`, aren't listed, since a field control has no way to fill them
in. `.builder.trans('setono_sylius_cms.builder.binding.fallback')` and `'setono_sylius_cms.builder.binding.pick'` give
the builder's own words for "Fallback" and "Show instead".

## A list of your own records

A list of your own records, such as your brands, hand-picked or filled by a source, extends
`Setono\SyliusCMSPlugin\Field\ListField` instead of `Field`. It takes the options of the shipped Products field, `max`,
`sources` and `limit`, and the plugin's list field handler stores, validates and hydrates it, so it needs no handler of
its own. It says which records it lists:

```php
// src/CMS/Field/Brands.php
namespace App\CMS\Field;

use App\Entity\Brand;
use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Field\ListField;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
#[FieldType(code: 'app_brands', control: 'app-brands')]
final class Brands extends ListField
{
    public function itemType(): string
    {
        return 'app_brand';
    }

    public function itemClass(): string
    {
        return Brand::class;
    }
}
```

- **`itemType()`** is the reference type of the codes an editor picks, which a reference type loader loads.
- **`itemClass()`** is what it lists: a hand-picked item shows only when it's an instance of it, and a source fills it
  when the source's `of` is that class or a class that extends or implements it.
- **Its field control** gets `max`, `sources` (the codes of the sources the field offers) and `limit` in
  `.field['x-cms-options']`, and stores a list of codes, or `{"$source": code, "$params": {…}, "$limit": n}`.

The records load through a reference type loader, a service that the `AsReferenceTypeLoader` attribute registers
under the type:

```php
// src/CMS/Reference/BrandReferenceTypeLoader.php
namespace App\CMS\Reference;

use App\Entity\Brand;
use App\Repository\BrandRepository;
use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

#[AsReferenceTypeLoader(type: 'app_brand', of: Brand::class, by: 'code')]
final class BrandReferenceTypeLoader implements ReferenceTypeLoaderInterface
{
    public function __construct(private readonly BrandRepository $brands)
    {
    }

    public function load(array $ids, RenderContext $context): array
    {
        $brands = [];
        foreach ($this->brands->findBy(['code' => $ids, 'enabled' => true]) as $brand) {
            $brands[$brand->getCode()] = $brand;
        }

        return $brands;
    }

    public function existing(array $ids): array
    {
        return array_map(static fn (Brand $brand): string => $brand->getCode(), $this->brands->findBy(['code' => $ids]));
    }
}
```

- **`load()`** gives the records the shopper may see, by code, with one query. The plugin calls it once for all the
  codes of the type a tree shows before it renders, those in the trees of the snippets it shows included.
- **`existing()`** gives the codes of the records that exist at all. A code it leaves out is a broken reference, an
  error the admin flags and `setono:cms:lint` reports.
- **`of` and `by`** name the class of the records and the field codes name them by. Deleting a brand, or changing its
  code, counts the entries that name it again, as deleting a product does.

The broken reference's message names the type by a translation of yours:

```yaml
# translations/messages.en.yaml
setono_sylius_cms:
    reference_type:
        app_brand: a brand
```

## More

The test application's opening hours field type stores an object with a media item in it, translates its field
control's strings, picks the media item with `.builder.pickMedia()`, and implements all three optional interfaces:
`tests/Application/Field/OpeningHours.php`, `OpeningHoursHandler.php` and `tests/Application/public/cms/opening-hours.js`.
Its fact field type binds its value as above: `tests/Application/Field/Fact.php`, `FactHandler.php` and
`tests/Application/public/cms/fact.js`. The test suite's brands are a list of a project's own records:
`tests/Functional/Fixture/Brands.php` and `BrandReferenceTypeLoader.php`. The full contract is in
[Field types](../spec/extending.md#field-types),
[Field controls](../spec/extending.md#field-controls),
[Bindings inside values](../spec/extending.md#bindings-inside-values),
[A list field of a project's records](../spec/extending.md#a-list-field-of-a-projects-records) and
[Reference types](../spec/extending.md#reference-types).
