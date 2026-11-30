<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Problem\Kind;

use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusCMSPlugin\Collection\IndexedFields;
use Setono\SyliusCMSPlugin\Condition\Kind\EntryInCategoryKind;
use Setono\SyliusCMSPlugin\Condition\Kind\EntryKind;
use Setono\SyliusCMSPlugin\Condition\Kind\ProductInTaxonKind;
use Setono\SyliusCMSPlugin\Condition\Kind\ProductKind;
use Setono\SyliusCMSPlugin\Condition\Kind\TaxonKind;
use Setono\SyliusCMSPlugin\Field\ChoiceHandler;
use Setono\SyliusCMSPlugin\Field\EntriesHandler;
use Setono\SyliusCMSPlugin\Field\FieldHandlerLocator;
use Setono\SyliusCMSPlugin\Field\ListFieldHandler;
use Setono\SyliusCMSPlugin\Field\MediaHandler;
use Setono\SyliusCMSPlugin\Field\ProductHandler;
use Setono\SyliusCMSPlugin\Field\ToggleHandler;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Model\MediaItemInterface;
use Setono\SyliusCMSPlugin\Model\Page;
use Setono\SyliusCMSPlugin\Model\Placement;
use Setono\SyliusCMSPlugin\Model\Snippet;
use Setono\SyliusCMSPlugin\Model\SnippetInterface;
use Setono\SyliusCMSPlugin\Problem\BrokenReferences;
use Setono\SyliusCMSPlugin\Problem\ConditionRecords;
use Setono\SyliusCMSPlugin\Problem\Fix;
use Setono\SyliusCMSPlugin\Problem\Kind\BrokenPageScopeReference;
use Setono\SyliusCMSPlugin\Problem\Problem;
use Setono\SyliusCMSPlugin\Problem\Severity;
use Setono\SyliusCMSPlugin\Registry\ContentTypeFields;
use Setono\SyliusCMSPlugin\Registry\ContentTypeRegistry;
use Setono\SyliusCMSPlugin\Registry\FieldReader;
use Setono\SyliusCMSPlugin\Registry\SlotRegistry;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Setono\SyliusCMSPlugin\Repository\PlacementRepositoryInterface;
use Setono\SyliusCMSPlugin\Tests\Support\Conditions;
use Setono\SyliusCMSPlugin\Tests\Support\Sources;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Kind\Fixture\PromotedIn;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Model\Product;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Customer\Model\CustomerGroup;
use Sylius\Component\Customer\Model\CustomerGroupInterface;
use Sylius\Component\Locale\Model\Locale;
use Sylius\Component\Locale\Model\LocaleInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * A placement's page scope that names a record the store no longer has, such as a deleted product, is a broken
 * reference on its snippet (ADR 0002), as one in a block's visibility condition is. See "Deleted records in
 * conditions" in docs/spec/targeting.md and "Problems" in docs/spec/admin.md
 */
final class BrokenPageScopeReferenceTest extends TestCase
{
    use ProphecyTrait;

    private const GONE_ENTRY = '0193a5be-6f1c-7d2e-9b41-6a8f0c2d3e4a';

    private const CATEGORY = '0193a5be-6f1c-7d2e-9b41-6a8f0c2d3e4b';

    private const GONE_MEDIA_ITEM = '0193a5be-6f1c-7d2e-9b41-6a8f0c2d3e4c';

    /**
     * @test
     */
    public function it_finds_a_deleted_product_named_in_a_page_scope_as_an_error_naming_the_slot_fixed_in_the_placements_section(): void
    {
        $snippet = new Snippet();
        $placement = new Placement($snippet, 'product.after_price', 0);
        $placement->setPageScope([self::condition(ProductKind::CODE, ['products' => ['MUG', 'HAT']])]);
        $products = $this->prophesize(ReferenceTypeLoaderInterface::class);
        $products->existing(['MUG', 'HAT'])->willReturn(['MUG']);

        self::assertEquals(
            [self::broken($snippet, 'setono_sylius_cms.field.product_condition.products', 'product')],
            [...$this->kind([$placement], ['product' => $products->reveal()])->findIn($snippet)],
        );
    }

