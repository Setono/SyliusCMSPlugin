<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Media;

use PHPUnit\Framework\TestCase;
use Setono\SyliusCMSPlugin\Media\ImageFormat;

/**
 * The formats an image variant is output in, as "Images" in docs/spec/extending.md promises them
 */
final class ImageFormatTest extends TestCase
{
    /**
     * @test
     */
    public function it_names_the_mime_type_a_source_type_takes_for_a_format_of_its_own(): void
    {
        self::assertSame('image/webp', ImageFormat::Webp->mimeType());
        self::assertSame('image/avif', ImageFormat::Avif->mimeType());
    }

    /**
     * @test
     */
    public function it_names_no_mime_type_for_the_source_format(): void
    {
        self::assertNull(ImageFormat::Original->mimeType());
    }

    /**
     * @test
     */
    public function it_is_backed_by_the_format_names(): void
    {
        self::assertSame(['webp', 'avif', 'original'], array_map(static fn (ImageFormat $format): string => $format->value, ImageFormat::cases()));
    }
}
