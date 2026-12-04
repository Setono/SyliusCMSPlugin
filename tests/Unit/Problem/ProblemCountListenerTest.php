<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Problem;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Setono\SyliusCMSPlugin\Model\Draft;
use Setono\SyliusCMSPlugin\Model\EntryAudienceGroup;
use Setono\SyliusCMSPlugin\Model\EntryChannel;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Model\EntryPresence;
use Setono\SyliusCMSPlugin\Model\Page;
use Setono\SyliusCMSPlugin\Model\PageTranslation;
use Setono\SyliusCMSPlugin\Model\Placement;
use Setono\SyliusCMSPlugin\Model\SavedChangeSet;
use Setono\SyliusCMSPlugin\Model\ScheduledPublish;
use Setono\SyliusCMSPlugin\Model\Snippet;
use Setono\SyliusCMSPlugin\Problem\ProblemCountListener;
use Setono\SyliusCMSPlugin\Problem\ProblemCountUpdaterInterface;
use Setono\SyliusCMSPlugin\Problem\ReferenceProblemKindInterface;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\ChannelAndTaxonReferences;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\CustomerGroupReferences;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\EveryReferenceType;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\ProductAndTaxonCodeReferences;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\ProductCodeAndStateReferences;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\Brand;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Model\Taxon;
use Sylius\Component\Customer\Model\CustomerGroup;
use Sylius\Component\Customer\Model\CustomerGroupInterface;
use Sylius\Component\Product\Model\Product;
use Sylius\Component\Product\Model\ProductInterface;
use Sylius\Component\Taxonomy\Model\TaxonInterface;

final class ProblemCountListenerTest extends TestCase
{
    use ProphecyTrait;

    /** @var ObjectProphecy<ProblemCountUpdaterInterface> */
    private ObjectProphecy $updater;

    /** @var list<list<EntryInterface>> the entries of each update() */
    private array $updated = [];

    protected function setUp(): void
    {
        $this->updater = $this->prophesize(ProblemCountUpdaterInterface::class);
        $updated = &$this->updated;
        $this->updater->update(Argument::any())->will(static function (array $arguments) use (&$updated): void {
            /** @var list<EntryInterface> $entries */
            $entries = $arguments[0];
            $updated[] = $entries;
        });
    }

    /**
     * @test
     *
     * @dataProvider provideWritesOfAnEntry
     *
     * @param \Closure(Page): array{list<object>, list<object>, list<object>} $scheduled the insertions, updates and deletions
     */
    public function it_counts_the_problems_of_an_entry_a_flush_writes_once_the_flush_is_done(\Closure $scheduled): void
    {
        $page = new Page();
        $listener = new ProblemCountListener($this->updater->reveal(), [], []);

        $listener->onFlush($this->flushing(...$scheduled($page)));
        self::assertSame([], $this->updated, 'Nothing is counted before the flush is done');

        $listener->postFlush();
        self::assertSame([[$page]], $this->updated);

        // What it wrote is counted once
        $listener->postFlush();
        self::assertSame([[$page]], $this->updated);
    }

    /**
     * @test
     */
    public function it_counts_the_problems_of_a_snippet_a_flush_adds_moves_or_removes_a_placement_of(): void
    {
        $snippet = new Snippet();
        $listener = new ProblemCountListener($this->updater->reveal(), [], []);

        foreach ([[[new Placement($snippet, 'shop.footer', 0)], [], []], [[], [new Placement($snippet, 'shop.footer', 1)], []], [[], [], [new Placement($snippet, 'shop.gone', 0)]]] as $scheduled) {
            $listener->onFlush($this->flushing(...$scheduled));
            $listener->postFlush();
        }

        self::assertSame([[$snippet], [$snippet], [$snippet]], $this->updated);
    }

    /**
     * @return iterable<string, array{\Closure(Page): array{list<object>, list<object>, list<object>}}>
     */
    public function provideWritesOfAnEntry(): iterable
    {
        yield 'the entry inserted' => [static fn (Page $page): array => [[$page], [], []]];
        yield 'the entry updated' => [static fn (Page $page): array => [[], [$page], []]];
        yield 'a translation inserted' => [static fn (Page $page): array => [[self::translationOf($page)], [], []]];
        yield 'a translation deleted' => [static fn (Page $page): array => [[], [], [self::translationOf($page)]]];
        yield 'its draft written' => [static fn (Page $page): array => [[], [self::draftOf($page)], []]];
        yield 'its draft deleted' => [static fn (Page $page): array => [[], [], [self::draftOf($page)]]];
        yield 'a channel added' => [static fn (Page $page): array => [[new EntryChannel($page, 'WEB')], [], []]];
        yield 'a channel removed' => [static fn (Page $page): array => [[], [], [new EntryChannel($page, 'WEB')]]];
        yield 'an audience group' => [static fn (Page $page): array => [[new EntryAudienceGroup($page, 'wholesale')], [], []]];
        yield 'its scheduled publish' => [static fn (Page $page): array => [[], [self::scheduledPublishOf($page)], []]];
    }

