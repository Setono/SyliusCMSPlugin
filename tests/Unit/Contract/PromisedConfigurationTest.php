<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Contract;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use Setono\SyliusCMSPlugin\DependencyInjection\Configuration;
use Setono\SyliusCMSPlugin\DependencyInjection\SetonoSyliusCMSExtension;
use Symfony\Component\Config\Definition\Processor;

/**
 * Pins the configuration docs/spec/extending.md promises, and the admin's grids and template events the extension
 * prepends to Sylius's config, so none can disappear unnoticed. PromisedSurfaceTest pins the rest. See "Configuration"
 * and "Admin" in docs/spec/extending.md
 */
final class PromisedConfigurationTest extends AbstractExtensionTestCase
{
    protected function getContainerExtensions(): array
    {
        return [new SetonoSyliusCMSExtension()];
    }

    /**
     * @test
     */
    public function it_keeps_every_promised_config_key_and_resource(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        foreach (PromisedSurface::CONFIG_KEYS as $path) {
            $node = $config;
            foreach (explode('.', $path) as $key) {
                self::assertIsArray($node, sprintf('The config key %s exists', $path));
                self::assertArrayHasKey($key, $node, sprintf('The config key %s exists', $path));
                $node = $node[$key];
            }
        }

        self::assertIsArray($config['resources'] ?? null);
        $resources = array_keys($config['resources']);
        sort($resources);
        $promised = PromisedSurface::RESOURCES;
        sort($promised);
        self::assertSame($promised, $resources);
    }

    /**
     * @test
     */
    public function it_keeps_the_promised_grids_with_their_fields_and_filters(): void
    {
        $this->load();

        $grids = [];
        foreach ($this->container->getExtensionConfig('sylius_grid') as $config) {
            self::assertIsArray($config);
            foreach ((array) ($config['grids'] ?? []) as $name => $grid) {
                $grids[$name] = $grid;
            }
        }

        foreach (PromisedSurface::GRIDS as $name => [$extends, $fields, $filters]) {
            self::assertArrayHasKey($name, $grids, sprintf('The grid %s exists', $name));
            $grid = $grids[$name];
            self::assertIsArray($grid);
            self::assertSame($extends, $grid['extends'] ?? null, sprintf('The grid %s extends %s', $name, (string) $extends));

            foreach ($fields as $field => $position) {
                self::assertSame($position, self::read($grid, 'fields', $field, 'position'), sprintf('The field %s of %s is at %d', $field, $name, $position));
            }

            foreach ($filters as $filter => $type) {
                self::assertSame($type, self::read($grid, 'filters', $filter, 'type'), sprintf('The filter %s of %s is of the type %s', $filter, $name, $type));
            }
        }
    }

    /**
     * @test
     */
    public function it_keeps_the_promised_template_events_and_their_blocks(): void
    {
        $this->load();

        $events = [];
        foreach ($this->container->getExtensionConfig('sylius_ui') as $config) {
            self::assertIsArray($config);
            foreach ((array) ($config['events'] ?? []) as $name => $event) {
                self::assertIsArray($event);
                $events[$name] = ($events[$name] ?? []) + (array) ($event['blocks'] ?? []);
            }
        }

        foreach (PromisedSurface::TEMPLATE_EVENTS as $name => $blocks) {
            foreach ($blocks as $block => $priority) {
                self::assertSame($priority, self::read($events, $name, $block, 'priority'), sprintf('The block %s of %s is at %d', $block, $name, $priority));
            }
        }

        [$event, $block] = PromisedSurface::SLOT_BLOCK;
        self::assertArrayHasKey($block, $events[$event] ?? [], sprintf('The stock slot\'s block %s is on %s', $block, $event));
    }

    /**
     * The value at the keys in nested arrays, or null when one isn't there
     */
    private static function read(mixed $value, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }

            $value = $value[$key];
        }

        return $value;
    }
}