    /**
     * The snippet's placements are checked together, with one query per type of record
     *
     * @test
     */
    public function it_finds_a_deleted_taxon_entry_category_or_media_item_named_in_a_page_scope_with_one_query_per_reference_type(): void
    {
        $snippet = new Snippet();
        $afterPrice = new Placement($snippet, 'product.after_price', 0);
        $afterPrice->setPageScope([
            self::condition(ProductInTaxonKind::CODE, ['taxons' => ['SHOES', 'HATS'], 'includeChildren' => true]),
            self::condition('promoted_in', ['badge' => self::GONE_MEDIA_ITEM]),
        ]);
        $layoutSlot = new Placement($snippet, 'page.after_hero', 0);
        $layoutSlot->setPageScope([
            self::condition(TaxonKind::CODE, ['taxons' => ['CAPS']]),
            self::condition(EntryKind::CODE, ['entries' => [self::GONE_ENTRY]], negate: true),
            self::condition(EntryInCategoryKind::CODE, ['categories' => [self::CATEGORY]]),
        ]);
        $taxons = $this->prophesize(ReferenceTypeLoaderInterface::class);
        $taxons->existing(['SHOES', 'HATS', 'CAPS'])->willReturn(['SHOES'])->shouldBeCalledOnce();
        $entries = $this->prophesize(ReferenceTypeLoaderInterface::class);
        $entries->existing([self::GONE_ENTRY, self::CATEGORY])->willReturn([self::CATEGORY])->shouldBeCalledOnce();
        $mediaItems = $this->prophesize(ReferenceTypeLoaderInterface::class);
        $mediaItems->existing([self::GONE_MEDIA_ITEM])->willReturn([])->shouldBeCalledOnce();

        $afterHero = 'setono_sylius_cms.slot.page.after_hero';
        self::assertEquals([
            self::broken($snippet, 'setono_sylius_cms.field.product_in_taxon_condition.taxons', 'taxon'),
            self::broken($snippet, 'Badge', 'media_item'),
            self::broken($snippet, 'setono_sylius_cms.field.taxon_condition.taxons', 'taxon', $afterHero),
            self::broken($snippet, 'setono_sylius_cms.field.entry_condition.entries', 'entry', $afterHero),
        ], [...$this->kind([$afterPrice, $layoutSlot], ['taxon' => $taxons->reveal(), 'entry' => $entries->reveal(), 'media_item' => $mediaItems->reveal()])->findIn($snippet)]);
    }

    /**
     * A parameter names them when it picks from the store's channels, locales or customer groups, as a project's kind
     * that reads the page may. "@guest" and "@no_group" are no groups
     *
     * @test
     */
    public function it_finds_a_channel_locale_or_customer_group_the_store_no_longer_has_named_in_a_page_scope(): void
    {
        $snippet = new Snippet();
        $afterPrice = new Placement($snippet, 'product.after_price', 0);
        $afterPrice->setPageScope([
            self::condition('promoted_in', ['channels' => ['WEB', 'OUTLET', 'OUTLET'], 'locale' => 'sv_SE']),
        ]);
        $sidebar = new Placement($snippet, 'product.sidebar', 0);
        $sidebar->setPageScope([
            self::condition('promoted_in', ['locale' => 'en_US', 'groups' => ['@guest', '@no_group', 'retail', 'wholesale']], negate: true),
        ]);

        self::assertEquals([
            self::deleted($snippet, 'channel', 'OUTLET'),
            self::deleted($snippet, 'locale', 'sv_SE'),
            self::deleted($snippet, 'customer_group', 'wholesale', 'setono_sylius_cms.slot.product.sidebar'),
        ], [...$this->kind([$afterPrice, $sidebar])->findIn($snippet)]);
    }

