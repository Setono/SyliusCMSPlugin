<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Admin;

use Setono\SyliusCMSPlugin\Builder\EntryStatus;
use Setono\SyliusCMSPlugin\Model\DraftInterface;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Model\ScheduledPublishInterface;
use Setono\SyliusCMSPlugin\Problem\ProblemCount;
use Setono\SyliusCMSPlugin\Registry\ContentTypeMetadata;

/**
 * An entry as a row of the admin's lists shows it, and the header of its overview page. The title and URL are its
 * working copy's: its draft's, when it has one (ADR 0009). Last edited is read from the entry. See "Entry lists" and
 * "Entry overview page" in docs/spec/admin.md
 */
final readonly class EntryRow
{
    /**
     * @internal
     *
     * @param string|null $title the title in the locale shown: the admin user's, or else the store's default, or else the first
     * @param string|null $url the path of its URL in that locale, or null when it has no URL of its own or no slug
     * @param list<StatusLabel> $statusLabels
     * @param EntryStatus $status the entry's state: never published, published, or with unpublished changes
     * @param DraftInterface|null $draft the entry's draft, loaded with its page, or null when it has none
     * @param ScheduledPublishInterface|null $scheduledPublish the entry's scheduled publish, loaded with its page, or
     *                                                        null when it has none
     * @param EntryStatus|null $scheduledPublishStatus its state: publishes at a time, overdue or failed, or
     *                                           null when there's none
     * @param ProblemCount $problems its errors and warnings, as the lists' problem marker shows them
     * @param list<string> $categories the titles of its categories, as its working copy holds them, in a collection with categories
     */
    public function __construct(
        /** @internal */
        public EntryInterface $entry,
        /** @internal */
        public ContentTypeMetadata $contentType,
        /** @internal */
        public ?string $title,
        /** @internal */
        public ?string $url,
        /** @internal */
        public array $statusLabels,
        /** @internal */
        public EntryStatus $status,
        /** @internal */
        public ?DraftInterface $draft = null,
        /** @internal */
        public ?ScheduledPublishInterface $scheduledPublish = null,
        /** @internal */
        public ?EntryStatus $scheduledPublishStatus = null,
        /** @internal */
        public ProblemCount $problems = new ProblemCount(),
        /** @internal */
        public array $categories = [],
    ) {
    }
}
