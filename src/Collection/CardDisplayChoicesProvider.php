<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Collection;

use Setono\SyliusCMSPlugin\Field\ChoicesProviderInterface;

/**
 * What the Entries block's display is picked from: every display a content type has a card for, such as grid,
 * carousel and accordion, named by setono_sylius_cms.choice.entries_display.<display>, or by the display itself without
 * a translation. The builder narrows them to the displays the listed entries have cards for. See "The Entries block" in
 * docs/spec/collections.md
 *
 * Its class name is promised, so a project's Choice field can name it in choicesProvider. Its constructor is internal.
 * See "Dynamic choices" in docs/spec/extending.md
 */
final readonly class CardDisplayChoicesProvider implements ChoicesProviderInterface
{
    /**
     * @internal
     */
    public function __construct(
        private CardDisplays $cardDisplays,
        private CollectionNames $collectionNames,
    ) {
    }

    public function getChoices(string $localeCode): array
    {
        $choices = [];
        foreach ($this->cardDisplays->all() as $display) {
            $choices[$display] = $this->collectionNames->display($display, $localeCode);
        }

        return $choices;
    }
}
