<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Application\Value;

/**
 * What a template gets for a fact field: its label, and its value, or what its binding resolved to, or else its
 * binding's fallback
 */
final readonly class Fact
{
    public function __construct(
        public string $label,
        public string $value,
    ) {
    }
}
