<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Contract;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use Setono\SyliusCMSPlugin\Admin\HubMenuBuilder;
use Setono\SyliusCMSPlugin\Admin\MainMenuListener;
use Setono\SyliusCMSPlugin\DependencyInjection\Configuration;
use Setono\SyliusCMSPlugin\DependencyInjection\SetonoSyliusCMSExtension;
use Setono\SyliusCMSPlugin\Fixture\ImportFixture;
use Setono\SyliusCMSPlugin\Twig\AdminExtension;
use Setono\SyliusCMSPlugin\Twig\CMSExtension;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Routing\Loader\PhpFileLoader;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Twig\TwigFunction;

/**
 * Pins what docs/spec/extending.md promises, so a promised type, member or name can't disappear, or be marked
 *
 * @internal, unnoticed. Every other type in src/, and every member of a promised type the spec doesn't promise, is
 * marked @internal, so new code chooses. The backward-compatibility check honours @internal. See "How to read it" in
 * docs/spec/README.md
 */
final class PromisedSurfaceTest extends AbstractExtensionTestCase
{
    private const NAMESPACE = 'Setono\\SyliusCMSPlugin\\';

    private const SRC = __DIR__ . '/../../../src/';

    protected function getContainerExtensions(): array
    {
        return [new SetonoSyliusCMSExtension()];
    }

    /**
     * @test
     */
    public function it_keeps_every_promised_type_and_marks_none_internal(): void
    {
        foreach (PromisedSurface::TYPES as $type) {
            self::assertFalse(self::isInternal(self::reflect($type)), sprintf('The promised type %s isn\'t marked @internal', $type));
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
            if (!isset($promised[$type]) && !self::isInternal(self::reflect($type))) {
                $unmarked[] = $type;
            }
        }

        self::assertSame([], $unmarked, 'Every type in src/ is promised in docs/spec/extending.md, and listed in PromisedSurface::TYPES, or marked @internal');
    }

    /**
     * @test
     */
    public function it_keeps_the_promised_members_of_a_type_it_promises_only_some_members_of_and_marks_the_others_internal(): void
    {
        foreach (PromisedSurface::MEMBERS as $type => $promised) {
            self::assertContains($type, PromisedSurface::TYPES, sprintf('%s is a promised type', $type));

            $members = self::members(self::reflect($type));
            foreach ($promised as $name) {
                self::assertArrayHasKey($name, $members, sprintf('The promised member %s of %s exists', $name, $type));
                self::assertFalse($members[$name], sprintf('The promised member %s of %s isn\'t marked @internal', $name, $type));
            }

            $unmarked = array_keys(array_filter(
                $members,
                static fn (bool $internal, string $name): bool => !$internal && !in_array($name, $promised, true),
                \ARRAY_FILTER_USE_BOTH,
            ));
            self::assertSame([], $unmarked, sprintf('The members of %s the spec doesn\'t promise are marked @internal', $type));
        }
    }

    /**
     * "The interface is the contract": a shipped model's properties are internal, so a project's subclass uses its
     * interface's methods. See "Resources" in docs/spec/extending.md
     *
     * @test
     */
    public function it_marks_the_properties_of_the_shipped_models_internal(): void
    {
        foreach (PromisedSurface::TYPES as $type) {
            $class = self::reflect($type);
            if (!str_starts_with($type, 'Model\\') || $class->isInterface()) {
                continue;
            }

            foreach ($class->getProperties() as $property) {
                if ($property->isPrivate() || $property->getDeclaringClass()->getName() !== $class->getName() || self::comesFromATrait($class, $property->getName())) {
                    continue;
                }

                self::assertTrue(self::isInternal($property), sprintf('The property %s::$%s is marked @internal', $type, $property->getName()));
            }
        }
    }

