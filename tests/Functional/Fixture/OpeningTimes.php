<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Attribute\BlockType;
use Setono\SyliusCMSPlugin\Tests\Application\Field\OpeningHours;
use Setono\SyliusCMSPlugin\Tests\Application\Value\OpeningHours as OpeningHoursValue;

/**
 * A block type whose field of the test application's own field type, opening hours, is required, so a week without
 * hours or a photo, which its handler calls empty, is refused on publish. Only ProjectChecksKernel registers it
 */
#[BlockType(code: 'app_opening_times', label: 'app.cms.block_type.opening_times', template: 'cms/block/store_hours.html.twig')]
final class OpeningTimes
{
    #[OpeningHours(label: 'app.cms.field.opening_hours', required: true)]
    public ?OpeningHoursValue $hours = null;
}
