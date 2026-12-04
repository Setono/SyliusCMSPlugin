<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;

/**
 * A class that carries the problem kind attribute, which autoconfiguration tags, but isn't a problem kind
 */
#[AsProblemKind(lint: true)]
final class NotAKind
{
}
