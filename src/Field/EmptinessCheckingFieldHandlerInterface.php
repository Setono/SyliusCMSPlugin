<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Field;

/**
 * A field type handler whose values can be there and still hold nothing, such as an empty rich text document. Such a
 * value counts as missing, as null, '' and [] do: it isn't hydrated, a translatable field falls back past it, a required
 * field refuses it on publish, and it leaves its locale untranslated. The plugin asks without hydrating the value, as
 * hydrating needs a render context. Optional: a handler without it has no other missing values. See "Adding a field
 * type" in docs/spec/extending.md
 */
interface EmptinessCheckingFieldHandlerInterface extends FieldHandlerInterface
{
    /**
     * Whether the value holds nothing
     *
     * @param mixed $value one stored value, which for a translatable field is one locale's value. Never null, '' or [],
     *                     which are missing anyway, but it may be a value that doesn't fit
     */
    public function isEmpty(Field $field, mixed $value): bool;
}
