<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Query;

use Doctrine\ORM\QueryBuilder;
use Setono\SyliusCMSPlugin\Registry\ContentTypeRegistryInterface;

/**
 * The order the content type's #[ContentType(order:)] declares, as the content type registry read it
 *
 * @internal
 */
final readonly class DeclaredEntryOrder implements EntryOrderInterface
{
    public function __construct(private ContentTypeRegistryInterface $contentTypes)
    {
    }

    public function applyTo(QueryBuilder $queryBuilder, string $contentType): void
    {
        $this->contentTypes->get($contentType)->order->applyTo($queryBuilder, VisibleEntriesQueryInterface::ROOT_ALIAS);
    }
}
