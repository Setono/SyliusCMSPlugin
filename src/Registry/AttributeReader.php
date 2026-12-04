<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Registry;

use Setono\SyliusCMSPlugin\Attribute\AsBindableProperty;
use Setono\SyliusCMSPlugin\Attribute\AsConditionKind;
use Setono\SyliusCMSPlugin\Attribute\AsContextResolver;
use Setono\SyliusCMSPlugin\Attribute\AsLinkTarget;
use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;
use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Attribute\AsSource;
use Setono\SyliusCMSPlugin\Attribute\AsUpgrader;
use Setono\SyliusCMSPlugin\Attribute\BlockType;
use Setono\SyliusCMSPlugin\Attribute\ContentType;
use Setono\SyliusCMSPlugin\Attribute\Layout;

/**
 * Reads the plugin's class attributes. A content type subclass keeps the shipped #[ContentType]:
 * the attribute is read from the nearest class in the hierarchy that has one
 *
 * @internal
 */
final class AttributeReader
{
    /**
     * @param class-string $class
     */
    public static function blockType(string $class): ?BlockType
    {
        return self::attribute(new \ReflectionClass($class), BlockType::class);
    }

    /**
     * @param class-string $class
     */
    public static function upgrader(string $class): ?AsUpgrader
    {
        return self::attribute(new \ReflectionClass($class), AsUpgrader::class);
    }

    /**
     * @param class-string $class
     */
    public static function conditionKind(string $class): ?AsConditionKind
    {
        return self::attribute(new \ReflectionClass($class), AsConditionKind::class);
    }

    /**
     * @param class-string $class
     */
    public static function contextResolver(string $class): ?AsContextResolver
    {
        return self::attribute(new \ReflectionClass($class), AsContextResolver::class);
    }

    /**
     * @param class-string $class
     */
    public static function bindableProperty(string $class): ?AsBindableProperty
    {
        return self::attribute(new \ReflectionClass($class), AsBindableProperty::class);
    }

    /**
     * @param class-string $class
     */
    public static function linkTarget(string $class): ?AsLinkTarget
    {
        return self::attribute(new \ReflectionClass($class), AsLinkTarget::class);
    }

    /**
     * @param class-string $class
     */
    public static function problemKind(string $class): ?AsProblemKind
    {
        return self::attribute(new \ReflectionClass($class), AsProblemKind::class);
    }

    /**
     * @param class-string $class
     */
    public static function referenceTypeLoader(string $class): ?AsReferenceTypeLoader
    {
        return self::attribute(new \ReflectionClass($class), AsReferenceTypeLoader::class);
    }

    /**
     * @param class-string $class
     */
    public static function source(string $class): ?AsSource
    {
        return self::attribute(new \ReflectionClass($class), AsSource::class);
    }

    /**
     * @param class-string $class
     */
    public static function layout(string $class): ?Layout
    {
        return self::attribute(new \ReflectionClass($class), Layout::class);
    }

    /**
     * @param class-string $class
     */
    public static function contentType(string $class): ?ContentType
    {
        for ($reflection = new \ReflectionClass($class); false !== $reflection; $reflection = $reflection->getParentClass()) {
            $contentType = self::attribute($reflection, ContentType::class);
            if (null !== $contentType) {
                return $contentType;
            }
        }

        return null;
    }

    /**
     * @template T of object
     *
     * @param \ReflectionClass<object> $class
     * @param class-string<T> $attribute
     *
     * @return T|null
     */
    private static function attribute(\ReflectionClass $class, string $attribute): ?object
    {
        foreach ($class->getAttributes($attribute) as $found) {
            return $found->newInstance();
        }

        return null;
    }
}
