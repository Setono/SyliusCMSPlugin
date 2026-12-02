<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Admin;

/**
 * How complete the entries of one channel are in each of its locales, as the Overview's Translations shows it. See
 * "Overview" in docs/spec/admin.md
 */
final readonly class ChannelCompleteness
{
    /**
     * @internal
     *
     * @param int $entries how many entries are in the channel
     * @param list<LocaleCompleteness> $locales the channel's locales, its default locale first
     */
    public function __construct(
        /** @internal */
        public string $channelCode,
        /** @internal */
        public string $channelName,
        /** @internal */
        public int $entries,
        /** @internal */
        public array $locales,
    ) {
    }
}
