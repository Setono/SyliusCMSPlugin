<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Rendering;

use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Field\ReferenceType;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Query\VisibleEntriesQueryInterface;
use Setono\SyliusCMSPlugin\Registry\ContentTypeRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\UnknownContentTypeException;
use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Loads the entries references name, by UUID: those the shopper may see in the channel and locale, through the visible
 * entries query, so a link to an unpublished entry, or to one that isn't translated or not for the shopper's audience,
 * isn't rendered. The visible query is per content type, so it finds the entries first, then keeps the visible ones
 * with one query per content type among them. See "References to unavailable entries" in docs/spec/localization.md
 *
 * What it loaded for a render context it keeps until the request ends, so an entry link's URL, which
 * EntryUrlGeneratorInterface gives only while the shopper may see the entry, costs no query of its own for an entry the
 * page's references loaded. A flush may change what the shopper may see, such as a publish or an entry's settings
 * saved, and a clear detaches what it loaded, so it forgets everything on either, and a render context held on to,
 * such as a project's, sees the change
 *
 * @internal
 */
#[AsReferenceTypeLoader(type: ReferenceType::ENTRY, of: EntryInterface::class, by: 'uuid')]
final class EntryReferenceLoader implements ReferenceTypeLoaderInterface, ResetInterface
{
    /** @var \WeakMap<RenderContext, array<string, EntryInterface|null>> by render context: UUID => the entry, or null when the shopper may not see one */
    private \WeakMap $loaded;

    public function __construct(
        private readonly EntryRepositoryInterface $entries,
        private readonly ContentTypeRegistryInterface $contentTypes,
        private readonly VisibleEntriesQueryInterface $visibleEntries,
    ) {
        $this->loaded = new \WeakMap();
    }

    public function load(array $ids, RenderContext $context): array
    {
        $loaded = $this->loaded[$context] ?? [];
        $missing = array_values(array_diff($ids, array_keys($loaded)));
        if ([] !== $missing) {
            $loaded = array_replace($loaded, array_fill_keys($missing, null), $this->visible($missing, $context));
            $this->loaded[$context] = $loaded;
        }

        return array_filter(array_intersect_key($loaded, array_flip($ids)));
    }

    public function existing(array $ids): array
    {
        return $this->entries->findExistingUuids($ids);
    }

    public function reset(): void
    {
        $this->loaded = new \WeakMap();
    }

    public function postFlush(): void
    {
        $this->reset();
    }

    public function onClear(): void
    {
        $this->reset();
    }

    /**
     * @param list<string> $ids
     *
     * @return array<string, EntryInterface>
     */
    private function visible(array $ids, RenderContext $context): array
    {
        /** @var array<string, array<string, EntryInterface>> $byContentType content type code => UUID => entry */
        $byContentType = [];
        foreach ($this->entries->findByUuids($ids) as $entry) {
            try {
                $byContentType[$this->contentTypes->getByEntry($entry)->code][$entry->getUuid()] = $entry;
            } catch (UnknownContentTypeException) {
                // An entry of a content type the code no longer has shows nowhere
            }
        }

        $loaded = [];
        foreach ($byContentType as $contentType => $entries) {
            /** @var list<string> $visible */
            $visible = $this->visibleEntries->createQueryBuilder($contentType, $context)
                ->select(VisibleEntriesQueryInterface::ROOT_ALIAS . '.uuid')
                ->andWhere(VisibleEntriesQueryInterface::ROOT_ALIAS . '.uuid IN (:cms_uuids)')
                ->setParameter('cms_uuids', array_keys($entries))
                ->getQuery()
                ->getSingleColumnResult()
            ;

            foreach ($visible as $uuid) {
                $loaded[$uuid] = $entries[$uuid];
            }
        }

        return $loaded;
    }
}