    /**
     * @test
     */
    public function it_counts_each_entry_once_however_much_of_it_a_flush_writes_and_only_the_entries_it_writes(): void
    {
        $page = new Page();
        $other = new Page();
        $listener = new ProblemCountListener($this->updater->reveal(), [], []);

        $listener->onFlush($this->flushing([self::translationOf($page), new EntryChannel($other, 'WEB')], [$page, self::draftOf($page)], [new EntryChannel($page, 'WEB')]));
        $listener->postFlush();

        self::assertSame([[$page, $other]], $this->updated);
    }

    /**
     * @test
     */
    public function it_counts_nothing_of_an_entry_a_flush_deletes(): void
    {
        $page = new Page();
        $listener = new ProblemCountListener($this->updater->reveal(), [], []);

        $listener->onFlush($this->flushing([], [self::draftOf($page)], [self::translationOf($page), $page, new EntryChannel($page, 'WEB')]));
        $listener->postFlush();

        self::assertSame([], $this->updated);
    }

    /**
     * @test
     */
    public function it_counts_nothing_of_a_translation_of_something_other_than_an_entry(): void
    {
        $translation = new PageTranslation();
        $translation->setLocale('en_US');
        (new Product())->addTranslation($translation);
        $listener = new ProblemCountListener($this->updater->reveal(), [], []);

        $listener->onFlush($this->flushing([$translation], [], []));
        $listener->postFlush();

        self::assertSame([], $this->updated);
    }

    /**
     * @test
     */
    public function it_counts_nothing_after_a_flush_that_writes_nothing_of_an_entry(): void
    {
        $page = new Page();
        $listener = new ProblemCountListener($this->updater->reveal(), [], []);

        // The builder's presence and its saved change sets are written apart from the entry
        $listener->onFlush($this->flushing([new SavedChangeSet($page, 1, '[]', new \DateTimeImmutable())], [new EntryPresence($page, 'sylius', 'Sylius', new \DateTimeImmutable())], []));
        $listener->postFlush();

        self::assertSame([], $this->updated);
    }

    /**
     * @test
     */
    public function it_counts_the_entries_that_reference_what_a_flush_writes_as_the_kinds_about_it_find_them(): void
    {
        $page = new Page();
        $referencing = new Page();
        $deleted = self::customerGroup('wholesale');
        $added = self::customerGroup('retail');
        $customerGroups = new CustomerGroupReferences([$referencing, $page]);
        $channelsAndTaxons = new ChannelAndTaxonReferences([new Page()]);
        $listener = new ProblemCountListener($this->updater->reveal(), ['groups' => $customerGroups, 'channels' => $channelsAndTaxons], [
            'groups' => [CustomerGroupInterface::class => null],
            'channels' => [ChannelInterface::class => null, TaxonInterface::class => null],
        ]);

        $listener->onFlush($this->flushing([$added], [$page], [$deleted]));
        self::assertSame([], $customerGroups->asked, 'Nothing is asked before the flush is done');
        $listener->postFlush();

        self::assertSame([[$added, $deleted]], $customerGroups->asked);
        self::assertSame([], $channelsAndTaxons->asked, 'A kind is asked only about what it references');
        self::assertSame([[$page, $referencing]], $this->updated);
    }

    /**
     * @test
     */
    public function it_asks_a_kind_about_all_it_references_that_a_flush_writes_at_once(): void
    {
        $taxon = new Taxon();
        $channel = new Channel();
        $customerGroups = new CustomerGroupReferences();
        $channelsAndTaxons = new ChannelAndTaxonReferences();
        $listener = new ProblemCountListener($this->updater->reveal(), ['groups' => $customerGroups, 'channels' => $channelsAndTaxons], [
            'groups' => [CustomerGroupInterface::class => null],
            'channels' => [ChannelInterface::class => null, TaxonInterface::class => null],
        ]);

        $listener->onFlush($this->flushing([$taxon], [new Page()], [$channel]));
        $listener->postFlush();

        self::assertSame([[$taxon, $channel]], $channelsAndTaxons->asked);
        self::assertSame([], $customerGroups->asked);
    }

