<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

class Draft implements DraftInterface
{
    /** @internal */
    protected ?int $id = null;

    /**
     * Set as soon as the draft is created
     *
     * @internal
     */
    protected EntryInterface $entry;

    /**
     * Canonical JSON, kept as text, not as a database JSON type, because MySQL's JSON type reorders keys
     *
     * @internal
     */
    protected string $content = '';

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

    /**
     * @internal
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * @internal
     */
    public function setContent(string $content): void
    {
        $this->content = $content;
    }
}
