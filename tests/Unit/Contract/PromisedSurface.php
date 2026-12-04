<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Contract;

/**
 * What docs/spec/extending.md promises: the types, by class name relative to Setono\SyliusCMSPlugin, those with members
 * of theirs in TYPES and those whose class names alone are promised in CLASS_NAMES, and the names of the rest. Every
 * other type in src/ is marked @internal. A promised type's members marked @internal aren't promised. See "How to read
 * it" in docs/spec/README.md
 */
final class PromisedSurface
{
    /**
     * The types promised with members of theirs, grouped as extending.md's sections
     */
    public const TYPES = [
        // The model
        'Attribute\Allow',
        'Attribute\AsBindableProperty',
        'Attribute\AsConditionKind',
        'Attribute\AsContextResolver',
        'Attribute\AsLinkTarget',
        'Attribute\AsProblemKind',
        'Attribute\AsReferenceTypeLoader',
        'Attribute\AsSource',
        'Attribute\AsUpgrader',
        'Attribute\BlockType',
        'Attribute\Card',
        'Attribute\ContentType',
        'Attribute\FieldType',
        'Attribute\Layout',
        'Attribute\NoParams',
        'Attribute\Style',

        // Block types: the shipped ones' class names
        'Block\Accordion',
        'Block\AccordionItem',
        'Block\Banner',
        'Block\Button',
        'Block\Carousel',
        'Block\Column',
        'Block\Columns',
        'Block\Downloads',
        'Block\EmbedCode',
        'Block\Entries',
        'Block\FirstMatch',
        'Block\Group',
        'Block\Heading',
        'Block\Image',
        'Block\Link',
        'Block\LinkList',
        'Block\Products',
        'Block\RichText',
        'Block\Snippet',
        'Block\Spacer',
        'Block\Taxons',
        'Block\Video',

        // Layouts: the shipped ones' class names
        'Layout\Page\Standard',
        'Layout\BlogPost\Article',
        'Layout\BlogCategory\Standard',

        // Content types and resources: each resource's model and model interface
        'Model\BestsellerScore',
        'Model\BestsellerScoreInterface',
        'Model\BlogCategory',
        'Model\BlogCategoryInterface',
        'Model\BlogCategoryTranslation',
        'Model\BlogCategoryTranslationInterface',
        'Model\BlogPost',
        'Model\BlogPostInterface',
        'Model\BlogPostTranslation',
        'Model\BlogPostTranslationInterface',
        'Model\Draft',
        'Model\DraftInterface',
        'Model\EditorPreset',
        'Model\EditorPresetInterface',
        'Model\Entry',
        'Model\EntryAudienceGroup',
        'Model\EntryAudienceGroupInterface',
        'Model\EntryChannel',
        'Model\EntryChannelInterface',
        'Model\EntryInterface',
        'Model\EntryPresence',
        'Model\EntryPresenceInterface',
        'Model\EntryReference',
        'Model\EntryReferenceInterface',
        'Model\EntryTranslation',
        'Model\EntryTranslationInterface',
        'Model\FaqCategory',
        'Model\FaqCategoryInterface',
        'Model\FaqItem',
        'Model\FaqItemInterface',
        'Model\FaqItemTranslation',
        'Model\FaqItemTranslationInterface',
        'Model\FillsOnPublishInterface',
        'Model\Homepage',
        'Model\HomepageInterface',
        'Model\Import',
        'Model\ImportInterface',
        'Model\MediaFolder',
        'Model\MediaFolderInterface',
        'Model\MediaItem',
        'Model\MediaItemInterface',
        'Model\MediaItemTranslation',
        'Model\MediaItemTranslationInterface',
        'Model\MediaUsage',
        'Model\MediaUsageInterface',
        'Model\OldSlug',
        'Model\OldSlugInterface',
        'Model\Page',
        'Model\PageInterface',
        'Model\PageTranslation',
        'Model\PageTranslationInterface',
        'Model\Placement',
        'Model\PlacementInterface',
        'Model\Revision',
        'Model\RevisionInterface',
        'Model\SavedChangeSet',
        'Model\SavedChangeSetInterface',
        'Model\ScheduledPublish',
        'Model\ScheduledPublishInterface',
        'Model\ShareLink',
        'Model\ShareLinkInterface',
        'Model\Snippet',
        'Model\SnippetInterface',
        'Repository\EntryRepositoryInterface',
        'Factory\EntryChannelFactoryInterface',
        'Factory\EntryAudienceGroupFactoryInterface',
        'Targeting\Audience',
        'Targeting\AudienceMode',
        'Targeting\DateWindow',
        'Media\MediaKind',
        'Preview\SampleObject',
        'Transfer\Import\ImportState',
        'Tree\StoredTree',
        'Tree\StoredBlock',
        'Tree\StoredLayout',

        // Field types
        'Field\Field',
        'Field\ListField',
        'Field\FieldHandlerInterface',
        'Field\EmptinessCheckingFieldHandlerInterface',
        'Field\FitCheckingFieldHandlerInterface',
        'Field\SanitizingFieldHandlerInterface',
        'Field\InnerBindingFieldHandlerInterface',
        'Field\ChoicesProviderInterface',
        'Field\HydrationContext',
        'Field\Reference',
        'Field\Choice',
        'Field\Code',
        'Field\Date',
        'Field\DateTime',
        'Field\Entries',
        'Field\Entry',
        'Field\Link',
        'Field\Media',
        'Field\MediaList',
        'Field\Number',
        'Field\Product',
        'Field\RichText',
        'Field\Snippet',
        'Field\Taxon',
        'Field\Text',
        'Field\Textarea',
        'Field\Toggle',
        'Targeting\ChannelChoicesProvider',
        'Targeting\LocaleChoicesProvider',
        'Targeting\CustomerGroupChoicesProvider',
        'Source\Product\ProductAssociationTypeChoicesProvider',
        'Binding\Product\ProductAttributeChoicesProvider',
        'Source\Entry\CollectionChoicesProvider',
        'Collection\CardDisplayChoicesProvider',
        'Value\ItemList',
        'Value\Link',
        'Value\RichText',
        'Binding\StoredBinding',
        'Binding\BindingResolverInterface',
        'Binding\BindingValidatorInterface',

        // Sources
        'Source\SourceInterface',
        'Source\EntryContextAwareInterface',
        'Source\ListedContentTypeAwareInterface',
        'Query\VisibleEntriesQueryInterface',
        'Query\VisibleProductsQueryInterface',
        'Query\VisibleTaxonsQueryInterface',
        'Query\EntryOrderInterface',

        // Condition kinds
        'Condition\ConditionKindInterface',
        'Condition\TimeDependentConditionKindInterface',
        'Condition\Reads',
        'Validation\Constraint\EndsAfterStart',

        // Bindable properties
        'Binding\BindablePropertyInterface',
        'Binding\BindingType',

        // Link targets
        'Link\LinkTargetInterface',
        'Link\RefCheckingLinkTargetInterface',
        'Link\ReferencingLinkTargetInterface',
        'Link\ResolvedLink',

        // Reference types
        'Rendering\ReferenceTypeLoaderInterface',

        // Context keys and resolvers, upgraders
        'Context\ContextResolverInterface',
        'Upgrade\UpgraderInterface',

        // Problem kinds
        'Problem\ProblemKindInterface',
        'Problem\ReferenceProblemKindInterface',
        'Problem\TimeDependentProblemKindInterface',
        'Problem\PresetProblemKindInterface',
        'Problem\Problem',
        'Problem\PresetProblem',
        'Problem\Severity',
        'Problem\Fix',
        'Preset\Preset',
        'Preset\StartingPoint',
        'Preset\TranslationKey',

        // Images
        'Media\ImageProviderInterface',
        'Media\ImageTransform',
        'Media\ImageFormat',
        'Media\FocalPoint',
        'Media\ImageFormatsInterface',
        'Media\MediaUrlGeneratorInterface',
        'Media\MediaUrlGenerator',

        // Bestsellers
        'Bestsellers\BestsellersCalculatorInterface',
        'Bestsellers\CompletedOrdersCalculator',

        // Rendering services
        'Rendering\PlacementProviderInterface',
        'Rendering\PlacementData',
        'Rendering\EntryUrlLookupInterface',
        'Rendering\EntryUrlMatch',
        'Rendering\ReferenceLoaderInterface',
        'Rendering\ReferenceMap',
        'Rendering\RenderContext',
        'Rendering\BlockView',
        'Preview\HostPageUrlGeneratorInterface',
        'Registry\SlotMetadata',

        // Translation state
        'Translation\TranslationStateInterface',
        'Translation\TranslatableValue',
        'Translation\ValueState',

        // Integrating
        'Routing\EntryUrlGeneratorInterface',
        'Seo\CanonicalUrlGeneratorInterface',
        'Seo\MetaValuesInterface',
        'Homepage\HomepageProviderInterface',
        'Publishing\EntryPublisherInterface',
        'Publishing\InvalidEntryException',
        'Publishing\PublishVetoedException',
        'Publishing\EntrySettingsSaverInterface',
        'Publishing\EntrySettings',
        'Publishing\InvalidEntrySettingsException',
        'Media\MediaUploaderInterface',
        'Media\MediaItemSaverInterface',
        'Media\MediaItemMetadata',
        'Media\InvalidMediaChangeException',
        'Media\RefusedFileException',
        'Media\UploadResult',
        'Validation\ValidationError',

        // Events
        'Event\BeforeEntryPublish',
        'Event\BeforeEntryDelete',
        'Event\BeforeMediaItemDelete',
        'Event\EntryCreated',
        'Event\EntryPublished',
        'Event\EntryPublishScheduled',
        'Event\EntryPublishCancelled',
        'Event\EntryPublishFailed',
        'Event\EntrySettingsChanged',
        'Event\EntryDeleted',
        'Event\PlacementsChanged',
        'Event\MediaItemSaved',
        'Event\MediaItemReplaced',
        'Event\MediaItemDeleted',
        'Event\ImportFinished',
        'Event\BestsellersComputed',
        'Event\StorefrontChangedInterface',
        'Transfer\Import\ImportResult',
        'Transfer\Import\UnresolvedReference',

        // Twig: cms_pagination()'s value
        'Collection\Pagination',
        'Collection\PageLink',
    ];

