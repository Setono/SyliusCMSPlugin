<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Attribute\BlockType;
use Setono\SyliusCMSPlugin\Tests\Application\Entity\Brand;
use Setono\SyliusCMSPlugin\Value\ItemList;

/**
 * A project's block type with a list field of its own records: at most three brands picked by hand, or the first two the
 * All brands source lists. Only ProjectListFieldKernel registers it
 */
#[BlockType(code: 'app_favourite_brands', label: 'app.cms.block_type.favourite_brands', template: 'cms/block/favourite_brands.html.twig')]
final class FavouriteBrands
{
    /** @var ItemList<Brand>|null */
    #[Brands(label: 'app.cms.field.brands', max: 3, sources: ['app_all_brands'], limit: 2)]
    public ?ItemList $brands = null;
}
