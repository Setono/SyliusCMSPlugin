<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A reference type loader whose type isn't a valid code
 */
#[AsReferenceTypeLoader(type: 'App-Brand', of: Brand::class, by: 'code')]
final class InvalidTypeLoader implements ReferenceTypeLoaderInterface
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
