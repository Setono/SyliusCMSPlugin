<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Routing;

use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * An entry's URL in PHP, as cms_url() prints it, for a sitemap or an SEO plugin. See "Integrating" in
 * docs/spec/extending.md
 */
interface EntryUrlGeneratorInterface
{
    /**
     * The entry's URL in the context's channel and locale, while the shopper the context describes may see it there: its
     * own URL, or the channel's root, /{locale}/, for the channel's homepage. Null when it has no URL there, because its
     * content type has none or it has no slug in the locale, or the shopper may not see it
     *
     * @param UrlGeneratorInterface::ABSOLUTE_PATH|UrlGeneratorInterface::ABSOLUTE_URL $referenceType its path, as
     *                                                                                               Sylius's path()
     *                                                                                               gives, or an
     *                                                                                               absolute URL
     */
    public function generate(EntryInterface $entry, RenderContext $context, int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH): ?string;
}
