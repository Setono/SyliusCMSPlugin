<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Field\Fixture;

/**
 * A field attribute that extends another, whose field type it inherits
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class FactOfAKind extends Fact
{
}
