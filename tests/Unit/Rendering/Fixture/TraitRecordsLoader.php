<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A reference type loader whose records are named by a trait, which is no class or interface
 */
#[AsReferenceTypeLoader(type: 'app_coded', of: Coded::class, by: 'code')]
final class TraitRecordsLoader implements ReferenceTypeLoaderInterface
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
