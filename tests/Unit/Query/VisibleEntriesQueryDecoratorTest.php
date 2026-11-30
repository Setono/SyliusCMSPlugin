<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Query;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusCMSPlugin\Query\VisibleEntriesQueryInterface;
use Setono\SyliusCMSPlugin\Tests\Support\Rendering;
use Setono\SyliusCMSPlugin\Tests\Unit\Query\Fixture\HiddenEntriesQuery;

/**
 * A project decorates or replaces the visible entries query by implementing what "Sources" in docs/spec/extending.md
 * promises, createQueryBuilder(), and nothing else
 */
final class VisibleEntriesQueryDecoratorTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @test
     */
    public function it_promises_create_query_builder_alone(): void
    {
        $methods = array_map(static fn (\ReflectionMethod $method): string => $method->getName(), (new \ReflectionClass(VisibleEntriesQueryInterface::class))->getMethods());

        self::assertSame(['createQueryBuilder'], $methods);
    }

    /**
     * @test
     */
    public function it_lets_a_decorator_that_implements_create_query_builder_alone_build_on_the_query_it_decorates(): void
    {
        $context = Rendering::context();
        $queryBuilder = new QueryBuilder($this->prophesize(EntityManagerInterface::class)->reveal());
        $visibleEntries = $this->prophesize(VisibleEntriesQueryInterface::class);
        $visibleEntries->createQueryBuilder('page', $context)->willReturn($queryBuilder);
        $decorator = new HiddenEntriesQuery($visibleEntries->reveal());
        $decorator->hide('0193a5be-71b0-7a3c-9d4e-5f6a7b8c9d0e');

        $decorated = $decorator->createQueryBuilder('page', $context);

        self::assertSame($queryBuilder, $decorated);
        $where = $decorated->getDQLPart('where');
        self::assertInstanceOf(Andx::class, $where);
        self::assertSame(['entry.uuid NOT IN (:app_hidden)'], $where->getParts());
        self::assertSame(['0193a5be-71b0-7a3c-9d4e-5f6a7b8c9d0e'], $decorated->getParameter('app_hidden')?->getValue());
    }
}
