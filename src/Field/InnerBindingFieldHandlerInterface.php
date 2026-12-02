<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Field;

use Setono\SyliusCMSPlugin\Binding\StoredBinding;

/**
 * A field type handler whose values hold their bindings inside them, as a Link's ref and rich text's tokens do, rather
 * than as the whole value. The plugin then leaves a field of its type to its handler, which resolves its bindings in
 * hydrate() with BindingResolverInterface and checks them in validate() with BindingValidatorInterface, and never reads
 * its value as a binding. The plugin reads the bindings a value holds from bindings(), for the context check on publish
 * and the admin's problems. See "Field types" in docs/spec/extending.md and "Bindings" in docs/spec/slots.md
 */
interface InnerBindingFieldHandlerInterface extends FieldHandlerInterface
{
    /**
     * The bindings the value holds, such as a bound Link's ref or the tokens in rich text, or none for a value that
     * doesn't fit
     *
     * @param mixed $value one value, which for a translatable field is one locale's value
     *
     * @return iterable<StoredBinding>
     */
    public function bindings(Field $field, mixed $value): iterable;
}
