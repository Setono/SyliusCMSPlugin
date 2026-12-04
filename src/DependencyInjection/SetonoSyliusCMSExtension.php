<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\DependencyInjection;

use Setono\SyliusCMSPlugin\Admin\Grid\ChannelFilter;
use Setono\SyliusCMSPlugin\Admin\Grid\StatusFilter;
use Setono\SyliusCMSPlugin\Admin\Grid\TranslationFilter;
use Setono\SyliusCMSPlugin\Attribute\AsBindableProperty;
use Setono\SyliusCMSPlugin\Attribute\AsConditionKind;
use Setono\SyliusCMSPlugin\Attribute\AsContextResolver;
use Setono\SyliusCMSPlugin\Attribute\AsLinkTarget;
use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;
use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Attribute\AsSource;
use Setono\SyliusCMSPlugin\Attribute\AsUpgrader;
use Setono\SyliusCMSPlugin\Attribute\BlockType;
use Setono\SyliusCMSPlugin\Attribute\Layout;
use Setono\SyliusCMSPlugin\Binding\PropertyPathProperty;
use Setono\SyliusCMSPlugin\Block\EmbedCode;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterBindablePropertiesPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterBlockTypesPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterConditionKindsPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterContentTypesPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterContextResolversPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterLayoutsPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterLinkTargetsPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterProblemKindsPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterReferenceTypeLoadersPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterSourcesPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterUpgradersPass;
use Setono\SyliusCMSPlugin\Field\ChoicesProviderInterface;
use Setono\SyliusCMSPlugin\Field\FieldHandlerInterface;
use Setono\SyliusCMSPlugin\Media\DeleteReplacedFile;
use Setono\SyliusCMSPlugin\Media\Liip\FilterSets;
use Setono\SyliusCMSPlugin\Media\Liip\LocalVariants;
use Setono\SyliusCMSPlugin\Preset\CodePresetFiles;
use Setono\SyliusCMSPlugin\Problem\PresetProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\ProblemKindInterface;
use Setono\SyliusCMSPlugin\Publishing\ScheduledPublishDue;
use Setono\SyliusCMSPlugin\Transfer\Import\AbandonImport;
use Setono\SyliusCMSPlugin\Transfer\Import\RunImport;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Extension\AbstractResourceExtension;
use Sylius\Bundle\ResourceBundle\SyliusResourceBundle;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;

/**
 * @internal
 */
final class SetonoSyliusCMSExtension extends AbstractResourceExtension implements PrependExtensionInterface
{
    public const FIELD_HANDLER_TAG = 'setono_sylius_cms.field_handler';

    public const CHOICES_PROVIDER_TAG = 'setono_sylius_cms.choices_provider';

    public const PRESET_PROBLEM_KIND_TAG = 'setono_sylius_cms.preset_problem_kind';

    /** The service id of the storage media items are stored in, which media.storage defaults to */
    public const STORAGE = 'setono_sylius_cms.storage';

    /** The directory the default storage writes to, which the web server serves at MediaUrlGenerator::BASE_URL */
    public const STORAGE_DIRECTORY = '%kernel.project_dir%/public/media/cms';

    /** The service id of the storage uploaded export zips wait for the worker in, which transfer.storage defaults to */
    public const TRANSFER_STORAGE = 'setono_sylius_cms.transfer_storage';

    /** The directory the default transfer storage writes to: private, outside the web root, as Sylius's plugins keep invoices */
    public const TRANSFER_STORAGE_DIRECTORY = '%kernel.project_dir%/private/cms';

    /** The name of the plugin's own Liip loader and resolver, which media.liip defaults to */
    public const LIIP_NAME = 'setono_sylius_cms';

    /**
     * The directory of the code presets the plugin ships, the page starting points and block presets a fresh install
     * starts from. See "Shipped code presets" in docs/spec/layouts-and-presets.md
     */
    private const PRESETS_DIRECTORY = __DIR__ . '/../Resources/presets';

    /** The entry lists show the entries edited last first */
    private const GRID_SORTING = ['lastEdited' => 'desc'];

    private const GRID_LIMITS = [25, 50, 100];

    /** The grid action type of the entry lists' Create, which opens the create dialog */
    private const CREATE_ENTRY_ACTION = 'setono_sylius_cms_create_entry';