    /**
     * The promised types whose class names alone are promised: each of their own public and protected members is marked
     * as internal. PromisedSurfaceTest checks them as types, as TYPES are, and as types with no promised member, as
     * MEMBERS lists them
     */
    public const CLASS_NAMES = [
        // The model: the bundle class, which an app registers in config/bundles.php, its methods the kernel's
        'SetonoSyliusCMSPlugin',

        // Field types whose options are their base ListField's
        'Field\Products',
        'Field\Taxons',

        // Messenger messages, which a project routes by class name
        'Publishing\ScheduledPublishDue',
        'Media\DeleteReplacedFile',
        'Transfer\Import\RunImport',
        'Transfer\Import\AbandonImport',

        // Admin: the cms_admin_* functions' return types, which a project hands on to the functions that take them
        'Admin\EntryRow',
        'Admin\TranslationChip',
        'Admin\WhereItShowsGrid',
        'Admin\EntryUrl',
        'Admin\ChannelHomepage',
        'Admin\EntryShareLink',
        'Admin\ShareLinkTarget',
        'Admin\EntryPlacementsSection',
        'Admin\NeedsAttentionGroups',
        'Admin\ProblemGroup',
        'Admin\ComingUpEvent',
        'Admin\ChannelCompleteness',
        'Registry\ContentTypeMetadata',
        'Collection\CollectionMetadata',
        'Tree\SnippetUse',
    ];

