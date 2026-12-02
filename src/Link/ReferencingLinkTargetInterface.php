<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Link;

use Setono\SyliusCMSPlugin\Field\Reference;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A link target whose refs refer to entries, or to products, taxons or media items, which the plugin loads before a
 * block tree renders. A Link field and rich text list the references of their links, so they're loaded with every other
 * reference of the tree, with one query per type, the link is built from what was loaded for the shopper, and the admin
 * flags a link to an entry or a record that was deleted as a broken reference. The plugin doesn't call resolve() for
 * these links, which loads the one entry or record itself for a caller that has only the ref. See "Link targets" in
 * docs/spec/extending.md and "Rendering a block tree" in docs/spec/rendering.md
 */
interface ReferencingLinkTargetInterface extends LinkTargetInterface
{
    /**
     * What the ref refers to, of the type entry, product, taxon or media_item, or null when it can't refer to anything,
     * such as a UUID that isn't one. A link isn't an export's dependency, so its dependency is false
     */
    public function reference(string $ref): ?Reference;

    /**
     * Where a link to the entry or record leads, or null when it leads nowhere for the shopper, such as an entry without a
     * URL. It isn't called when it didn't load, as it was deleted or the shopper may not see it: the link isn't
     * rendered
     *
     * @param object $record what the reference resolved to for the shopper: an entry, or the record of a product, a
     *                       taxon or a media item
     * @param string $ref the ref that referred to it, which the resolved link carries
     */
    public function link(object $record, string $ref, RenderContext $context): ?ResolvedLink;
}
