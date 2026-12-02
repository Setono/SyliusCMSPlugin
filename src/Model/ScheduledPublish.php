<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

use Symfony\Component\Uid\Uuid;

class ScheduledPublish implements ScheduledPublishInterface
{
    /** @internal */
    protected ?int $id = null;

    /**
     * Set as soon as the scheduled publish is created
     *
     * @internal
     */
    protected EntryInterface $entry;

    /** @internal */
    protected string $token;

    /**
     * Set as soon as it's scheduled. The column holds UTC
     *
     * @internal
     */
    protected \DateTimeImmutable $publishAt;

    /** @internal */
    protected ?string $scheduledBy = null;

    /** @internal */
    protected ?string $failureReason = null;

    public function __construct()
    {
        $this->token = self::newToken();
    }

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
    public function schedule(\DateTimeImmutable $publishAt, ?string $scheduledBy): void
    {
        $this->publishAt = $publishAt->setTimezone(new \DateTimeZone('UTC'));
        $this->scheduledBy = $scheduledBy;
        $this->token = self::newToken();
        $this->failureReason = null;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * Doctrine hydrates the column in PHP's default time zone, but it holds UTC
     */
    public function getPublishAt(): \DateTimeImmutable
    {
        return UtcColumn::read($this->publishAt);
    }

    public function getScheduledBy(): ?string
    {
        return $this->scheduledBy;
    }

    /**
     * @internal
     */
    public function fail(string $reason): void
    {
        $this->failureReason = $reason;
    }

    public function isFailed(): bool
    {
        return null !== $this->failureReason;
    }

    public function getFailureReason(): ?string
    {
        return $this->failureReason;
    }

    public function isOverdue(\DateTimeImmutable $now): bool
    {
        return !$this->isFailed() && $now >= $this->getPublishAt()->modify(self::OVERDUE_AFTER);
    }

    private static function newToken(): string
    {
        return Uuid::v4()->toRfc4122();
    }
}
