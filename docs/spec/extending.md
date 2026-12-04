# Extending

The developer-facing API: attributes, field types, interfaces, events, Twig functions, routes, config and console commands. Everything in this chapter is a public contract, and nothing else is: anything it doesn't list, and anything marked `@internal`, may change in any release. Every type in `src/` that it doesn't promise is marked `@internal`, and so is every member it doesn't promise of a type it does, so an IDE and static analysis flag a project's use of one. A test in the plugin's suite lists what it promises.

- **Terms:** the whole [glossary](../../GLOSSARY.md).
- **Decisions:** [ADR 0020](../adr/0020-extension-points-are-classes-whose-typed-properties-are-their-fields.md) (extension points are classes whose typed properties are their fields), [ADR 0022](../adr/0022-sources-return-a-pagerfanta-adapter.md) (sources return a Pagerfanta adapter), [ADR 0004](../adr/0004-slots-have-platform-neutral-identifiers.md) (slot identifiers), [ADR 0006](../adr/0006-bindings-use-declared-properties.md) (declared bindable properties), [ADR 0014](../adr/0014-images-are-processed-by-liip-behind-an-image-provider.md) (image provider), [ADR 0021](../adr/0021-storefront-output-renders-on-every-request-in-v2-0.md) (rendering on every request).

## The model