    /**
     * @test
     */
    public function it_asks_no_kind_when_a_flush_writes_nothing_they_reference(): void
    {
        $page = new Page();
        $kinds = self::countingBuilds(['groups' => new CustomerGroupReferences([new Page()])]);
        $listener = new ProblemCountListener($this->updater->reveal(), $kinds, ['groups' => [CustomerGroupInterface::class => null]]);

        $listener->onFlush($this->flushing([], [$page, new Channel()], []));
        $listener->postFlush();
        $listener->postFlush();

        self::assertSame(0, $kinds->built, 'No kind is even built');
        self::assertSame([[$page]], $this->updated);
    }

    /**
     * Entries refer to a product or a taxon by its code, so only deleting one or changing its code breaks or mends a
     * reference to it
     *
     * @test
     */
    public function it_counts_the_entries_that_may_refer_to_a_record_a_flush_deletes_or_changes_the_code_of(): void
    {
        $referencing = new Page();
        $deleted = self::product('MUG');
        $recoded = self::product('CAP');
        $codes = new ProductAndTaxonCodeReferences([$referencing]);
        $listener = new ProblemCountListener($this->updater->reveal(), ['codes' => $codes], ['codes' => [ProductInterface::class => ['code'], TaxonInterface::class => ['code']]]);

        $listener->onFlush($this->flushing([], [$recoded], [$deleted]));
        $listener->preUpdate($this->updating($recoded, ['code' => ['HAT', 'CAP']]));
        $listener->postFlush();

        self::assertSame([[$deleted, $recoded]], $codes->asked);
        self::assertSame([['HAT']], $codes->formerValues, 'The entries that referred to its former code may too');
        self::assertSame([[$referencing]], $this->updated);
    }

    /**
     * A project's own record, such as a brand, by the field references name it by, which the pass adds to what a kind
     * about every reference type reads
     *
     * @test
     */
    public function it_counts_the_entries_that_may_refer_to_a_projects_record_a_flush_deletes_or_changes_the_field_of(): void
    {
        $referencing = new Page();
        $deleted = new Brand('ACME');
        $recoded = new Brand('GLOBEX');
        $renamed = new Brand('INITECH');
        $kind = new EveryReferenceType([$referencing]);
        $other = new ProductAndTaxonCodeReferences();
        $listener = new ProblemCountListener($this->updater->reveal(), ['every_type' => $kind, 'codes' => $other], [
            'every_type' => [Brand::class => ['code']],
            'codes' => [ProductInterface::class => ['code'], TaxonInterface::class => ['code']],
        ]);

        $listener->onFlush($this->flushing([new Brand('UMBRELLA')], [$recoded, $renamed], [$deleted]));
        $listener->preUpdate($this->updating($recoded, ['code' => ['HOOLI', 'GLOBEX']]));
        $listener->preUpdate($this->updating($renamed, ['name' => ['Initech', 'Initrode']]));
        $listener->postFlush();

        self::assertSame([[$deleted, $recoded]], $kind->asked);
        self::assertSame([['HOOLI']], $kind->formerValues);
        self::assertSame([], $other->asked, 'A kind is asked only about what it reads');
        self::assertSame([[$referencing]], $this->updated);
    }

    /**
     * So a product import or an edit of a product's name runs no query to find the entries that refer to it
     *
     * @test
     */
    public function it_asks_no_kind_about_a_record_a_flush_inserts_or_changes_only_other_fields_of_when_entries_refer_to_it_by_a_field(): void
    {
        $page = new Page();
        $renamed = self::product('MUG');
        $kinds = self::countingBuilds(['codes' => new ProductAndTaxonCodeReferences([new Page()])]);
        $listener = new ProblemCountListener($this->updater->reveal(), $kinds, ['codes' => [ProductInterface::class => ['code'], TaxonInterface::class => ['code']]]);

        $listener->onFlush($this->flushing([self::product('CAP'), new Taxon()], [$page, $renamed], []));
        $listener->preUpdate($this->updating($page, ['updatedAt' => [null, new \DateTime()]]));
        $listener->preUpdate($this->updating($renamed, ['enabled' => [true, false]]));
        $listener->postFlush();

        self::assertSame(0, $kinds->built, 'No kind is even built');
        self::assertSame([[$page]], $this->updated);
    }

    /**
     * Such as a snippet's audience, whether it's enabled and whether it's published, which make its placements
     * catch-alls or not
     *
     * @test
     */
    public function it_asks_a_kind_that_refers_to_a_class_by_several_fields_about_a_change_of_any_of_them(): void
    {
        $page = new Page();
        $disabled = self::product('MUG');
        $renamed = self::product('CAP');
        $kind = new ProductCodeAndStateReferences([$page]);
        $listener = new ProblemCountListener($this->updater->reveal(), ['codes_and_states' => $kind], ['codes_and_states' => [ProductInterface::class => ['code', 'enabled']]]);

        $listener->onFlush($this->flushing([], [$disabled, $renamed], []));
        $listener->preUpdate($this->updating($disabled, ['enabled' => [true, false]]));
        $listener->preUpdate($this->updating($renamed, ['updatedAt' => [null, new \DateTime()]]));
        $listener->postFlush();

        self::assertSame([[$disabled]], $kind->asked);
        self::assertSame([[$page]], $this->updated);
    }

