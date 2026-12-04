<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Query;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusCMSPlugin\Query\VisibleTaxonsQuery;
use Setono\SyliusCMSPlugin\Query\VisibleTaxonsQueryInterface;
use Setono\SyliusCMSPlugin\Tests\Support\Rendering;
use Sylius\Component\Core\Model\Taxon;

/**
 * A source or a project's decorator builds on the visible taxons query by its root alias, ROOT_ALIAS. See "Sources" in
 * docs/spec/extending.md
 */
final class VisibleTaxonsQueryTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @test
     */
    public function it_roots_the_query_at_its_root_alias_taxon_without_an_order(): void
    {
        $entityManager = $this->prophesize(EntityManagerInterface::class);
        $entityManager->createQueryBuilder()->will(static fn (): QueryBuilder => new QueryBuilder($entityManager->reveal()));
        $managerRegistry = $this->prophesize(ManagerRegistry::class);
        $managerRegistry->getManagerForClass(Taxon::class)->willReturn($entityManager->reveal());

        $queryBuilder = (new VisibleTaxonsQuery($managerRegistry->reveal(), Taxon::class))->createQueryBuilder(Rendering::context());

        self::assertSame(['taxon'], $queryBuilder->getRootAliases());
        self::assertSame([VisibleTaxonsQueryInterface::ROOT_ALIAS], $queryBuilder->getRootAliases());
        self::assertSame([], $queryBuilder->getDQLPart('orderBy'));
    }
}
