<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Query;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\OrderBy;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusCMSPlugin\Query\DeclaredEntryOrder;
use Setono\SyliusCMSPlugin\Registry\ContentTypeRegistry;
use Setono\SyliusCMSPlugin\Tests\Application\Entity\Announcement;
use Setono\SyliusCMSPlugin\Tests\Unit\Registry\Fixture\Location;
use Setono\SyliusCMSPlugin\Tests\Unit\Registry\Fixture\Recipe;

/**
 * A project's entry source orders the visible entries query by the order the content type declares, as the shipped
 * entry sources do. See "Sources" in docs/spec/extending.md and "Entry sources" in docs/spec/sources.md
 */
final class DeclaredEntryOrderTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @test
     */
    public function it_orders_the_entries_by_the_properties_the_content_type_declares_and_then_by_id(): void
    {
        self::assertSame(['entry.city ASC', 'entry.id ASC'], $this->orderOf('location'));
    }

    /**
     * @test
     */
    public function it_orders_the_entries_newest_first_and_then_by_id_when_the_content_type_declares_no_order(): void
    {
        self::assertSame(['entry.createdAt DESC', 'entry.id ASC'], $this->orderOf('recipe'));
    }

    /**
     * @test
     */
    public function it_orders_the_entries_by_the_position_editors_drag_them_into_and_then_by_id(): void
    {
        self::assertSame(['entry.position ASC', 'entry.id ASC'], $this->orderOf('announcement'));
    }

    /**
     * @test
     */
    public function it_refuses_a_content_type_the_code_does_not_have(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->orderOf('store_location');
    }

    /**
     * @return list<string>
     */
    private function orderOf(string $contentType): array
    {
        $queryBuilder = new QueryBuilder($this->prophesize(EntityManagerInterface::class)->reveal());

        (new DeclaredEntryOrder(new ContentTypeRegistry([
            'location' => ['model' => Location::class, 'translation' => null, 'resource' => 'app.location'],
            'recipe' => ['model' => Recipe::class, 'translation' => null, 'resource' => 'app.recipe'],
            'announcement' => ['model' => Announcement::class, 'translation' => null, 'resource' => 'app.announcement'],
        ])))->applyTo($queryBuilder, $contentType);

        /** @var list<OrderBy> $orderBy */
        $orderBy = $queryBuilder->getDQLPart('orderBy');

        return array_merge(...array_map(static fn (OrderBy $part): array => $part->getParts(), $orderBy));
    }
}
