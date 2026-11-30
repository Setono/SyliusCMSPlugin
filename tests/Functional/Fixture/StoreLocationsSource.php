<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Pagerfanta\Adapter\AdapterInterface;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Setono\SyliusCMSPlugin\Attribute\AsSource;
use Setono\SyliusCMSPlugin\Query\EntryOrderInterface;
use Setono\SyliusCMSPlugin\Query\VisibleEntriesQueryInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Setono\SyliusCMSPlugin\Source\SourceInterface;
use Setono\SyliusCMSPlugin\Tests\Application\Entity\StoreLocation;

/**
 * A project's entry source, as an agency writes one with the promised services only: the store locations the shopper may
 * see, in the order their content type declares. Only IntegratingKernel registers it
 */
#[AsSource(code: 'app_store_locations', label: 'app.cms.source.store_locations', of: StoreLocation::class)]
final readonly class StoreLocationsSource implements SourceInterface
{
    private const CONTENT_TYPE = 'store_location';

    public function __construct(
        private VisibleEntriesQueryInterface $visibleEntries,
        private EntryOrderInterface $entryOrder,
    ) {
    }

    public function resolve(object $params, RenderContext $context): AdapterInterface
    {
        $queryBuilder = $this->visibleEntries->createQueryBuilder(self::CONTENT_TYPE, $context);
        $this->entryOrder->applyTo($queryBuilder, self::CONTENT_TYPE);

        return new QueryAdapter($queryBuilder, false);
    }
}
