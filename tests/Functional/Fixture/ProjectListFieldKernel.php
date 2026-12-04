<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Tests\Support\FixtureKernel;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The test application plus a project's list field of its own records, the test application's brands: the Favourite
 * brands block type that holds one, the All brands source that fills it, and the reference type loader of the brands
 * hand-picked. See "A list field of a project's records" and "Reference types" in docs/spec/extending.md
 */
final class ProjectListFieldKernel extends FixtureKernel
{
    protected function cacheSuffix(): string
    {
        return 'project_list_field';
    }

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Registered the way an app's services.yaml registers its classes: autoconfigured, with no tag of their own
        $container->register(FavouriteBrands::class, FavouriteBrands::class)->setAutoconfigured(true);
        $container->register(AllBrandsSource::class, AllBrandsSource::class)
            ->setAutoconfigured(true)
            ->setArguments([new Reference('doctrine.orm.entity_manager')])
        ;
        $container->register(BrandReferenceTypeLoader::class, BrandReferenceTypeLoader::class)
            ->setAutoconfigured(true)
            ->setArguments([new Reference('doctrine.orm.entity_manager')])
        ;
    }
}
