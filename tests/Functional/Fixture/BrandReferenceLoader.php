<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Rendering\ReferenceLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\ReferenceMap;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * Adds the brands that references name to what the plugin's loader loads, as a project loads its own records for a list
 * field of them. Only ProjectListFieldKernel registers it
 */
final readonly class BrandReferenceLoader implements ReferenceLoaderInterface
{
    public function __construct(private ReferenceLoaderInterface $decorated)
    {
    }

    public function load(iterable $references, RenderContext $context): ReferenceMap
    {
        $references = is_array($references) ? $references : iterator_to_array($references, false);

        $codes = [];
        foreach ($references as $reference) {
            if (Brands::ITEM_TYPE === $reference->type) {
                $codes[$reference->id] = true;
            }
        }

        return $this->decorated->load($references, $context)->with(Brands::ITEM_TYPE, array_intersect_key(Brand::all(), $codes));
    }
}
