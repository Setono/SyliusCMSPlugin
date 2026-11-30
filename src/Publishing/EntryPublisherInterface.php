<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Publishing;

use Setono\SyliusCMSPlugin\Model\EntryInterface;

/**
 * Publishes entries, for the builder, the admin, imports and a project's own code, such as an import from a PIM. See
 * "Writing content" under "Integrating" in docs/spec/extending.md, and "Publishing now" in docs/spec/publishing.md
 */
interface EntryPublisherInterface
{
    /**
     * Makes the entry's working copy the content shoppers see, as Publish does in the builder: a published entry's draft,
     * or the rows of one that was never published. It dispatches BeforeEntryPublish inside its transaction, and
     * EntryPublished once that commits. It ends the entry's scheduled publish, if it has one
     *
     * @throws InvalidEntryException when validation finds errors in the entry's working copy
     * @throws PublishVetoedException when a BeforeEntryPublish listener vetoes the publish
     */
    public function publish(EntryInterface $entry): void;

    /**
     * Runs the entry's scheduled publish, as the Messenger worker does when its time comes: a publish whose revision
     * records it as scheduled, by who scheduled it, and whose EntryPublished says it was scheduled
     *
     * @internal the Messenger worker's, not part of the promised interface
     *
     * @param string $token the token of the scheduled publish the message is for
     *
     * @return bool false when the entry has no scheduled publish with the token waiting, because it was cancelled,
     *              replaced, published already or stopped, and nothing was done
     *
     * @throws InvalidEntryException when validation finds errors in the entry's working copy, and nothing was published
     * @throws PublishVetoedException when a BeforeEntryPublish listener vetoes the publish, and nothing was published
     */
    public function publishScheduled(EntryInterface $entry, string $token): bool;
}
