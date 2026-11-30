<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Media;

use PHPUnit\Framework\TestCase;
use Setono\SyliusCMSPlugin\Media\FocalPoint;
use Setono\SyliusCMSPlugin\Media\ImageFormat;
use Setono\SyliusCMSPlugin\Media\ImageTransform;

/**
 * The image variant an image provider builds a URL for, as "Images" in docs/spec/extending.md promises it
 */
final class ImageTransformTest extends TestCase
{
    /**
     * @test
     */
    public function it_keeps_the_focal_point_in_the_middle_unless_given_one(): void
    {
        $transform = new ImageTransform(width: 640, aspectRatio: null, format: ImageFormat::Webp);

        self::assertTrue($transform->focalPoint->equals(FocalPoint::center()));
    }

    /**
     * @test
     *
     * @dataProvider provideHeights
     */
    public function it_gives_the_height_its_aspect_ratio_gives_rounded_to_a_whole_pixel(int $width, float $aspectRatio, int $height): void
    {
        self::assertSame($height, (new ImageTransform($width, $aspectRatio, ImageFormat::Original))->height());
    }

    /**
     * @return iterable<string, array{int, float, int}>
     */
    public function provideHeights(): iterable
    {
        yield '16:9' => [1280, 16 / 9, 720];
        yield 'square' => [640, 1.0, 640];
        yield 'portrait' => [600, 2 / 3, 900];
        yield 'rounded up' => [1000, 1.5, 667];
        yield 'rounded down' => [1001, 3.0, 334];
        yield 'at least one pixel' => [1, 3.0, 1];
    }

    /**
     * @test
     */
    public function it_has_no_height_when_it_keeps_the_aspect_ratio_of_its_source(): void
    {
        self::assertNull((new ImageTransform(640, null, ImageFormat::Avif))->height());
    }

    /**
     * @test
     *
     * @dataProvider provideInvalidSizes
     */
    public function it_refuses_a_width_or_an_aspect_ratio_that_is_not_positive(int $width, ?float $aspectRatio): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ImageTransform($width, $aspectRatio, ImageFormat::Webp);
    }

    /**
     * @return iterable<string, array{int, float|null}>
     */
    public function provideInvalidSizes(): iterable
    {
        yield 'no width' => [0, null];
        yield 'negative width' => [-320, 1.0];
        yield 'no aspect ratio' => [640, 0.0];
        yield 'negative aspect ratio' => [640, -1.5];
        yield 'infinite aspect ratio' => [640, \INF];
        yield 'NaN aspect ratio' => [640, \NAN];
    }
}