    /**
     * The internal types a promised type may extend, implement or use, as a project never names them
     */
    public const INTERNAL_ANCESTORS = [
        // The pre-events' veto(), which extending.md promises on each event
        'Event\VetoTrait',
        // The kinds option of the promised Media and MediaList fields
        'Field\MediaKindsTrait',
        // The setters of a stored block's and a stored layout's values, which only the plugin calls
        'Tree\StoredValuesTrait',
        // An empty marker of the choices providers whose deleted records a condition keeps
        'Field\RecordChoicesProviderInterface',
    ];

    /**
     * The types of TYPES the spec promises only some members of, with those members: methods as "name()", properties
     * as "$name", constants by name and enum cases as "case Name". Their other public and protected members are
     * marked @internal. A type of TYPES not listed here promises every member that isn't marked @internal, but for a
     * shipped model's properties, which are internal, and those of CLASS_NAMES promise none.
     */
    public const MEMBERS = [
        // Resources: the entry repository's one promised member
        'Repository\EntryRepositoryInterface' => ['findReferencing()'],
        'Factory\EntryChannelFactoryInterface' => ['createForEntry()'],
        'Factory\EntryAudienceGroupFactoryInterface' => ['createForEntry()'],
        'Tree\StoredTree' => ['__construct()', '$layout', '$blocks', 'allBlocks()'],
        'Tree\StoredBlock' => ['__construct()', '$key', '$type', '$version', '$style', '$fields', '$translated', '$conditions', '$children'],
        'Tree\StoredLayout' => ['__construct()', '$code', '$version', '$fields', '$translated'],
        'Media\MediaKind' => ['case Image', 'case Video', 'case Document'],
        'Targeting\Audience' => ['__construct()', '$mode', '$groups', 'allows()'],
        'Targeting\DateWindow' => ['__construct()', '$from', '$until', 'contains()'],

        // Block types: the fields Blocks lists
        'Block\EmbedCode' => ['$code'],
        'Block\Entries' => ['$entries', '$display', '$paginate'],
        'Block\Snippet' => ['$snippet'],

        // Field types
        'Field\ListField' => ['__construct()', '$max', '$sources', '$limit', 'itemType()', 'itemClass()', 'handledBy()'],
        'Field\Choice' => ['__construct()', '$choices', '$multiple', '$choicesProvider'],
        'Field\Entries' => ['__construct()', '$contentType', '$categoriesOf', '$indexed', 'handledBy()'],
        'Targeting\ChannelChoicesProvider' => ['getChoices()'],
        'Targeting\LocaleChoicesProvider' => ['getChoices()'],
        'Targeting\CustomerGroupChoicesProvider' => ['getChoices()'],
        'Source\Product\ProductAssociationTypeChoicesProvider' => ['getChoices()'],
        'Binding\Product\ProductAttributeChoicesProvider' => ['getChoices()'],
        'Source\Entry\CollectionChoicesProvider' => ['getChoices()'],
        'Collection\CardDisplayChoicesProvider' => ['getChoices()'],
        'Value\ItemList' => ['of()', 'empty()', 'adapter()', 'pager()', 'getIterator()', 'count()', 'isEmpty()', 'toArray()'],

        // Link targets
        'Link\ResolvedLink' => ['__construct()', '$target', '$ref', '$url', '$name'],

        // Problem kinds
        'Problem\Severity' => ['case Error', 'case Warning'],
        'Preset\Preset' => [
            '__construct()', '$name', '$blocks', '$category', '$description', '$startingPoint', '$code', '$thumbnail', '$uuid',
            '$changedAt', 'id()', 'isFromCode()',
        ],
        'Preset\TranslationKey' => ['__construct()', '$key', '$domain', 'trans()'],

        // Images: the default media URL generator, which a project builds with its own base URL
        'Media\MediaUrlGenerator' => ['__construct()', 'generate()'],

        // Bestsellers
        'Bestsellers\CompletedOrdersCalculator' => ['calculate()', 'createQueryBuilder()'],

        // Rendering services
        'Rendering\BlockView' => ['__construct()', '$key', '$type', '$block', '$styleClass', '$children'],
        'Rendering\PlacementData' => ['__construct()', '$uuid', '$snippetUuid', '$slot', '$pageScope', '$position'],
        'Rendering\RenderContext' => [
            'PREVIEW_MODE_BUILDER', 'PREVIEW_MODE_SHARE', '__construct()', '$channel', '$localeCode', '$currencyCode',
            '$customer', '$customerGroup', '$now', '$previewMode', '$page', 'get()', 'getHostPageContext()',
        ],
        'Registry\SlotMetadata' => [
            '__construct()', '$identifier', '$label', '$provides', '$cap', '$templateEvent', '$templateEventPriority',
        ],

        // Integrating
        'Publishing\EntryPublisherInterface' => ['publish()'],
        'Publishing\EntrySettings' => ['__construct()', '$enabled', '$dateWindow', '$channels', '$audience', '$homepageOf', '$position', 'of()'],
        'Media\MediaItemMetadata' => ['__construct()', '$name', '$folder', '$credit', '$altTexts', '$focalPoint', '$poster', 'of()', 'withAltTexts()'],
        'Media\RefusedFileException' => ['$reason'],
        'Validation\ValidationError' => ['__construct()', '$block', '$field', '$locale', '$message', '$condition', '$inLayout'],

        // Events
        'Transfer\Import\ImportResult' => ['of()', 'created()', 'updated()', 'unchanged()', 'unresolvedReferences()'],
        'Transfer\Import\UnresolvedReference' => ['__construct()', '$uuid', '$label', '$type', '$id'],

        // Twig: cms_pagination()'s value, which only the plugin builds
        'Collection\Pagination' => ['$pager', '$links', '$previous', '$next', 'entries()'],
        'Collection\PageLink' => ['$page', '$url', '$current'],
    ];