    /** The template of the block a slot tied to a template event renders in, which gets the slot's identifier in _cms_slot */
    private const SLOT_BLOCK_TEMPLATE = '@SetonoSyliusCMSPlugin/slot/template_event.html.twig';

    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{disabled: array{block_types: list<string>, layouts: list<string>, sources: list<string>, presets: list<string>, content_types: list<string>}, embed_code: bool, block_styles: array<string, array<string, array{label: string, class: string}>>, content_types: array<string, array{prefix?: string, default_layout?: string}>, slots: array<string, array{label: string, provides: list<string>, cap: int|null, template_event?: array{name: string, priority: int}}>, context_keys: array<string, array{class: class-string, label: string}>, bindable_properties: array<string, array<string, array{label: string, type: string, path: string}>>, fallback_locales: array<string, list<string>>, revisions: array{keep: int}, media: array{storage: string, liip: array{loader: string, resolver: string}, types: array<string, list<string>>, max_upload_size: int|null, grace_period: string, widths: list<int>}, bestsellers: array{window: string}, builder: array{scripts: list<string>}, presets: array{paths: list<string>}, transfer: array{storage: string, max_file_size: int, max_unpacked_size: int}, resources: array<string, array<string, mixed>>} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);

        // The Embed code block is switched off like a disabled block type until a project opts in (ADR 0018)
        $container->setParameter('setono_sylius_cms.disabled.block_types', $config['embed_code']
            ? $config['disabled']['block_types']
            : array_values(array_unique([...$config['disabled']['block_types'], EmbedCode::CODE])));
        $container->setParameter('setono_sylius_cms.embed_code', $config['embed_code']);
        // RegisterLayoutsPass checks them against the layouts the code has
        $container->setParameter('setono_sylius_cms.disabled.layouts', $config['disabled']['layouts']);
        $container->setParameter('setono_sylius_cms.disabled.sources', $config['disabled']['sources']);
        // RegisterContentTypesPass checks them against the content types the code has, and hands them to the registry
        $container->setParameter(RegisterContentTypesPass::DISABLED_PARAMETER, $config['disabled']['content_types']);
        $container->setParameter('setono_sylius_cms.default_layouts', array_filter(array_map(
            static fn (array $contentType): ?string => $contentType['default_layout'] ?? null,
            $config['content_types'],
        ), static fn (?string $layout): bool => null !== $layout));
        $container->setParameter('setono_sylius_cms.block_styles', $config['block_styles']);
        $container->setParameter(RegisterContentTypesPass::CONFIG_PARAMETER, $config['content_types']);
        // The slots and the context keys, the stock ones that prepend() prepends first
        self::assertSlotsProvideDeclaredContextKeys($config['slots'], $config['context_keys']);
        $container->setParameter('setono_sylius_cms.slots', $config['slots']);
        $container->setParameter('setono_sylius_cms.context_keys', $config['context_keys']);
        $container->setParameter('setono_sylius_cms.fallback_locales', $config['fallback_locales']);
        $container->setParameter('setono_sylius_cms.revisions.keep', $config['revisions']['keep']);
        $container->setParameter('setono_sylius_cms.media.types', $config['media']['types']);
        $container->setParameter('setono_sylius_cms.media.max_upload_size', $config['media']['max_upload_size']);
        $container->setParameter('setono_sylius_cms.media.grace_period', $config['media']['grace_period']);
        $container->setParameter('setono_sylius_cms.media.widths', $config['media']['widths']);
        $container->setParameter('setono_sylius_cms.transfer.max_file_size', $config['transfer']['max_file_size']);
        $container->setParameter('setono_sylius_cms.transfer.max_unpacked_size', $config['transfer']['max_unpacked_size']);
        $container->setParameter('setono_sylius_cms.bestsellers.window', $config['bestsellers']['window']);
        $container->setParameter('setono_sylius_cms.builder.scripts', $config['builder']['scripts']);
        self::registerCodePresets($container, $config['presets']['paths'], $config['disabled']['presets']);
        // The plugin version an export's manifest names: null for the one that's installed, which a test pins
        $container->setParameter('setono_sylius_cms.plugin_version', null);

        $loader = new XmlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.xml');

        // The profiler panel, whose decorators record what each slot does, only where errors are shown too
        if ($container->hasParameter('kernel.debug') && true === $container->getParameter('kernel.debug')) {
            $loader->load('services/profiler.xml');
        }

        self::registerPropertyPaths($container, $config['bindable_properties']);

        // The Flysystem storage media items are stored in: the plugin's own local one, setono_sylius_cms.storage, which
        // prepend() defines, unless a project configures another, which then goes by that one name
        if (self::STORAGE !== $config['media']['storage']) {
            $container->setAlias(self::STORAGE, $config['media']['storage']);
        }

        // The Flysystem storage uploaded export zips wait in: the plugin's own private local one, which prepend() defines,
        // unless a project configures another, such as one a worker on another server shares
        if (self::TRANSFER_STORAGE !== $config['transfer']['storage']) {
            $container->setAlias(self::TRANSFER_STORAGE, $config['transfer']['storage']);
        }

        // Made variants are looked for with a file check only where the plugin's Liip resolver caches them in the default
        // local storage. Elsewhere, such as on S3, that would be a call to the storage, so every variant gets Liip's
        // runtime URL
        if (self::STORAGE !== $config['media']['storage'] || self::LIIP_NAME !== $config['media']['liip']['resolver']) {
            $container->removeDefinition(LocalVariants::class);
        }

        // Registers the shipped resources, and turns on the Doctrine mapping of the Model namespace
        $this->registerResources('setono_sylius_cms', SyliusResourceBundle::DRIVER_DOCTRINE_ORM, $config['resources'], $container);

        $container->registerForAutoconfiguration(FieldHandlerInterface::class)->addTag(self::FIELD_HANDLER_TAG);
        $container->registerForAutoconfiguration(ProblemKindInterface::class)->addTag(RegisterProblemKindsPass::TAG);
        $container->registerAttributeForAutoconfiguration(AsProblemKind::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterProblemKindsPass::TAG);
        });
        $container->registerForAutoconfiguration(PresetProblemKindInterface::class)->addTag(self::PRESET_PROBLEM_KIND_TAG);
        $container->registerForAutoconfiguration(ChoicesProviderInterface::class)->addTag(self::CHOICES_PROVIDER_TAG);
        $container->registerAttributeForAutoconfiguration(AsConditionKind::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterConditionKindsPass::TAG);
        });
        $container->registerAttributeForAutoconfiguration(BlockType::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterBlockTypesPass::TAG);
        });
        $container->registerAttributeForAutoconfiguration(Layout::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterLayoutsPass::TAG);
        });
        $container->registerAttributeForAutoconfiguration(AsUpgrader::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterUpgradersPass::TAG);
        });
        $container->registerAttributeForAutoconfiguration(AsLinkTarget::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterLinkTargetsPass::TAG);
        });
        $container->registerAttributeForAutoconfiguration(AsSource::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterSourcesPass::TAG);
        });
        $container->registerAttributeForAutoconfiguration(AsContextResolver::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterContextResolversPass::TAG);
        });
        $container->registerAttributeForAutoconfiguration(AsBindableProperty::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterBindablePropertiesPass::TAG);
        });
        $container->registerAttributeForAutoconfiguration(AsReferenceTypeLoader::class, static function (ChildDefinition $definition): void {
            $definition->addTag(RegisterReferenceTypeLoadersPass::TAG);
        });
    }

    /**
     * The code preset files in the directories of setono_sylius_cms.presets.paths, by code, which a duplicate code fails.
     * Each directory is a resource of the container, so adding or removing a file rebuilds it. See "Code presets" in
     * docs/spec/layouts-and-presets.md
     *
     * @param list<string> $paths
     * @param list<string> $disabled
     */
    private static function registerCodePresets(ContainerBuilder $container, array $paths, array $disabled): void
    {
        $directories = array_map(static function (string $path) use ($container): string {
            $resolved = $container->getParameterBag()->resolveValue($path);

            return is_string($resolved) ? $resolved : throw new \LogicException(sprintf('The directory %s in setono_sylius_cms.presets.paths must be a path', $path));
        }, $paths);
        $files = CodePresetFiles::in($directories);
        foreach ($directories as $directory) {
            $container->addResource(new DirectoryResource((string) realpath($directory), '/\.json$/'));
        }

        $container->setParameter('setono_sylius_cms.presets.files', $files);
        $container->setParameter('setono_sylius_cms.disabled.presets', $disabled);
    }

    /**
     * One bindable property per property path setono_sylius_cms.bindable_properties declares, which carries its
     * declaration in its tag, as there's no #[AsBindableProperty] to read
     *
     * @param array<string, array<string, array{label: string, type: string, path: string}>> $properties
     */
    private static function registerPropertyPaths(ContainerBuilder $container, array $properties): void
    {
        foreach ($properties as $contextKey => $byCode) {
            foreach ($byCode as $code => $property) {
                $container->setDefinition(
                    sprintf('setono_sylius_cms.bindable_property.%s.%s', $contextKey, $code),
                    (new Definition(PropertyPathProperty::class, [$property['path']]))->addTag(RegisterBindablePropertiesPass::TAG, [
                        'context_key' => $contextKey,
                        'code' => $code,
                        'label' => $property['label'],
                        'type' => $property['type'],
                    ]),
                );
            }
        }
    }

    /**
     * Loads the shipped stylesheet on every shop page, at priority 20: above Sylius's own styles (10),
     * so it declares the cms cascade layer before the theme's CSS. The carousel script loads at the end of the body.
     * See "Loading the stylesheet and script" in docs/spec/blocks.md
     */
    public function prepend(ContainerBuilder $container): void
    {
        $this->prependGrids($container);
        $this->prependEntryOverviewEvents($container);
        $this->prependOverviewEvents($container);
        $this->prependProblems($container);
        $this->prependMessenger($container);
        // Before the config is read, so the slots it reads hold them. The shipped code presets' directory comes first, as
        // a bundle prepends its own
        $container->prependExtensionConfig($this->getAlias(), [
            'context_keys' => StockContextKeys::config(),
            'slots' => StockSlots::config(),
            'presets' => ['paths' => [self::PRESETS_DIRECTORY]],
        ]);

        /** @var array{assets: bool, media: array{storage: string, liip: array{loader: string, resolver: string}}, transfer: array{storage: string}, slots: array<string, array{template_event?: array{name: string, priority: int}}>} $config */
        $config = $this->processConfiguration(new Configuration(), $container->getExtensionConfig($this->getAlias()));

        $this->prependSlotBlocks($container, $config['slots']);

        if (self::TRANSFER_STORAGE === $config['transfer']['storage']) {
            $this->prependTransferStorage($container);
        }

        if (self::STORAGE === $config['media']['storage']) {
            $this->prependStorage($container);
        }

        $this->prependImageFilterSets($container, $config['media']['liip']['loader'], $config['media']['liip']['resolver']);

        if (!$config['assets']) {
            return;
        }

        $container->prependExtensionConfig('sylius_ui', [
            'events' => [
                'sylius.shop.layout.stylesheets' => [
                    'blocks' => [
                        'setono_sylius_cms_stylesheet' => ['template' => '@SetonoSyliusCMSPlugin/shop/stylesheet.html.twig', 'priority' => 20],
                    ],
                ],
                // The carousel script, after Sylius's own scripts (10)
                'sylius.shop.layout.javascripts' => [
                    'blocks' => [
                        'setono_sylius_cms_javascript' => ['template' => '@SetonoSyliusCMSPlugin/shop/javascript.html.twig', 'priority' => 5],
                    ],
                ],
            ],
        ]);
    }

    /**
     * A slot provides only context keys the code declares, so whatever needs a key finds it declared
     *
     * @param array<string, array{provides: list<string>}> $slots
     * @param array<string, mixed> $contextKeys
     */
    private static function assertSlotsProvideDeclaredContextKeys(array $slots, array $contextKeys): void
    {
        foreach ($slots as $identifier => $slot) {
            foreach ($slot['provides'] as $key) {
                if (!isset($contextKeys[$key])) {
                    throw new InvalidConfigurationException(sprintf('The slot "%s" provides the context key "%s", which isn\'t declared under setono_sylius_cms.context_keys', $identifier, $key));
                }
            }
        }
    }

    /**
     * One block on the template event of each slot tied to one, at its priority, which renders the slot. The block
     * template gets the event's context with the slot's identifier in _cms_slot. A project switches a block off, or
     * moves it, in its own sylius_ui config, though it moves a slot by changing its template_event.
     * See "Slots" in docs/spec/slots.md
     *
     * @param array<string, array{template_event?: array{name: string, priority: int}}> $slots
     */
    private function prependSlotBlocks(ContainerBuilder $container, array $slots): void
    {
        $events = [];
        foreach ($slots as $identifier => $slot) {
            if (!isset($slot['template_event'])) {
                continue;
            }

            $events[$slot['template_event']['name']]['blocks']['setono_sylius_cms.slot.' . $identifier] = [
                'template' => self::SLOT_BLOCK_TEMPLATE,
                'priority' => $slot['template_event']['priority'],
                'context' => ['_cms_slot' => $identifier],
            ];
        }

        if ([] !== $events) {
            $container->prependExtensionConfig('sylius_ui', ['events' => $events]);
        }
    }

    /**
     * The plugin's own media storage, setono_sylius_cms.storage, defined in flysystem-bundle's config as Sylius defines
     * sylius.storage: a local public directory beside Sylius's own public/media/image, which the web server serves at
     * /media/cms, where MediaUrlGenerator builds its URLs. It holds the only copy of every file, so a project keeps it
     * across deploys. A project moves it by configuring the storage of that name in its own flysystem config, or by
     * naming another storage in media.storage, and then aliases MediaUrlGeneratorInterface. See "Image processing" in
     * docs/spec/media.md
     */
    private function prependStorage(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('flysystem', [
            'storages' => [
                self::STORAGE => [
                    'adapter' => 'local',
                    'options' => ['directory' => self::STORAGE_DIRECTORY],
                    'visibility' => 'public',
                    'directory_visibility' => 'public',
                ],
            ],
        ]);
    }

    /**
     * The plugin's own storage for the export zips uploaded on the Transfer screen, setono_sylius_cms.transfer_storage: a
     * local private directory outside the web root, since the media storage's is served. A zip waits there for the
     * Messenger worker, which must run on the same server to read it, and is deleted once its import is done. A project
     * with a worker on another server names a storage both share in transfer.storage. See "Who runs it" in
     * docs/spec/transfer.md
     */
    private function prependTransferStorage(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('flysystem', [
            'storages' => [
                self::TRANSFER_STORAGE => [
                    'adapter' => 'local',
                    'options' => ['directory' => self::TRANSFER_STORAGE_DIRECTORY],
                    'visibility' => 'private',
                    'directory_visibility' => 'private',
                ],
            ],
        ]);
    }

    /**
     * The LiipImagine filter sets image variants are made with, one per format, reading with the loader and caching with
     * the resolver media.liip names. A project changes their quality in its own liip_imagine config.
     * See "Image processing" in docs/spec/media.md
     */
    private function prependImageFilterSets(ContainerBuilder $container, string $loader, string $resolver): void
    {
        $container->prependExtensionConfig('liip_imagine', ['filter_sets' => FilterSets::config($loader, $resolver)]);
    }

    /**
     * Routes the plugin's messages to Sylius's main transport, the way Sylius routes the messages that schedule catalog
     * promotions, so the shop's Messenger worker handles them: the delayed messages that run a scheduled publish and
     * delete a replaced file, and those that run an import started in the admin and abandon one no one confirmed.
     * Projects route them elsewhere in their own framework config. See "Scheduled publishes" in
     * docs/spec/publishing.md, "Replacing a file" in docs/spec/media.md and "Who runs it" in docs/spec/transfer.md
     */
    private function prependMessenger(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('framework', [
            'messenger' => [
                'routing' => [
                    ScheduledPublishDue::class => 'main',
                    DeleteReplacedFile::class => 'main',
                    RunImport::class => 'main',
                    AbandonImport::class => 'main',
                ],
            ],
        ]);
    }

    /**
     * The stylesheet of the Content badge on every admin page, after Sylius's own styles (10). Admin\MainMenuListener
     * puts the count on the Content item's link, because Sylius's menu template has no place for a badge of its own,
     * and the stylesheet shows it. Projects change it in their own sylius_ui config. See "Navigation" and "Problems" in
     * docs/spec/admin.md
     */
    private function prependProblems(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('sylius_ui', [
            'events' => [
                'sylius.admin.layout.stylesheets' => [
                    'blocks' => [
                        'setono_sylius_cms_menu' => ['template' => '@SetonoSyliusCMSPlugin/admin/menu/stylesheet.html.twig', 'priority' => 5],
                    ],
                ],
            ],
        ]);
    }

    /**
     * The entry overview page is built from two Sylius template events, whose blocks get the entry (`entry`) and its
     * row (`row`, an Admin\EntryRow). A block that has nothing to show for an entry renders nothing:
     *
     * - setono_sylius_cms.admin.entry.show.header_actions: the header's buttons, Open in builder (20) first, then
     *   Share draft (10)
     * - setono_sylius_cms.admin.entry.show.sections: the sections, in the spec's order, which the priorities leave
     *   room in: publishing (100), problems (90), placements (80), where_it_shows (70), revisions (60),
     *   share_links (50), urls (40), used_in (30) and translations (20)
     *
     * A section is a block with its template, and projects add, reorder or switch off blocks in their own sylius_ui
     * config. See "Entry overview page" in docs/spec/admin.md
     */
    private function prependEntryOverviewEvents(ContainerBuilder $container): void
    {
        $block = static fn (string $template, int $priority): array => [
            'template' => sprintf('@SetonoSyliusCMSPlugin/admin/entry/show/%s.html.twig', $template),
            'priority' => $priority,
        ];

        $container->prependExtensionConfig('sylius_ui', [
            'events' => [
                'setono_sylius_cms.admin.entry.show.header_actions' => [
                    'blocks' => [
                        'open_in_builder' => $block('_open_in_builder', 20),
                        'share_draft' => $block('_share_draft', 10),
                    ],
                ],
                'setono_sylius_cms.admin.entry.show.sections' => [
                    'blocks' => [
                        'publishing' => $block('_publishing', 100),
                        'problems' => $block('_problems', 90),
                        'placements' => $block('_placements', 80),
                        'where_it_shows' => $block('_where_it_shows', 70),
                        'revisions' => $block('_revisions', 60),
                        'share_links' => $block('_share_links', 50),
                        'urls' => $block('_urls', 40),
                        'used_in' => $block('_used_in', 30),
                        'translations' => $block('_translations', 20),
                    ],
                ],
            ],
        ]);
    }

    /**
     * The Overview, the Content hub's home, is built from the Sylius template event
     * setono_sylius_cms.admin.overview.panels, whose blocks are its panels in the spec's order, which the priorities
     * leave room in: needs_attention (40), coming_up (30), translations (20) and drafts_in_progress (10). A panel reads
     * what it shows itself, through a cms_admin_* function, and projects add, reorder or switch off panels in their own
     * sylius_ui config. See "Overview" in docs/spec/admin.md
     */
    private function prependOverviewEvents(ContainerBuilder $container): void
    {
        $block = static fn (string $template, int $priority): array => [
            'template' => sprintf('@SetonoSyliusCMSPlugin/admin/overview/%s.html.twig', $template),
            'priority' => $priority,
        ];

        $container->prependExtensionConfig('sylius_ui', [
            'events' => [
                'setono_sylius_cms.admin.overview.panels' => [
                    'blocks' => [
                        'needs_attention' => $block('_needs_attention', 40),
                        'coming_up' => $block('_coming_up', 30),
                        'translations' => $block('_translations', 20),
                        'drafts_in_progress' => $block('_drafts_in_progress', 10),
                    ],
                ],
            ],
        ]);
    }

    /**
     * The admin's entry lists, as Sylius grids of the entry resource, the way Sylius plugins ship grids: All entries
     * (setono_sylius_cms_admin_entry_all) and each content type's list (setono_sylius_cms_admin_entry), which gets the
     * content type's code from the route. Projects change them in their own sylius_grid config. The fields are spaced
     * by position, so a column can go between two. See "Entry lists" in docs/spec/admin.md
     */
    private function prependGrids(ContainerBuilder $container): void
    {
        $field = static fn (string $label, string $template, int $position): array => [
            'type' => 'twig',
            'label' => $label,
            'path' => '.',
            'position' => $position,
            'options' => ['template' => sprintf('@SetonoSyliusCMSPlugin/admin/entry/grid/field/%s.html.twig', $template)],
        ];

        $container->prependExtensionConfig('sylius_grid', [
            'grids' => [
                'setono_sylius_cms_admin_entry' => [
                    'driver' => [
                        'name' => 'doctrine/orm',
                        'options' => [
                            'class' => '%setono_sylius_cms.model.entry.class%',
                            // The route's content type code, which All entries' route doesn't have, and the content types
                            // switched off, whose entries All entries leaves out
                            'repository' => ['method' => 'createListQueryBuilder', 'arguments' => ['$contentType', '%' . RegisterContentTypesPass::DISABLED_PARAMETER . '%']],
                        ],
                    ],
                    'sorting' => self::GRID_SORTING,
                    'limits' => self::GRID_LIMITS,
                    'fields' => [
                        'title' => $field('setono_sylius_cms.ui.title', 'title', 10),
                        'status' => $field('setono_sylius_cms.ui.status', 'status', 30),
                        'translations' => $field('setono_sylius_cms.ui.translations', 'translations', 40),
                        'lastEdited' => ['sortable' => 'lastEditedAt'] + $field('setono_sylius_cms.ui.last_edited', 'last_edited', 50),
                        'problems' => $field('setono_sylius_cms.ui.problems', 'problems', 60),
                    ],
                    'filters' => [
                        'search' => [
                            'type' => 'string',
                            'label' => 'setono_sylius_cms.ui.search',
                            'options' => ['fields' => ['translation.title', 'translation.slug']],
                            'form_options' => ['type' => 'contains'],
                        ],
                        'status' => ['type' => StatusFilter::TYPE, 'label' => 'setono_sylius_cms.ui.status'],
                        'channel' => ['type' => ChannelFilter::TYPE, 'label' => 'setono_sylius_cms.ui.channel'],
                        // The entries not complete in a locale, which the Overview's Translations links to
                        'translation' => ['type' => TranslationFilter::TYPE, 'label' => 'setono_sylius_cms.ui.translations'],
                    ],
                    'actions' => [
                        'main' => [
                            // The create dialog, for the route's content type, or asking for one in All entries
                            'create' => [
                                'type' => self::CREATE_ENTRY_ACTION,
                                'options' => ['contentType' => '$contentType'],
                            ],
                        ],
                        'item' => [
                            'delete' => [
                                'type' => 'delete',
                                'options' => ['link' => ['route' => 'setono_sylius_cms_admin_entry_delete', 'parameters' => ['uuid' => 'resource.uuid']]],
                            ],
                        ],
                    ],
                ],
                'setono_sylius_cms_admin_entry_all' => [
                    'extends' => 'setono_sylius_cms_admin_entry',
                    // A grid that extends another doesn't take its sorting and limits
                    'sorting' => self::GRID_SORTING,
                    'limits' => self::GRID_LIMITS,
                    'fields' => [
                        'type' => $field('setono_sylius_cms.ui.type', 'type', 20),
                    ],
                ],
                // A collection with categories, such as the blog: its entries and its categories, by type, and a create
                // dialog that asks which of the two
                'setono_sylius_cms_admin_entry_collection' => [
                    'extends' => 'setono_sylius_cms_admin_entry',
                    'driver' => [
                        'options' => [
                            'repository' => ['method' => 'createCollectionListQueryBuilder', 'arguments' => ['$contentType', '%' . RegisterContentTypesPass::DISABLED_PARAMETER . '%']],
                        ],
                    ],
                    'sorting' => self::GRID_SORTING,
                    'limits' => self::GRID_LIMITS,
                    'fields' => [
                        'type' => $field('setono_sylius_cms.ui.type', 'type', 20),
                    ],
                    'actions' => [
                        'main' => [
                            'create' => [
                                'type' => self::CREATE_ENTRY_ACTION,
                                'options' => ['contentType' => null, 'collection' => '$contentType'],
                            ],
                        ],
                    ],
                ],
            ],
            'templates' => [
                'action' => [
                    self::CREATE_ENTRY_ACTION => '@SetonoSyliusCMSPlugin/admin/entry/grid/action/create.html.twig',
                ],
                'filter' => [
                    StatusFilter::TYPE => '@SyliusUi/Grid/Filter/select.html.twig',
                    ChannelFilter::TYPE => '@SyliusUi/Grid/Filter/select.html.twig',
                    TranslationFilter::TYPE => '@SyliusUi/Grid/Filter/select.html.twig',
                ],
            ],
        ]);
    }
}
