<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Media;

use PHPUnit\Framework\TestCase;
use Setono\SyliusCMSPlugin\Media\FocalPoint;

/**
 * The point of an image a crop keeps in view, as "Images" in docs/spec/extending.md promises it
 */
final class FocalPointTest extends TestCase
{
    /**
     * @test
     */
    public function it_is_the_middle_of_the_image_by_default(): void
    {
        $center = FocalPoint::center();

        self::assertSame(0.5, $center->x);
        self::assertSame(0.5, $center->y);
        self::assertTrue((new FocalPoint())->equals($center));
    }

    /**
     * @test
     */
    public function it_equals_a_focal_point_at_the_same_place_only(): void
    {
        $point = new FocalPoint(x: 0.25, y: 0.75);

        self::assertTrue($point->equals(new FocalPoint(0.25, 0.75)));
        self::assertFalse($point->equals(new FocalPoint(0.75, 0.25)));
        self::assertFalse($point->equals(FocalPoint::center()));
    }

    /**
     * @test
     */
    public function it_takes_the_edges_of_the_image(): void
    {
        $topLeft = new FocalPoint(0.0, 0.0);
        $bottomRight = new FocalPoint(1.0, 1.0);

        self::assertSame([0.0, 0.0], [$topLeft->x, $topLeft->y]);
        self::assertSame([1.0, 1.0], [$bottomRight->x, $bottomRight->y]);
    }

    /**
     * @test
     *
     * @dataProvider provideOutside
     */
    public function it_refuses_a_point_outside_the_image(float $x, float $y): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new FocalPoint($x, $y);
    }

    /**
     * @return iterable<string, array{float, float}>
     */
    public function provideOutside(): iterable
    {
        yield 'left of it' => [-0.1, 0.5];
        yield 'right of it' => [1.1, 0.5];
        yield 'above it' => [0.5, -0.1];
        yield 'below it' => [0.5, 1.1];
        yield 'NaN' => [\NAN, 0.5];
    }
}
