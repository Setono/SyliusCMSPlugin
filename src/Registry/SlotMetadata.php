<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Registry;

/**
 * A slot as the code declares it under setono_sylius_cms.slots: its own identifier, never a template event's name
 * (ADR 0004), its label, the context keys it provides, its cap, and the template event it renders in, if it's tied to
 * one. Its properties are promised, as HostPageUrlGeneratorInterface::generate() takes it, and its constants and
 * methods are internal. See "Rendering services" in docs/spec/extending.md and "Slots" in docs/spec/slots.md
 */
final readonly class SlotMetadata
{
    /**
     * Codes joined by dots, such as product.after_price
     *
     * @internal
     */
    public const IDENTIFIER_PATTERN = '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)*$/';

    /**
     * The template event of Sylius's own homepage, such as store_homepage's, which a CMS homepage doesn't render
     *
     * @internal
     */
    public const STORE_HOMEPAGE_EVENT = 'sylius.shop.homepage';

    /**
     * @param string $label a translation key
     * @param list<string> $provides the context keys it provides
     * @param int|null $cap the number of placements that show at most, or null for no cap
     * @param string|null $templateEvent the Sylius template event it renders in, or null for a slot rendered with cms_slot()
     * @param int $templateEventPriority the priority of its block on the template event
     */
    public function __construct(
        public string $identifier,
        public string $label,
        public array $provides = [],
        public ?int $cap = null,
        public ?string $templateEvent = null,
        public int $templateEventPriority = 0,
    ) {
    }

    /**
     * @internal
     */
    public static function isIdentifier(string $identifier): bool
    {
        return 1 === preg_match(self::IDENTIFIER_PATTERN, $identifier);
    }

    /**
     * The classes of the wrapper a slot with something to show prints: cms-slot, and a modifier of its identifier with
     * its dots and underscores turned into hyphens, such as cms-slot--product-after-price
     *
     * @internal
     */
    public function wrapperClass(): string
    {
        return 'cms-slot cms-slot--' . strtr($this->identifier, '._', '--');
    }

    /**
     * Whether it's tied to the template event of Sylius's own homepage, such as the stock slot store_homepage: a channel
     * whose homepage is a CMS page doesn't render it. See "Rendering the homepage" in docs/spec/urls-and-seo.md
     *
     * @internal
     */
    public function isOnStoreHomepage(): bool
    {
        return self::STORE_HOMEPAGE_EVENT === $this->templateEvent;
    }

    /**
     * Whether a placement that matches still wins when this many above it already won: always in a slot without a cap
     *
     * @internal
     */
    public function hasSeatFor(int $won): bool
    {
        return null === $this->cap || $won < $this->cap;
    }

    /**
     * Whether it provides every one of these context keys, which a snippet that needs them must find where it's placed
     *
     * @param list<string> $keys
     *
     * @internal
     */
    public function providesAll(array $keys): bool
    {
        return [] === $this->unprovided($keys);
    }

    /**
     * The ones of these context keys it doesn't provide, in the order given
     *
     * @param list<string> $keys
     *
     * @return list<string>
     *
     * @internal
     */
    public function unprovided(array $keys): array
    {
        return array_values(array_diff($keys, $this->provides));
    }

    /**
     * Whether the page scope of a placement in it may hold a condition of the kind: one that reads the host page, and
     * needs only what it provides. See "Page scopes" in docs/spec/slots.md
     *
     * @internal
     */
    public function canScopeWith(ConditionKindMetadata $kind): bool
    {
        return $kind->readsHostPage() && $this->providesAll($kind->needs);
    }
}
