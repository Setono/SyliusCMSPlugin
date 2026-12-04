<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

use Setono\SyliusCMSPlugin\Model\EntryInterface;

/**
 * A problem kind about the records of every reference type a loader loads, such as a broken reference: a flush that
 * deletes one, or changes the field its #[AsReferenceTypeLoader] names, has the entries that may refer to it counted
 * again, a project's own reference type as the shipped ones. RegisterProblemKindsPass adds those records to what a
 * kind that's also a ReferenceProblemKindInterface declares, and one that isn't declares nothing else
 *
 * @internal
 */
interface ReferenceTypesProblemKindInterface extends ProblemKindInterface
{
    /**
     * The entries that may reference what a flush wrote, as ReferenceProblemKindInterface::findEntriesReferencing()
     *
     * @param non-empty-list<object> $referenced what the flush inserted, updated or deleted
     * @param list<string> $formerValues what the fields entries refer to the records by held before the flush changed
     *                                   them
     *
     * @return iterable<EntryInterface>
     */
    public function findEntriesReferencing(array $referenced, array $formerValues = []): iterable;
}
