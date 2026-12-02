<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Query\VisibleEntriesQueryInterface;
use Setono\SyliusCMSPlugin\Tests\Support\FixtureKernel;
use Setono\SyliusCMSPlugin\Tests\Unit\Query\Fixture\HiddenEntriesQuery;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The test application with a project's decorator of the visible entries query, HiddenEntriesQuery, which implements
 * createQueryBuilder() alone, decorating the promised interface as a project's services.yaml decorates it
 */
final class DecoratedVisibleEntriesKernel extends FixtureKernel
{
    protected function cacheSuffix(): string
    {
        return 'decorated_visible_entries';
    }

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Public only so the test can tell it what to hide
        $container->register(HiddenEntriesQuery::class, HiddenEntriesQuery::class)
            ->setDecoratedService(VisibleEntriesQueryInterface::class)
            ->setArguments([new Reference(HiddenEntriesQuery::class . '.inner')])
            ->setPublic(true)
        ;
    }
}
