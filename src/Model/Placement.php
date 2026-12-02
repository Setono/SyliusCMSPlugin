<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

use Setono\SyliusCMSPlugin\Targeting\AudienceMode;
use Symfony\Component\Uid\Uuid;

class Placement implements PlacementInterface
{
    /** @internal */
    protected ?int $id = null;

    /** @internal */
    protected string $uuid;

    /**
     * @internal
     *
     * @var list<array<string, mixed>>
     */
    protected array $pageScope = [];

    public function __construct(
        /** @internal */
        protected SnippetInterface $snippet,
        /** @internal */
        protected string $slot,
        /** @internal */
        protected int $position,
    ) {
        $this->uuid = Uuid::v7()->toRfc4122();
    }

    public function getId(): ?int
    {
        return $this->id;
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
        $this->uuid = $uuid;
    }

    public function getSnippet(): SnippetInterface
    {
        return $this->snippet;
    }

    public function getSlot(): string
    {
        return $this->slot;
    }

    public function getPageScope(): array
    {
        return $this->pageScope;
    }

    public function setPageScope(array $pageScope): void
    {
        $this->pageScope = $pageScope;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function isCatchAll(): bool
    {
        return [] === $this->pageScope &&
            $this->snippet->isPublished() &&
            $this->snippet->isEnabled() &&
            AudienceMode::Everyone === $this->snippet->getAudience()->mode;
    }
}
