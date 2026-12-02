<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Application\Field;

use Setono\SyliusCMSPlugin\Binding\BindingResolverInterface;
use Setono\SyliusCMSPlugin\Binding\BindingValidatorInterface;
use Setono\SyliusCMSPlugin\Binding\StoredBinding;
use Setono\SyliusCMSPlugin\Field\Field;
use Setono\SyliusCMSPlugin\Field\HydrationContext;
use Setono\SyliusCMSPlugin\Field\InnerBindingFieldHandlerInterface;
use Setono\SyliusCMSPlugin\Tests\Application\Value\Fact as FactValue;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Handles the test application's fact fields. One locale's stored value is {"label": "Material", "value": "Cotton"}, or
 * with a binding as its value: {"label": "Price", "value": {"$bind": "product.price", "$params": {}, "$fallback": "Ask
 * us"}}, whose fallback is what the value would otherwise store. The handler resolves the binding when it hydrates the
 * value, checks it on publish, and gives it to the plugin in bindings(), for the context check and the admin's problems.
 * A fact's value accepts the binding types the Fact field type declares, which the field gives
 */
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
