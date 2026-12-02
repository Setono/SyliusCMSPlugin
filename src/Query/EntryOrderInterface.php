<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Query;

use Doctrine\ORM\QueryBuilder;

/**
 * The order a content type declares for its entries, #[ContentType(order:)], which every entry source lists them in. A
 * project's entry source applies it to the visible entries query, as the shipped ones do. See "Sources" in
 * docs/spec/extending.md and "Entry sources" in docs/spec/sources.md
 */
interface EntryOrderInterface
{
    /**
     * Orders the query's "entry" alias, VisibleEntriesQueryInterface::ROOT_ALIAS, by the content type's order, and then by the
     * entry's ID, so entries that tie keep one order and pages never overlap or skip any
     *
     * @throws \InvalidArgumentException when the code has no such content type
     */
    public function applyTo(QueryBuilder $queryBuilder, string $contentType): void;
}
