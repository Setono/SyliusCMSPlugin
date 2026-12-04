<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Doctrine\ORM\EntityManagerInterface;
use Pagerfanta\Adapter\AdapterInterface;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Setono\SyliusCMSPlugin\Attribute\AsSource;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Setono\SyliusCMSPlugin\Source\SourceInterface;
use Setono\SyliusCMSPlugin\Tests\Application\Entity\Brand;

/**
 * A project's source of its own records, the enabled brands by code, which fills its Brands list fields. Only
 * ProjectListFieldKernel registers it
 */
#[AsSource(code: 'app_all_brands', label: 'app.cms.source.all_brands', of: Brand::class)]
final readonly class AllBrandsSource implements SourceInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function resolve(object $params, RenderContext $context): AdapterInterface
    {
        return new QueryAdapter(
            $this->entityManager->createQueryBuilder()
                ->select('brand')
                ->from(Brand::class, 'brand')
                ->andWhere('brand.enabled = true')
                ->addOrderBy('brand.code', 'ASC')
                ->addOrderBy('brand.id', 'ASC'),
            false,
        );
    }
}
