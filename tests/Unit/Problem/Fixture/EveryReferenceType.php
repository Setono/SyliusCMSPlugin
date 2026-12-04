<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture;

use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Problem\ReferenceTypesProblemKindInterface;

/**
 * A problem kind about the records of every reference type a loader loads, as a broken reference is, which declares
 * none of its own, finds no problems and gives the same entries whatever was written, keeping what it was asked about
 */
final class EveryReferenceType implements ReferenceTypesProblemKindInterface
{
    /** @var list<list<object>> what each findEntriesReferencing() was given */
    public array $asked = [];

    /** @var list<list<string>> the former values each findEntriesReferencing() was given */
    public array $formerValues = [];

    /**
     * @param list<EntryInterface> $entries
     */
    public function __construct(private readonly array $entries = [])
    {
    }

    public static function getReferencedClasses(): array
    {
        return [];
    }

    public static function getReferenceFields(): array
    {
        return [];
    }

    public function findEntriesReferencing(array $referenced, array $formerValues = []): iterable
    {
        $this->asked[] = $referenced;
        $this->formerValues[] = $formerValues;

        return $this->entries;
    }

    public function findIn(EntryInterface $entry): iterable
    {
        return [];
    }
}