    /**
     * A kind that reads every write of a class still hears of an insert, while one that refers to it by a field doesn't
     *
     * @test
     */
    public function it_asks_each_kind_only_about_the_writes_that_may_change_what_it_finds(): void
    {
        $taxon = new Taxon();
        $codes = new ProductAndTaxonCodeReferences();
        $channelsAndTaxons = new ChannelAndTaxonReferences();
        $listener = new ProblemCountListener($this->updater->reveal(), ['codes' => $codes, 'channels' => $channelsAndTaxons], [
            'codes' => [ProductInterface::class => ['code'], TaxonInterface::class => ['code']],
            'channels' => [ChannelInterface::class => null, TaxonInterface::class => null],
        ]);

        $listener->onFlush($this->flushing([$taxon], [], []));
        $listener->postFlush();

        self::assertSame([[$taxon]], $channelsAndTaxons->asked);
        self::assertSame([], $codes->asked, 'An inserted taxon breaks or mends no reference by code');
    }

    /**
     * @test
     */
    public function it_forgets_what_a_flush_that_failed_wrote(): void
    {
        $customerGroups = new CustomerGroupReferences([new Page()]);
        $listener = new ProblemCountListener($this->updater->reveal(), ['groups' => $customerGroups], ['groups' => [CustomerGroupInterface::class => null]]);
        $listener->onFlush($this->flushing([new Page(), self::customerGroup('wholesale')], [], []));

        $listener->reset();
        $listener->postFlush();

        self::assertSame([], $this->updated);
        self::assertSame([], $customerGroups->asked);
    }

    /**
     * @param list<object> $insertions
     * @param list<object> $updates
     * @param list<object> $deletions
     */
    private function flushing(array $insertions, array $updates, array $deletions): OnFlushEventArgs
    {
        $unitOfWork = $this->prophesize(UnitOfWork::class);
        $unitOfWork->getScheduledEntityInsertions()->willReturn($insertions);
        $unitOfWork->getScheduledEntityUpdates()->willReturn($updates);
        $unitOfWork->getScheduledEntityDeletions()->willReturn($deletions);

        $manager = $this->prophesize(EntityManagerInterface::class);
        $manager->getUnitOfWork()->willReturn($unitOfWork->reveal());

        return new OnFlushEventArgs($manager->reveal());
    }

    /**
     * An update of the entity in the flush, as Doctrine tells it after onFlush, with the fields it changes
     *
     * @param array<string, array{mixed, mixed}> $changeSet
     */
    private function updating(object $entity, array $changeSet): PreUpdateEventArgs
    {
        return new PreUpdateEventArgs($entity, $this->prophesize(EntityManagerInterface::class)->reveal(), $changeSet);
    }

    /**
     * The kinds, counting how often they're built
     *
     * @param array<string, ReferenceProblemKindInterface> $kinds by service id
     *
     * @return \IteratorAggregate<string, ReferenceProblemKindInterface>&object{built: int}
     */
    private static function countingBuilds(array $kinds): \IteratorAggregate
    {
        return new class($kinds) implements \IteratorAggregate {
            public int $built = 0;

            /**
             * @param array<string, ReferenceProblemKindInterface> $kinds
             */
            public function __construct(private readonly array $kinds)
            {
            }

            public function getIterator(): \Iterator
            {
                ++$this->built;

                return new \ArrayIterator($this->kinds);
            }
        };
    }

    private static function product(string $code): Product
    {
        $product = new Product();
        $product->setCode($code);

        return $product;
    }

    private static function customerGroup(string $code): CustomerGroup
    {
        $customerGroup = new CustomerGroup();
        $customerGroup->setCode($code);

        return $customerGroup;
    }

    private static function translationOf(Page $page): PageTranslation
    {
        $translation = new PageTranslation();
        $translation->setLocale('en_US');
        $page->addTranslation($translation);

        return $translation;
    }

    private static function draftOf(Page $page): Draft
    {
        $draft = new Draft();
        $draft->setEntry($page);

        return $draft;
    }

    private static function scheduledPublishOf(Page $page): ScheduledPublish
    {
        $scheduledPublish = new ScheduledPublish();
        $scheduledPublish->setEntry($page);

        return $scheduledPublish;
    }
}