    /**
     * Every promised type: TYPES and CLASS_NAMES
     *
     * @return list<string>
     */
    public static function types(): array
    {
        return [...self::TYPES, ...self::CLASS_NAMES];
    }

    /**
     * The promised types the spec promises only some members of, or none, with those members: MEMBERS and CLASS_NAMES
     *
     * @return array<string, list<string>>
     */
    public static function partlyPromised(): array
    {
        return self::MEMBERS + array_fill_keys(self::CLASS_NAMES, []);
    }

    /**
     * Twig
     */
    public const TWIG_FUNCTIONS = [
        'cms_field', 'cms_value', 'cms_card', 'cms_pagination', 'cms_block', 'cms_blocks', 'cms_slot', 'cms_image',
        'cms_video', 'cms_media_url', 'cms_link', 'cms_url', 'cms_head_tags', 'cms_meta_title', 'cms_meta_description',
        'cms_preview_mode',
        // Admin
        'cms_admin_entry_row', 'cms_admin_translation_chips', 'cms_admin_where_it_shows', 'cms_admin_entry_urls',
        'cms_admin_channel_homepages', 'cms_admin_entry_problems', 'cms_admin_entry_revisions',
        'cms_admin_entry_share_links', 'cms_admin_share_link_targets', 'cms_admin_entry_placements',
        'cms_admin_entry_used_in', 'cms_admin_page_scope_editor', 'cms_admin_content_type', 'cms_admin_content_types',
        'cms_admin_content_type_plural', 'cms_admin_collection', 'cms_admin_collection_name',
        'cms_admin_customer_group_names', 'cms_admin_needs_attention', 'cms_admin_missing_alt_text',
        'cms_admin_preset_problems', 'cms_admin_coming_up', 'cms_admin_translation_completeness',
        'cms_admin_drafts_in_progress', 'cms_admin_time_zone',
    ];

