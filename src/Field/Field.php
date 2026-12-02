<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Field;

use Setono\SyliusCMSPlugin\Attribute\FieldType;

/**
 * Every field attribute extends this class. See "Shipped field types" and "Adding a field type" in
 * docs/spec/extending.md
 */
abstract class Field
{
    /**
     * @param string $label a translation key
     * @param string|null $help a translation key
     * @param bool|null $translatable null means the field type's default
     */
    public function __construct(
        public readonly string $label,
        public readonly ?string $help = null,
        public readonly bool $required = false,
        public readonly ?bool $translatable = null,
    ) {
    }

    /**
     * The handler's service id. Defaults to the attribute's class name plus "Handler"
     */
    public function handledBy(): string
    {
        return static::class . 'Handler';
    }

    /**
     * Its field type, as the #[FieldType] of its class, or of the nearest parent class that has one, declares it, such
     * as the binding types a field of the type accepts, which a handler whose values hold bindings resolves and checks
     * them for
     *
     * @throws \LogicException when no class in its hierarchy carries #[FieldType], which the container build refuses
     */
    public function fieldType(): FieldType
    {
        for ($class = new \ReflectionClass($this); false !== $class; $class = $class->getParentClass()) {
            foreach ($class->getAttributes(FieldType::class) as $attribute) {
                return $attribute->newInstance();
            }
        }

        throw new \LogicException(sprintf('The field attribute %s must carry #[FieldType]', static::class));
    }
}
