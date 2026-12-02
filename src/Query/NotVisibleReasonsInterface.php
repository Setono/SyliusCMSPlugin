<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Query;

use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * Why entries aren't visible, by the rules VisibleEntriesQueryInterface::createQueryBuilder() filters on, such as for the
 * profiler panel, which says why a placement's snippet doesn't show. The shipped visible entries query implements it,
 * so a project that decorates or replaces the promised interface implements createQueryBuilder() alone
 *
 * @internal
 */
interface NotVisibleReasonsInterface
{
    /**
     * Why each of these entries of one content type isn't visible in the render context: the first rule it fails, from
     * the rules createQueryBuilder() filters on, read with one query
     *
     * @param list<string> $uuids
     *
     * @return array<string, NotVisibleReason> by UUID, leaving out the visible entries, and the UUIDs no entry of the
     *                                         content type has
     */
    public function whyNotVisible(string $contentType, array $uuids, RenderContext $context): array;
}
