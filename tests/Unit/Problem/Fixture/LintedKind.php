<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Problem\ProblemKindInterface;

/**
 * A project's problem kind that opts into setono:cms:lint. It finds no problems
 */
#[AsProblemKind(lint: true)]
final class LintedKind implements ProblemKindInterface
{
    public function findIn(EntryInterface $entry): iterable
    {
        return [];
    }
}
