<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Doctrine\ORM\EntityManagerInterface;
use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Setono\SyliusCMSPlugin\Tests\Application\Entity\Brand;

/**
 * A project's reference type loader of its own records, brands, by code: those that are enabled for rendering, and any
 * for the admin's broken references. Only ProjectListFieldKernel registers it
 */
#[AsReferenceTypeLoader(type: Brands::ITEM_TYPE, of: Brand::class, by: 'code')]
final readonly class BrandReferenceTypeLoader implements ReferenceTypeLoaderInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function load(array $ids, RenderContext $context): array
    {
        $brands = [];
        foreach ($this->entityManager->getRepository(Brand::class)->findBy(['code' => $ids, 'enabled' => true]) as $brand) {
            $brands[$brand->getCode()] = $brand;
        }

        return $brands;
    }

    public function existing(array $ids): array
    {
        return array_map(static fn (Brand $brand): string => $brand->getCode(), $this->entityManager->getRepository(Brand::class)->findBy(['code' => $ids]));
    }
}
