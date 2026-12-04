<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A project's reference type loader of its brands, by code. It loads none
 */
#[AsReferenceTypeLoader(type: 'app_brand', of: Brand::class, by: 'code')]
final class BrandLoader implements ReferenceTypeLoaderInterface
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