Everything a developer adds is a PHP class registered by attribute: block types, layouts, content types, sources, condition kinds, bindable properties, link targets, reference type loaders, context resolvers and upgraders. Where one of these has settings that editors fill in, each setting is a typed property with a [field attribute](#field-types). Symfony Validator constraints sit on the same properties.

- **Discovery.** Classes with these attributes are registered through Symfony autoconfiguration, so in an app they only need to be under a resource the app's `services.yaml` loads. A bundle registers them as autoconfigured services too (`autoconfigure: true`), since the service tags autoconfiguration gives them, such as `setono_sylius_cms.block_type`, are internal, every one of them. A [problem kind](#problem-kinds) opts into `setono:cms:lint` with its attribute too, not with a tag. Block types and layouts are registered as metadata, not as shared services, because they're hydrated per use.
- **Services.** Sources, condition kinds, bindable properties, link targets, reference type loaders, context resolvers, upgraders, field type handlers and [problem kinds](#problem-kinds) are services and can take constructor dependencies.
- **Parameters.** A source, condition kind or bindable property with parameters names a parameters class in its attribute (`params:`). That class's typed properties carry field attributes, and the plugin passes a hydrated instance to the service's method. Without `params:`, the method gets an instance of `Setono\SyliusCMSPlugin\Attribute\NoParams`.
- **Codes are unique per kind.** Two block types with the same code fail the container build, and so on for every kind. Codes match `^[a-z][a-z0-9_]*$` and never change once content uses them. Projects should prefix theirs, such as `app_hero`.
- **Labels** are translation keys, translated in the admin user's locale.
- **Options are passed by name**, as the examples in this chapter pass them, such as `#[BlockType(code: 'app_hero', label: …)]` and `#[Text(label: …, maxLength: 80)]`. The order of the options of a class-level attribute or a field attribute isn't part of the contract, so a release can add one anywhere among them, as Symfony does with its constraints' options. Only `Allow`, `Style` and `Card` take arguments by position, in the order this chapter gives their signatures.

Class-level attributes live in `Setono\SyliusCMSPlugin\Attribute`, field attributes in `Setono\SyliusCMSPlugin\Field`, and the interfaces below in the namespaces their headings name. The bundle class an app registers in `config/bundles.php`, `Setono\SyliusCMSPlugin\SetonoSyliusCMSPlugin`, is promised by name, and its methods, which the kernel calls, are internal.

The value objects that promised methods take or return, such as `ResolvedLink`, `Reference` and `HydrationContext`, have the properties this chapter names, which a project reads and never writes. Most are `readonly`. The stored tree's, `StoredTree`, `StoredBlock` and `StoredLayout`, aren't, as the plugin changes a tree in place while it edits or upgrades one, through members of theirs that are internal. Each one's constructor takes those properties as arguments of the same names, so a project builds one, in a link target or a test, with named arguments, and a later release only adds optional ones. Where this chapter names static constructors instead, such as `UploadResult::created()` and `ItemList::of()`, a project builds it with those, and one whose constructors it doesn't name, such as `Pagination`, only the plugin builds. Members of theirs this chapter doesn't name are internal, and so are all the members of the admin's own view objects the `cms_admin_*` functions return, which [Admin](#admin) lists.

## Block types

```php
use Setono\SyliusCMSPlugin\Attribute\Allow;
use Setono\SyliusCMSPlugin\Attribute\BlockType;
use Setono\SyliusCMSPlugin\Attribute\Style;
use Setono\SyliusCMSPlugin\Field\Media;
use Setono\SyliusCMSPlugin\Field\Text;
use Setono\SyliusCMSPlugin\Model\MediaItemInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[BlockType(
    code: 'app_hero',
    label: 'app.cms.block_type.hero',
    version: 1,
    template: 'cms/block/hero.html.twig',
    children: [new Allow(Button::class, max: 2)],
    styles: [new Style('dark', 'app.cms.block_style.dark', 'app-hero--dark')],
)]
final class Hero
{
    #[Text(label: 'app.cms.field.heading')]
    #[Assert\NotBlank]
    public ?string $heading = null;

    #[Media(label: 'app.cms.field.image', kinds: ['image'])]
    public ?MediaItemInterface $image = null;
}
```

`#[BlockType]` options:

| Option | Type | Default | Meaning |
| --- | --- | --- | --- |
| `code` | `string` | required | Stored in each block's `type`. |
| `label` | `string` | required | Shown in the picker and the tree. |
| `version` | `int` | `1` | Bumped with an upgrader when stored data can't be read as it is ([Content model](content-model.md#schema-changes)). |
| `template` | `string` | required | The Twig template that renders the block ([Block templates](#block-templates)). |
| `children` | `list<Allow>` | `[]` | Which block types the block may hold. Empty means none. |
| `parents` | `list<class-string>\|null` | `null` | The only block types this one may sit inside. `null` means anywhere a parent allows it. |
| `needs` | `list<string>` | `[]` | The context keys the block type needs ([Slots](slots.md#context-keys)). |
| `styles` | `list<Style>` | `[]` | The block styles it offers. Projects add more in config. |
| `thumbnail` | `string\|null` | `null` | A public path to the picker's preview image. |

- `Allow(string $type, ?int $min = null, ?int $max = null)`: `$type` is a block type class, or `'*'` for any block type whose `parents` allows it.
- `Style(string $code, string $label, string $class)`: the code is stored in the block's `style`, and `$class` is added to the block's root element.

A block type class has a public, typed property for each field, with a default value. The plugin creates it without calling a constructor with arguments, so it takes none.

**The shipped block types** are classes in `Setono\SyliusCMSPlugin\Block`, which a project's block type names in `Allow()` and `parents`, and an upgrader in `#[AsUpgrader(of:)]`: `Accordion`, `AccordionItem`, `Banner`, `Button`, `Carousel`, `Column`, `Columns`, `Downloads`, `EmbedCode`, `Entries`, `FirstMatch`, `Group`, `Heading`, `Image`, `Link`, `LinkList`, `Products`, `RichText`, `Snippet`, `Spacer`, `Taxons` and `Video`. Each is the block type whose code is its name in snake case, such as `link_list` for `LinkList`, with the fields [Blocks](blocks.md#block-types) lists. Their class names are promised. Anything else on them, such as a constant, is internal.

### Block templates

A block template gets these variables:

| Variable | Value |
| --- | --- |
| `block` | The hydrated block type object. Its properties hold hydrated values in the current locale, with fallbacks and bindings resolved. |
| `view` | The `Setono\SyliusCMSPlugin\Rendering\BlockView`: `key`, `type` (the code), `block`, `styleClass` (the chosen style's class, or `null`) and `children`. |
| `children` | `view.children`: only the children whose visibility conditions match, as `BlockView`s. Render one with `cms_block(child)` or all with `cms_blocks(children)`. |
| `context` | The host-page context, keyed by context key, such as `context.product`. |

Templates print fields with `cms_field()` so the builder can type them in place ([Twig](#twig)). They put `view.styleClass` on their root element.

A per-block-type renderer may come with a future sandboxed code block, which would render a template stored in one of its fields through Twig's sandbox.

## Layouts

```php
use Setono\SyliusCMSPlugin\Attribute\Layout;
use Setono\SyliusCMSPlugin\Field\Toggle;
use Setono\SyliusCMSPlugin\Model\Page;

#[Layout(
    code: 'landing',
    contentType: Page::class,
    label: 'app.cms.layout.landing',
    thumbnail: '/build/app/cms/landing.svg',
    template: 'cms/layout/landing.html.twig',
    version: 1,
    default: false,
    shows: ['title'],
    slots: ['page.landing.after_hero'],
)]
final class Landing
{
    #[Toggle(label: 'app.cms.field.transparent_header')]
    public bool $transparentHeader = false;
}
```

| Option | Type | Default | Meaning |
| --- | --- | --- | --- |
| `code` | `string` | required | Unique within its content type. Stored in the tree's `layout.code`. |
| `contentType` | `class-string` | required | The content type it belongs to, which must have its own URL. |
| `label` | `string` | required | |
| `thumbnail` | `string\|null` | `null` | The wireframe card in the create dialog and the entry settings. |
| `template` | `string` | required | |
| `version` | `int` | `1` | Versions its fields, like a block type's. |
| `default` | `bool` | `false` | Marks the content type's default layout. Two defaults for one content type fail the container build, unless `content_types.<code>.default_layout` names one, which always wins ([Configuration](#configuration)). |
| `shows` | `list<string>` | `[]` | The entry fields its template prints, by property name. The builder marks the others "Not shown in this layout". |
| `slots` | `list<string>` | `[]` | The slots its template renders with `cms_slot()`, by identifier. A snippet placed in one previews on the page of an entry in this layout ([Builder](builder.md#snippet-preview)). |

Layout fields are the class's typed properties, stored in the tree's `layout.fields` ([Layouts and presets](layouts-and-presets.md)).

**The shipped layouts** are `Setono\SyliusCMSPlugin\Layout\Page\Standard`, `Layout\BlogPost\Article` and `Layout\BlogCategory\Standard`, each in a namespace named after its content type's model and named after its code. Like the shipped block types, their class names are promised, for `#[AsUpgrader(of:)]`, and anything else on them is internal.

### Layout templates

A layout template extends `@SetonoSyliusCMSPlugin/layout/base.html.twig`. That template extends `@SyliusShop/layout.html.twig`, fills its `title` block with `cms_meta_title(entry)` and its `metatags` block with `cms_head_tags(entry)` ([URLs and SEO](urls-and-seo.md#head-tags), [Twig](#twig)), and renders the block `cms_content` inside `content`. A layout that overrides those blocks calls both. A layout template gets:

| Variable | Value |
| --- | --- |
| `entry` | The entry being shown. |
| `layout` | The hydrated layout object. |
| `blocks` | The visible top-level blocks, as `BlockView`s. Render them with `cms_blocks(blocks)`. |
| `context` | The host-page context: `{entry: entry}`. |

A layout renders its own slots with `cms_slot()`.

## Content types

A content type is a Doctrine entity that extends `Setono\SyliusCMSPlugin\Model\Entry`, registered as a Sylius resource, plus `#[ContentType]`:

```php
use Doctrine\ORM\Mapping as ORM;
use Setono\SyliusCMSPlugin\Attribute\Allow;
use Setono\SyliusCMSPlugin\Attribute\Card;
use Setono\SyliusCMSPlugin\Attribute\ContentType;
use Setono\SyliusCMSPlugin\Field\Text;
use Setono\SyliusCMSPlugin\Model\Entry;

#[ORM\Entity]
#[ContentType(
    code: 'store_location',
    label: 'app.cms.content_type.store_location',
    version: 1,
    prefix: 'stores',
    blocks: [new Allow('*')],
    cards: [new Card('grid', 'cms/card/store_location/grid.html.twig')],
    order: ['city' => 'ASC'],
)]
class StoreLocation extends Entry
{
    #[ORM\Column(type: 'string', nullable: true)]
    #[Text(label: 'app.cms.field.city')]
    private ?string $city = null;
}
```

| Option | Type | Default | Meaning |
| --- | --- | --- | --- |
| `code` | `string` | required | The discriminator value and the column prefix. Never changes. |
| `label` | `string` | required | |
| `version` | `int` | `1` | Versions its fields in drafts, revisions and exports. |
| `prefix` | `string\|null` | `null` | The URL prefix. `null` means the content type has no URL of its own, and `''` means its URLs sit at the root. Projects change it in config. |
| `blocks` | `list<Allow>\|null` | `null` | What the top level of its tree may hold. `null` means it has no block tree. |
| `cards` | `list<Card>` | `[]` | `Card(string $display, string $template)`. The displays are `grid`, `carousel`, `accordion`, or a project's own. |
| `order` | `array<string, 'ASC'\|'DESC'>\|'position'` | `['createdAt' => 'DESC']` | The order sources list its entries in. `'position'`, also written `ContentType::ORDER_BY_POSITION`, lets editors drag entries into order in the admin list. |
| `categoryType` | `class-string\|null` | `null` | The category content type of its collection. The content type must then have one `Entries` field with `contentType` set to it and `indexed: true`. |
| `descriptionField` | `string\|null` | `null` | The property the meta description falls back to. |

- **Registration.** Register it with `#[AsResource]` when it has no translatable fields of its own. With a translation subclass, register it under `sylius_resource.resources`, because `#[AsResource]` has no translation option:

  ```yaml
  sylius_resource:
      resources:
          app.store_location:
              classes:
                  model: App\Entity\StoreLocation
              translation:
                  classes:
                      model: App\Entity\StoreLocationTranslation
  ```

  A translation subclass extends `Setono\SyliusCMSPlugin\Model\EntryTranslation`. A content type without one uses `EntryTranslation` itself.
- **Fields.** Mapped properties with a field attribute. Shared fields sit on the entry subclass, and translatable fields on its translation subclass. The property holds the value as Doctrine maps it, such as a UUID string for a `Media` field. `cms_value()` hydrates it.
- **Columns.** The plugin prefixes every column of a subclass, and of its translation subclass, with the content type's code and `_`, such as `blog_post_published_at`. It builds both discriminator maps from the registered content types.
- **Extending a shipped content type.** Subclass its model, and its translation model if needed, and override them in the plugin's `resources` config, the way Sylius plugins let projects replace their models ([Resources](#resources)). The subclass keeps the shipped `#[ContentType]`: the plugin reads the attribute from the nearest class in the hierarchy that has one.

  ```yaml
  setono_sylius_cms:
      resources:
          page:
              classes:
                  model: App\Entity\Page
              translation:
                  classes:
                      model: App\Entity\PageTranslation
  ```
- **Disabling a shipped content type** with `disabled.content_types` hides it from the admin, the builder, sources and routing. Its columns stay mapped. A collection is switched off as a whole: its entries' content type with the category content type it names, or the build fails.
- **Filling values on publish.** A content type that fills values of its own when an entry is published, as Blog post fills its date on the first publish when it's empty ([Collections](collections.md#the-blog-posts-date)), implements this on its model:

  ```php
  namespace Setono\SyliusCMSPlugin\Model;

  interface FillsOnPublishInterface extends EntryInterface
  {
      /** $publishedAt is the time of the publish, in UTC. */
      public function fillOnPublish(\DateTimeImmutable $publishedAt): void;
  }
  ```

  Every publish, now, scheduled or an import's, calls it inside its transaction, after it copied the draft onto the rows and before it stores the revision, so the revision and shoppers see the values it fills ([Publishing](publishing.md#publishing-now)). It's called on every publish, so one that fills a value once, as Blog post does its date, checks that the value is empty first.

### Shipped content types

| Code | Model | Translation model | Resource alias |
| --- | --- | --- | --- |
| `page` | `Setono\SyliusCMSPlugin\Model\Page` | `PageTranslation` | `setono_sylius_cms.page` |
| `snippet` | `Snippet` | `EntryTranslation` | `setono_sylius_cms.snippet` |
| `blog_post` | `BlogPost` | `BlogPostTranslation` | `setono_sylius_cms.blog_post` |
| `blog_category` | `BlogCategory` | `BlogCategoryTranslation` | `setono_sylius_cms.blog_category` |
| `faq_item` | `FaqItem` | `FaqItemTranslation` | `setono_sylius_cms.faq_item` |
| `faq_category` | `FaqCategory` | `EntryTranslation` | `setono_sylius_cms.faq_category` |

Each model has an interface beside it, such as `PageInterface`, whose `CONTENT_TYPE` constant holds its code, such as `PageInterface::CONTENT_TYPE` for `page`. `page` and `snippet` can't be disabled.

## Resources

The plugin's Doctrine models are Sylius resources, declared in its own config under `setono_sylius_cms.resources.<name>` and registered as `setono_sylius_cms.<name>`, as Sylius plugins declare theirs. Each resource's name and model interface are promised, and a project overrides its model there, as with any Sylius resource:

```yaml
setono_sylius_cms:
    resources:
        media_item:
            classes:
                model: App\Entity\CMS\MediaItem
```

- **The project's model** extends the shipped model, which implements the interface. The shipped models are Doctrine mapped superclasses, so the project maps its class as an entity on the shipped model's table, as Sylius has projects map an overridden model, and can add columns of its own. A content type's model is the exception: it's a subclass in `entry`'s single table ([Content types](#content-types)). Wherever the plugin creates, loads or relates a row, it goes through the resource's model, factory and repository, so the admin, the builder and the storefront get the project's class.
- **The interface is the contract.** A project reads and changes a row through its interface's methods: the shipped model's properties are internal. Methods marked `@internal` are the plugin's bookkeeping, such as what an import keeps and what publishing records, and only its services call them.
- **A subclass** calls the shipped model's constructor, which is promised with the arguments it takes: none, except those of the rows that always belong to something, such as `EntryChannel`'s entry and channel code. A translatable model's `createTranslation()`, which Sylius's `TranslatableTrait` calls for a new locale, is promised too, so a subclass with a translation model of its own overrides it to create one, as a Sylius model with an overridden translation does.
- **Repositories and factories** are set by the `repository` and `factory` keys every Sylius resource has, but the shipped repository and factory classes, and their interfaces, are internal, so a project that replaces one follows their changes. Three members are promised. `Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface::findReferencing()` is what a [reference problem kind](#problem-kinds) calls, injecting the entry repository by that interface. `Setono\SyliusCMSPlugin\Factory\EntryChannelFactoryInterface::createForEntry(EntryInterface $entry, string $code)` and `EntryAudienceGroupFactoryInterface::createForEntry()`, in the same namespace, create the configured model's row that puts the entry in the channel with the code, or the customer group value in its audience's groups, for `addChannel()` and `addAudienceGroup()`: their `createNew()` throws, as a row always belongs to an entry. `entry` and the content types also have Sylius's `ResourceController`, for the admin's entry lists.
- **Rows the plugin alone writes**, such as drafts, revisions and the usage index, promise their reads only: every method that changes them is `@internal`.

The models are in `Setono\SyliusCMSPlugin\Model`, each named as its interface without `Interface`. Apart from the content types, which share `entry`'s table, each is mapped to the table `setono_sylius_cms__<name>`, and a translation to `setono_sylius_cms__<name>_translation`:

| Name | Model interface | Holds |
| --- | --- | --- |
| `entry` | `EntryInterface` | The root of every content type, in one table ([ADR 0001](../adr/0001-block-trees-as-json-and-entries-as-single-table-inheritance.md)). Its model isn't overridden: a project extends a content type's model instead ([Content types](#content-types)). See [Entries](#entries). |
| `page`, `snippet`, `blog_post`, `blog_category`, `faq_item`, `faq_category` | See [Shipped content types](#shipped-content-types). | |
| `entry_channel` | `EntryChannelInterface` | One of an entry's channels, by code. |
| `entry_audience_group` | `EntryAudienceGroupInterface` | One of the groups of an entry's audience, by customer group value. |
| `homepage` | `HomepageInterface` | One channel a page is the homepage of ([URLs and SEO](urls-and-seo.md#homepage)). |
| `placement` | `PlacementInterface` | A snippet's placement in a slot ([Slots](slots.md#placements)). |
| `media_item` | `MediaItemInterface`, with the translation `MediaItemTranslationInterface` | A media item, with its alt text per locale. See [Media items](#media-items). |
| `media_folder` | `MediaFolderInterface` | A folder of the media library. |
| `editor_preset` | `EditorPresetInterface` | An editor preset ([Layouts and presets](layouts-and-presets.md#editor-presets)). |
| `draft` | `DraftInterface` | An entry's draft ([Publishing](publishing.md#drafts)). Written by the plugin alone. |
| `saved_change_set` | `SavedChangeSetInterface` | One save of an entry's working copy. Written by the plugin alone. |
| `entry_presence` | `EntryPresenceInterface` | An admin user who has an entry open in the builder. Written by the plugin alone. |
| `revision` | `RevisionInterface` | An entry's published content at one publish ([Publishing](publishing.md#revisions)). Written by the plugin alone. |
| `scheduled_publish` | `ScheduledPublishInterface` | An entry's scheduled publish ([Publishing](publishing.md#scheduled-publishes)). Written by the plugin alone. |
| `share_link` | `ShareLinkInterface` | A share link ([Publishing](publishing.md#share-links)). Its `getSample()` gives a `Setono\SyliusCMSPlugin\Preview\SampleObject`, with the context key `key` and the object's reference `ref`, or `null`. Written by the plugin alone. |
| `old_slug` | `OldSlugInterface` | A slug an entry had in a locale ([URLs and SEO](urls-and-seo.md#old-slugs)). Written by the plugin alone. |
| `entry_reference` | `EntryReferenceInterface` | A row of the (entry, field, UUID) reference table ([Collections](collections.md#categories)). Written by the plugin alone. |
| `media_usage` | `MediaUsageInterface` | A row of the media usage index ([Media](media.md#usage-index)). Written by the plugin alone. |
| `bestseller_score` | `BestsellerScoreInterface` | A product's bestseller score in a channel ([Sources](sources.md#bestsellers)). Written by the plugin alone. |
| `import` | `ImportInterface` | An import started in the admin ([Transfer](transfer.md#who-runs-it)). Its `getState()` gives a `Setono\SyliusCMSPlugin\Transfer\Import\ImportState` case: `Checking`, `Checked`, `Importing`, `Finished`, `Abandoned` or `Failed`. Written by the plugin alone. |

### Entries

`EntryInterface` extends Sylius's `ResourceInterface` and `TranslatableInterface`. Its promised methods:

| Methods | Meaning |
| --- | --- |
| `getId(): ?int`, `getUuid(): string` | The UUID is its identity everywhere ([ADR 0002](../adr/0002-references-by-code-and-uuid.md)). |
| `getCreatedAt()`, `getChangedAt()`, `getLastPublishedAt(): ?DateTimeImmutable`, `isPublished(): bool` | In UTC. `changedAt` is when its published content or an on-save setting last changed. |
| `getLastEditedAt()`, `getLastEditedBy(): ?string` | When it was last saved, and the admin user's name, or `null`, as the admin shows "Last edited". |
| `isEnabled()`, `setEnabled(bool)` | On-save settings ([Publishing](publishing.md#what-takes-effect-on-save)). |
| `getDateWindow(): DateWindow`, `setDateWindow(DateWindow)` | |
| `getChannelCodes(): list<string>`, `getChannels()`, `hasChannel()`, `addChannel()`, `removeChannel()` | Its channels, as codes or as its `entry_channel` rows. |
| `getAudience(): Audience`, `setAudienceMode(AudienceMode)`, `getAudienceGroups()`, `hasAudienceGroup()`, `addAudienceGroup()`, `removeAudienceGroup()` | Its audience ([Targeting](targeting.md#an-entrys-audience)), and the `entry_audience_group` rows of the groups its mode applies to. |
| `getPosition(): ?int`, `setPosition(?int)` | Its place among its content type's entries, for one ordered by position. |
| `isNoindex(): bool`, `setNoindex(bool)` | "Hide from search engines" ([URLs and SEO](urls-and-seo.md#seo-fields)). |
| `getTitle()`, `setTitle()`, `getSlug()`, `setSlug()` | In the current locale. |
| `getBlockTree(): Tree\StoredTree` | Its block tree, one for all translations, as it's [stored](content-model.md#stored-block-tree-format): on a row loaded from the database it isn't upgraded, while the entry a [problem kind](#problem-kinds) gets has it upgraded. [Problem kinds](#problem-kinds) lists the members of `StoredTree`, `StoredLayout` and `StoredBlock` a project reads. |

`getTranslation()` gives an `EntryTranslationInterface`, with `getTitle()`, `getSlug()`, `getMetaTitle()`, `getMetaDescription()` and `isShown()` (the translation isn't held back) and their setters. A content type's interface adds its own fields' methods, such as `BlogPostInterface::getPublishedAt()`.

The setters change the model only, as a Doctrine entity's do: they don't bump `changedAt` or dispatch an event. A project saves an entry's on-save settings as the admin does, with `changedAt` bumped, the homepage taken off the page that had it and `EntrySettingsChanged` dispatched, through `EntrySettingsSaverInterface` ([Writing content](#writing-content)).

`Setono\SyliusCMSPlugin\Targeting\DateWindow` has `from` and `until` (`?DateTimeImmutable`, in UTC, to the second: "Show from" inclusive and "Show until" exclusive), its constructor `new DateWindow(?DateTimeImmutable $from = null, ?DateTimeImmutable $until = null)`, which throws an `InvalidArgumentException` when `until` doesn't come after `from`, and `contains(DateTimeImmutable $at): bool`. `Audience`, in the same namespace, has `mode`, an `AudienceMode` case (`Everyone`, `Only` or `Except`), `groups` (sorted customer group values: codes, `@guest` and `@no_group`), its constructor `new Audience(AudienceMode $mode, iterable $groups = [])`, and `allows(string $customerGroup): bool`.

The bookkeeping methods are internal: `setUuid()` and `setCreatedAt()`, which an import uses, `setChangedAt()`, `setLastEdited()`, `publish()`, which only records a publish, as a project publishes through `EntryPublisherInterface` ([Writing content](#writing-content)), the block tree's setter and its JSON (`setBlockTree()`, `getBlockTreeJson()`) and the translation state (`EntryTranslationInterface::getTranslated()` and `setTranslated()`). A project reads a translation's state through [`TranslationStateInterface`](#translation-state).

### Media items

`MediaItemInterface` extends Sylius's `ResourceInterface` and `TranslatableInterface`. Its promised methods:

| Methods | Meaning |
| --- | --- |
| `getId(): ?int`, `getUuid(): string` | Content refers to it by UUID. |
| `getKind(): MediaKind` | `Setono\SyliusCMSPlugin\Media\MediaKind`: `Image`, `Video` or `Document`. |
| `getName()`, `setName(string)`, `getFolder()`, `setFolder(?MediaFolderInterface)` | Its name in the library, and its folder, or `null` for Unsorted. |
| `getOriginalFilename()`, `getPath()`, `getMimeType()`, `getSize(): int`, `getWidth(): ?int`, `getHeight(): ?int`, `getChecksum()` | Read from its current file: the uploaded name, its path in the plugin's storage, its MIME type, its size in bytes, its dimensions in pixels and its SHA-256. |
| `getCredit()`, `setCredit(?string)` | |
| `getAltText(string $localeCode): ?string`, `setAltText(string $localeCode, ?string $altText)`, `getAltTexts(): array<string, string>` | The alt text in exactly that locale, with no fallback, and every alt text by locale. |
| `getFocalPoint(): FocalPoint`, `setFocalPoint(FocalPoint)` | See [Images](#images). |
| `getPoster()`, `setPoster(?MediaItemInterface)` | A video's poster, an image media item. |
| `getCreatedAt()`, `getChangedAt()` | In UTC. `changedAt` is when its metadata, focal point or file was last saved. |

Its translations are `MediaItemTranslationInterface`, with `getAltText()` and `setAltText()`. The setters change the model only: a project saves a media item's metadata as the media library does, checked, with `changedAt` bumped and `MediaItemSaved` dispatched, through `MediaItemSaverInterface` ([Writing content](#writing-content)). The bookkeeping methods are internal: `setUuid()`, which an import uses, the setters of what's read from its file (`setKind()`, `setOriginalFilename()`, `setPath()`, `setMimeType()`, `setSize()`, `setDimensions()` and `setChecksum()`), which uploading, through `MediaUploaderInterface` ([Writing content](#writing-content)), and [replacing a file](media.md#replacing-a-file) set, and `setChangedAt()`.

## Field types

A field type is a pair, like a Symfony constraint and its validator: an attribute class that carries its typed options, and a handler service.

### Shipped field types

Every field attribute extends `Setono\SyliusCMSPlugin\Field\Field`, which has these options:

| Option | Type | Default |
| --- | --- | --- |
| `label` | `string` | required |
| `help` | `string\|null` | `null` |
| `required` | `bool` | `false` |
| `translatable` | `bool\|null` | `null`, meaning the field type's default |

| Attribute | Code | Translatable by default | Bindable | Hydrated as | Own options |
| --- | --- | --- | --- | --- | --- |
| `Text` | `text` | yes | text, number | `?string` | `maxLength: ?int` |
| `Textarea` | `textarea` | yes | text, number | `?string` | `maxLength: ?int` |
| `RichText` | `rich_text` | yes | tokens: text, number | `?Setono\SyliusCMSPlugin\Value\RichText` | |
| `Number` | `number` | no | number | `int\|float\|null` | `min`, `max`, `step` (`int\|float\|null`), `integer: bool = false` |
| `Toggle` | `toggle` | no | | `bool` | |
| `Choice` | `choice` | no | | `?string`, or `list<string>` | `choices: array<string, string>` (value to label), `choicesProvider: class-string<ChoicesProviderInterface>\|null = null`, `multiple: bool = false` |
| `Date` | `date` | no | | `?DateTimeImmutable` | |
| `DateTime` | `date_time` | no | | `?DateTimeImmutable` | |
| `Link` | `link` | label and URL only | url | `?Setono\SyliusCMSPlugin\Value\Link` | `targets: list<string>\|null = null` (link target codes, `null` for all) |
| `Media` | `media` | no | | `?MediaItemInterface` | `kinds: list<'image'\|'video'\|'document'> = ['image']` |
| `MediaList` | `media_list` | no | | `ItemList<MediaItemInterface>` | `kinds`, `max: ?int` |
| `Product` | `product` | no | | `?ProductInterface` | |
| `Products` | `products` | no | | `ItemList<ProductInterface>` | `max: ?int`, `sources: bool\|list<string> = true`, `limit: int = 8` |
| `Taxon` | `taxon` | no | | `?TaxonInterface` | |
| `Taxons` | `taxons` | no | | `ItemList<TaxonInterface>` | `max`, `sources`, `limit` |
| `Entry` | `entry` | no | | `?EntryInterface` | `contentType: class-string\|null` |
| `Entries` | `entries` | no | | `ItemList<EntryInterface>` | `contentType: class-string\|null`, `categoriesOf: string\|null = null`, `indexed: bool = false`, `max`, `sources`, `limit` |
| `Snippet` | `snippet` | no | | `?SnippetInterface` | |
| `Code` | `code` | no | | `?string` | |

- **List fields.** `Products`, `Taxons` and `Entries` extend `Setono\SyliusCMSPlugin\Field\ListField`, which declares their `max`, `sources` and `limit` options, and which a project extends for a [list of its own records](#a-list-field-of-a-projects-records). `sources: true` offers every source of the right kind, a list offers only those codes, and `false` allows only hand-picking. `limit` is the default number of items shown when a source fills the list. A source's own parameter fields are always hand-picked.
- **Dynamic choices.** A `Choice` field whose choices come from the store, such as the association types of the Associations source, names a service implementing `Setono\SyliusCMSPlugin\Field\ChoicesProviderInterface`, whose `getChoices(string $localeCode): array` returns value to label. It's used instead of `choices`. A value the provider no longer gives doesn't fit the field, so publish refuses it, even the code of a channel, locale or customer group the store no longer has. Only a condition, a block's visibility condition or a placement's page scope, keeps one of those, and the admin flags it ([Targeting](targeting.md#deleted-records-in-conditions)). The shipped providers' class names are promised, so a project's field can name one, all in `Setono\SyliusCMSPlugin`: `Targeting\ChannelChoicesProvider`, `Targeting\LocaleChoicesProvider` and `Targeting\CustomerGroupChoicesProvider` (the store's channels, locales and customer groups, the ones a condition keeps once deleted), `Source\Product\ProductAssociationTypeChoicesProvider` (association types), `Binding\Product\ProductAttributeChoicesProvider` (product attributes), `Source\Entry\CollectionChoicesProvider` (the collections, by their entries' content type code) and `Collection\CardDisplayChoicesProvider` (the card displays). Their constructors are internal.
- **`ItemList`** (`Setono\SyliusCMSPlugin\Value\ItemList`) is iterable and countable over the items that show, resolved lazily on first read. `isEmpty()` tells whether none show, and `toArray()` returns them as a list. `adapter()` returns the Pagerfanta adapter, and `pager(int $page)` returns a `Pagerfanta` for the paginated Entries block. `ItemList::of(array $items)` builds a list that shows the items given, in their order, and `ItemList::empty()` one that shows none, such as for a project's own field type.
- **A `Link` field's value** (`Setono\SyliusCMSPlugin\Value\Link`) is the link in the current locale, with its ref and label picked through the fallback chain: `target` (the link target's code), `ref` (what it refers to: a code, a UUID or a URL, or the bound value when the ref is a binding), `anchor` (a fragment without the `#`, or `null`), `label` (the editor's label, or `null` to show the target's name) and `resolved`, the `ResolvedLink` it leads to, with the anchor, or `null` when it doesn't resolve for the shopper. `cms_link()` returns `resolved` ([Link targets](#link-targets), [Content model](content-model.md#links)).
- **A `RichText` field's value** (`Setono\SyliusCMSPlugin\Value\RichText`) has `document` (the ProseMirror document, sanitised against the [rich text schema](content-model.md#rich-text)), `html` (the HTML `cms_field()` prints, in which a link that doesn't resolve is plain text and a binding token shows its bound value, or its fallback) and `unresolvedLinks` (how many of its links don't resolve for the shopper, each counted once, `0` by default).
- **`contentType`** on `Entry` and `Entries` names a content type by its model, or by a class or interface its model extends, so it still names a shipped content type whose model a project overrides, such as `BlogCategory::class`. The builder's picker searches only that content type's entries, and a picked entry of another content type isn't shown.
- **`Entries(indexed: true)`** writes the field's UUIDs to the (entry, field, UUID) reference table on publish ([Collections](collections.md#categories)). Only a content type's own shared field is indexed: `indexed: true` on a block type's, a layout's or a translatable field, or among a source's parameters, fails the container build, since the table holds a UUID by its entry and field.
- **No colour, spacing or icon fields** ([ADR 0017](../adr/0017-shipped-blocks-are-theme-agnostic.md)), and no repeater ([ADR 0020](../adr/0020-extension-points-are-classes-whose-typed-properties-are-their-fields.md)).

The stored value of each type is in [Content model](content-model.md#values-per-field-type).

### Adding a field type

A field attribute class extends `Field` and carries `#[FieldType]`, which declares what the plugin needs before it stores or shows a value:

```php
use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Field\Field;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
#[FieldType(code: 'app_opening_hours', translatable: false, bindable: [], control: 'app-opening-hours')]
final class OpeningHours extends Field
{
}
```

| Option | Type | Default | Meaning |
| --- | --- | --- | --- |
| `code` | `string` | required | The field type's code. Unique, and never changes once content uses it. |
| `translatable` | `bool` | `false` | Its default translatability, used when a field leaves `translatable:` at `null`. It decides whether the plugin stores one value or a locale map of values. A field type can still keep locale maps inside its one value: Link declares `false` and keeps its label per locale, and its handler reads the field's own `translatable` to pick the [link's shape](content-model.md#links). |
| `bindable` | `list<BindingType>` | `[]` | The binding types a field of this type accepts. Empty means it can't be bound. |
| `control` | `string\|null` | `null` | The custom element's tag name ([Field controls](#field-controls)), such as `app-opening-hours`: lowercase, starting with a letter, with a hyphen in it. Required for a project's own field type. The shipped field types have none. |

The shipped field types carry it too, with the codes, defaults and binding types in the table above. A field attribute class that extends another inherits its field type, as the list fields share theirs. The container build fails on two field types with one code, a code that doesn't match `^[a-z][a-z0-9_]*$`, a project's own field type without a valid `control`, and a field attribute without `#[FieldType]`. It checks the shipped field types and those the fields of block types, layouts, content types, and the parameters of condition kinds and sources use.

```php
namespace Setono\SyliusCMSPlugin\Field;

abstract class Field
{
    /** The handler's service id. Defaults to the attribute's class name plus "Handler". */
    public function handledBy(): string;

    /** Its field type: the #[FieldType] of its class, or of the nearest parent class that carries one. */
    public function fieldType(): FieldType;
}

interface FieldHandlerInterface
{
    /** JSON Schema 2020-12 for one value (one locale's value, for a translatable field), plus x-cms-* keywords. */
    public function schema(Field $field): array;

    /** Turns a stored value into what templates get. Called lazily. */
    public function hydrate(Field $field, mixed $value, HydrationContext $context): mixed;

    /** @return iterable<Reference> */
    public function references(Field $field, mixed $value): iterable;

    public function validate(Field $field, mixed $value, ExecutionContextInterface $context): void;
}
```

`Reference` (`Setono\SyliusCMSPlugin\Field\Reference`) has `type` (`product`, `taxon`, `channel`, `customer_group`, `locale`, `product_attribute`, `entry`, `media_item`, or a project's own [reference type](#reference-types)), `id` (a code or a UUID) and `dependency` (`true` when an export must bring the record along). Snippets and media items in a block tree are dependencies, and entries, products and taxons are links.

`HydrationContext` (`Setono\SyliusCMSPlugin\Field\HydrationContext`) has `renderContext`, the `RenderContext` of what's being rendered, and `references`, the `ReferenceMap` of the records that the references of the tree being rendered resolve to, loaded in one pass before it renders, and empty by default ([Rendering services](#rendering-services)). A handler hydrates a reference the map doesn't hold as missing: it's broken, or the shopper may not see what it refers to.

The schema's `x-cms-*` keywords. The plugin adds most of them around what the handler's `schema()` returns:

| Keyword | Value | Filled by |
| --- | --- | --- |
| `x-cms-type` | The field type's code. | the plugin, from `#[FieldType(code:)]` |
| `x-cms-control` | The custom element's tag name, for a project's own field type. | the plugin, from `#[FieldType(control:)]` |
| `x-cms-label`, `x-cms-help` | Translated strings. | the plugin, from the field's `label` and `help` |
| `x-cms-required` | `true` or `false`. | the plugin, from the field's `required` |
| `x-cms-translatable` | `true` or `false`. | the plugin, from the field's `translatable`, or the field type's default |
| `x-cms-bindable` | The binding types the field accepts (`text`, `number`, `url`), or absent. | the plugin, from `#[FieldType(bindable:)]` |
| `x-cms-binds-inside` | `true` when the field holds its bindings inside its values, as a Link's `ref` and rich text's tokens do, rather than as its whole value; absent otherwise. | the plugin, when the field type is bindable and the handler implements `InnerBindingFieldHandlerInterface` ([Bindings inside values](#bindings-inside-values)) |
| `x-cms-options` | The field type's own options, as JSON. | the handler |

Everything else in the schema, the JSON Schema for one value, is the handler's.

**Optional interfaces.** A handler can implement more interfaces, each extending `FieldHandlerInterface`, so its field type takes part in more of the plugin's checks. Each gets one value: a translatable field's value in one locale.

```php
namespace Setono\SyliusCMSPlugin\Field;

interface EmptinessCheckingFieldHandlerInterface extends FieldHandlerInterface
{
    /** Whether a value that's there holds nothing, such as an empty rich text document. It's never given null, '' or []. */
    public function isEmpty(Field $field, mixed $value): bool;
}

interface FitCheckingFieldHandlerInterface extends FieldHandlerInterface
{
    /** Whether a stored value that isn't missing fits the field type. */
    public function fits(Field $field, mixed $value): bool;
}

interface SanitizingFieldHandlerInterface extends FieldHandlerInterface
{
    /** What's saved in the value's place. */
    public function sanitize(Field $field, mixed $value): mixed;
}
```

| Interface | The plugin calls it | Without it |
| --- | --- | --- |
| `EmptinessCheckingFieldHandlerInterface` | to tell whether a value is missing, without hydrating it. A value it calls empty counts as missing, as `null`, `''` and `[]` do: it isn't hydrated, a translatable field falls back past it, a required field refuses it on publish, and its locale counts as untranslated. Rich text calls a document of empty paragraphs empty, and a Link a link without a ref. | only `null`, `''` and `[]` are missing |
| `FitCheckingFieldHandlerInterface` | to tell whether a stored value fits its field type. One that doesn't counts as missing ([Content model](content-model.md#fields)): a translatable field falls back past it, its locale counts as untranslated, and the admin flags it as an error, which `setono:cms:lint` reports. A value that renders but that publish refuses, such as a number outside its field's range, fits. The handler's own `validate()` still refuses one that doesn't fit, with its message, and `hydrate()` makes `null` of it. | a value fits when its JSON type is the one the schema's `type` names |
| `SanitizingFieldHandlerInterface` | before the builder's autosave saves a value: one a change sets, those of an added block and the blocks inside it, the layout's, the entry's own fields', a condition's parameters' and a bound field's fallback. Rich text drops what its schema doesn't have. A draft saves even when it's invalid, so it gives back a value it can't clean up as it is, for publish to refuse. An import saves values as the export has them. | values are saved as the builder sends them |

A handler whose values hold bindings inside them implements one more, `InnerBindingFieldHandlerInterface` ([Bindings inside values](#bindings-inside-values)). A field type's links go through their [link targets](#link-targets), which have optional interfaces of their own.

### A list field of a project's records

A list of a project's own records, such as its brands, is a field attribute that extends `ListField`, as `Products`, `Taxons` and `Entries` do. It takes their options, `max`, `sources` and `limit` ([Shipped field types](#shipped-field-types)), and the plugin's list field handler, which `handledBy()` names, handles it as theirs: its value is a list of the codes an editor picked, or a source with its parameters and limit ([Content model](content-model.md#values-per-field-type)); it's hydrated as an `ItemList` of the items that show; and publish refuses what it refuses in theirs, such as more codes than `max`, and a source that `sources` doesn't allow or that lists something else.

```php
namespace Setono\SyliusCMSPlugin\Field;

abstract class ListField extends Field
{
    /** @param bool|list<string> $sources */
    public function __construct(string $label, ?int $max = null, bool|array $sources = true, int $limit = 8, ?string $help = null, bool $required = false, ?bool $translatable = null);

    /** The reference type of its codes, such as "app_brand": an item is the record the reference map holds under this type and the code. */
    abstract public function itemType(): string;

    /** @return class-string What it lists: a hand-picked item shows when it's one, and a source fills it when what the source lists is one. */
    abstract public function itemClass(): string;
}
```

```php
use App\Entity\Brand;
use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Field\ListField;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
#[FieldType(code: 'app_brands', control: 'app-brands')]
final class Brands extends ListField
{
    public function itemType(): string
    {
        return 'app_brand';
    }

    public function itemClass(): string
    {
        return Brand::class;
    }
}
```

- **Its field type** is its own, with a [field control](#field-controls), as a project's field type has. The handler's schema gives the control `x-cms-options`: `max`, `sources` (the codes of the sources the field offers, in the registry's order) and `limit`. The control stores a list of codes, or `{"$source": code, "$params": {…}, "$limit": n}`.
- **Hand-picked items** are the records the [reference type loader](#reference-types) of its item type loads, which the plugin loads with every other reference of the page. A code that loads no record is left out.
- **A source** fills it when what the source lists, its `#[AsSource(of:)]`, is the field's item class or a class that extends or implements it ([Sources](#sources)).
- **A record that's deleted**, or given another code, leaves a broken reference, which the admin flags as it flags a deleted product ([Reference types](#reference-types)). An export leaves the codes as they are.
- `ListField`'s other public methods are internal.

### Field controls

A project's own field type comes with a [field control](../../GLOSSARY.md#content-structure): a custom element, loaded from a script listed under `setono_sylius_cms.builder.scripts`. Each script is resolved through Symfony's `asset()`, so a project whose build versions its files, with a JSON manifest, lists the asset path, such as `build/app/cms/controls.js`, and the builder loads the built file. A block type built only from shipped field types needs no JS.

- The builder sets four properties on the element: `.value` (the stored value, for the current locale when the field is translatable, or `null` when it has none), `.field` (its schema), `.locale` (the locale being edited) and `.builder`. It sets `.field`, `.locale` and `.builder` before `.value`, and each again only when it changes.
- `.builder` has `search(kind, query)`, which resolves to `[{ref, name, thumbnail}]` for `product`, `taxon`, `entry`, `media` or a link target's code, `pickMedia({kinds, multiple})`, which resolves to UUIDs or `null`, `trans(key, params)` and `bindableProperties(types)`.
  - `pickMedia()` opens the media library as a picker, as a Media field does. `kinds` defaults to `['image']` and `multiple` to `false`, and it resolves to `null` when the editor cancels.
  - `trans()` translates the builder's own UI strings, the `setono_sylius_cms.builder.*` keys, filling in placeholders such as `{'%count%': 3}`, and gives back the key it doesn't know. A field type's own strings reach its field control translated, in `x-cms-options`, from its handler's `schema()`, which can inject the translator.
  - `bindableProperties(types)` returns `[{binding, label, type}]`, the bindable properties a binding inside the field's value can show here, for a field type whose values hold their bindings ([Bindings inside values](#bindings-inside-values)). They're those the ⚡ picker would list, in the same order: of the binding types `types` names that the field accepts, or all it accepts when `types` is left out, whose context key the entry provides or the snippet declares, which the channel's and the customer's always fit. Properties with parameters, such as `product.attribute`, aren't listed, since a field control has no way to fill them in. The field control stores the one picked as `{"$bind": binding, "$params": {}, "$fallback": …}`. The builder sets `.builder` again when the list changes, such as when a snippet's context changes.
- The field control dispatches a bubbling `cms-change` `CustomEvent` with `detail.value` whenever its value changes. `null`, `''`, `[]` or no `value` removes it. The builder doesn't set a value back on the element that just gave it, so the element keeps its own state, such as the focus.
- The builder renders the element as a group its field's label names, and creates it once its custom element is defined. Scripts load as ES modules before the builder app, in the order they're listed.
- The builder's store freezes the values it keeps, so the element gets a copy in `.value` and the builder keeps a copy of `detail.value`.

### Bindings inside values

A field type whose values hold [bindings](slots.md#bindings) inside them, as a Link's `ref` and rich text's tokens do, rather than as the whole value, declares the binding types it accepts in `#[FieldType(bindable:)]`, and its handler implements `InnerBindingFieldHandlerInterface`. The plugin then leaves its values to the handler and never reads one as a binding. The field's schema has `x-cms-binds-inside`, so the builder shows no ⚡ beside the field, and its [field control](#field-controls) binds the parts of the value that can show a property, with `.builder.bindableProperties()`.

```php
namespace Setono\SyliusCMSPlugin\Field;

use Setono\SyliusCMSPlugin\Binding\StoredBinding;

interface InnerBindingFieldHandlerInterface extends FieldHandlerInterface
{
    /**
     * The bindings the value holds, or none for a value that doesn't fit. $value is one value: a translatable field's
     * value in one locale.
     *
     * @return iterable<StoredBinding>
     */
    public function bindings(Field $field, mixed $value): iterable;
}
```

```php
namespace Setono\SyliusCMSPlugin\Binding;

use Setono\SyliusCMSPlugin\Field\HydrationContext;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

interface BindingResolverInterface
{
    /** @param list<BindingType> $accepts */
    public function resolve(StoredBinding $binding, array $accepts, HydrationContext $context): string|int|float|null;
}

interface BindingValidatorInterface
{
    /** @param list<BindingType> $accepts */
    public function validate(StoredBinding $binding, array $accepts, ExecutionContextInterface $context): void;
}
```

- **`bindings()`** gives the plugin the bindings a value holds, which it checks as it checks a bound field: publish refuses one whose context key the entry doesn't provide or the snippet doesn't declare ([Snippets and their context](slots.md#snippets-and-their-context)), and the admin flags one of a property the code no longer has with `unknown_bindable_property` ([Admin](admin.md#problems)).
- **The handler resolves and checks them itself**, with the two services above, which it injects by their interfaces. Their implementations are internal.
  - In the handler's `hydrate()`, `BindingResolverInterface::resolve()` gives the bound property's value as a field accepting the binding types `$accepts` takes it, a number as its string where `text` is accepted. It's `null` when the value is empty: the code no longer has the property, `$accepts` doesn't hold its type, the page doesn't have its context key's object (a guest has no customer), or the property gives `null` or `''`. The handler shows the binding's fallback then.
  - In the handler's `validate()`, `BindingValidatorInterface::validate()` adds a violation for a property the code doesn't have, of a type `$accepts` doesn't hold, without a required parameter, or with a parameter its field type refuses. It doesn't check the fallback, which the handler checks as it checks the part of the value it stands in for.
  - `$accepts` is the binding types that part of the value accepts, among those the field type declares: `url` for a Link's `ref`, and `text` and `number` for rich text's tokens. A handler reads those its field type declares from the field it's given, `$field->fieldType()->bindable`, and passes them on where any part of its value accepts all of them. Both services take the binding and those binding types as their first two arguments.

`StoredBinding` (`Setono\SyliusCMSPlugin\Binding\StoredBinding`) is a binding as it's [stored](content-model.md#field-values), `{"$bind": …, "$params": {…}, "$fallback": …}`, as a `final readonly` value object:

| Member | |
| --- | --- |
| `property` | `string`: `<context key>.<property code>`, such as `product.name`. |
| `params` | `array<string, mixed>`: the bindable property's stored parameter values, by field name. |
| `fallback` | `mixed`: what the field, or the part of a value that holds the binding, would otherwise store, or `null`. |
| `__construct(string $property, array $params = [], mixed $fallback = null)` | |
| `fromValue(mixed $value): ?self` | Static. The binding a stored value holds, or `null` when it isn't one, or doesn't fit the shape: the three keys and no more, a property `isProperty()` takes, parameters as a map, and a fallback that isn't a binding. Parameters or a fallback stored as an empty map, which canonical JSON decodes as an object, are read as arrays. |
| `isBinding(mixed $value): bool` | Static. Whether a stored value is meant as a binding, a map with a `$bind` key, whether or not it fits the shape. |
| `isProperty(string $property): bool` | Static. Whether the string names a property as `$bind` does: two codes joined by a dot. |
| `contextKey(): string`, `code(): string` | The two parts of `property`. |
| `toArray(): array` | The binding as it's stored, with no parameters as an empty map, an object in JSON. |
| `BIND`, `PARAMS`, `FALLBACK` | Constants: the keys `$bind`, `$params` and `$fallback`. |

The [field types guide](../guides/field-types.md#bindings-inside-a-value) adds a field type with a binding inside its values.

## Sources

```php
namespace Setono\SyliusCMSPlugin\Source;

use Pagerfanta\Adapter\AdapterInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

interface SourceInterface
{
    public function resolve(object $params, RenderContext $context): AdapterInterface;
}
```

`#[AsSource(code, label, of, needs = [], params = null)]`:

| Option | Meaning |
| --- | --- |
| `code`, `label` | |
| `of` | What it lists: `ProductInterface::class`, `TaxonInterface::class`, `EntryInterface::class` for entries of any content type, one content type's class, or a project's own records, which a [list field of them](#a-list-field-of-a-projects-records) lists. |
| `needs` | The context keys it needs. It's offered only where they're available. |
| `params` | Its parameters class. |

A source that needs `entry` and fits only some content types also implements `EntryContextAwareInterface::supportsEntryContentType(string $code): bool`. The builder offers it only for those types, publish refuses it in an entry of another, and a preset holding it is offered only in entries of them. A snippet's entry can be of any content type, so a snippet may hold it. "In this category" and "Related" do this.

An entry source whose `of` is `EntryInterface::class` can say which content type it lists, so the Entries block can offer that type's [card displays](collections.md#the-entries-block):

```php
namespace Setono\SyliusCMSPlugin\Source;

interface ListedContentTypeAwareInterface
{
    /** The code of the content type it lists with these parameters, in an entry of $hostContentType (null outside an entry). Null when it can't tell. */
    public function getListedContentType(object $params, ?string $hostContentType): ?string;
}
```

Without it, or when it returns `null`, the listed type is the one `of` names. When that's `EntryInterface::class` too, the block can't tell, and offers every display any content type has cards for. All three shipped entry sources implement it.

**A field that depends on another.** Field options are fixed in code, with one exception: `Entries(categoriesOf: 'contentType')` lists the categories of the content type that the named property of the same object holds. From a collection's `categories` parameter uses it. The builder clears the field when that property changes.

The rules every source follows are in [Sources](sources.md): a stable order ending in a unique tie-breaker, no limit of its own, and building on the visible queries:

```php
namespace Setono\SyliusCMSPlugin\Query;

interface VisibleEntriesQueryInterface
{
    public const ROOT_ALIAS = 'entry';

    /** Root alias ROOT_ALIAS, "entry". No ORDER BY. */
    public function createQueryBuilder(string $contentType, RenderContext $context): QueryBuilder;
}

interface VisibleProductsQueryInterface
{
    public const ROOT_ALIAS = 'product';

    /** Root alias ROOT_ALIAS, "product". No ORDER BY. */
    public function createQueryBuilder(RenderContext $context): QueryBuilder;
}

interface VisibleTaxonsQueryInterface
{
    public const ROOT_ALIAS = 'taxon';

    /** Root alias ROOT_ALIAS, "taxon". No ORDER BY. */
    public function createQueryBuilder(RenderContext $context): QueryBuilder;
}
```

A source names the root alias by its `ROOT_ALIAS` constant, such as `VisibleProductsQueryInterface::ROOT_ALIAS . '.id'`. Each is aliased by its interface, and `createQueryBuilder()` is all a project implements to decorate or replace one, such as to leave out entries of its own choosing. The shop then reads visibility through the project's query: entries at their URLs and as homepages, snippets in slots, links and the shipped sources. The profiler panel's reasons why a snippet isn't visible come from the plugin's own rules ([Rendering](rendering.md#profiler-panel)).

An entry source lists its entries in the order their content type declares (`#[ContentType(order:)]`, [Content types](#content-types)), as the shipped entry sources do. It applies that order to the visible entries query through this service, rather than reading the content type itself:

```php
namespace Setono\SyliusCMSPlugin\Query;

interface EntryOrderInterface
{
    /**
     * Orders the query's "entry" alias, the visible entries query's root (VisibleEntriesQueryInterface::ROOT_ALIAS), by
     * the content type's order, and then by the entry's ID, so entries that tie keep one order and pages never overlap
     * or skip any.
     *
     * @throws \InvalidArgumentException when the code has no such content type
     */
    public function applyTo(QueryBuilder $queryBuilder, string $contentType): void;
}
```

```php
$queryBuilder = $this->visibleEntries->createQueryBuilder('store_location', $context);
$this->entryOrder->applyTo($queryBuilder, 'store_location');

return new QueryAdapter($queryBuilder, false);
```

## Condition kinds

```php
namespace Setono\SyliusCMSPlugin\Condition;

interface ConditionKindInterface
{
    public function matches(object $params, RenderContext $context): bool;
}

interface TimeDependentConditionKindInterface extends ConditionKindInterface
{
    /** The next time the result can change after $now, or null. */
    public function nextChange(object $params, \DateTimeImmutable $now): ?\DateTimeImmutable;
}
```

`#[AsConditionKind(code, label, needs = [], reads = null, params = null, matches = 'setono_sylius_cms.builder.is_one_of', matchesNot = 'setono_sylius_cms.builder.is_not_one_of')]`. `reads` is a list of `Setono\SyliusCMSPlugin\Condition\Reads` cases: `HostPage`, `Channel`, `Locale`, `Customer` and `Time`. `null`, the default, means unknown, and a later cache treats a kind that hasn't declared what it reads as uncacheable ([ADR 0021](../adr/0021-storefront-output-renders-on-every-request-in-v2-0.md)). `[]` claims it reads nothing. A kind that reads `Time` implements `TimeDependentConditionKindInterface`.

`matches` and `matchesNot` are optional translation keys for how the builder words a condition and its negation: "is one of" and "is not one of". A kind that matches otherwise words them its own way, as the shipped date window does with "is inside" and "is outside".

Publish checks a condition's parameter values by their fields, and then together against the Symfony Validator constraints on the parameters class, such as `Setono\SyliusCMSPlugin\Validation\Constraint\EndsAfterStart`, which the shipped date window's parameters carry: `#[EndsAfterStart(start: 'from', end: 'until')]` refuses an end that doesn't come after its start, at the end field ([Publishing](publishing.md#validation)). A parameter that picks from the store's channels, locales or customer groups, as the channel, locale and customer group kinds' do, keeps one the store no longer has, in a block's visibility condition and in a page scope alike, where the admin flags it ([Targeting](targeting.md#deleted-records-in-conditions)).

`matches()` answers the condition. A kind's unit test hands it a `RenderContext` built with its constructor ([Rendering services](#rendering-services)). The plugin provides the negation by negating it, so kinds never implement it. It's asked only when the render context holds every context key the kind `needs`: without one, the condition never matches, negated or not ([Targeting](targeting.md#condition-kinds)). Kinds work in visibility conditions on blocks and in page scopes, never on entries ([ADR 0010](../adr/0010-entries-have-an-audience-not-visibility-conditions.md)). The shipped kinds are in [Targeting](targeting.md#condition-kinds).

## Bindable properties

```php
namespace Setono\SyliusCMSPlugin\Binding;

interface BindablePropertyInterface
{
    public function resolve(object $subject, object $params, RenderContext $context): string|int|float|null;
}
```

It reads the channel, locale, currency and customer from `$context`, like every other extension point ([Rendering](rendering.md)). `#[AsBindableProperty(contextKey, code, label, type, params = null)]`. `contextKey` is a context key, `channel` or `customer`. `type` is a `Setono\SyliusCMSPlugin\Binding\BindingType` case: `Text`, `Number` or `Url`. A binding is stored as `<contextKey>.<code>`, in a [`StoredBinding`](#bindings-inside-values)'s shape. A field of a bindable type shows it as its whole value, and a field type whose values hold bindings inside them resolves it with `BindingResolverInterface` ([Bindings inside values](#bindings-inside-values)).

A property that's a plain property path can be declared in config instead:

```yaml
setono_sylius_cms:
    bindable_properties:
        product:
            brand: { label: 'app.cms.binding.brand', type: text, path: 'brand.name' }
```

The shipped properties are in [Slots](slots.md#bindings).

## Link targets

```php
namespace Setono\SyliusCMSPlugin\Link;

interface LinkTargetInterface
{
    /** null when the reference doesn't resolve, or its record isn't visible: the link isn't rendered and is flagged. */
    public function resolve(string $ref, RenderContext $context): ?ResolvedLink;

    /** @return iterable<array{ref: string, name: string, thumbnail: ?string}> */
    public function search(string $query, string $localeCode): iterable;
}
```

`#[AsLinkTarget(code, label, translatableRef = false)]`. A target with `translatableRef: true`, such as `url`, stores its `ref` per locale ([Content model](content-model.md#links)). Either way, the plugin picks the current locale's ref, with the fallback chain, so `resolve()` always gets one string. `ResolvedLink` has `target` and `ref` (the reference it resolved, so a later API can give a headless frontend both), `url` and `name`. An empty label shows `name`, the target's current name in the shopper's locale. Any target can add an anchor.

A target can implement two more interfaces, so its links take part in more of the plugin's checks:

```php
namespace Setono\SyliusCMSPlugin\Link;

interface RefCheckingLinkTargetInterface extends LinkTargetInterface
{
    /** Why publish refuses the ref, as a translation key in the validators domain, or null when it takes it. */
    public function refError(string $ref): ?string;
}

interface ReferencingLinkTargetInterface extends LinkTargetInterface
{
    /** What the ref refers to, or null when it can't refer to anything, such as a UUID that isn't one. */
    public function reference(string $ref): ?Reference;

    /** Where a link to the entry or record leads, or null when it leads nowhere for the shopper, such as an entry without a URL. */
    public function link(object $record, string $ref, RenderContext $context): ?ResolvedLink;
}
```

- **`refError()`** is called on publish for each ref of a link to the target, in a Link field and in rich text, one locale's at a time for a target with `translatableRef: true`. A ref it gives a key for is refused with that message, as `url` refuses a `javascript:` URL. Without it, any ref is taken. A ref whose record is gone isn't refused: it's a broken reference, which the admin flags ([Content model](content-model.md#references)).
- **`reference()`** says what a ref refers to, an entry, or the record of a product, a taxon or a media item: a `Reference` of the type `entry`, `product`, `taxon` or `media_item`, whose `dependency` is `false`, as a link isn't an export's dependency. The Link and rich text handlers' `references()` list it, so it loads with the tree's other references before rendering, with one query per type ([Rendering](rendering.md#rendering-a-block-tree)), and the admin flags a link to an entry or a record that was deleted as a broken reference. `link()` then builds the link from the entry or record loaded for the shopper, its `$record`. It isn't called when none loaded, because it was deleted or the shopper may not see it, and the link doesn't render. The plugin doesn't call `resolve()` for these links: it serves a caller that has only the ref.

The `entry`, `product`, `taxon` and `media` targets implement `ReferencingLinkTargetInterface`, and `url` implements `RefCheckingLinkTargetInterface`.

Shipped targets:

The `entry`, `product` and `taxon` targets lead to relative paths, such as `/en_US/products/red-t-shirt`, as Sylius's templates link with `path()`. Only an entry's canonical and hreflang links are absolute URLs ([URLs and SEO](urls-and-seo.md#head-tags)).

| Code | Refers to | Resolves to |
| --- | --- | --- |
| `entry` | an entry with its own URL, by UUID | its path in the current channel and locale, `/{locale}/` for the channel's homepage, or `null` when it isn't visible |
| `product` | a product, by code | its page's path in the shop, or `null` when it isn't visible ([Sources](sources.md#visible-queries)) |
| `taxon` | a taxon, by code | its product listing's path in the shop, or `null` when it isn't enabled |
| `media` | a document or video media item, by UUID | its permanent URL ([Media](media.md#permanent-urls)) |
| `url` | a URL, per locale (`translatableRef: true`): `http://` or `https://`, `mailto:`, `tel:`, a path (`/…`), a query (`?…`) or an anchor (`#…`) | the URL as typed, when it's one of those. Any other scheme, such as `javascript:`, resolves to `null`, so the link doesn't render, and publish refuses it, in a Link field and in rich text |

## Reference types

A reference names a record by its type and its code or UUID ([Adding a field type](#adding-a-field-type)). The plugin loads the records of the types it ships, `entry`, `media_item`, `product` and `taxon`, through a loader per type, and a project adds a type of its own records the same way, such as the brands a [list field of them](#a-list-field-of-a-projects-records) holds:

```php
namespace Setono\SyliusCMSPlugin\Rendering;

interface ReferenceTypeLoaderInterface
{
    /**
     * The records the ids refer to that the shopper may see, by id. One query.
     *
     * @param non-empty-list<string> $ids each once
     *
     * @return array<string, object>
     */
    public function load(array $ids, RenderContext $context): array;

    /**
     * The ids that refer to a record at all, whether the shopper may see it or not. One query.
     *
     * @param non-empty-list<string> $ids each once
     *
     * @return list<string>
     */
    public function existing(array $ids): array;
}
```

`#[AsReferenceTypeLoader(type, of, by)]` (`Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader`):

| Option | Meaning |
| --- | --- |
| `type` | The type of the references it loads, such as `app_brand`, which a field type's handler gives the `Reference`s it lists. Unique, and never changes once content uses it. |
| `of` | The class or interface of its records, such as a Doctrine entity. |
| `by` | The field references name a record by, such as `code`, which a getter or a public property reads. |

```php
use App\Entity\Brand;
use Setono\SyliusCMSPlugin\Attribute\AsReferenceTypeLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

#[AsReferenceTypeLoader(type: 'app_brand', of: Brand::class, by: 'code')]
final class BrandReferenceTypeLoader implements ReferenceTypeLoaderInterface
{
    public function load(array $ids, RenderContext $context): array
    {
        // The enabled brands with these codes, by code
    }

    public function existing(array $ids): array
    {
        // The codes of any brands with these codes
    }
}
```

- **Rendering.** The references of the tree being rendered, and of the trees of the snippets that Snippet blocks in it show, load together before it renders, with one `load()` per type, and field type handlers read the records from the reference map ([Rendering services](#rendering-services)). An id that `load()` leaves out renders as a broken reference does: the field is empty, and a list leaves it out.
- **Broken references.** A reference whose id `existing()` leaves out is a broken reference, an error the admin flags and `setono:cms:lint` reports ([Admin](admin.md#problems)). Its message names the type by the translation of `setono_sylius_cms.reference_type.<type>`, such as "a brand". A flush that deletes a record of `of`, or changes its `by` field, has the entries that may refer to it, by its id now or before, counted again, as a deleted product has ([Content model](content-model.md#references)), and a deploy that adds or removes a loader, or changes its `of` or `by`, has every entry counted again ([Problem kinds](#problem-kinds)).
- **Import** reports a reference whose id `existing()` leaves out as one that doesn't resolve, and imports it unchanged ([Transfer](transfer.md#references-that-dont-resolve)). An export leaves a project's references as they are: they're links.
- The container build fails on two loaders of one type, a type that doesn't match `^[a-z][a-z0-9_]*$`, a class with the attribute that doesn't implement `ReferenceTypeLoaderInterface`, and an `of` that's no class or interface.

## Context keys and resolvers

Context keys and slots are data, so they're declared in bundle config ([Configuration](#configuration)). The plugin declares `product`, `taxon` and `entry` ([Slots](slots.md#context-keys)).

```php
namespace Setono\SyliusCMSPlugin\Context;

interface ContextResolverInterface
{
    /** The object for this key on the page being shown, or null on pages that don't have one. */
    public function resolve(Request $request): ?object;
}
```

`#[AsContextResolver(key)]` registers a resolver for one context key. A slot runs it when its template event doesn't pass that key. `$request` is always the main request (`RequestStack::getMainRequest()`), also when the slot renders inside a sub-request, such as Sylius's taxon header ([Rendering](rendering.md#preview-mode-and-share-links)).

## Upgraders

```php
namespace Setono\SyliusCMSPlugin\Upgrade;

interface UpgraderInterface
{
    public function upgrade(array $data): array;
}
```

`#[AsUpgrader(of, from)]`: `of` is a block type, layout or content type class, and `from` the version it upgrades from, to `from + 1`. Each upgrader is one step.

- For a block type, `$data` is the block's array in the [stored format](content-model.md#a-block), without `children`.
- For a layout, it's the tree's `layout` array.
- For a content type, it's the [entry format](content-model.md#entry-format) without `tree`.

The plugin sets the new version after the upgrader returns. Upgraders run whenever stored data is read: rows, drafts, revisions, presets and export files.

## Problem kinds

A problem kind is one kind of the errors and warnings the admin flags ([Admin](admin.md#problems)), such as a block of a type the code no longer has. A project adds its own, such as a Products block that hand-picks a disabled product, as a service implementing `ProblemKindInterface`. Autoconfiguration registers it, and its problems show and count as the shipped kinds' do: on the entry's overview page, by the lists' problem marker and their Needs attention filter, in the Overview's Needs attention and in the Content badge.

```php
namespace Setono\SyliusCMSPlugin\Problem;

interface ProblemKindInterface
{
    /** @return iterable<Problem> The problems of this kind in the entry. */
    public function findIn(EntryInterface $entry): iterable;
}
```

`findIn()` gets the entry as it's checked, with its block tree upgraded: in the admin, its working copy, and in `setono:cms:lint` its published content and its draft, one at a time. It reads the blocks through `EntryInterface::getBlockTree()` ([Entries](#entries)), a `Setono\SyliusCMSPlugin\Tree\StoredTree` as it's [stored](content-model.md#stored-block-tree-format): its `layout` is a `StoredLayout` (`code`, `version`, `fields`, `translated`) or `null`, its `blocks` a list of `StoredBlock`s (`key`, `type`, `version`, `style`, `fields`, `translated`, `conditions`, `children`), and `allBlocks()` lists every block at any depth. Values aren't hydrated: a hand-picked Products field holds product codes, and a translatable field a map from locale code to value. A kind's unit test builds a tree with the three classes' constructors, which take those properties as named arguments, all but `StoredTree`'s, `StoredBlock`'s `key`, `type` and `version` and `StoredLayout`'s `code` and `version` optional: `new StoredTree(layout: null, blocks: [new StoredBlock(key: '…', type: 'products', version: 1, fields: ['products' => ['RED_SHIRT']])])`. `findIn()` runs whenever the entry is counted, so it reads only what it needs, and writes nothing. A kind that throws while an entry is counted is logged at `error`, and the entry keeps the counts it had, so a save never fails on it.

`Problem` is a value object, whose constructor takes its properties in this order:

| Property | Type | |
| --- | --- | --- |
| `kind` | `string` | The kind's code, which marks the problem on the overview page and groups it in Needs attention. A project prefixes its own, such as `app_disabled_product`. |
| `severity` | `Severity` | `Severity::Error`, something broken, or `Severity::Warning`, something to look at. The admin lists errors first. |
| `entry` | `EntryInterface` | The entry it's on, the one `findIn()` got. |
| `message` | `TranslatableInterface` | What's wrong, such as a `TranslatableMessage`, translated where it's shown. |
| `fix` | `?Fix` | Where it's fixed, or `null` when there's no one place. Optional. |
| `block`, `field`, `locale` | `?string` | The key of the block it's in, the field, and the locale of the value, or `null`. Optional. |

`Fix` is a link to an admin page: a `label` (a translation key), a `route` and its `parameters`, which may hold `_fragment`, so a kind needs no router. `Fix::inBuilder(EntryInterface $entry, ?string $block = null, ?string $locale = null)` opens the builder at the block, in the locale, and `Fix::inPublishing($entry)` and `Fix::inPlacements($entry)` the Publishing and Placements sections of the entry's overview page. Needs attention names a kind's group by the translation of `setono_sylius_cms.problem_kind.<code>`, or else by its code.

**Counts.** The overview page finds an entry's problems as they are now. The lists and the Content badge read counts of errors and warnings stored with each entry, so no admin page goes through every entry. A write of the entry counts its problems again: of its rows, translations, channels, audience, draft or scheduled publish, or of a snippet's placements. A deploy that adds or removes a kind or a [reference type loader](#reference-types), or changes a kind's class or what a loader loads (its `of` or `by`), has every entry counted again on the next admin page. A kind that reads more than the entry, such as products, declares what it reads, so a write of it counts again the entries that may refer to it:

```php
interface ReferenceProblemKindInterface extends ProblemKindInterface
{
    /** @return list<class-string> The Doctrine entities it reads, such as ProductInterface::class. */
    public static function getReferencedClasses(): array;

    /** @return array<class-string, string|non-empty-list<string>> By referenced class: the fields entries refer to its records by, and the other fields its problems depend on. */
    public static function getReferenceFields(): array;

    /**
     * @param non-empty-list<object> $referenced What a flush inserted, updated or deleted of the referenced classes.
     * @param list<string> $formerValues What the fields getReferenceFields() names held before the flush changed them.
     *
     * @return iterable<EntryInterface> The entries whose problems of this kind the flush may have changed.
     */
    public function findEntriesReferencing(array $referenced, array $formerValues = []): iterable;
}
```

- The static methods are read while the container builds, so a flush that writes none of the classes builds no kind.
- A class with fields counts again only when a flush deletes a record of it or changes one of the fields, such as a product's `code` and `enabled`, so any other write, such as a product import's, runs no query. A class without fields counts again on every insert, update and delete of it, as the shipped kind about deleted customer groups does, since content may name a group's code before the group is added again.
- `findEntriesReferencing()` runs once the flush is done, in the same request. More entries than those that changed is fine, as they're only counted again. `$formerValues` finds those that still name a record's former code. `Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface::findReferencing(list<string> $ids): list<EntryInterface>` gives the entries that may refer to records by these codes or UUIDs. It searches their rows' block tree and their draft, as JSON strings, so it can give more entries than those that refer to one; the indexed `Entries` fields of their published content (`indexed: true`), through the reference table; and the column of an `Entry` or `Snippet` field of their content type's own, on the entry or its translation. It doesn't search the columns of a content type's other own fields, such as a `Product`, a `Media` or a list field that isn't indexed, as no portable query searches a list field's JSON column: a kind whose records such a field names finds those entries itself.
- A kind that keeps what it read for the request, such as the store's customer groups, forgets it in `findEntriesReferencing()`.

A kind whose problems come with time, with nothing written, such as a scheduled publish that becomes overdue, implements `TimeDependentProblemKindInterface`. Its problems aren't stored: the lists and the Content badge find the entries that have any with its condition, as of now, and count one problem for each. The overview page and `setono:cms:lint` call its `findIn()`, as any kind's.

```php
interface TimeDependentProblemKindInterface extends ProblemKindInterface
{
    /** How bad its problems are. */
    public function getSeverity(): Severity;

    /** A DQL condition that holds for an entry, aliased $entry, with a problem of this kind at $now. Its parameters and aliases start with "cms_problem_" and a name of the kind's own. */
    public function getCondition(QueryBuilder $queryBuilder, string $entry, \DateTimeImmutable $now): string;
}
```

**Presets.** A kind of problem a preset can have implements `PresetProblemKindInterface`, which autoconfiguration registers too. Every kind is asked about every preset editors are offered, code presets and editor presets alike, once a request. Needs attention lists the problems, and the Content badge counts them.

```php
interface PresetProblemKindInterface
{
    /** @return iterable<PresetProblem> */
    public function findIn(Preset $preset): iterable;
}
```

`PresetProblem`'s constructor takes `kind`, `severity`, `preset`, `message` and an optional `fix`: `Fix::onPresetsScreen($preset)` for an editor preset, or `null` for a code preset, which is fixed in code. Of `Setono\SyliusCMSPlugin\Preset\Preset`, a kind reads `blocks` (its top-level `StoredBlock`s), `id()` (an editor preset's UUID, or a code preset's code) and `isFromCode()`, and what else editors see of it: `name`, `category` and `description` (each a string, or a `TranslationKey` for a code preset's text, `null` for no category or description), `startingPoint` (a `StartingPoint`, or `null` for a block preset), `code` (a code preset's code, its file name without `.json`), `thumbnail` (a code preset's public path to an image, or `null`), `uuid` (an editor preset's) and `changedAt` (when an editor preset last changed). A kind's test builds one with its constructor, which takes these as named arguments, all but `name` and `blocks` optional: `new Preset(name: 'Promo', blocks: […], uuid: '…')` for an editor preset, or `code: 'promo'` instead for a code preset. `StartingPoint`, in the same namespace, has `contentType` (the content type's code), `layout` (a `StoredLayout`, or `null` for a content type without layouts) and `default` (whether it's the content type's default starting point, which only a code preset can be), its constructor taking them in that order, `default` optional. `TranslationKey`, there too, is a text a code preset file gives as a translation key ([Layouts and presets](layouts-and-presets.md#preset-file-format)): `key`, `domain` (`messages` unless the file names another), its constructor `new TranslationKey(string $key, string $domain = 'messages')`, and `trans()`, as Symfony's `TranslatableInterface`, which it implements, translates it.

**`setono:cms:lint`** reports a kind's problems too when its class has `#[AsProblemKind(lint: true)]`, as the shipped kinds about stored content have. `Setono\SyliusCMSPlugin\Attribute\AsProblemKind` has the one option, `lint` (`bool`, `false` by default). Autoconfiguration registers a class with it as it registers any problem kind, and one with it that doesn't implement `ProblemKindInterface` fails the container build. The kind's service tag is internal, as every tag is ([The model](#the-model)):

```php
use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;

#[AsProblemKind(lint: true)]
final class DisabledHandPickedProduct implements ReferenceProblemKindInterface
```

## Images

```php
namespace Setono\SyliusCMSPlugin\Media;

interface ImageProviderInterface
{
    /** Builds the URL without calling the storage. */
    public function url(MediaItemInterface $mediaItem, ImageTransform $transform): string;
}
```

`ImageTransform` holds `width` (`int`, in pixels), `aspectRatio` (`?float`, width divided by height, or `null` to keep the source's), `format` (an `ImageFormat`: `Webp`, `Avif` or `Original`, the source's own, backed by `'webp'`, `'avif'` and `'original'`) and `focalPoint` (a `FocalPoint`, by default `FocalPoint::center()`: `x` and `y` from 0 to 1, from the top left, which a crop keeps in view). `height()` is the height in pixels its aspect ratio gives, rounded to a whole pixel and at least 1, or `null` without an aspect ratio. `FocalPoint::center()` is the middle, at 0.5 and 0.5, and `equals(FocalPoint $other)` tells whether two are at the same place. `ImageFormat::mimeType()` is the MIME type a `<source type>` names, `null` for `Original`. All three are in `Setono\SyliusCMSPlugin\Media`, and their constructors throw `\InvalidArgumentException` for a width or aspect ratio that isn't positive, or an `x` or `y` outside 0 to 1. The default provider uses LiipImagine ([Media](media.md#image-processing)). A project swaps it for an image CDN by aliasing the interface to its own service.

`cms_image()` offers a format, such as AVIF, only where `Setono\SyliusCMSPlugin\Media\ImageFormatsInterface::supports(ImageFormat $format): bool` says the images are served in it. The default answers WebP and the original format always, and AVIF where LiipImagine's image library writes it, so a project with an image CDN aliases this interface too.

```php
namespace Setono\SyliusCMSPlugin\Media;

interface MediaUrlGeneratorInterface
{
    /** The public URL of a file in the media storage, by its storage path. Builds it without calling the storage. */
    public function generate(string $path): string;
}
```

It gives the URLs of media items' files, which the permanent URLs redirect to and `<video>` plays, and of the image variants cached beside them, which the default image provider and Liip's resolve step hand out ([Media](media.md#image-processing)). The default, `Setono\SyliusCMSPlugin\Media\MediaUrlGenerator`, builds `{baseUrl}/{path}`, its constructor `new MediaUrlGenerator(string $baseUrl = '/media/cms')` taking the URL the storage's root is served at, with or without a trailing slash: `/media/cms` is where the default local storage is served. A project whose storage is elsewhere, such as on S3, aliases the interface to the class with its own `$baseUrl`, such as the bucket's or its CDN's, as the [README](../../README.md) shows, or to a service of its own.

## Bestsellers

```php
namespace Setono\SyliusCMSPlugin\Bestsellers;

interface BestsellersCalculatorInterface
{
    /** @return iterable<string, int|float> product code => score; higher sells better */
    public function calculate(ChannelInterface $channel): iterable;
}
```

`setono:cms:bestsellers:compute` calls it per channel and stores the scores. The default, `CompletedOrdersCalculator`, counts the orders whose checkout completed inside `bestsellers.window`, whatever their payment state. A project with analytics data aliases the interface to its own calculator, which can build on the default's public `createQueryBuilder(channel)` ([Sources](sources.md#bestsellers)).

## Rendering services

Placements, URL lookups and reference loading each sit behind one interface, so a project can add a cache by decorating it and invalidating on [`StorefrontChangedInterface`](#events) events ([ADR 0021](../adr/0021-storefront-output-renders-on-every-request-in-v2-0.md)). The services other plugins build on, such as an entry's URL and its meta values, are under [Integrating](#integrating):

```php
namespace Setono\SyliusCMSPlugin\Rendering;

interface PlacementProviderInterface
{
    /**
     * All of the channel's placements, in slot and position order.
     *
     * @return list<PlacementData>
     */
    public function getPlacements(ChannelInterface $channel): array;
}

interface EntryUrlLookupInterface
{
    /** $path is "{prefix}/{slug}", or the slug alone for an empty prefix. Includes old slugs. */
    public function lookup(ChannelInterface $channel, string $localeCode, string $path): ?EntryUrlMatch;
}

interface ReferenceLoaderInterface
{
    /** @param iterable<Reference> $references Loads them with one query per type. */
    public function load(iterable $references, RenderContext $context): ReferenceMap;
}
```

`ReferenceMap` holds what references resolve to for the context's shopper, by reference type and id, as a `Reference` names them ([Adding a field type](#adding-a-field-type)). The plugin's loader fills it with the records the [reference type loaders](#reference-types) load, the shipped ones' media items, entries, products and taxons and a project's own, so a reference that's broken, or to one the shopper may not see, isn't in it. Field type handlers read it from their `HydrationContext`, and a decorator of the loader builds it:

```php
namespace Setono\SyliusCMSPlugin\Rendering;

final readonly class ReferenceMap
{
    /** @param array<string, array<string, object>> $records reference type => (id => record) */
    public function __construct(array $records = []);

    /** The record the reference resolves to, or null when it isn't in the map. */
    public function get(string $type, string $id): ?object;

    public function has(string $type, string $id): bool;

    /** @return array<string, object> every record of the type it holds, id => record */
    public function all(string $type): array;

    /**
     * A map with these records of the type added, by id, over any it holds with the same id. The map itself doesn't change.
     *
     * @param array<string, object> $records id => record
     */
    public function with(string $type, array $records): self;
}
```

A snippet's preview and share links show it on the host page of one of its placements ([Builder](builder.md#snippet-preview)). The plugin knows the pages of the stock context keys' objects and the slots of the shop's layout. A project decorates `HostPageUrlGeneratorInterface` for a slot of its own whose page it knows, such as a store locator's:

```php
namespace Setono\SyliusCMSPlugin\Preview;

interface HostPageUrlGeneratorInterface
{
    /** An absolute URL of a page that renders the slot, with the sample object, or null for a plain page. */
    public function generate(SlotMetadata $slot, ?object $sample, ChannelInterface $channel, string $localeCode): ?string;
}
```

`SlotMetadata` (`Setono\SyliusCMSPlugin\Registry\SlotMetadata`) is the slot as the code declares it under `slots` ([Configuration](#configuration)): `identifier`, `label` (a translation key), `provides` (`list<string>`, the context keys it provides, `[]` by default), `cap` (`?int`, the number of placements that show at most, or `null` for no cap, the default), `templateEvent` (`?string`, the Sylius template event it renders in, or `null`, the default, for a slot rendered with `cms_slot()`) and `templateEventPriority` (`int`, the priority of its block on that event, `0` by default).

`PlacementData` (`Setono\SyliusCMSPlugin\Rendering\PlacementData`) is a serializable value object, so a decorator can cache it: `uuid` (the placement's), `snippetUuid` (the snippet's), `slot` (the slot identifier), `pageScope` (the page scope's conditions, in the [stored condition format](content-model.md#visibility-conditions)) and `position` (`int`, lower first). `EntryUrlMatch` (`Setono\SyliusCMSPlugin\Rendering\EntryUrlMatch`) has the entry's UUID (`uuid`) and content type code (`contentType`), `redirectTo`: the current path when `$path` is an old slug, otherwise `null`, and `homepage`: whether the entry is the channel's homepage, so its URL redirects to `/{locale}/` ([URLs and SEO](urls-and-seo.md#rendering-the-homepage)). A caching decorator keeps all four.

`RenderContext` carries what every extension point reads about the shopper and the page. The plugin builds it for each page, and a project's tests build one with its constructor for the source, condition kind, bindable property or link target they test:

```php
namespace Setono\SyliusCMSPlugin\Rendering;

final readonly class RenderContext
{
    public const PREVIEW_MODE_BUILDER = 'builder';
    public const PREVIEW_MODE_SHARE = 'share';

    /**
     * @param string $customerGroup a customer group code, "@guest" or "@no_group"
     * @param array<string, object> $hostPageContext context key => object
     * @param 'builder'|'share'|null $previewMode
     * @param int<1, max> $page
     */
    public function __construct(
        public ChannelInterface $channel,
        public string $localeCode,
        public string $currencyCode,
        public ?CustomerInterface $customer,
        public string $customerGroup,
        public \DateTimeImmutable $now,
        array $hostPageContext = [],
        public ?string $previewMode = null,
        public int $page = 1,
    );

    /** The host-page context object for this key, or null on pages that don't have one. */
    public function get(string $key): ?object;

    /** @return array<string, object> context key => object */
    public function getHostPageContext(): array;
}
```

It holds the channel, the locale code, the currency code, the customer (or `null`), the customer group value, the current time, the host-page context, the preview mode (`null` for shoppers, [Rendering](rendering.md#preview-mode-and-share-links)) and `page`: the page of the entry's [paginated Entries block](collections.md#pagination) that shows, and 1 everywhere else. Preview mode's Shown to and Date set the customer group value and the time here, and nowhere else. A parameter added to the constructor later is only ever optional, and may come before the optional ones above, so pass `hostPageContext`, `previewMode` and `page` by name. Its other public methods are internal.

## Translation state

No translator ships in v2. The `Setono\SyliusCMSPlugin\Translation\TranslationStateInterface` service is the seam a future one fills:

```php
interface TranslationStateInterface
{
    /**
     * Every translatable value of the entry's draft for $localeCode, with its state, source locale, source value and source fingerprint.
     *
     * @return iterable<TranslatableValue>
     */
    public function values(EntryInterface $entry, string $localeCode): iterable;

    /** Writes a translated value into the draft, recording its source locale and $sourceFingerprint: the fingerprint of the source value that was actually translated. */
    public function write(EntryInterface $entry, string $localeCode, string $path, mixed $value, string $sourceLocaleCode, string $sourceFingerprint): void;
}
```

Each value is a `Setono\SyliusCMSPlugin\Translation\TranslatableValue`, with:

- `path`: where the value is, `entry.<field>`, `layout.<field>` or `block.<key>.<field>`
- `state`: a `Setono\SyliusCMSPlugin\Translation\ValueState`, the string-backed enum whose cases are `Untranslated` (`untranslated`), `Outdated` (`outdated`) and `UpToDate` (`up_to_date`) ([Content model](content-model.md#translation-state))
- `sourceLocaleCode`: the locale to translate it from, which is the one it was translated from, or for an untranslated value the first locale in its [fallback chain](localization.md#fallback-chain) that has a value, or else the first that has one. `null` for a value typed without a source
- `sourceValue`: the source's value now, or `null` when it has none
- `sourceFingerprint`: the fingerprint of the source's value now, or `null` when it has none
- `value`: the value in the locale, or `null` when it's missing

A Link field of the default shape is shared, but its label, and the URL of a target whose ref is translatable, are per locale: its value in a locale is `{"label": …, "ref": …}` with what that locale has of them, and `write()` sets them into the link. A translator passes the fingerprint it read back to `write()`, so a source that changed while the translation was in flight leaves the value outdated. Completeness counts and outdated flags read the same service ([Localization](localization.md#completeness-and-outdated-flags)).

## Integrating

Other plugins and a project's own code build on the CMS through these services. Each is aliased by its interface, so a project injects it, or decorates it to change what the CMS itself does. An SEO plugin prints Open Graph tags from an entry's meta values and canonical URL, a sitemap lists the entries' URLs and each channel's homepage, and an import from a PIM uploads media files and publishes the entries it writes.

### URLs, meta values and the homepage

```php
namespace Setono\SyliusCMSPlugin\Routing;

interface EntryUrlGeneratorInterface
{
    /**
     * The entry's URL in the context's channel and locale while the shopper the context describes may see it there, as
     * cms_url() prints it: its own URL, or /{locale}/ for the channel's homepage. Null when its content type has no URL
     * of its own, it has no slug in the locale, or it isn't visible.
     *
     * @param UrlGeneratorInterface::ABSOLUTE_PATH|UrlGeneratorInterface::ABSOLUTE_URL $referenceType
     */
    public function generate(EntryInterface $entry, RenderContext $context, int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH): ?string;
}
```

```php
namespace Setono\SyliusCMSPlugin\Seo;

interface CanonicalUrlGeneratorInterface
{
    /**
     * The entry's own URL in the channel and locale, without a query string, whether shoppers may see it or not: the
     * canonical link cms_head_tags() prints, and /{locale}/ for the channel's homepage. Null when its content type has no
     * URL of its own or it has no slug in the locale.
     *
     * @param UrlGeneratorInterface::ABSOLUTE_URL|UrlGeneratorInterface::ABSOLUTE_PATH $referenceType
     */
    public function generate(EntryInterface $entry, ChannelInterface $channel, string $localeCode, int $referenceType = UrlGeneratorInterface::ABSOLUTE_URL): ?string;
}

interface MetaValuesInterface
{
    /**
     * The title cms_meta_title() prints: the meta title exactly, or else the title followed by the channel's name
     * ("About us | Fashion Web Store"), each through the fallback chain. Null when neither has a value.
     */
    public function title(EntryInterface $entry, ChannelInterface $channel, string $localeCode): ?string;

    /**
     * The meta description cms_head_tags() prints and cms_meta_description() gives: the meta description, or else the
     * field the content type names in descriptionField, each through the fallback chain. Null when neither has a value.
     */
    public function description(EntryInterface $entry, string $localeCode): ?string;
}
```

```php
namespace Setono\SyliusCMSPlugin\Homepage;

interface HomepageProviderInterface
{
    /**
     * The page that's the homepage of the context's channel, when the shopper may see it in the context's locale. Null
     * when the channel has none, or the shopper may not see it, and Sylius's own homepage shows.
     */
    public function getHomepage(RenderContext $context): ?PageInterface;
}
```

- **Visibility.** `EntryUrlGeneratorInterface` and `HomepageProviderInterface` keep to what the shopper in the render context may see ([When an entry shows](content-model.md#when-an-entry-shows)). A sitemap lists what anyone may see, in a guest's context: `new RenderContext($channel, $localeCode, $currencyCode, null, '@guest', new \DateTimeImmutable())`. `CanonicalUrlGeneratorInterface` and `MetaValuesInterface` don't check visibility.
- **Which page is a homepage.** `PageInterface::isHomepageOf(string $channelCode)` tells whether a page is a channel's homepage, whether shoppers may see it or not ([Homepage](urls-and-seo.md#homepage)).
- **Absolute URLs** are on the host of the router's request context, which in the shop is the request's. A console command, such as one that writes a sitemap, sets the router's request context to the channel's hostname before it generates them.
- **One place for an entry's URL.** `cms_url()`, links to an entry, and the canonical and hreflang links all come from `CanonicalUrlGeneratorInterface`, which the plugin decorates itself for homepages. A project that decorates it moves all of them together. `cms_url()` and links to an entry, in Link fields and rich text, come from `EntryUrlGeneratorInterface`, which builds on it, so decorating that one moves those two and leaves the canonical and hreflang links as they are. Its visibility check costs a link no query of its own, as the entries a page's links name are loaded for the shopper before it renders.

### Writing content

A project that writes content from code, such as an import from a PIM or a deploy script, publishes, uploads and saves through the same services as the admin:

```php
namespace Setono\SyliusCMSPlugin\Publishing;

interface EntryPublisherInterface
{
    /**
     * Publishes the entry's working copy as Publish does in the builder: a published entry's draft, or the rows of one
     * that was never published.
     *
     * @throws InvalidEntryException when validation finds errors in the working copy, listed in its errors
     * @throws PublishVetoedException when a BeforeEntryPublish listener vetoes the publish, with the listener's message
     */
    public function publish(EntryInterface $entry): void;
}
```

```php
namespace Setono\SyliusCMSPlugin\Media;

interface MediaUploaderInterface
{
    /**
     * Checks the file and stores it as a new media item in the folder, or in Unsorted for null, named by the original
     * filename without its extension. When its content matches an existing media item's current file, it stores nothing
     * and answers with that media item, unless $copy says to upload a copy anyway.
     *
     * @throws RefusedFileException
     */
    public function upload(\SplFileInfo $file, string $originalFilename, ?MediaFolderInterface $folder, bool $copy = false): UploadResult;
}

interface MediaItemSaverInterface
{
    /**
     * Saves what differs from the media item's metadata, as the media library does, bumps its changedAt and dispatches
     * MediaItemSaved once the transaction commits. Saving what it already has changes nothing.
     *
     * @throws InvalidMediaChangeException
     */
    public function save(MediaItemInterface $mediaItem, MediaItemMetadata $metadata): void;
}
```

```php
namespace Setono\SyliusCMSPlugin\Publishing;

interface EntrySettingsSaverInterface
{
    /**
     * Saves the entry's on-save settings as its overview page does. When something changed, it bumps changedAt and
     * dispatches EntrySettingsChanged with what changed once the transaction commits. A page made the homepage of a
     * channel takes it off the page that was its homepage, which gets its own EntrySettingsChanged.
     *
     * @throws InvalidEntrySettingsException
     */
    public function save(EntryInterface $entry, EntrySettings $settings): void;
}
```

- **Publishing** runs every step of [Publishing now](publishing.md#publishing-now) in one transaction, for a persisted entry. It dispatches `BeforeEntryPublish` with `scheduled` `false` inside the transaction, and `EntryPublished` once the transaction commits ([Events](#events)). It ends a scheduled publish the entry has. A refused or vetoed publish changes nothing. The interface's `publishScheduled()` is the Messenger worker's, and isn't part of the contract.
- **Refused publishes.** `InvalidEntryException::errors` lists what validation found, each a `Setono\SyliusCMSPlugin\Validation\ValidationError`: `block` (the key of the block it's in, or `null`), `field` (the field, or a visibility condition's parameter, or `null` when it's about the block, the condition or the entry as a whole), `locale` (the locale of a translatable value, or `null`), `message` (translated), `condition` (the index, from 0, of the block's visibility condition it's in, or `null`) and `inLayout` (`true` when it's in the tree's layout rather than the entry). A decorator of the publisher that refuses an entry of its own accord throws `new InvalidEntryException([new ValidationError(block: null, field: 'title', locale: 'en_US', message: …)])`, the constructor taking those properties as named arguments, `message` as a string or a `Stringable`, and `condition` and `inLayout` optional.
- **Uploading** checks the file as the media library checks an upload, against `media.types` and the upload limit of the PHP that runs it ([Media](media.md#uploading)). `RefusedFileException` refuses a file, with the message editors would see (its `reason`, a `TranslatableMessage`). `UploadResult` (`Setono\SyliusCMSPlugin\Media\UploadResult`) has `mediaItem` and `duplicate`, which is `true` when the answer is the existing media item, and is built with `UploadResult::created($mediaItem)` or `UploadResult::duplicateOf($mediaItem)`. A new media item isn't used anywhere yet, so an upload dispatches no event.
- **A media item's metadata** is a `Setono\SyliusCMSPlugin\Media\MediaItemMetadata`: `name`, `folder` (`?MediaFolderInterface`, `null` for Unsorted), `credit` (`?string`), `altTexts` (locale code to alt text, without empty ones), `focalPoint` (a `FocalPoint`) and `poster` (`?MediaItemInterface`), its constructor taking them as named arguments. `MediaItemMetadata::of($mediaItem)` is what a media item has, and `withAltTexts(array $altTexts)` the same metadata with the alt texts given by locale changed, an empty or `null` one removed. The saver trims the name and the credit, and refuses with `InvalidMediaChangeException`, whose message says why, an empty name, a name or credit over 255 characters, alt text or a focal point on what isn't an image, a poster on what isn't a video or that isn't an image, and alt text in a locale none of the store's channels has.
- **An entry's on-save settings** ([Publishing](publishing.md#what-takes-effect-on-save)) are a `Setono\SyliusCMSPlugin\Publishing\EntrySettings`: `enabled`, `dateWindow` (a `DateWindow`), `channels` (channel codes), `audience` (an `Audience`), `homepageOf` (the codes of the channels a page is the homepage of, `[]` by default and for any other content type) and `position` (`?int`, only for a content type ordered by position, `null` by default), its constructor taking them as named arguments and sorting the codes. `EntrySettings::of($entry)` is what an entry has. The saver refuses with `InvalidEntrySettingsException`, whose message says why, channels where another entry has published one of the entry's published URLs, homepages for an entry that isn't a page or of a channel it isn't in, and a position for an entry of a content type ordered otherwise.

## Events

Events are classes in `Setono\SyliusCMSPlugin\Event`, dispatched synchronously on Symfony's event dispatcher. The namespace holds the events below and `StorefrontChangedInterface`, and nothing else a project uses: the trait the pre-events' `veto()` comes from is internal.

**Pre-events** are dispatched before the change and can stop it. A listener calls `veto(string $message)`, which stops propagation, and the builder or admin shows the message:

| Event | Properties | Dispatched |
| --- | --- | --- |
| `BeforeEntryPublish` | `entry`, `scheduled` (`bool`) | before a publish, inside its transaction, when scheduling one, and again when a scheduled publish runs. Listeners must not change the entry ([Publishing](publishing.md#publishing-now)) |
| `BeforeEntryDelete` | `entry` | before an entry is deleted |
| `BeforeMediaItemDelete` | `mediaItem` | before a media item is deleted |

**Post-commit events** are dispatched after the database transaction commits:

| Event | Properties | Changes shopper output |
| --- | --- | --- |
| `EntryCreated` | `uuid`, `contentType` | no |
| `EntryPublished` | `uuid`, `contentType`, `oldSlugs` and `newSlugs` (locale to slug), `scheduled` | yes |
| `EntryPublishScheduled` | `uuid`, `at` | no |
| `EntryPublishCancelled` | `uuid` | no |
| `EntryPublishFailed` | `uuid`, `reason` | no |
| `EntrySettingsChanged` | `uuid`, `changed` (a list of `enabled`, `date_window`, `channels`, `audience`, `homepage`, `position`, in that order, which its constants `ENABLED`, `DATE_WINDOW`, `CHANNELS`, `AUDIENCE`, `HOMEPAGE` and `POSITION` spell) | yes |
| `EntryDeleted` | `uuid`, `contentType` | yes |
| `PlacementsChanged` | `snippetUuids`, `slots` | yes |
| `MediaItemSaved` | `uuid` | yes |
| `MediaItemReplaced` | `uuid` | yes |
| `MediaItemDeleted` | `uuid` | yes |
| `ImportFinished` | `result`: `created()`, `updated()` and `unchanged()`, and `unresolvedReferences()` | yes |
| `BestsellersComputed` | `channelCodes` | yes |

Each event's constructor takes its properties as the tables above list them, in that order, so a listener's test builds one with named arguments, such as `new EntryPublished(uuid: …, contentType: 'page', oldSlugs: [], newSlugs: ['en_US' => 'about-us'], scheduled: false)`.

`ImportFinished::result` gives the UUIDs of the records the import created, updated and left unchanged as identical to the target's, each a list with entries first, and the references that don't resolve in the target ([Transfer](transfer.md#references-that-dont-resolve)) as a list of `Setono\SyliusCMSPlugin\Transfer\Import\UnresolvedReference`: `uuid` (the record that holds it), `label` (what names that record), `type` (`entry`, `media_item`, `product`, `taxon` or a project's own [reference type](#reference-types), or `channel`, `customer_group`, `locale` or `product_attribute`) and `id` (the code or UUID it refers by), its constructor taking them as named arguments. A listener's test builds the result with `ImportResult::of(created: […], updated: […], unchanged: […], unresolvedReferences: […])`, each a list and optional. The rest of the result is internal.

Every event that changes shopper output implements `StorefrontChangedInterface`, whose `getAffectedUuids(): ?array` lists the UUIDs it touches, so cache invalidation can listen once. `null` means the change can't be narrowed to records, as with `BestsellersComputed`. An empty list means it touched none, such as an import that changed nothing. Nothing in v2.0 listens to them for caching ([ADR 0021](../adr/0021-storefront-output-renders-on-every-request-in-v2-0.md)).

## Messenger messages

The plugin sends four messages on Sylius's event bus, routed to Sylius's `main` transport, so the shop needs a running worker. Their class names are promised, so a project routes one to another transport in its own `framework.messenger.routing`, which replaces the plugin's route for it. Their constructors and properties are internal.

| Message | Sent |
| --- | --- |
| `Setono\SyliusCMSPlugin\Publishing\ScheduledPublishDue` | Delayed until a scheduled publish's time, to run it ([Publishing](publishing.md#scheduled-publishes)). |
| `Setono\SyliusCMSPlugin\Media\DeleteReplacedFile` | Delayed by `media.grace_period` after a media item's file is replaced, to delete the old file and its variants ([Media](media.md#replacing-a-file)). |
| `Setono\SyliusCMSPlugin\Transfer\Import\RunImport` | When an import's zip is uploaded in the admin, to run its dry run, and when an admin user confirms it, to import it ([Transfer](transfer.md#who-runs-it)). |
| `Setono\SyliusCMSPlugin\Transfer\Import\AbandonImport` | Delayed after an import's zip is uploaded, to abandon the import if no one confirmed it by then. |

## Twig

| Function | Returns | Does |
| --- | --- | --- |
| `cms_field(subject, name)` | safe HTML | Prints a field of a block, a layout or an entry: hydrated, with fallback and bindings resolved, and rich text rendered. In preview mode it adds the marker that lets the builder type it in place. An entry's field is read in the channel and locale of the page the plugin renders, or of the shop's current page in a template of a shop request the plugin didn't render, such as a theme's partial, as `cms_card()` does. Outside a shop request, such as in a console command, there's no shop page to read it for, and it throws. |
| `cms_value(subject, name)` | the hydrated value | Reads a field without printing it, such as an `ItemList` to loop over. An entry's field is read as `cms_field()` reads it, in any template of a shop request. |
| `cms_card(entry, display)` | safe HTML | Renders an entry through the card its content type declares for the display, as the Entries block does ([Cards](collections.md#cards)). The card template gets `entry` and `display`, and nothing else of the calling template's. Nothing for an entry whose content type has no card for the display. |
| `cms_pagination(view)` | `?Pagination` | The page of the entry's [paginated Entries block](collections.md#pagination) that shows, when `view` is that block, as a `Setono\SyliusCMSPlugin\Collection\Pagination`: `entries()` (that page's entries), `links` (a `Collection\PageLink` per linked page, with `page`, `url` and `current`, and a gap with a `page` and `url` of `null`), `previous` and `next` (`null` on the first and last page), and `pager` (the `Pagerfanta`). Each link leads to the entry's URL with `?page=N`, page 1 without it. `null` for an Entries block that doesn't paginate or is a snippet's. The Entries block's template prints the links through `@SetonoSyliusCMSPlugin/block/_pagination.html.twig`. |
| `cms_block(view)` | safe HTML | Renders one `BlockView`, with its markers in preview mode. |
| `cms_blocks(views)` | safe HTML | Renders `BlockView`s in order. |
| `cms_slot(id, context = {})` | safe HTML | Renders a slot from a template, passing host-page context by key ([Slots](slots.md#rendering-a-slot)). A slot the code doesn't declare throws in dev, and in production prints nothing and is logged at `error` with its identifier ([Rendering](rendering.md#failures)). |
| `cms_image(media, options = {})` | safe HTML | Renders an image media item ([Media](media.md#the-image-helper)). |
| `cms_video(video, options = {})` | safe HTML | Renders a video as the Video block shows it. `video` is a video media item or its UUID, rendered as a `<video>` of its current file with `controls`, `playsinline` and `preload="metadata"`, or a YouTube or Vimeo URL, rendered as the provider's privacy-enhanced embed in a lazy `<iframe>`. Options: `poster` (an image media item or its UUID, over the video media item's own poster, shown as one WebP variant cropped to 16:9 and at most 1280 wide), `title` (the embed's `title`, which names it to screen readers) and `class`. It prints nothing for `null`, a broken reference, a media item that isn't a video or a URL it doesn't know, and in the builder's preview a grey 16:9 placeholder instead ([Blocks](blocks.md#video)). |
| `cms_media_url(media)` | `?string` | The [permanent URL](media.md#permanent-urls) of a document or video media item, or of its UUID, which links to it lead to, such as the Downloads block's. `null` for `null`, a UUID no media item has, or an image, which has no permanent URL. |
| `cms_link(link)` | `?ResolvedLink` | Resolves a `Link` value. `null` means don't render the link. |
| `cms_url(entry)` | `?string` | An entry's path in the current channel and locale, as the `entry` link target builds it (`/{locale}/` for the channel's homepage), or `null` when it has none or isn't visible. Given a taxon, its product listing's path, as the `taxon` link target builds it, or `null` without a translation in the locale. Relative, as Sylius's `path()` gives. An entry's URL comes from `EntryUrlGeneratorInterface`, which gives it in PHP ([Integrating](#integrating)). |
| `cms_head_tags(entry)` | safe HTML | Prints the meta and link tags of an entry shown at its own URL or as a homepage, for the shop layout's `metatags` block: the meta description, robots, the canonical link and the hreflang links ([URLs and SEO](urls-and-seo.md#head-tags)). A tag added later reaches every layout that calls it. The meta description and the canonical URL come from `MetaValuesInterface` and `CanonicalUrlGeneratorInterface`, which give them in PHP ([Integrating](#integrating)). |
| `cms_meta_title(entry)` | `string` | The title text of an entry shown at its own URL or as a homepage, for the shop layout's `title` block: the meta title exactly, or else the title followed by the channel's name ("About us \| Fashion Web Store"), each through the fallback chain ([URLs and SEO](urls-and-seo.md#head-tags)). `MetaValuesInterface::title()` gives it in PHP ([Integrating](#integrating)). |
| `cms_meta_description(entry)` | `string` | The description text of an entry shown at its own URL or as a homepage, the one `cms_head_tags()` prints, for a layout's own tags, such as Open Graph's: the meta description, or else the field its content type names in `descriptionField`, each through the fallback chain, and empty when neither has a value ([URLs and SEO](urls-and-seo.md#head-tags)). `MetaValuesInterface::description()` gives it in PHP ([Integrating](#integrating)). |
| `cms_preview_mode()` | `?string` | `builder` in the builder's preview, `share` on a share link, otherwise `null`. Themes use it to leave out analytics and other tracking ([Rendering](rendering.md#preview-mode-and-share-links)). |

**Templates** are overridden the Symfony way, under `templates/bundles/SetonoSyliusCMSPlugin/`, or in a Sylius theme. There's no template suggestion chain. The shipped templates are at:

- `@SetonoSyliusCMSPlugin/block/<block type code>.html.twig`, and `@SetonoSyliusCMSPlugin/block/_pagination.html.twig`, which prints a paginated Entries block's links
- `@SetonoSyliusCMSPlugin/layout/base.html.twig` and `@SetonoSyliusCMSPlugin/layout/<content type code>/<layout code>.html.twig`
- `@SetonoSyliusCMSPlugin/card/<content type code>/<display>.html.twig`

A card template gets `entry` and `display`. The other shipped templates, such as the admin's, the preview's and the parts the block templates include, are internal: a project that overrides one follows its changes.

## Admin

The admin is built from Sylius's grids, template events and menus, which a project customizes the Sylius way: in its own `sylius_grid` and `sylius_ui` config, and in menu listeners. The names below are promised.

**Grids.** The entry lists ([Admin](admin.md#entry-lists)) are grids of the `entry` resource. Their fields are positioned 10 apart, so a project's own column can go between two.

| Grid | Lists | Fields (position) | Filters |
| --- | --- | --- | --- |
| `setono_sylius_cms_admin_entry` | A content type's entries | `title` (10), `status` (30), `translations` (40), `lastEdited` (50), `problems` (60) | `search`, `status`, `channel`, `translation` |
| `setono_sylius_cms_admin_entry_all` | All entries | Those of `setono_sylius_cms_admin_entry`, which it extends, and `type` (20) | Those of `setono_sylius_cms_admin_entry` |
| `setono_sylius_cms_admin_entry_collection` | A collection with categories: its entries and its categories | Those of `setono_sylius_cms_admin_entry`, which it extends, and `type` (20) | Those of `setono_sylius_cms_admin_entry` |

Each has the main action `create`, which opens the create dialog, and the item action `delete`. The `status`, `channel` and `translation` filters are of the filter types `setono_sylius_cms_entry_status`, `setono_sylius_cms_entry_channel` and `setono_sylius_cms_entry_translation`.

**Template events.** Each block is listed with its priority:

| Event | Blocks | What they are |
| --- | --- | --- |
| `setono_sylius_cms.admin.entry.show.header_actions` | `open_in_builder` (20), `share_draft` (10) | The buttons of the entry overview page's header ([Admin](admin.md#entry-overview-page)). |
| `setono_sylius_cms.admin.entry.show.sections` | `publishing` (100), `problems` (90), `placements` (80), `where_it_shows` (70), `revisions` (60), `share_links` (50), `urls` (40), `used_in` (30), `translations` (20) | The entry overview page's sections. |
| `setono_sylius_cms.admin.overview.panels` | `needs_attention` (40), `coming_up` (30), `translations` (20), `drafts_in_progress` (10) | The Overview's panels ([Admin](admin.md#overview)). |
| `sylius.admin.layout.stylesheets` | `setono_sylius_cms_menu` (5) | The stylesheet of the Content item's badge, on Sylius's own event. |

A block of the entry overview page gets `entry`, the entry, and `row`, its row in the lists, which `cms_admin_*` functions take. An Overview panel gets nothing, and reads what it shows through `cms_admin_*` functions. A block that has nothing to show renders nothing.

**Slot blocks.** On Sylius 1.14, each slot tied to a template event adds the block `setono_sylius_cms.slot.<identifier>` to it, at the slot's priority ([Slots](slots.md#slots)), such as `setono_sylius_cms.slot.product.after_price`. A project switches a stock slot off by disabling that block in its `sylius_ui` config (`enabled: false`), since `disabled` has no key for slots.

**Menus.** The plugin adds the item `setono_sylius_cms` to Sylius's admin menu (`sylius.menu.admin.main`), with the child `content`, which opens the hub. The hub's side menu is built with Sylius's `MenuBuilderEvent`, dispatched as `setono_sylius_cms.menu.admin.hub`, so a project adds its own items in a listener, as it extends Sylius's admin menu. Its items are `overview`, `entries` (with `all`, `page`, `snippet` and one per collection, named by its entries' content type code, such as `blog_post`) and `library` (with `media`, `presets` and `transfer`).

**Twig functions.** The admin's templates read what they show through `cms_admin_*` functions, which a project's own blocks on these events can call too. Each function's name, arguments and return type are promised. The members of the admin's own view objects they return, the classes in `Setono\SyliusCMSPlugin\Admin` and those of `Registry\ContentTypeMetadata`, `Collection\CollectionMetadata` and `Tree\SnippetUse`, are internal: a project hands them on to the functions that take them, or to its own copy of a shipped template.

| Function | Returns |
| --- | --- |
| `cms_admin_entry_row(entry)` | `Admin\EntryRow`: the entry's row in the lists. |
| `cms_admin_translation_chips(row)` | `list<Admin\TranslationChip>`: a row's translations, as the lists show them. |
| `cms_admin_where_it_shows(row)` | `Admin\WhereItShowsGrid`: where the entry shows, per channel and locale. |
| `cms_admin_entry_urls(entry)` | `list<Admin\EntryUrl>` |
| `cms_admin_channel_homepages(entry)` | `list<Admin\ChannelHomepage>` |
| `cms_admin_entry_problems(entry)` | `list<Problem\Problem>`: its problems ([Admin](admin.md#problems)), whose members are promised ([Problem kinds](#problem-kinds)). |
| `cms_admin_entry_revisions(entry)` | `list<RevisionInterface>`, newest first. |
| `cms_admin_entry_share_links(entry)` | `list<Admin\EntryShareLink>`, newest first. |
| `cms_admin_share_link_targets(entry)` | `list<Admin\ShareLinkTarget>`: what a new share link can show. |
| `cms_admin_entry_placements(entry)` | `?Admin\EntryPlacementsSection`: a snippet's placements, or `null` for an entry that isn't a snippet. |
| `cms_admin_entry_used_in(entry)` | `list<Tree\SnippetUse>\|null`: the entries whose trees show the snippet, or `null` for an entry that isn't a snippet. |
| `cms_admin_page_scope_editor(localeCode)` | `array<string, mixed>`: the page scope editor's config, for its script. |
| `cms_admin_content_type(code)` | `Registry\ContentTypeMetadata` |
| `cms_admin_content_types()` | `list<Registry\ContentTypeMetadata>`: every content type that isn't switched off. |
| `cms_admin_content_type_plural(contentType)` | `string`: the plural that names its list, such as "Posts", given a `ContentTypeMetadata`. |
| `cms_admin_collection(contentType)` | `?Collection\CollectionMetadata`: the collection with categories whose entries or categories are of the content type, by code, or `null`. |
| `cms_admin_collection_name(collection)` | `string`: the collection's name, such as "Blog". |
| `cms_admin_customer_group_names()` | `array<string, string>`: the store's customer groups' names, by code. |
| `cms_admin_needs_attention()` | `Admin\NeedsAttentionGroups`: the Overview's Needs attention. |
| `cms_admin_missing_alt_text()` | `int`: how many images miss alt text in one or more of the store's locales. |
| `cms_admin_preset_problems()` | `list<Admin\ProblemGroup>`: the presets' problems, by kind. |
| `cms_admin_coming_up()` | `list<Admin\ComingUpEvent>`: the Overview's Coming up. |
| `cms_admin_translation_completeness()` | `list<Admin\ChannelCompleteness>`: the Overview's Translations. |
| `cms_admin_drafts_in_progress()` | `list<EntryInterface>`: the entries with unpublished changes and those never published, the last edited first. |
| `cms_admin_time_zone()` | `string`: the time zone the admin shows and takes times in, such as `Europe/Copenhagen`. |

## Routes

The route files an app imports, and the names and paths of the routes below, are contracts. The app imports three files:

```yaml
# config/routes/setono_sylius_cms.yaml
setono_sylius_cms_admin:
    resource: '@SetonoSyliusCMSPlugin/Resources/config/routes/admin.php'
    prefix: '/%sylius_admin.path_name%'

setono_sylius_cms_media:
    resource: '@SetonoSyliusCMSPlugin/Resources/config/routes/media.php'

setono_sylius_cms_shop:
    resource: '@SetonoSyliusCMSPlugin/Resources/config/routes/shop.php'
    prefix: /{_locale}
    requirements:
        _locale: ^[A-Za-z]{2,4}(_([A-Za-z]{4}|[0-9]{3}))?(_([A-Za-z]{2}|[0-9]{3}))?$
```

The `_locale` requirement is the one `sylius_shop` uses. The admin prefix is Sylius's own admin path (`admin` by default, set by `SYLIUS_ADMIN_ROUTING_PATH_NAME`), so the CMS admin stays under the admin firewall on a shop that renamed it. Admin paths below are relative to it, written `/{admin}`.

| Name | Method | Path | Chapter |
| --- | --- | --- | --- |
| `setono_sylius_cms_shop_entry` | GET | `/{_locale}/{path}`, priority -1000, `path: .+(?<!/)` | [URLs and SEO](urls-and-seo.md#routing) |
| `setono_sylius_cms_media` | GET | `/media/{uuid}/{filename}`, where `{uuid}` matches a UUID | [Media](media.md#permanent-urls) |
| `setono_sylius_cms_admin_overview` | GET | `/{admin}/cms` | [Admin](admin.md#overview) |
| `setono_sylius_cms_admin_entry_index_all` | GET | `/{admin}/cms/entries` (All entries) | [Admin](admin.md#entry-lists) |
| `setono_sylius_cms_admin_entry_index` | GET | `/{admin}/cms/entries/{contentType}`, where `{contentType}` is a content type code | [Admin](admin.md#entry-lists) |
| `setono_sylius_cms_admin_collection_index` | GET | `/{admin}/cms/collections/{contentType}`, a collection with categories, such as the blog: its entries and its categories, where `{contentType}` is its entries' content type code, such as `blog_post` | [Admin](admin.md#entry-lists) |
| `setono_sylius_cms_admin_entry_create` | GET, POST | `/{admin}/cms/entries/{contentType}/new` | [Admin](admin.md#create-dialog) |
| `setono_sylius_cms_admin_entry_show` | GET | `/{admin}/cms/entry/{uuid}` | [Admin](admin.md#entry-overview-page) |
| `setono_sylius_cms_admin_builder` | GET | `/{admin}/cms/entry/{uuid}/builder` | [Builder](builder.md) |
| `setono_sylius_cms_admin_media_index` | GET | `/{admin}/cms/media` | [Admin](admin.md#media-library) |
| `setono_sylius_cms_admin_preset_index` | GET | `/{admin}/cms/presets` | [Admin](admin.md#presets) |
| `setono_sylius_cms_admin_transfer` | GET | `/{admin}/cms/transfer` | [Admin](admin.md#transfer) |

`{uuid}` matches a UUID, and `{contentType}` a content type code. Routes not in this table are internal, such as the admin's form actions and the snippet preview's page: their paths and names can change in any release. So are the builder's JSON endpoints, under `/{admin}/cms/api`, and their bodies ([Builder](builder.md#json-endpoints)). The homepage keeps Sylius's `sylius_shop_homepage` route ([URLs and SEO](urls-and-seo.md#homepage)).

## Configuration

The full tree, with defaults:

```yaml
setono_sylius_cms:
    # Shipped items to switch off. Blocks of a disabled block type already in trees keep rendering.
    disabled:
        block_types: []      # block type codes
        sources: []          # source codes
        presets: []          # code preset codes
        layouts: []          # "<content type code>.<layout code>", such as page.standard
        content_types: []    # a collection as a whole: blog_post with blog_category, faq_item with faq_category

    embed_code: false        # true enables the Embed code block (ADR 0018)
    assets: true             # false stops loading the shipped stylesheet and carousel script

    block_styles:            # styles added to any block type, shipped or not
        # banner:
        #     brand: { label: 'app.cms.block_style.brand', class: 'app-banner--brand' }

    content_types:
        # blog_post:
        #     prefix: 'news'
        #     default_layout: 'article'   # a layout code; overrides #[Layout(default: true)]

    slots:                   # see Slots; the stock slots are prepended here
        # app.store_locator.top:
        #     label: 'app.cms.slot.store_locator_top'
        #     provides: []
        #     cap: null
        #     template_event: { name: 'app.store_locator.top', priority: 0 }

    context_keys:            # product, taxon and entry are prepended here
        # brand: { class: App\Entity\Brand, label: 'app.cms.context.brand' }

    bindable_properties: {}  # see Bindable properties

    fallback_locales:        # the middle of the fallback chain, per locale
        # de_CH: [de_DE]

    builder:
        scripts: []          # field control scripts, as asset paths, such as build/app/cms/controls.js, public paths or absolute http(s) URLs, each resolved through asset(), loaded as ES modules in this order

    presets:
        paths: []            # directories of code preset files; bundles prepend theirs, and the plugin its shipped presets' src/Resources/presets

    transfer:
        storage: 'setono_sylius_cms.transfer_storage'  # a Flysystem storage service uploaded export zips wait in for the worker; the default writes to %kernel.project_dir%/private/cms, outside the web root, so a worker on another server needs a storage both share
        max_file_size: 100M      # the largest media file an import takes; media.max_upload_size is the limit when it's smaller
        max_unpacked_size: 1G    # the most an export zip unpacks to, checked from its directory before anything is extracted and again while extracting

    media:
        storage: 'setono_sylius_cms.storage'     # a Flysystem storage service; the default writes to %kernel.project_dir%/public/media/cms, served at /media/cms; another needs MediaUrlGeneratorInterface aliased (Images)
        liip:
            loader: 'setono_sylius_cms'
            resolver: 'setono_sylius_cms'
        types:
            image: ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif', 'image/svg+xml']
            video: ['video/mp4', 'video/webm']
            document: ['application/pdf']
        max_upload_size: null  # null means PHP's effective limit; a value above it is lowered to it. Imports check against the smaller of this value and transfer.max_file_size, which PHP's limit doesn't lower
        widths: [320, 640, 960, 1280, 1600, 1920, 2560]
        grace_period: 'P1D'  # ISO 8601 duration before a replaced file is deleted

    revisions:
        keep: 50             # per entry; older ones are pruned by setono:cms:revisions:prune

    bestsellers:
        window: 'P30D'       # ISO 8601 duration the default calculator counts completed orders over

    resources:               # the shipped Sylius resources, registered as setono_sylius_cms.<name> (Resources)
        page:
            options: ~
            classes:
                model: Setono\SyliusCMSPlugin\Model\Page
                interface: Setono\SyliusCMSPlugin\Model\PageInterface
                controller: Sylius\Bundle\ResourceBundle\Controller\ResourceController
                repository: ~        # Sylius's default repository
                factory: Sylius\Resource\Factory\TranslatableFactory
            translation:
                options: ~
                classes:
                    model: Setono\SyliusCMSPlugin\Model\PageTranslation
                    interface: Setono\SyliusCMSPlugin\Model\PageTranslationInterface
                    controller: Sylius\Bundle\ResourceBundle\Controller\ResourceController
                    repository: ~
                    factory: Sylius\Resource\Factory\Factory
        # The other content types, snippet, blog_post, blog_category, faq_item and faq_category, in the same shape.
        # media_item in the same shape without a controller. entry and every other resource in Resources without a
        # translation, and only entry with a controller. Their repositories and factories default to the plugin's own,
        # which are internal
```

A project caps a stock slot by setting `slots.<id>.cap`, moves a shipped content type's URLs with `content_types.<code>.prefix`, and changes its default layout with `content_types.<code>.default_layout`. A disabled layout is hidden from editors, and its entries render with the default layout, as for a [removed layout](layouts-and-presets.md#a-removed-layout). The default layout can't be disabled.

## Console commands

| Command | Does |
| --- | --- |
| `setono:cms:check-routes` | Lists every entry URL that another route now matches, with its channel, locale, URL and route. Exits non-zero when it finds any, for CI and deploys. It also counts the published entries' [problems](admin.md#problems) again, so the lists and the Content badge show a URL a route added since takes. |
| `setono:cms:export <dir> [--entry=UUID]... [--content-type=CODE]... [--media-folder=UUID]... [--presets] [--all] [--zip]` | Exports ([Transfer](transfer.md#commands)). |
| `setono:cms:import <path> [--dry-run] [--publish] [--overwrite]` | Imports a folder or zip. A dry run exits with the code the real run would ([Transfer](transfer.md#commands)). |
| `setono:cms:preset:export <preset> <dir>` | Writes an editor preset, by UUID or name, to a code preset file. |
| `setono:cms:preset:validate [<path>]...` | Validates code preset files, by default in every registered directory. Exits non-zero on any error. |
| `setono:cms:bestsellers:compute [--channel=CODE]` | Recomputes bestseller scores, for every channel by default. Run it from cron. |
| `setono:cms:upgrade [--dry-run]` | Runs the upgraders over all stored data and writes it back: rows, drafts, revisions and editor presets. |
| `setono:cms:lint` | Reports stored values that don't fit their field type, blocks of unknown types and broken references, and the problems of a project's [problem kinds](#problem-kinds) that opt into it. Exits non-zero on any. |
| `setono:cms:revisions:prune` | Deletes revisions beyond `revisions.keep` per entry. |

## Fixture

The Sylius fixture `setono_cms_import` imports an export folder, or zip, and publishes everything it imported, for demo and test data. An import that refuses, such as for a conflict or a URL clash, fails the load with its reasons:

```yaml
sylius_fixtures:
    suites:
        default:
            fixtures:
                setono_cms_import:
                    options:
                        path: '%kernel.project_dir%/fixtures/cms'
```