    /**
     * A placement in a slot the code no longer declares and a condition of a kind it no longer has show nothing, and
     * are other kinds' problems (RemovedSlot, PageScopeMismatch)
     *
     * @test
     */
    public function it_finds_nothing_in_page_scopes_it_cannot_read_or_that_name_only_what_the_store_has(): void
    {
        $snippet = new Snippet();
        $removed = new Placement($snippet, 'shop.gone', 0);
        $removed->setPageScope([self::condition(ProductKind::CODE, ['products' => ['HAT']])]);
        $placement = new Placement($snippet, 'product.after_price', 1);
        $placement->setPageScope([
            self::condition('brand', ['products' => ['HAT']]),
            ['negate' => false, 'params' => ['products' => ['HAT']]],
            self::condition(ProductKind::CODE, ['products' => 'HAT']),
            self::condition(ProductKind::CODE, ['products' => ['MUG']]),
            self::condition('promoted_in', ['channels' => ['WEB'], 'locale' => 'en_US', 'groups' => ['retail', '@guest']]),
        ]);
        $products = $this->prophesize(ReferenceTypeLoaderInterface::class);
        $products->existing(['MUG'])->willReturn(['MUG']);

        self::assertSame([], [...$this->kind([$removed, $placement], ['product' => $products->reveal()])->findIn($snippet)]);
    }

    /**
     * @test
     */
    public function it_finds_nothing_on_an_entry_that_is_not_a_snippet(): void
    {
        $placements = $this->prophesize(PlacementRepositoryInterface::class);
        $placements->findBySnippet(Argument::cetera())->shouldNotBeCalled();

        self::assertSame([], [...$this->kind(repository: $placements->reveal())->findIn(new Page())]);
    }

    /**
     * A record deleted, or given another code or UUID, has the snippets whose placements name it counted again, by its
     * code or UUID now or its former one. A page scope is JSON that no portable query searches, so the placements in
     * the slots the code declares are loaded in one query and checked here. A snippet is found once
     *
     * @test
     */
    public function it_finds_the_snippets_whose_placements_name_what_was_written_by_its_code_or_uuid_or_its_former_one_with_one_query(): void
    {
        $entry = new Page();
        $mug = new Product();
        $mug->setCode('MUG');
        [$mugs, $outlet, $linked, $renamed, $hats, $everywhere] = [new Snippet(), new Snippet(), new Snippet(), new Snippet(), new Snippet(), new Snippet()];
        $repository = $this->prophesize(PlacementRepositoryInterface::class);
        $repository->findBySlots(['product.after_price', 'product.sidebar', 'page.after_hero'])->shouldBeCalledOnce()->willReturn([
            self::scoped($mugs, 'product.after_price', self::condition(ProductKind::CODE, ['products' => ['HAT', 'MUG']])),
            self::scoped($mugs, 'product.sidebar', self::condition(ProductKind::CODE, ['products' => ['MUG']])),
            self::scoped($outlet, 'product.sidebar', self::condition('promoted_in', ['channels' => ['OUTLET']])),
            self::scoped($linked, 'page.after_hero', self::condition(EntryKind::CODE, ['entries' => [$entry->getUuid()]])),
            self::scoped($renamed, 'product.after_price', self::condition(ProductInTaxonKind::CODE, ['taxons' => ['OLD']])),
            self::scoped($hats, 'product.after_price', self::condition(ProductKind::CODE, ['products' => ['HAT']])),
            new Placement($everywhere, 'product.after_price', 0),
        ]);

        self::assertSame(
            [$mugs, $outlet, $linked, $renamed],
            [...$this->kind(repository: $repository->reveal())->findEntriesReferencing([$mug, self::channel('OUTLET'), $entry, new \stdClass()], ['OLD'])],
        );
    }

