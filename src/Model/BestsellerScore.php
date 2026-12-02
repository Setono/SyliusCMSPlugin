<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

class BestsellerScore implements BestsellerScoreInterface
{
    /** @internal */
    protected ?int $id = null;

    /** @internal */
    protected string $channelCode = '';

    /** @internal */
    protected string $productCode = '';

    /** @internal */
    protected float $score = 0.0;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getProductCode(): string
    {
        return $this->productCode;
    }

    /**
     * @internal
     */
    public function setProductCode(string $productCode): void
    {
        $this->productCode = $productCode;
    }

    public function getScore(): float
    {
        return $this->score;
    }

    /**
     * @internal
     */
    public function setScore(float $score): void
    {
        $this->score = $score;
    }
}
