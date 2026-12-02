<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Binding;

use Setono\SyliusCMSPlugin\Field\HydrationContext;

/**
 * Resolves a binding against the host-page context, the channel or the customer, as the plugin resolves a bound field.
 * A field type handler whose values hold bindings inside them (InnerBindingFieldHandlerInterface) injects it to resolve
 * them when it hydrates a value. See "Field types" in docs/spec/extending.md and "Bindings" in docs/spec/slots.md
 */
interface BindingResolverInterface
{
    /**
     * The bound property's value, as a field that accepts these binding types takes it: a number in a field that
     * accepts text is given as its string. Null when it's empty: the code no longer has the property, the field doesn't
     * accept its type, the page doesn't have its context key's object (a guest has no customer), or the property gives
     * null or ''. Then the binding's fallback is the caller's to show
     *
     * @param list<BindingType> $accepts the binding types the field accepts where the binding is, among those its field type
     *                                  declares, which the handler reads with $field->fieldType()->bindable
     */
    public function resolve(StoredBinding $binding, array $accepts, HydrationContext $context): string|int|float|null;
}