    /**
     * @test
     */
    public function it_reads_the_stores_channels_once_and_again_after_it_was_asked_about_a_write(): void
    {
        $snippet = new Snippet();
        $placement = self::scoped($snippet, 'product.sidebar', self::condition('promoted_in', ['channels' => ['WEB']]));
        $repository = $this->prophesize(PlacementRepositoryInterface::class);
        $repository->findBySnippet($snippet)->willReturn([$placement]);
        $repository->findBySlots(Argument::any())->willReturn([]);
        $channels = $this->prophesize(RepositoryInterface::class);
        $channels->findAll()->willReturn([self::channel('WEB')])->shouldBeCalledTimes(2);
        $kind = $this->kind(repository: $repository->reveal(), channels: $channels->reveal());

        [...$kind->findIn($snippet)];
        [...$kind->findIn($snippet)];
        [...$kind->findEntriesReferencing([self::channel('OUTLET')])];
        [...$kind->findIn($snippet)];
    }

    /**
     * @test
     */
    public function it_loads_no_placements_when_what_was_written_has_no_code(): void
    {
        $repository = $this->prophesize(PlacementRepositoryInterface::class);
        $repository->findBySlots(Argument::cetera())->shouldNotBeCalled();

        self::assertSame([], [...$this->kind(repository: $repository->reveal())->findEntriesReferencing([new Channel(), new \stdClass()])]);
    }

    /**
     * Page scopes name the store's channels, locales and customer groups by their codes, and the records a parameter
     * refers to as fields do (ADR 0002), so only deleting one or changing those breaks or mends a reference, and any
     * other write of them, such as a product's price, counts nothing
     *
     * @test
     */
    public function it_reads_channels_locales_customer_groups_and_what_parameters_refer_to_by_their_codes_and_uuids(): void
    {
        self::assertSame(
            [ChannelInterface::class, LocaleInterface::class, CustomerGroupInterface::class, MediaItemInterface::class, EntryInterface::class, ProductInterface::class, TaxonInterface::class],
            BrokenPageScopeReference::getReferencedClasses(),
        );
        self::assertSame(
            [
                ChannelInterface::class => 'code',
                LocaleInterface::class => 'code',
                CustomerGroupInterface::class => 'code',
                MediaItemInterface::class => 'uuid',
                EntryInterface::class => 'uuid',
                ProductInterface::class => 'code',
                TaxonInterface::class => 'code',
            ],
            BrokenPageScopeReference::getReferenceFields(),
        );
    }

