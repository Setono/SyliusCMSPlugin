<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Pagerfanta\Pagerfanta;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Problem\ProblemCountProviderInterface;

/**
 * Finds entries of any content type. It's the repository of the setono_sylius_cms.entry resource, whose grids are the
 * admin's entry lists
 */
interface EntryRepositoryInterface
{
    /**
     * @internal
     */
    public function findOneByUuid(string $uuid): ?EntryInterface;

    /**
     * The entries with these UUIDs, of any content type
     *
     * @internal
     *
     * @param list<string> $uuids
     *
     * @return list<EntryInterface>
     */
    public function findByUuids(array $uuids): array;

    /**
     * Those of the UUIDs that an entry has
     *
     * @internal
     *
     * @param list<string> $uuids
     *
     * @return list<string>
     */
    public function findExistingUuids(array $uuids): array;

    /**
     * The entry with this id. One the entity manager has loaded already is answered without a query
     *
     * @internal
     */
    public function findOneById(int $id): ?EntryInterface;

    /**
     * Every entry, one at a time, so a caller going through all of them can clear the entity manager as it goes
     *
     * @internal
     *
     * @return iterable<EntryInterface>
     */
    public function iterateAll(): iterable;

    /**
     * Every entry of the content type, the one created first first
     *
     * @internal
     *
     * @param string $contentType a content type code
     *
     * @return list<EntryInterface>
     */
    public function findByContentType(string $contentType): array;

    /**
     * The entries whose title or slug in any locale contains the search, ignoring case, of every content type but those
     * left out, newest first
     *
     * @internal
     *
     * @param list<string> $hiddenContentTypes the codes of content types whose entries it leaves out
     *
     * @return list<EntryInterface>
     */
    public function search(string $search, int $limit, array $hiddenContentTypes = []): array;

    /**
     * The entries of an admin list: of the content type, or of every content type when it's null. Entries are "o", and
     * the grids' filters reach their translations as "translation". The translations and audience groups are fetched
     * with them, for the rows (see "Entry lists" in docs/spec/admin.md). A content type ordered by position lists its
     * entries in that order, before the sorting a grid adds
     *
     * @internal
     *
     * @param string|null $contentType a content type code
     * @param list<string> $hiddenContentTypes the codes of content types whose entries every content type's list leaves
     *                                         out, such as those switched off in setono_sylius_cms.disabled.content_types
     */
    public function createListQueryBuilder(?string $contentType = null, array $hiddenContentTypes = []): QueryBuilder;

    /**
     * The entries of a collection's admin list, which lists its categories too, such as the blog's posts and
     * categories: those of the content type and of the category content type it declares, unless that's hidden. As in
     * createListQueryBuilder(), entries are "o", with their translations and audience groups fetched
     *
     * @internal
     *
     * @param string $contentType the code of the collection's content type, such as blog_post
     * @param list<string> $hiddenContentTypes the codes of content types whose entries it leaves out
     */
    public function createCollectionListQueryBuilder(string $contentType, array $hiddenContentTypes = []): QueryBuilder;

    /**
     * How many entries the content type has, or every content type when it's null
     *
     * @internal
     *
     * @param string|null $contentType a content type code
     * @param list<string> $hiddenContentTypes the codes of content types whose entries every content type's count leaves out
     */
    public function countEntries(?string $contentType = null, array $hiddenContentTypes = []): int;

    /**
     * The entries whose date window starts after $now, the first to start first, which the Overview's Coming up lists:
     * those enabled, and published or with a publish that hasn't failed scheduled for their start or before, as only
     * their start changes what shoppers see
     *
     * @internal
     *
     * @param list<string> $hiddenContentTypes the codes of the content types switched off, whose entries are left out
     *
     * @return list<EntryInterface>
     */
    public function findStartingAfter(\DateTimeImmutable $now, int $limit, array $hiddenContentTypes = []): array;

    /**
     * The entries whose date window ends after $now, the first to end first, which the Overview's Coming up lists:
     * those enabled, and published or with a publish that hasn't failed scheduled for their end or before, as only
     * their end changes what shoppers see
     *
     * @internal
     *
     * @param list<string> $hiddenContentTypes the codes of the content types switched off, whose entries are left out
     *
     * @return list<EntryInterface>
     */
    public function findEndingAfter(\DateTimeImmutable $now, int $limit, array $hiddenContentTypes = []): array;

    /**
     * The entries a draft is in progress for: those with a draft, which are published entries with unpublished changes,
     * and those never published, which are their own working copy. The one edited last first, which the Overview's
     * Drafts in progress lists
     *
     * @internal
     *
     * @param list<string> $hiddenContentTypes the codes of the content types switched off, whose entries are left out
     *
     * @return list<EntryInterface>
     */
    public function findDraftsInProgress(int $limit, array $hiddenContentTypes = []): array;

    /**
     * The entries the lists' Needs attention filter finds, those with an error or a warning by the counts stored with
     * each, the one edited last first, which the Overview's Needs attention pages through
     *
     * @internal
     *
     * @param list<string> $hiddenContentTypes the codes of the content types switched off, whose entries are left out
     *
     * @return Pagerfanta<EntryInterface>
     */
    public function createNeedingAttentionPaginator(ProblemCountProviderInterface $problemCounts, array $hiddenContentTypes = []): Pagerfanta;

    /**
     * The entries that may name one of the customer groups in their audience or in a customer group condition, in
     * their rows or their draft. As a draft is JSON, it's the entries whose rows or draft hold a code anywhere, which
     * can be more than those that name it
     *
     * @internal
     *
     * @param list<string> $codes
     *
     * @return list<EntryInterface>
     */
    public function findByCustomerGroupCodes(array $codes): array;

    /**
     * The entries that may refer to one of the records, by their codes or UUIDs, in their rows' block tree or their
     * draft, or, for an entry, in an indexed field of their published content, such as a post's categories, through the
     * reference table, or in the column of an Entry or Snippet field of their content type's own. As the tree and the
     * draft are JSON, it's the entries that hold one of them as a JSON string anywhere, which can be more than those that
     * refer to it. The JSON column of a content type's own list field that isn't indexed isn't searched, as no portable
     * query can
     *
     * @param list<string> $ids
     *
     * @return list<EntryInterface>
     */
    public function findReferencing(array $ids): array;
}
