<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Publishing;

use Setono\SyliusCMSPlugin\Model\EntryInterface;

/**
 * Saves an entry's on-save settings as the admin does, with the bookkeeping the model's setters leave out. A project
 * injects it by this interface. See "Writing content" in docs/spec/extending.md
 */
interface EntrySettingsSaverInterface
{
    /**
     * Saves an entry's on-save settings, which take effect at once, outside the draft. When something changed, it bumps
     * changedAt and, after the transaction commits, dispatches EntrySettingsChanged with what changed. A page made the
     * homepage of a channel takes it off the page that was its homepage, whose changedAt it bumps and for which it
     * dispatches EntrySettingsChanged with homepage too
     *
     * @throws InvalidEntrySettingsException when it refuses the settings, such as channels where another entry has
     *                                       published one of the entry's published URLs, homepages for an entry that
     *                                       isn't a page, a page made the homepage of a channel it isn't in, or one
     *                                       whose channel another save has just given another page as its homepage
     */
    public function save(EntryInterface $entry, EntrySettings $settings): void;
}
