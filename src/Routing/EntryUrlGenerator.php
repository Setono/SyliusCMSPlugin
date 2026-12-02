<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Routing;

use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Setono\SyliusCMSPlugin\Seo\CanonicalUrlGeneratorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Loads the entry as the shopper may see it, with one query, and gives the URL of what's published: a working copy, such
 * as the builder previews, leads to where shoppers reach the entry
 *
 * @internal
 */
final readonly class EntryUrlGenerator implements EntryUrlGeneratorInterface
{
    /**
     * @param ReferenceTypeLoaderInterface $visibleEntries the entries the shopper may see
     */
    public function __construct(
        private ReferenceTypeLoaderInterface $visibleEntries,
        private CanonicalUrlGeneratorInterface $canonicalUrls,
    ) {
    }

    public function generate(EntryInterface $entry, RenderContext $context, int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH): ?string
    {
        $visible = $this->visibleEntries->load([$entry->getUuid()], $context)[$entry->getUuid()] ?? null;

        return $visible instanceof EntryInterface ? $this->canonicalUrls->generate($visible, $context->channel, $context->localeCode, $referenceType) : null;
    }
}
