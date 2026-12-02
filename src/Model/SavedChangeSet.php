<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

class SavedChangeSet implements SavedChangeSetInterface
{
    /** @internal */
    protected ?int $id = null;

    /**
     * @param string $changes the change set as canonical JSON
     */
    public function __construct(
        /** @internal */
        protected EntryInterface $entry,
        /** @internal */
        protected int $lockToken,
        /** @internal */
        protected string $changes,
        /** @internal */
        protected \DateTimeImmutable $savedAt,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEntry(): EntryInterface
    {
        return $this->entry;
    }

    public function getLockToken(): int
    {
        return $this->lockToken;
    }

    /**
     * @internal
     */
    public function getChanges(): string
    {
        return $this->changes;
    }

    public function getSavedAt(): \DateTimeImmutable
    {
        return $this->savedAt;
    }
}
