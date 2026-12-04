<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\DependencyInjection\Compiler;

use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Problem\BrokenReferences;
use Setono\SyliusCMSPlugin\Registry\AttributeReader;
use Setono\SyliusCMSPlugin\Registry\Code;
use Setono\SyliusCMSPlugin\Rendering\ReferenceLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Transfer\Import\UnresolvedReferences;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Hands the services carrying #[AsReferenceTypeLoader], which autoconfiguration tags, by the type they load, to the
 * reference loader, which loads a tree's references before it renders, to the broken reference checks and to the
 * import, which reports the references it can't resolve. The broken reference checks also get the field each class of
 * record is referred to by, to find the entries that may refer to one. A type has one loader, or the container build
 * fails, and so does a loader whose type isn't a valid code, that doesn't implement ReferenceTypeLoaderInterface, or
 * whose records aren't of a class or interface. See "Reference types" in docs/spec/extending.md
 *
 * @internal
 */
final class RegisterReferenceTypeLoadersPass implements CompilerPassInterface
{
    public const TAG = 'setono_sylius_cms.reference_type_loader';

    public function process(ContainerBuilder $container): void
    {
        $loaders = self::loaders($container);
        $locator = ServiceLocatorTagPass::register($container, array_map(static fn (array $loader): Reference => new Reference($loader[0]), $loaders));

        foreach ([ReferenceLoader::class => 0, BrokenReferences::class => 0, UnresolvedReferences::class => 2] as $service => $argument) {
            if ($container->hasDefinition($service)) {
                $container->getDefinition($service)->replaceArgument($argument, $locator);
            }
        }

        if ($container->hasDefinition(BrokenReferences::class)) {
            $container->getDefinition(BrokenReferences::class)->replaceArgument(3, self::recordFields($loaders));
        }
    }

    /**
     * The tagged loaders by the type they load, sorted by type: service id, class and attribute
     *
     * @return array<string, array{string, class-string, AsReferenceTypeLoader}>
     */
    public static function loaders(ContainerBuilder $container): array
    {
        $loaders = [];
        foreach (TaggedClasses::of($container, self::TAG, 'reference type loader') as $id => $class) {
            $attribute = AttributeReader::referenceTypeLoader($class) ?? throw new \LogicException(sprintf('The service "%s" is tagged "%s", but its class %s has no #[AsReferenceTypeLoader]', $id, self::TAG, $class));

            if (!Code::isValid($attribute->type)) {
                throw new \LogicException(sprintf('The reference type "%s" of %s must match %s', $attribute->type, $class, Code::PATTERN));
            }

            if (!is_a($class, ReferenceTypeLoaderInterface::class, true)) {
                throw new \LogicException(sprintf('The reference type loader %s must implement %s', $class, ReferenceTypeLoaderInterface::class));
            }

            if (!class_exists($attribute->of) && !interface_exists($attribute->of)) {
                throw new \LogicException(sprintf('The reference type loader %s loads records of %s, which is no class or interface', $class, $attribute->of));
            }

            $other = $loaders[$attribute->type][1] ?? $class;
            if ($other !== $class) {
                throw new \LogicException(sprintf('The reference type "%s" is loaded by both %s and %s. Each reference type has one loader', $attribute->type, $other, $class));
            }

            $loaders[$attribute->type] = [$id, $class, $attribute];
        }
        ksort($loaders);

        return $loaders;
    }

    /**
     * The fields content refers to the loaders' records by, by the class of the records
     *
     * @param array<string, array{string, class-string, AsReferenceTypeLoader}> $loaders
     *
     * @return array<class-string, list<string>>
     */
    public static function recordFields(array $loaders): array
    {
        $fields = [];
        foreach ($loaders as [, , $attribute]) {
            $fields[$attribute->of][] = $attribute->by;
        }

        return array_map(static fn (array $classFields): array => array_values(array_unique($classFields)), $fields);
    }
}
