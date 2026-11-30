<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Query\Fixture;

use Doctrine\ORM\QueryBuilder;
use Setono\SyliusCMSPlugin\Query\VisibleEntriesQueryInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A project's decorator of the visible entries query, which hides the entries it's told to: it implements
 * createQueryBuilder(), the promised interface's one method, and nothing else. DecoratedVisibleEntriesKernel decorates
 * the plugin's query with it
 */
final class HiddenEntriesQuery implements VisibleEntriesQueryInterface
{
    /** @var list<string> the UUIDs of the entries it hides */
    private array $hidden = [];

    public function __construct(private readonly VisibleEntriesQueryInterface $visibleEntries)
    {
    }

    public function hide(string $uuid): void
    {
        $this->hidden[] = $uuid;
    }

    public function createQueryBuilder(string $contentType, RenderContext $context): QueryBuilder
    {
        $queryBuilder = $this->visibleEntries->createQueryBuilder($contentType, $context);
        if ([] !== $this->hidden) {
            $queryBuilder->andWhere('entry.uuid NOT IN (:app_hidden)')->setParameter('app_hidden', $this->hidden);
        }

        return $queryBuilder;
    }
}
