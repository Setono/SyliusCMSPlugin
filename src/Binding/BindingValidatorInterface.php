<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Binding;

use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Checks a binding on publish, as the plugin checks a bound field. A field type handler whose values hold bindings inside
 * them (InnerBindingFieldHandlerInterface) injects it to check them in its validate(). See "Field types" in
 * docs/spec/extending.md and "Bindings" in docs/spec/slots.md
 */
interface BindingValidatorInterface
{
    /**
     * Adds a violation to the context for a property the code doesn't have, of a type the field doesn't accept, without
     * a required parameter, or with a parameter its field type refuses. The binding's fallback isn't checked: it's what
     * the field would otherwise store, which the caller checks as it checks such a value. Whether the entry provides the
     * context the property needs, the plugin checks itself, for every binding the handler's bindings() gives
     *
     * @param list<BindingType> $accepts the binding types the field accepts where the binding is, among those its field type
     *                                  declares, which the handler reads with $field->fieldType()->bindable
     */
    public function validate(StoredBinding $binding, array $accepts, ExecutionContextInterface $context): void;
}