    /**
     * A promised member's parameters, return type and property type name promised types only, so a project never has to
     * reach for an internal one to use it
     *
     * @test
     */
    public function it_names_no_internal_type_in_a_promised_member_s_signature(): void
    {
        $leaks = [];
        foreach (PromisedSurface::TYPES as $type) {
            $class = self::reflect($type);
            foreach ($class->getMethods() as $method) {
                if ($method->isPrivate() || self::isInternal($method) || $method->getDeclaringClass()->getName() !== $class->getName()) {
                    continue;
                }

                foreach ([$method->getReturnType(), ...array_map(static fn (\ReflectionParameter $parameter): ?\ReflectionType => $parameter->getType(), $method->getParameters())] as $signatureType) {
                    foreach (self::unpromisedTypes($signatureType) as $unpromised) {
                        $leaks[] = sprintf('%s::%s() names %s', $type, $method->getName(), $unpromised);
                    }
                }
            }

            foreach ($class->getProperties() as $property) {
                if ($property->isPrivate() || self::isInternal($property) || $property->getDeclaringClass()->getName() !== $class->getName()) {
                    continue;
                }

                foreach (self::unpromisedTypes($property->getType()) as $unpromised) {
                    $leaks[] = sprintf('%s::$%s names %s', $type, $property->getName(), $unpromised);
                }
            }
        }

        self::assertSame([], $leaks);
    }

    /**
     * @test
     */
    public function it_keeps_every_promised_twig_function_and_promises_every_one_it_has(): void
    {
        $functions = array_map(
            static fn (TwigFunction $function): string => $function->getName(),
            [...(new CMSExtension())->getFunctions(), ...(new AdminExtension())->getFunctions()],
        );
        sort($functions);

        $promised = PromisedSurface::TWIG_FUNCTIONS;
        sort($promised);

        self::assertSame($promised, $functions);
    }

    /**
     * @test
     */
    public function it_keeps_the_promised_routes_in_the_route_files_an_app_imports(): void
    {
        $loader = new PhpFileLoader(new FileLocator(self::SRC . 'Resources/config/routes'));
        foreach (PromisedSurface::ROUTES as $file => $routes) {
            $collection = $loader->load($file);

            foreach ($routes as $name => [$methods, $path]) {
                $route = $collection->get($name);
                self::assertNotNull($route, sprintf('The route %s is in %s', $name, $file));
                self::assertSame($methods, $route->getMethods(), sprintf('The methods of %s', $name));
                self::assertSame($path, $route->getPath(), sprintf('The path of %s', $name));
            }
        }

        $shop = $loader->load('shop.php');
        self::assertSame('.+(?<!/)', $shop->get('setono_sylius_cms_shop_entry')?->getRequirement('path'));

        // Its priority of -1000 puts it after a route of -999 an app adds later, and before one of -1001 it added earlier.
        // The order shows it, as Symfony 6.4.0's RouteCollection has no getPriority()
        $app = new RouteCollection();
        $app->add('app_earlier', new Route('/earlier'), -1001);
        $app->addCollection($shop);
        $app->add('app_later', new Route('/later'), -999);
        self::assertSame(['app_later', 'setono_sylius_cms_shop_entry', 'app_earlier'], array_slice(array_keys($app->all()), -3));
    }

