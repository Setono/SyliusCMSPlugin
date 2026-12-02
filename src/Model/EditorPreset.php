<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

use Symfony\Component\Uid\Uuid;

class EditorPreset implements EditorPresetInterface
{
    /** @internal */
    protected ?int $id = null;

    /** @internal */
    protected string $uuid;

    /** @internal */
    protected string $content = '';

    /** @internal */
    protected \DateTimeImmutable $createdAt;

    /** @internal */
    protected \DateTimeImmutable $changedAt;

    public function __construct()
    {
        $this->uuid = Uuid::v7()->toRfc4122();
        $this->createdAt = $this->changedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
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
        $this->uuid = strtolower($uuid);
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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return UtcColumn::read($this->createdAt);
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return UtcColumn::read($this->changedAt);
    }

    /**
     * @internal
     */
    public function setChangedAt(\DateTimeImmutable $changedAt): void
    {
        $this->changedAt = $changedAt->setTimezone(new \DateTimeZone('UTC'));
    }
}
