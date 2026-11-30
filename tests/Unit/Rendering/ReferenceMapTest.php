<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Rendering;

use PHPUnit\Framework\TestCase;
use Setono\SyliusCMSPlugin\Rendering\ReferenceMap;

/**
 * The map a field type handler reads the records of its references from, as "Rendering services" in
 * docs/spec/extending.md promises it
 */
final class ReferenceMapTest extends TestCase
{
    /**
     * @test
     */
    public function it_gives_the_record_a_reference_resolves_to_by_its_type_and_id(): void
    {
        $product = new \stdClass();
        $mediaItem = new \stdClass();
        $map = new ReferenceMap(records: [
            'product' => ['red_shirt' => $product],
            'media_item' => ['018f2f5c-0000-7000-8000-000000000001' => $mediaItem],
        ]);

        self::assertSame($product, $map->get('product', 'red_shirt'));
        self::assertSame($mediaItem, $map->get('media_item', '018f2f5c-0000-7000-8000-000000000001'));
        self::assertTrue($map->has('product', 'red_shirt'));
    }

    /**
     * @test
     */
    public function it_holds_no_record_for_a_reference_that_did_not_resolve(): void
    {
        $map = new ReferenceMap(records: ['product' => ['red_shirt' => new \stdClass()]]);

        self::assertNull($map->get('product', 'blue_shirt'));
        self::assertFalse($map->has('product', 'blue_shirt'));
        self::assertNull($map->get('taxon', 'red_shirt'));
        self::assertFalse($map->has('taxon', 'red_shirt'));
    }

    /**
     * @test
     */
    public function it_is_empty_when_built_without_records(): void
    {
        $map = new ReferenceMap();

        self::assertNull($map->get('entry', '018f2f5c-0000-7000-8000-000000000001'));
        self::assertSame([], $map->all('entry'));
    }

    /**
     * @test
     */
    public function it_gives_every_record_of_a_type_by_id(): void
    {
        $red = new \stdClass();
        $blue = new \stdClass();
        $map = new ReferenceMap(records: ['product' => ['red_shirt' => $red, 'blue_shirt' => $blue], 'taxon' => ['shirts' => new \stdClass()]]);

        self::assertSame(['red_shirt' => $red, 'blue_shirt' => $blue], $map->all('product'));
        self::assertSame([], $map->all('media_item'));
    }

    /**
     * @test
     */
    public function it_gives_a_map_with_records_of_a_type_added_over_those_it_holds_with_the_same_ids(): void
    {
        $red = new \stdClass();
        $blue = new \stdClass();
        $newRed = new \stdClass();
        $shirts = new \stdClass();
        $map = new ReferenceMap(records: ['product' => ['red_shirt' => $red, 'blue_shirt' => $blue]]);

        $added = $map->with('product', ['red_shirt' => $newRed])->with('taxon', ['shirts' => $shirts]);

        self::assertSame($newRed, $added->get('product', 'red_shirt'));
        self::assertSame($blue, $added->get('product', 'blue_shirt'));
        self::assertSame($shirts, $added->get('taxon', 'shirts'));
        self::assertSame($red, $map->get('product', 'red_shirt'), 'the map it was added to keeps its records');
        self::assertFalse($map->has('taxon', 'shirts'));
    }
}