    /**
     * @test
     */
    public function it_keeps_every_promised_console_command_with_its_arguments_and_options_and_promises_every_one_it_has(): void
    {
        $commands = [];
        $files = glob(self::SRC . 'Command/*.php');
        self::assertIsArray($files);
        foreach ($files as $file) {
            $class = self::reflect('Command\\' . basename($file, '.php'));
            $attribute = $class->getAttributes(AsCommand::class)[0] ?? null;
            if (null === $attribute || !$class->isSubclassOf(Command::class)) {
                continue;
            }

            // Its definition, from configure(), without its services
            $command = $class->newInstanceWithoutConstructor();
            (new \ReflectionMethod(Command::class, '__construct'))->invoke($command);
            \assert($command instanceof Command);

            $commands[$attribute->newInstance()->name] = [
                array_map(static fn (InputArgument $argument): string => $argument->getName(), array_values($command->getDefinition()->getArguments())),
                array_map(static fn (InputOption $option): string => $option->getName(), array_values($command->getDefinition()->getOptions())),
            ];
        }
        ksort($commands);

        $promised = PromisedSurface::COMMANDS;
        ksort($promised);

        self::assertSame($promised, $commands);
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
     * @test
     */
    public function it_keeps_the_promised_menu_names_and_fixture_name(): void
    {
        // MainMenuListenerTest and HubMenuBuilderTest show the menus are built with these
        self::assertSame(PromisedSurface::MAIN_MENU_ITEM, (new \ReflectionClassConstant(MainMenuListener::class, 'SECTION'))->getValue());
        self::assertSame(PromisedSurface::HUB_MENU_EVENT, (new \ReflectionClassConstant(HubMenuBuilder::class, 'EVENT'))->getValue());
        self::assertSame(PromisedSurface::FIXTURE, (new \ReflectionClass(ImportFixture::class))->newInstanceWithoutConstructor()->getName());
    }

    /**
     * Every type in src/, relative to the plugin's namespace, one per file as PSR-4 names it
     *
     * @return list<string>
     */
    private static function types(): array
    {
        $src = (string) realpath(self::SRC) . '/';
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
     * The public and protected members the type itself declares, or takes from a trait, by name, each with whether it's
     * marked @internal
     *
     * @param \ReflectionClass<object> $class
     *
     * @return array<string, bool>
     */
    private static function members(\ReflectionClass $class): array
    {
        $members = [];
        foreach ($class->getMethods() as $method) {
            // An enum's cases(), from() and tryFrom() are PHP's own
            if (!$method->isPrivate() && !$method->isInternal() && $method->getDeclaringClass()->getName() === $class->getName()) {
                $members[$method->getName() . '()'] = self::isInternal($method);
            }
        }

        // An enum's $name and $value are PHP's own
        foreach ($class->isEnum() ? [] : $class->getProperties() as $property) {
            if (!$property->isPrivate() && $property->getDeclaringClass()->getName() === $class->getName()) {
                $members['$' . $property->getName()] = self::isInternal($property);
            }
        }

        foreach ($class->getReflectionConstants() as $constant) {
            if (!$constant->isPrivate() && $constant->getDeclaringClass()->getName() === $class->getName()) {
                $members[($constant->isEnumCase() ? 'case ' : '') . $constant->getName()] = self::isInternal($constant);
            }
        }

        return $members;
    }

    /**
     * A type in src/, by its name relative to the plugin's namespace
     *
     * @return \ReflectionClass<object>
     */
    private static function reflect(string $type): \ReflectionClass
    {
        $class = self::NAMESPACE . $type;
        self::assertTrue(class_exists($class) || interface_exists($class) || trait_exists($class), sprintf('The type %s exists', $class));

        return new \ReflectionClass($class);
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

    /**
     * The plugin's own types the type names that aren't promised
     *
     * @return list<string>
     */
    private static function unpromisedTypes(?\ReflectionType $type): array
    {
        if ($type instanceof \ReflectionUnionType || $type instanceof \ReflectionIntersectionType) {
            return array_merge(...array_map(self::unpromisedTypes(...), $type->getTypes()));
        }

        if (!$type instanceof \ReflectionNamedType || $type->isBuiltin() || !str_starts_with($type->getName(), self::NAMESPACE)) {
            return [];
        }

        $name = substr($type->getName(), strlen(self::NAMESPACE));

        return in_array($name, PromisedSurface::TYPES, true) ? [] : [$name];
    }

    /**
     * Whether a trait the class uses declares the property, such as Sylius's TranslatableTrait's $translations
     *
     * @param \ReflectionClass<object> $class
     */
    private static function comesFromATrait(\ReflectionClass $class, string $property): bool
    {
        foreach ($class->getTraits() as $trait) {
            if ($trait->hasProperty($property)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param \ReflectionClass<object>|\ReflectionMethod|\ReflectionProperty|\ReflectionClassConstant $reflection
     */
    private static function isInternal(\ReflectionClass|\ReflectionMethod|\ReflectionProperty|\ReflectionClassConstant $reflection): bool
    {
        $docComment = $reflection->getDocComment();

        return false !== $docComment && 1 === preg_match('/(?:^\s*\*|\/\*\*)\s*@internal\b/m', $docComment);
    }
}