    /**
     * Routes: by route file, each route's name, methods and path within the file, before the app's prefix
     */
    public const ROUTES = [
        'shop.php' => [
            'setono_sylius_cms_shop_entry' => [['GET'], '/{path}'],
        ],
        'media.php' => [
            'setono_sylius_cms_media' => [['GET'], '/media/{uuid}/{filename}'],
        ],
        'admin.php' => [
            'setono_sylius_cms_admin_overview' => [['GET'], '/cms'],
            'setono_sylius_cms_admin_entry_index_all' => [['GET'], '/cms/entries'],
            'setono_sylius_cms_admin_entry_index' => [['GET'], '/cms/entries/{contentType}'],
            'setono_sylius_cms_admin_collection_index' => [['GET'], '/cms/collections/{contentType}'],
            'setono_sylius_cms_admin_entry_create' => [['GET', 'POST'], '/cms/entries/{contentType}/new'],
            'setono_sylius_cms_admin_entry_show' => [['GET'], '/cms/entry/{uuid}'],
            'setono_sylius_cms_admin_builder' => [['GET'], '/cms/entry/{uuid}/builder'],
            'setono_sylius_cms_admin_media_index' => [['GET'], '/cms/media'],
            'setono_sylius_cms_admin_preset_index' => [['GET'], '/cms/presets'],
            'setono_sylius_cms_admin_transfer' => [['GET'], '/cms/transfer'],
        ],
    ];