    /**
     * @param array<string, mixed> $condition
     */
    private static function scoped(Snippet $snippet, string $slot, array $condition): Placement
    {
        $placement = new Placement($snippet, $slot, 0);
        $placement->setPageScope([$condition]);

        return $placement;
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private static function condition(string $kind, array $params, bool $negate = false): array
    {
        return ['kind' => $kind, 'negate' => $negate, 'params' => $params];
    }

    private static function broken(SnippetInterface $snippet, string $fieldLabel, string $type, string $slotLabel = 'setono_sylius_cms.slot.product.after_price'): Problem
    {
        return new Problem(
            'broken_page_scope_reference',
            Severity::Error,
            $snippet,
            new TranslatableMessage('setono_sylius_cms.problem.page_scope_broken_reference', [
                '%field%' => new TranslatableMessage($fieldLabel),
                '%slot%' => new TranslatableMessage($slotLabel),
                '%type%' => new TranslatableMessage(sprintf('setono_sylius_cms.reference_type.%s', $type)),
            ]),
            Fix::inPlacements($snippet),
        );
    }

    private static function deleted(SnippetInterface $snippet, string $type, string $code, string $slotLabel = 'setono_sylius_cms.slot.product.after_price'): Problem
    {
        return new Problem(
            'broken_page_scope_reference',
            Severity::Error,
            $snippet,
            new TranslatableMessage(sprintf('setono_sylius_cms.problem.page_scope_deleted_%s', $type), [
                '%code%' => $code,
                '%slot%' => new TranslatableMessage($slotLabel),
            ]),
            Fix::inPlacements($snippet),
        );
    }

    /**
     * The store's channel WEB, its locale en_US and its customer group retail
     *
     * @param list<Placement> $placements the snippet's placements, all of the same snippet
     * @param array<string, ReferenceTypeLoaderInterface> $loaders by reference type
     * @param PlacementRepositoryInterface|null $repository the placements, instead of those
     * @param RepositoryInterface<ChannelInterface>|null $channels the store's channels, instead of WEB
     */
    private function kind(
        array $placements = [],
        array $loaders = [],
        ?PlacementRepositoryInterface $repository = null,
        ?RepositoryInterface $channels = null,
    ): BrokenPageScopeReference {
        if (null === $repository) {
            $snippetPlacements = $this->prophesize(PlacementRepositoryInterface::class);
            if ([] !== $placements) {
                $snippetPlacements->findBySnippet($placements[0]->getSnippet())->willReturn($placements);
            }

            $repository = $snippetPlacements->reveal();
        }

        $channelRepository = $this->prophesize(RepositoryInterface::class);
        $channelRepository->findAll()->willReturn([self::channel('WEB')]);
        $localeRepository = $this->prophesize(RepositoryInterface::class);
        $localeRepository->findAll()->willReturn([self::locale('en_US')]);
        $customerGroupRepository = $this->prophesize(RepositoryInterface::class);
        $customerGroupRepository->findAll()->willReturn([self::customerGroup('retail')]);

        return new BrokenPageScopeReference(
            $repository,
            new SlotRegistry([
                'product.after_price' => ['label' => 'setono_sylius_cms.slot.product.after_price', 'provides' => ['product'], 'cap' => null],
                'product.sidebar' => ['label' => 'setono_sylius_cms.slot.product.sidebar', 'provides' => ['product'], 'cap' => null],
                'page.after_hero' => ['label' => 'setono_sylius_cms.slot.page.after_hero', 'provides' => ['entry'], 'cap' => null],
            ]),
            new ConditionRecords(
                Conditions::registry([
                    ProductKind::CODE => new ProductKind(),
                    ProductInTaxonKind::CODE => new ProductInTaxonKind(),
                    TaxonKind::CODE => new TaxonKind(),
                    EntryKind::CODE => new EntryKind(),
                    EntryInCategoryKind::CODE => new EntryInCategoryKind(new IndexedFields(new ContentTypeRegistry([]), new ContentTypeFields(new FieldReader()))),
                    'promoted_in' => new PromotedIn(),
                ]),
                new FieldHandlerLocator(new ServiceLocator([
                    ChoiceHandler::class => static fn (): ChoiceHandler => new ChoiceHandler(new IdentityTranslator()),
                    EntriesHandler::class => static fn (): EntriesHandler => new EntriesHandler(Sources::listFieldHandler(), new ContentTypeRegistry([])),
                    ToggleHandler::class => static fn (): ToggleHandler => new ToggleHandler(),
                    ListFieldHandler::class => static fn (): ListFieldHandler => Sources::listFieldHandler(),
                    MediaHandler::class => static fn (): MediaHandler => new MediaHandler(),
                    ProductHandler::class => static fn (): ProductHandler => new ProductHandler(),
                ])),
                new BrokenReferences(
                    new ServiceLocator(array_map(static fn (ReferenceTypeLoaderInterface $loader): \Closure => static fn (): ReferenceTypeLoaderInterface => $loader, $loaders)),
                    $this->prophesize(EntryRepositoryInterface::class)->reveal(),
                ),
                $channels ?? $channelRepository->reveal(),
                $localeRepository->reveal(),
                $customerGroupRepository->reveal(),
            ),
        );
    }

    private static function channel(string $code): Channel
    {
        $channel = new Channel();
        $channel->setCode($code);

        return $channel;
    }

    private static function locale(string $code): Locale
    {
        $locale = new Locale();
        $locale->setCode($code);

        return $locale;
    }

    private static function customerGroup(string $code): CustomerGroup
    {
        $customerGroup = new CustomerGroup();
        $customerGroup->setCode($code);

        return $customerGroup;
    }
}
