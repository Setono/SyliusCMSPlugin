<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

class EntryReference implements EntryReferenceInterface
{
    /** @internal */
    protected ?int $id = null;

    /**
     * Set as soon as the row is created
     *
     * @internal
     */
    protected EntryInterface $entry;

    /** @internal */
    protected string $field = '';

    /** @internal */
    protected string $uuid = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEntry(): EntryInterface
    {
        return $this->entry;
    }

    /**
     * @internal
     */
    public function setEntry(EntryInterface $entry): void
    {
        $this->entry = $entry;
    }

    public function getField(): string
    {
        return $this->field;
    }

    /**
     * @internal
     */
    public function setField(string $field): void
    {
        $this->field = $field;
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * @internal
     */
    public function setUuid(string $uuid): void
    {
        $this->uuid = strtolower($uuid);
    }
}
