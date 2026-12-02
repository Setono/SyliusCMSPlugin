<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Media;

/**
 * Builds a file's public URL from its storage path, without a call to the storage: under /media/cms, where the web
 * server serves the default storage's directory, %kernel.project_dir%/public/media/cms. A project whose storage is
 * elsewhere, such as on S3, aliases MediaUrlGeneratorInterface to its own service, or to this class with the base URL
 * the storage is served at. Its constructor and generate() are promised. See "Image processing" in docs/spec/media.md
 * and "Images" in docs/spec/extending.md
 */
final readonly class MediaUrlGenerator implements MediaUrlGeneratorInterface
{
    /**
     * The URL the default storage's directory is served at
     *
     * @internal
     */
    public const BASE_URL = '/media/cms';

    private string $baseUrl;

    /**
     * @param string $baseUrl the URL the storage's root is served at, such as a bucket's or its CDN's, with or without a
     *                        trailing slash
     */
    public function __construct(string $baseUrl = self::BASE_URL)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function generate(string $path): string
    {
        return $this->baseUrl . '/' . ltrim($path, '/');
    }
}
