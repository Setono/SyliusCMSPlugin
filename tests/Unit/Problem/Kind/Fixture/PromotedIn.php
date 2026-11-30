<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Problem\Kind\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsConditionKind;
use Setono\SyliusCMSPlugin\Condition\ConditionKindInterface;
use Setono\SyliusCMSPlugin\Condition\Reads;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A project's condition kind on the page's product, promoted in some of the store's channels and locales, to some of
 * its customer groups, with a badge from the media library
 */
#[AsConditionKind(code: 'promoted_in', label: 'Promoted in', needs: ['product'], reads: [Reads::HostPage], params: PromotedInParams::class)]
final class PromotedIn implements ConditionKindInterface
{
    public function matches(object $params, RenderContext $context): bool
    {
        return false;
    }
}
