<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\DependencyInjection\Compiler;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractCompilerPassTestCase;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterReferenceTypeLoadersPass;
use Setono\SyliusCMSPlugin\Media\MediaItemReferenceLoader;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Model\MediaItemInterface;
use Setono\SyliusCMSPlugin\Problem\BrokenReferences;
use Setono\SyliusCMSPlugin\Problem\ProblemCountFingerprint;
use Setono\SyliusCMSPlugin\Rendering\EntryReferenceLoader;
use Setono\SyliusCMSPlugin\Rendering\ProductReferenceLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\TaxonReferenceLoader;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\Brand;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\BrandLoader;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\Coded;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\InvalidTypeLoader;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\NoAttributeLoader;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\NotALoader;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\SameTypeAsBrandLoader;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\TraitRecordsLoader;
use Setono\SyliusCMSPlugin\Transfer\Import\UnresolvedReferences;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServiceLocator;

final class RegisterReferenceTypeLoadersPassTest extends AbstractCompilerPassTestCase
{
    protected function registerCompilerPass(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RegisterReferenceTypeLoadersPass());
    }

    /**
     * What loads references before rendering, what checks for broken ones, and the import, which reports those it can't
     * resolve, all find a type's loader by the type its attribute names
     *
     * @test
     */
    public function it_hands_each_loader_by_its_type_to_the_reference_loader_the_broken_reference_checks_and_the_import(): void
    {
        $this->setDefinition(ReferenceLoader::class, new Definition(ReferenceLoader::class, [null]));
        $this->setDefinition(BrokenReferences::class, new Definition(BrokenReferences::class, [null, null, null, []]));
        $this->setDefinition(UnresolvedReferences::class, new Definition(UnresolvedReferences::class, [null, null, null, null, null, null, null]));
        $this->setLoader('app.brands', BrandLoader::class);
        $this->setLoader(ProductReferenceLoader::class, ProductReferenceLoader::class);

        $this->compile();

        $loaders = [
            'app_brand' => new ServiceClosureArgument(new Reference('app.brands')),
            'product' => new ServiceClosureArgument(new Reference(ProductReferenceLoader::class)),
        ];
        self::assertEquals($loaders, $this->locatorArgument(ReferenceLoader::class, 0));
        self::assertEquals($loaders, $this->locatorArgument(BrokenReferences::class, 0));
        self::assertEquals($loaders, $this->locatorArgument(UnresolvedReferences::class, 2));
    }

    /**
     * A broken reference check finds the entries that may refer to a record by the field its type's attribute names
     *
     * @test
     */
    public function it_hands_the_broken_reference_checks_the_field_each_class_of_record_is_referred_to_by(): void
    {
        $this->setDefinition(BrokenReferences::class, new Definition(BrokenReferences::class, [null, null, null, []]));
        $this->setLoader('app.brands', BrandLoader::class);
        foreach ([EntryReferenceLoader::class, MediaItemReferenceLoader::class, ProductReferenceLoader::class, TaxonReferenceLoader::class] as $shipped) {
            $this->setLoader($shipped, $shipped);
        }

        $this->compile();

        $this->assertContainerBuilderHasServiceDefinitionWithArgument(BrokenReferences::class, 3, [
            Brand::class => ['code'],
            EntryInterface::class => ['uuid'],
            MediaItemInterface::class => ['uuid'],
            ProductInterface::class => ['code'],
            TaxonInterface::class => ['code'],
        ]);
        self::assertSame(['app_brand', 'entry', 'media_item', 'product', 'taxon'], array_keys($this->locatorArgument(BrokenReferences::class, 0)));
    }

    /**
     * A deploy that adds or removes a loader, or changes what it loads, counts every entry's problems again
     *
     * @test
     */
    public function it_hands_the_problem_count_fingerprint_each_loader_by_its_type_with_what_it_loads(): void
    {
        $this->setDefinition(ProblemCountFingerprint::class, new Definition(ProblemCountFingerprint::class, [[], [], null, null, null, null]));
        $this->setLoader('app.brands', BrandLoader::class);
        $this->setLoader(ProductReferenceLoader::class, ProductReferenceLoader::class);

        $this->compile();

        $this->assertContainerBuilderHasServiceDefinitionWithArgument(ProblemCountFingerprint::class, 1, [
            'app_brand' => ['of' => Brand::class, 'by' => 'code'],
            'product' => ['of' => ProductInterface::class, 'by' => 'code'],
        ]);
    }

    /**
     * Gathered once, for RegisterProblemKindsPass too, which runs after it
     *
     * @test
     */
    public function it_gathers_the_field_each_class_of_record_is_referred_to_by_for_the_problem_kinds(): void
    {
        $container = new ContainerBuilder();
        self::assertSame([], RegisterReferenceTypeLoadersPass::recordFields($container), 'None before it ran');
        $container->setDefinition('app.brands', (new Definition(BrandLoader::class))->addTag('setono_sylius_cms.reference_type_loader'));
        $container->setDefinition(ProductReferenceLoader::class, (new Definition(ProductReferenceLoader::class))->addTag('setono_sylius_cms.reference_type_loader'));

        (new RegisterReferenceTypeLoadersPass())->process($container);

        self::assertSame([Brand::class => ['code'], ProductInterface::class => ['code']], RegisterReferenceTypeLoadersPass::recordFields($container));
    }

    /**
     * @test
     */
    public function it_refuses_a_loader_without_the_attribute(): void
    {
        $this->setLoader('app.no_attribute', NoAttributeLoader::class);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('The service "app.no_attribute" is tagged "setono_sylius_cms.reference_type_loader", but its class %s has no #[AsReferenceTypeLoader]', NoAttributeLoader::class));

        $this->compile();
    }

    /**
     * @test
     */
    public function it_refuses_a_type_that_is_not_a_valid_code(): void
    {
        $this->setLoader('app.invalid', InvalidTypeLoader::class);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('The reference type "App-Brand" of %s must match /^[a-z][a-z0-9_]*$/', InvalidTypeLoader::class));

        $this->compile();
    }

    /**
     * @test
     */
    public function it_refuses_a_class_with_the_attribute_that_is_not_a_loader(): void
    {
        $this->setLoader('app.not_a_loader', NotALoader::class);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('The reference type loader %s must implement %s', NotALoader::class, ReferenceTypeLoaderInterface::class));

        $this->compile();
    }

    /**
     * @test
     */
    public function it_refuses_two_loaders_of_one_type(): void
    {
        $this->setLoader('app.brands', BrandLoader::class);
        $this->setLoader('app.same_type', SameTypeAsBrandLoader::class);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('The reference type "app_brand" is loaded by both %s and %s. Each reference type has one loader', BrandLoader::class, SameTypeAsBrandLoader::class));

        $this->compile();
    }

    /**
     * @test
     */
    public function it_refuses_records_of_what_is_no_class_or_interface(): void
    {
        $this->setLoader('app.coded', TraitRecordsLoader::class);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('The reference type loader %s loads records of %s, which is no class or interface', TraitRecordsLoader::class, Coded::class));

        $this->compile();
    }

    /**
     * @test
     */
    public function it_registers_one_loader_once_whatever_ids_it_has(): void
    {
        $this->setDefinition(ReferenceLoader::class, new Definition(ReferenceLoader::class, [null]));
        $this->setLoader('app.brands', BrandLoader::class);
        $this->setLoader(BrandLoader::class, BrandLoader::class);

        $this->compile();

        self::assertEquals(['app_brand' => new ServiceClosureArgument(new Reference(BrandLoader::class))], $this->locatorArgument(ReferenceLoader::class, 0));
    }

    private function setLoader(string $id, string $class): void
    {
        $this->setDefinition($id, (new Definition($class))->addTag('setono_sylius_cms.reference_type_loader'));
    }

    /**
     * @return array<mixed>
     */
    private function locatorArgument(string $service, int $index): array
    {
        $argument = $this->container->getDefinition($service)->getArgument($index);
        self::assertInstanceOf(Reference::class, $argument);

        $locator = $this->container->getDefinition((string) $argument);
        self::assertSame(ServiceLocator::class, $locator->getClass());

        $loaders = $locator->getArgument(0);
        self::assertIsArray($loaders);

        return $loaders;
    }
}
