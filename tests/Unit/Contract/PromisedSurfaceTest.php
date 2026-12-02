<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Contract;

use PHPUnit\Framework\TestCase;

/**
 * Pins what docs/spec/extending.md promises, so a promised type can't disappear or be marked @internal unnoticed, and
 * every other type in src/ is marked @internal, so new code chooses. The backward-compatibility check honours @internal.
 * See "How to read it" in docs/spec/README.md
 */
final class PromisedSurfaceTest extends TestCase
{
    private const NAMESPACE = 'Setono\\SyliusCMSPlugin\\';

    /**
     * @test
     */
    public function it_keeps_every_promised_type_and_marks_none_internal(): void
    {
        foreach (PromisedSurface::TYPES as $type) {
            $class = self::NAMESPACE . $type;
            self::assertTrue(
                class_exists($class) || interface_exists($class) || trait_exists($class) || enum_exists($class),
                sprintf('The promised type %s exists', $class),
            );
            self::assertFalse(self::isInternal(new \ReflectionClass($class)), sprintf('The promised type %s isn\'t marked @internal', $class));
        }
    }

    /**
     * @test
     */
    public function it_lists_each_promised_type_once(): void
    {
        self::assertSame(array_values(array_unique(PromisedSurface::TYPES)), PromisedSurface::TYPES);
    }

    /**
     * @test
     */
    public function it_marks_every_type_it_does_not_promise_internal(): void
    {
        $promised = array_flip(PromisedSurface::TYPES);
        $unmarked = [];
        foreach (self::types() as $type) {
            if (!isset($promised[$type]) && !self::isInternal(new \ReflectionClass(self::NAMESPACE . $type))) {
                $unmarked[] = $type;
            }
        }

        self::assertSame([], $unmarked, 'Every type in src/ is promised in docs/spec/extending.md, and listed in PromisedSurface, or marked @internal');
    }

    /**
     * Every type in src/, relative to the plugin's namespace, one per file as PSR-4 names it
     *
     * @return list<string>
     */
    private static function types(): array
    {
        $src = dirname(__DIR__, 3) . '/src/';
        $types = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            $path = substr($file->getPathname(), strlen($src));
            if ('php' !== $file->getExtension() || str_starts_with($path, 'Resources/')) {
                continue;
            }

            $types[] = str_replace('/', '\\', substr($path, 0, -4));
        }
        sort($types);

        return $types;
    }

    /**
     * @param \ReflectionClass<object>|\ReflectionMethod|\ReflectionProperty|\ReflectionClassConstant $reflection
     */
    private static function isInternal(\ReflectionClass|\ReflectionMethod|\ReflectionProperty|\ReflectionClassConstant $reflection): bool
    {
        $docComment = $reflection->getDocComment();

        return false !== $docComment && 1 === preg_match('/^\s*\*\s*@internal\b/m', $docComment);
    }
}
