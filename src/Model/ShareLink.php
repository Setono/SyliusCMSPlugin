<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

use Setono\SyliusCMSPlugin\Preview\SampleObject;

class ShareLink implements ShareLinkInterface
{
    /** @internal */
    protected ?int $id = null;

    /**
     * Set as soon as the share link is created
     *
     * @internal
     */
    protected EntryInterface $entry;

    /** @internal */
    protected string $token = '';

    /** @internal */
    protected string $channelCode = '';

    /** @internal */
    protected string $localeCode = '';

    /** @internal */
    protected string $shownTo = '';

    /**
     * The column holds UTC
     *
     * @internal
     */
    protected ?\DateTimeImmutable $date = null;

    /**
     * Set as soon as the share link is created. The column holds UTC
     *
     * @internal
     */
    protected \DateTimeImmutable $createdAt;

    /** @internal */
    protected ?string $createdBy = null;

    /** @internal */
    protected ?PlacementInterface $placement = null;

    /** @internal */
    protected ?string $sampleKey = null;

    /** @internal */
    protected ?string $sampleRef = null;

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

    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * @internal
     */
    public function setToken(string $token): void
    {
        $this->token = $token;
    }

    public function getChannelCode(): string
    {
        return $this->channelCode;
    }

    /**
     * @internal
     */
    public function setChannelCode(string $channelCode): void
    {
        $this->channelCode = $channelCode;
    }

    public function getLocaleCode(): string
    {
        return $this->localeCode;
    }

    /**
     * @internal
     */
    public function setLocaleCode(string $localeCode): void
    {
        $this->localeCode = $localeCode;
    }

    public function getShownTo(): string
    {
        return $this->shownTo;
    }

    /**
     * @internal
     */
    public function setShownTo(string $shownTo): void
    {
        $this->shownTo = $shownTo;
    }

    /**
     * Doctrine hydrates the column in PHP's default time zone, but it holds UTC
     */
    public function getDate(): ?\DateTimeImmutable
    {
        return UtcColumn::read($this->date);
    }

    /**
     * @internal
     */
    public function setDate(?\DateTimeImmutable $date): void
    {
        $this->date = $date?->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * Doctrine hydrates the column in PHP's default time zone, but it holds UTC
     */
    public function getCreatedAt(): \DateTimeImmutable
    {
        return UtcColumn::read($this->createdAt);
    }

    /**
     * @internal
     */
    public function setCreatedAt(\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt->setTimezone(new \DateTimeZone('UTC'));
    }

    public function getCreatedBy(): ?string
    {
        return $this->createdBy;
    }

    /**
     * @internal
     */
    public function setCreatedBy(?string $createdBy): void
    {
        $this->createdBy = $createdBy;
    }

    public function getPlacement(): ?PlacementInterface
    {
        return $this->placement;
    }

    /**
     * @internal
     */
    public function setPlacement(?PlacementInterface $placement): void
    {
        $this->placement = $placement;
    }

    public function getSample(): ?SampleObject
    {
        return null === $this->sampleKey || null === $this->sampleRef ? null : new SampleObject($this->sampleKey, $this->sampleRef);
    }

    /**
     * @internal
     */
    public function setSample(?SampleObject $sample): void
    {
        $this->sampleKey = $sample?->key;
        $this->sampleRef = $sample?->ref;
    }
}
