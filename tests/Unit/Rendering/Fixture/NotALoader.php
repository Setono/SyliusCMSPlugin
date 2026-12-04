<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;

/**
 * A class with the reference type loader attribute that isn't a loader
 */
#[AsReferenceTypeLoader(type: 'app_brand', of: Brand::class, by: 'code')]
final class NotALoader
{
}
