<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tree;

use Setono\SyliusCMSPlugin\Model\EntryInterface;

/**
 * An entry whose block tree shows a snippet through a Snippet field: in its published content, which shoppers see, in
 * its working copy, which publishing it would put there, or in both
 *
 * Its class name is promised, as the return type of cms_admin_entry_used_in(), but its members are internal. See "Admin"
 * in docs/spec/extending.md
 */
final readonly class SnippetUse
{
    /**
     * @internal
     *
     * @param bool $published whether its published content shows the snippet
     * @param EntryInterface|null $workingCopy its working copy, when that shows the snippet, or null
     */
    public function __construct(
        /** @internal */
        public EntryInterface $entry,
        /** @internal */
        public bool $published,
        /** @internal */
        public ?EntryInterface $workingCopy,
    ) {
    }
}
