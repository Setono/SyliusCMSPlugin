<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Field;

/**
 * A field type handler that cleans a value up before it's saved, such as rich text's, which drops what its schema
 * doesn't have. The builder's autosave hands it every value it saves of the field type: in a block, also one added with
 * its blocks, in the layout, in the entry's own fields, in a condition's parameters, and a binding's fallback. Optional:
 * a handler without it has its values saved as the builder sends them. See "Adding a field type" in
 * docs/spec/extending.md
 */
interface SanitizingFieldHandlerInterface extends FieldHandlerInterface
{
    /**
     * What's saved in the value's place. Invalid content saves, so a value it can't clean up, such as one that doesn't
     * fit, is given back as it is, for publish to refuse
     *
     * @param mixed $value one value, which for a translatable field is one locale's value
     */
    public function sanitize(Field $field, mixed $value): mixed;
}
