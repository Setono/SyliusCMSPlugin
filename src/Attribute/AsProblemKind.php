<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Attribute;

/**
 * Registers a problem kind: a service implementing Setono\SyliusCMSPlugin\Problem\ProblemKindInterface, which
 * autoconfiguration registers without it too. See "Problem kinds" in docs/spec/extending.md
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsProblemKind
{
    /**
     * @param bool $lint whether setono:cms:lint reports its problems too, as it does those of the shipped kinds about
     *                   stored content
     */
    public function __construct(
        public bool $lint = false,
    ) {
    }
}
