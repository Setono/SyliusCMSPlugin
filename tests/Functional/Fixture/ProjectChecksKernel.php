<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Setono\SyliusCMSPlugin\Tests\Support\FixtureKernel;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The test application plus a project's own checks: a problem kind, DisabledHandPickedProduct, which opts into
 * setono:cms:lint; the Opening times block type, whose opening hours are required; and two link targets that take part in
 * the plugin's checks, WhatsAppLinkTarget, which refuses refs that aren't phone numbers, and ProductReviewsLinkTarget,
 * whose refs refer to products the plugin loads. See "Problem kinds", "Adding a field type" and "Link targets" in
 * docs/spec/extending.md
 */
final class ProjectChecksKernel extends FixtureKernel
{
    protected function cacheSuffix(): string
    {
        return 'project_checks';
    }

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Registered the way an app's services.yaml registers its classes: autoconfigured, with no tag of its own
        $container->register(DisabledHandPickedProduct::class, DisabledHandPickedProduct::class)
            ->setAutoconfigured(true)
            ->setArguments([new Reference('sylius.repository.product'), new Reference(EntryRepositoryInterface::class)])
        ;

        $container->register(OpeningTimes::class, OpeningTimes::class)->setAutoconfigured(true);
        $container->register(WhatsAppLinkTarget::class, WhatsAppLinkTarget::class)->setAutoconfigured(true);
        $container->register(ProductReviewsLinkTarget::class, ProductReviewsLinkTarget::class)
            ->setAutoconfigured(true)
            ->setArguments([new Reference('sylius.repository.product'), new Reference('router')])
        ;
    }
}
