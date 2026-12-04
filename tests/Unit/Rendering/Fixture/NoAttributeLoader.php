<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture;

use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A reference type loader without its attribute
 */
final class NoAttributeLoader implements ReferenceTypeLoaderInterface
{
    public function load(array $ids, RenderContext $context): array
    {
        return [];
    }

    public function existing(array $ids): array
    {
        return [];
    }
}
