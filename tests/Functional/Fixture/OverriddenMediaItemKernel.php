<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\CustomMediaItem\MediaItem;
use Setono\SyliusCMSPlugin\Tests\Support\FixtureKernel;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The test application with the media_item model overridden by a project's subclass of MediaItem, in the plugin's
 * resources config, as a project overrides any shipped resource's model (docs/spec/extending.md#resources), plus the
 * Media orientation block type, whose template calls the subclass's own method. The subclass adds no columns, so the
 * schema stays the same
 */
final class OverriddenMediaItemKernel extends FixtureKernel
{
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);

        // DAMA keeps Doctrine's metadata and query caches in static arrays every kernel in the process shares, where the
        // test application's kernel caches MediaItem as the media item entity. This kernel maps it differently, so it
        // keeps its own. Loaded after the test application's config, which turns them on
        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('dama_doctrine_test', [
                'enable_static_meta_data_cache' => false,
                'enable_static_query_cache' => false,
            ]);
        });
    }

    protected function cacheSuffix(): string
    {
        return 'overridden_media_item';
    }

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->loadFromExtension('setono_sylius_cms', [
            'resources' => [
                'media_item' => ['classes' => ['model' => MediaItem::class]],
            ],
        ]);

        // Registered the way an app's services.yaml registers its classes: autoconfigured, with no tag of its own
        $container->register(MediaOrientation::class, MediaOrientation::class)->setAutoconfigured(true);

        $container->loadFromExtension('doctrine', [
            'orm' => [
                'mappings' => [
                    'CustomMediaItem' => [
                        'is_bundle' => false,
                        'type' => 'attribute',
                        'dir' => __DIR__ . '/CustomMediaItem',
                        'prefix' => 'Setono\SyliusCMSPlugin\Tests\Functional\Fixture\CustomMediaItem',
                    ],
                ],
            ],
        ]);
    }
}
