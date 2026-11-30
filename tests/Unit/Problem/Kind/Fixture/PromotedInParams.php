<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Problem\Kind\Fixture;

use Setono\SyliusCMSPlugin\Field\Choice;
use Setono\SyliusCMSPlugin\Field\Media;
use Setono\SyliusCMSPlugin\Targeting\ChannelChoicesProvider;
use Setono\SyliusCMSPlugin\Targeting\CustomerGroupChoicesProvider;
use Setono\SyliusCMSPlugin\Targeting\LocaleChoicesProvider;

final class PromotedInParams
{
    /** @var list<string> channel codes */
    #[Choice(label: 'Channels', multiple: true, choicesProvider: ChannelChoicesProvider::class)]
    public array $channels = [];

    /** @var string|null a locale code */
    #[Choice(label: 'Locale', choicesProvider: LocaleChoicesProvider::class)]
    public ?string $locale = null;

    /** @var list<string> customer group codes, @guest and @no_group */
    #[Choice(label: 'Groups', multiple: true, choicesProvider: CustomerGroupChoicesProvider::class)]
    public array $groups = [];

    /** @var string|null a media item's UUID */
    #[Media(label: 'Badge')]
    public ?string $badge = null;
}
