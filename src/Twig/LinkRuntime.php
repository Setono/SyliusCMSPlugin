<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Twig;

use Setono\SyliusCMSPlugin\Link\ReferencingLinkTargetInterface;
use Setono\SyliusCMSPlugin\Link\ResolvedLink;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Routing\EntryUrlGeneratorInterface;
use Setono\SyliusCMSPlugin\Value\Link;
use Sylius\Component\Core\Model\TaxonInterface;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * cms_link() and cms_url(). See "Twig" in docs/spec/extending.md
 *
 * @internal
 */
final readonly class LinkRuntime implements RuntimeExtensionInterface
{
    /**
     * @param ReferencingLinkTargetInterface $taxonLinkTarget the taxon link target, which builds a taxon's URL
     */
    public function __construct(
        private EntryUrlGeneratorInterface $entryUrls,
        private ReferencingLinkTargetInterface $taxonLinkTarget,
        private RenderContexts $renderContexts,
    ) {
    }

    /**
     * Where a Link value leads for the shopper, with its anchor, and the target's name an empty label shows. Null means
     * don't render the link: it has none, its reference is broken, or the shopper may not see what it refers to
     */
    public function link(?Link $link): ?ResolvedLink
    {
        return $link?->resolved;
    }

    /**
     * An entry's path in the current channel and locale, the channel's root for its homepage, as
     * EntryUrlGeneratorInterface gives it in PHP, or a taxon's product listing, as its link target builds it. Null when
     * it has none, or the shopper may not see it there, such as a taxon without a translation in the locale. The channel
     * and locale are the render context's in a CMS template, and the shop's anywhere else
     *
     * @param array<string, mixed> $context
     */
    public function url(array $context, EntryInterface|TaxonInterface|null $subject): ?string
    {
        return match (true) {
            null === $subject => null,
            $subject instanceof EntryInterface => $this->entryUrls->generate($subject, $this->renderContexts->of($context)),
            default => $this->taxonLinkTarget->link($subject, (string) $subject->getCode(), $this->renderContexts->of($context))?->url,
        };
    }
}
