<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Factory\EntryAudienceGroupFactoryInterface;
use Setono\SyliusCMSPlugin\Factory\EntryChannelFactoryInterface;
use Setono\SyliusCMSPlugin\Homepage\HomepageProviderInterface;
use Setono\SyliusCMSPlugin\Media\MediaItemSaverInterface;
use Setono\SyliusCMSPlugin\Media\MediaUploaderInterface;
use Setono\SyliusCMSPlugin\Publishing\EntryPublisherInterface;
use Setono\SyliusCMSPlugin\Publishing\EntrySettingsSaverInterface;
use Setono\SyliusCMSPlugin\Query\EntryOrderInterface;
use Setono\SyliusCMSPlugin\Query\VisibleEntriesQueryInterface;
use Setono\SyliusCMSPlugin\Routing\EntryUrlGeneratorInterface;
use Setono\SyliusCMSPlugin\Seo\CanonicalUrlGeneratorInterface;
use Setono\SyliusCMSPlugin\Seo\MetaValuesInterface;
use Setono\SyliusCMSPlugin\Tests\Support\FixtureKernel;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The test application with a project's services built on the promised integration API: one injecting each integration
 * service, and an entry source of the project's own content type. See "Integrating" in docs/spec/extending.md
 */
final class IntegratingKernel extends FixtureKernel
{
    protected function cacheSuffix(): string
    {
        return 'integrating';
    }

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Public only so the test can get it, as a project's controller or command would get it injected
        $container->register(ProjectIntegration::class, ProjectIntegration::class)
            ->setArguments([
                new Reference(EntryUrlGeneratorInterface::class),
                new Reference(CanonicalUrlGeneratorInterface::class),
                new Reference(MetaValuesInterface::class),
                new Reference(HomepageProviderInterface::class),
                new Reference(EntryPublisherInterface::class),
                new Reference(MediaUploaderInterface::class),
                new Reference(EntrySettingsSaverInterface::class),
                new Reference(MediaItemSaverInterface::class),
                new Reference(EntryChannelFactoryInterface::class),
                new Reference(EntryAudienceGroupFactoryInterface::class),
            ])
            ->setPublic(true)
        ;

        // Registered the way an app's services.yaml registers its classes: autoconfigured, with no tag of its own
        $container->register(StoreLocationsSource::class, StoreLocationsSource::class)
            ->setArguments([new Reference(VisibleEntriesQueryInterface::class), new Reference(EntryOrderInterface::class)])
            ->setAutoconfigured(true)
        ;
    }
}
