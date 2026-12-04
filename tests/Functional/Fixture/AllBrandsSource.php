<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Pagerfanta\Adapter\AdapterInterface;
use Pagerfanta\Adapter\ArrayAdapter;
use Setono\SyliusCMSPlugin\Attribute\AsSource;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Setono\SyliusCMSPlugin\Source\SourceInterface;

/**
 * A project's source of its own records, every brand, which fills its Brands list fields. Only ProjectListFieldKernel
 * registers it
 */
#[AsSource(code: 'app_all_brands', label: 'app.cms.source.all_brands', of: Brand::class)]
final readonly class AllBrandsSource implements SourceInterface
{
    public function resolve(object $params, RenderContext $context): AdapterInterface
    {
        return new ArrayAdapter(array_values(Brand::all()));
    }
}
