<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Field;

/**
 * A field type handler that tells whether a stored value fits its field type, such as a number in a Text field, which
 * doesn't. A value that doesn't fit counts as missing ("Values that don't fit" in docs/spec/content-model.md): the admin
 * flags it, setono:cms:lint reports it, and a translatable field falls back past it. The handler's own validate()
 * refuses it on publish, and its hydrate() makes null of it. Optional: for a handler without it, a value fits when its
 * JSON type is the one its schema's "type" names. See "Adding a field type" in docs/spec/extending.md
 */
interface FitCheckingFieldHandlerInterface extends FieldHandlerInterface
{
    /**
     * Whether the value fits the field type. A value that renders but that publish refuses, such as a number out of its
     * field's range, fits
     *
     * @param mixed $value one stored value that isn't missing, which for a translatable field is one locale's value
     */
    public function fits(Field $field, mixed $value): bool;
}
