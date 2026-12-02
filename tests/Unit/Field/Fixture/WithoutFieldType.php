<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Field\Fixture;

use Setono\SyliusCMSPlugin\Field\Field;

/**
 * A field attribute without #[FieldType], which the container build refuses
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class WithoutFieldType extends Field
{
}
