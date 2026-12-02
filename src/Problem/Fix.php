<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Preset\Preset;

/**
 * Where a problem is fixed: a link to an admin page, such as the builder at the block. The admin turns it into a URL
 * with the route and its parameters, so a problem kind needs no router. See "Problem kinds" in docs/spec/extending.md
 */
final readonly class Fix
{
    /**
     * @param string $label a translation key, such as "Open in builder"
     * @param array<string, string> $parameters the route's parameters, which may hold `_fragment`
     */
    public function __construct(
        public string $label,
        public string $route,
        public array $parameters = [],
    ) {
    }

    /**
     * Opens the entry in the builder, at the block when it's given, editing the locale when it's given
     */
    public static function inBuilder(EntryInterface $entry, ?string $block = null, ?string $locale = null): self
    {
        return new self('setono_sylius_cms.ui.fix_in_builder', 'setono_sylius_cms_admin_builder', array_filter(
            ['uuid' => $entry->getUuid(), 'block' => $block, 'locale' => $locale],
            static fn (?string $parameter): bool => null !== $parameter,
        ));
    }

    /**
     * Goes to the Publishing section of the entry's overview page, where its scheduled publish is published now,
     * scheduled again or cancelled
     */
    public static function inPublishing(EntryInterface $entry): self
    {
        return new self('setono_sylius_cms.ui.fix_in_publishing', 'setono_sylius_cms_admin_entry_show', ['uuid' => $entry->getUuid(), '_fragment' => 'cms-section-publishing']);
    }

    /**
     * Goes to the Placements section of the snippet's overview page, where its placements are added, moved and removed
     */
    public static function inPlacements(EntryInterface $entry): self
    {
        return new self('setono_sylius_cms.ui.fix_in_placements', 'setono_sylius_cms_admin_entry_show', ['uuid' => $entry->getUuid(), '_fragment' => 'cms-section-placements']);
    }

    /**
     * Goes to the editor preset on the Presets screen, in its tab. Its blocks are fixed by inserting it in the builder,
     * fixing them there and saving over it
     */
    public static function onPresetsScreen(Preset $preset): self
    {
        return new self('setono_sylius_cms.ui.fix_in_presets', 'setono_sylius_cms_admin_preset_index', [
            'tab' => null === $preset->startingPoint ? 'block_presets' : 'starting_points',
            '_fragment' => 'cms-preset-' . $preset->id(),
        ]);
    }
}
