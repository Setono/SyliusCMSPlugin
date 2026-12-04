<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Field\ListField;
use Setono\SyliusCMSPlugin\Tests\Application\Entity\Brand;

/**
 * A project's list field of its own records, brands, hand-picked by code or filled by a source that lists brands, which
 * BrandReferenceTypeLoader loads. Its field control is the project's, so the builder isn't part of the test
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
#[FieldType(code: 'app_brands', control: 'app-brands')]
final class Brands extends ListField
{
    public const ITEM_TYPE = 'app_brand';

    public function itemType(): string
    {
        return self::ITEM_TYPE;
    }

    public function itemClass(): string
    {
        return Brand::class;
    }
}
