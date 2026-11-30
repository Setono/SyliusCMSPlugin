<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Setono\SyliusCMSPlugin\Tests\Support\FixtureKernel;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * The test application with a shop page of its own at /{_locale}/featured-post/{uuid}, whose template, which the plugin
 * doesn't render, prints a blog post's fields with cms_field() and cms_value()
 */
final class ThemeTemplateKernel extends FixtureKernel
{
    protected function cacheSuffix(): string
    {
        return 'theme_template';
    }

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->register(FeaturedPostAction::class, FeaturedPostAction::class)
            ->setArguments([new Reference(EntryRepositoryInterface::class), new Reference('twig')])
            ->addTag('controller.service_arguments')
        ;
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);

        $routes->add('app_featured_post', '/{_locale}/featured-post/{uuid}')
            ->controller(FeaturedPostAction::class)
            ->requirements(['_locale' => '^[A-Za-z]{2,4}(_([A-Za-z]{4}|[0-9]{3}))?(_([A-Za-z]{2}|[0-9]{3}))?$'])
            ->methods(['GET'])
        ;
    }
}