    /**
     * Console commands: each one's arguments and options, by name
     */
    public const COMMANDS = [
        'setono:cms:check-routes' => [[], []],
        'setono:cms:export' => [['dir'], ['entry', 'content-type', 'media-folder', 'presets', 'all', 'zip']],
        'setono:cms:import' => [['path'], ['dry-run', 'publish', 'overwrite']],
        'setono:cms:preset:export' => [['preset', 'dir'], []],
        'setono:cms:preset:validate' => [['path'], []],
        'setono:cms:bestsellers:compute' => [[], ['channel']],
        'setono:cms:upgrade' => [[], ['dry-run']],
        'setono:cms:lint' => [[], []],
        'setono:cms:revisions:prune' => [[], []],
    ];

    /**
     * Configuration: every key of the tree, as a path
     */
    public const CONFIG_KEYS = [
        'disabled.block_types', 'disabled.sources', 'disabled.presets', 'disabled.layouts', 'disabled.content_types',
        'embed_code', 'assets', 'block_styles', 'content_types', 'slots', 'context_keys', 'bindable_properties',
        'fallback_locales', 'builder.scripts', 'presets.paths',
        'transfer.storage', 'transfer.max_file_size', 'transfer.max_unpacked_size',
        'media.storage', 'media.liip.loader', 'media.liip.resolver', 'media.types.image', 'media.types.video',
        'media.types.document', 'media.max_upload_size', 'media.widths', 'media.grace_period',
        'revisions.keep', 'bestsellers.window',
    ];

    /**
     * Resources: the names under setono_sylius_cms.resources
     */
    public const RESOURCES = [
        'entry', 'page', 'snippet', 'blog_post', 'blog_category', 'faq_item', 'faq_category', 'entry_channel',
        'entry_audience_group', 'homepage', 'placement', 'media_item', 'media_folder', 'editor_preset', 'draft',
        'saved_change_set', 'entry_presence', 'revision', 'scheduled_publish', 'share_link', 'old_slug',
        'entry_reference', 'media_usage', 'bestseller_score', 'import',
    ];

    /**
     * Admin: the grids, each with the grid it extends, its own fields by position, and its own filters by type
     */
    public const GRIDS = [
        'setono_sylius_cms_admin_entry' => [
            null,
            ['title' => 10, 'status' => 30, 'translations' => 40, 'lastEdited' => 50, 'problems' => 60],
            [
                'search' => 'string',
                'status' => 'setono_sylius_cms_entry_status',
                'channel' => 'setono_sylius_cms_entry_channel',
                'translation' => 'setono_sylius_cms_entry_translation',
            ],
        ],
        'setono_sylius_cms_admin_entry_all' => ['setono_sylius_cms_admin_entry', ['type' => 20], []],
        'setono_sylius_cms_admin_entry_collection' => ['setono_sylius_cms_admin_entry', ['type' => 20], []],
    ];

    /**
     * Admin: the template events, with their blocks' priorities
     */
    public const TEMPLATE_EVENTS = [
        'setono_sylius_cms.admin.entry.show.header_actions' => ['open_in_builder' => 20, 'share_draft' => 10],
        'setono_sylius_cms.admin.entry.show.sections' => [
            'publishing' => 100, 'problems' => 90, 'placements' => 80, 'where_it_shows' => 70, 'revisions' => 60,
            'share_links' => 50, 'urls' => 40, 'used_in' => 30, 'translations' => 20,
        ],
        'setono_sylius_cms.admin.overview.panels' => [
            'needs_attention' => 40, 'coming_up' => 30, 'translations' => 20, 'drafts_in_progress' => 10,
        ],
        'sylius.admin.layout.stylesheets' => ['setono_sylius_cms_menu' => 5],
    ];

    /**
     * Admin: a stock slot's block on its template event, setono_sylius_cms.slot.<identifier>
     */
    public const SLOT_BLOCK = ['sylius.shop.product.show.right_sidebar', 'setono_sylius_cms.slot.product.after_price'];

    /**
     * Admin: the item the plugin adds to Sylius's admin menu, and the event the hub's side menu is built on
     */
    public const MAIN_MENU_ITEM = 'setono_sylius_cms';

    public const HUB_MENU_EVENT = 'setono_sylius_cms.menu.admin.hub';

    /**
     * Fixture
     */
    public const FIXTURE = 'setono_cms_import';
}
