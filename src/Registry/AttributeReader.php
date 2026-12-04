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
        foreach ((new \ReflectionClass($class))->getAttributes(BlockType::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function upgrader(string $class): ?AsUpgrader
    {
        foreach ((new \ReflectionClass($class))->getAttributes(AsUpgrader::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function conditionKind(string $class): ?AsConditionKind
    {
        foreach ((new \ReflectionClass($class))->getAttributes(AsConditionKind::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function contextResolver(string $class): ?AsContextResolver
    {
        foreach ((new \ReflectionClass($class))->getAttributes(AsContextResolver::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function bindableProperty(string $class): ?AsBindableProperty
    {
        foreach ((new \ReflectionClass($class))->getAttributes(AsBindableProperty::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function linkTarget(string $class): ?AsLinkTarget
    {
        foreach ((new \ReflectionClass($class))->getAttributes(AsLinkTarget::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function problemKind(string $class): ?AsProblemKind
    {
        foreach ((new \ReflectionClass($class))->getAttributes(AsProblemKind::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function referenceTypeLoader(string $class): ?AsReferenceTypeLoader
    {
        foreach ((new \ReflectionClass($class))->getAttributes(AsReferenceTypeLoader::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function source(string $class): ?AsSource
    {
        foreach ((new \ReflectionClass($class))->getAttributes(AsSource::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function layout(string $class): ?Layout
    {
        foreach ((new \ReflectionClass($class))->getAttributes(Layout::class) as $attribute) {
            return $attribute->newInstance();
        }

        return null;
    }

    /**
     * @param class-string $class
     */
    public static function contentType(string $class): ?ContentType
    {
        for ($reflection = new \ReflectionClass($class); false !== $reflection; $reflection = $reflection->getParentClass()) {
            foreach ($reflection->getAttributes(ContentType::class) as $attribute) {
                return $attribute->newInstance();
            }
        }

        return null;
    }
}
