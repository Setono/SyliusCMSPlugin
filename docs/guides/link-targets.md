# Adding a link target

A link target is what a link can lead to. The plugin ships `entry`, `product`, `taxon`, `media` and `url`, and editors
pick one in every Link field and in rich text. A project adds its own as a service with `#[AsLinkTarget]` that
implements `Setono\SyliusCMSPlugin\Link\LinkTargetInterface`.

This guide adds the shop's physical stores, kept outside Sylius, which editors pick by name.

```php
// src/CMS/Link/StoreLinkTarget.php
namespace App\CMS\Link;

use Setono\SyliusCMSPlugin\Attribute\AsLinkTarget;
use Setono\SyliusCMSPlugin\Link\LinkTargetInterface;
use Setono\SyliusCMSPlugin\Link\ResolvedLink;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

#[AsLinkTarget(code: 'app_store', label: 'app.cms.link_target.store')]
final class StoreLinkTarget implements LinkTargetInterface
{
    // In a real project, these come from your own repository or API
    private const STORES = ['copenhagen' => 'Copenhagen', 'aarhus' => 'Aarhus'];

    public function resolve(string $ref, RenderContext $context): ?ResolvedLink
    {
        $name = self::STORES[$ref] ?? null;

        return null === $name ? null : new ResolvedLink('app_store', $ref, sprintf('https://stores.example.com/%s', $ref), $name);
    }

    public function search(string $query, string $localeCode): iterable
    {
        foreach (self::STORES as $ref => $name) {
            if (str_contains(strtolower($name), strtolower($query))) {
                yield ['ref' => $ref, 'name' => $name, 'thumbnail' => null];
            }
        }
    }
}
```

- **The ref** is what a link stores to find its record again, such as a code or a UUID, never a URL that can change.
  Pick one that survives a [transfer](../../GLOSSARY.md#transfer) to another environment.
- **`resolve()`** turns a ref into a `ResolvedLink`: the target's code, the ref, the URL and the record's name in the
  shopper's locale, which a link with an empty label shows. Return `null` when the record is gone or the shopper may not
  see it: the link doesn't render, and the admin flags it. The `RenderContext` has the channel and the locale.
- **`search()`** answers the builder's picker, best match first, with a `ref`, a `name` and a `thumbnail` URL or `null`.
- **`translatableRef: true`** stores a ref per locale, as `url` does, for a target whose record differs by locale. The
  plugin picks the current locale's ref, through the fallback chain, so `resolve()` always gets one string.

Every link can add an anchor to its URL. Autoconfiguration registers the service. Add the label to
`translations/messages.en.yaml`:

```yaml
app:
    cms:
        link_target:
            store: Store
```

A Link field offers every target unless it lists some: `#[Link(label: '…', targets: ['url', 'app_store'])]`.

The test application's copy of this target is `tests/Application/Link/StoreLinkTarget.php`.

## Refusing refs on publish

A target whose refs editors type, with `translatableRef: true`, can refuse one that can't lead anywhere, as `url`
refuses a `javascript:` URL. Implement `Setono\SyliusCMSPlugin\Link\RefCheckingLinkTargetInterface`, here for a chat
on WhatsApp with a phone number per locale:

```php
// src/CMS/Link/WhatsAppLinkTarget.php
namespace App\CMS\Link;

use Setono\SyliusCMSPlugin\Attribute\AsLinkTarget;
use Setono\SyliusCMSPlugin\Link\RefCheckingLinkTargetInterface;
use Setono\SyliusCMSPlugin\Link\ResolvedLink;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

#[AsLinkTarget(code: 'app_whatsapp', label: 'app.cms.link_target.whatsapp', translatableRef: true)]
final class WhatsAppLinkTarget implements RefCheckingLinkTargetInterface
{
    public function resolve(string $ref, RenderContext $context): ?ResolvedLink
    {
        if (null !== $this->refError($ref)) {
            return null;
        }

        return new ResolvedLink('app_whatsapp', $ref, 'https://wa.me/' . str_replace(['+', ' '], '', $ref), $ref);
    }

    public function search(string $query, string $localeCode): iterable
    {
        return [];
    }

    public function refError(string $ref): ?string
    {
        return 1 === preg_match('/^\+[1-9][0-9]*(?: [0-9]+)*$/', $ref) ? null : 'app.cms.whatsapp.not_a_number';
    }
}
```

**`refError()`** gives a translation key in the `validators` domain, or `null` for a ref it takes. Publish refuses the
link with that message, in a Link field and in rich text, for each locale's ref. Check only the ref itself: an entry or
a record that's gone is a broken reference, which the admin flags, not something publish refuses.

## Entries and records the plugin loads

A target whose refs refer to entries, or to products, taxons or media items, can have the plugin load them, as the shipped
`entry`, `product`, `taxon` and `media` targets do: with every other reference of the block tree, one query per type,
before rendering. Implement `Setono\SyliusCMSPlugin\Link\ReferencingLinkTargetInterface`, here for a product's reviews:

```php
// src/CMS/Link/ProductReviewsLinkTarget.php
namespace App\CMS\Link;

use Setono\SyliusCMSPlugin\Attribute\AsLinkTarget;
use Setono\SyliusCMSPlugin\Field\Reference;
use Setono\SyliusCMSPlugin\Link\ReferencingLinkTargetInterface;
use Setono\SyliusCMSPlugin\Link\ResolvedLink;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsLinkTarget(code: 'app_product_reviews', label: 'app.cms.link_target.product_reviews')]
final class ProductReviewsLinkTarget implements ReferencingLinkTargetInterface
{
    /**
     * @param ProductRepositoryInterface<ProductInterface> $products
     */
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function reference(string $ref): ?Reference
    {
        // A link isn't an export's dependency
        return '' === $ref ? null : new Reference('product', $ref, false);
    }

    public function link(object $record, string $ref, RenderContext $context): ?ResolvedLink
    {
        if (!$record instanceof ProductInterface) {
            return null;
        }

        $translation = $record->getTranslation($context->localeCode);
        if (null === $translation->getSlug()) {
            return null;
        }

        $url = $this->urlGenerator->generate('sylius_shop_product_review_index', ['slug' => $translation->getSlug(), '_locale' => $context->localeCode]);

        return new ResolvedLink('app_product_reviews', $ref, $url, (string) $translation->getName());
    }

    public function resolve(string $ref, RenderContext $context): ?ResolvedLink
    {
        $product = $this->products->findOneByChannelAndCode($context->channel, $ref);

        return null === $product ? null : $this->link($product, $ref, $context);
    }

    public function search(string $query, string $localeCode): iterable
    {
        foreach ($this->products->findByNamePart($query, $localeCode, 10) as $product) {
            yield ['ref' => (string) $product->getCode(), 'name' => (string) $product->getName(), 'thumbnail' => null];
        }
    }
}
```

- **`reference()`** says which record the ref refers to. The Link and rich text field types list it with the block
  tree's other references, so the product loads once for the page, and the admin flags a link to a product that was
  deleted as a broken reference.
- **`link()`** builds the link from the record loaded for the shopper. It isn't called when none was, because the
  product was deleted or the shopper may not see it, and the link doesn't render.
- **`resolve()`** loads the one record itself, for code that has only the ref. Links in content don't call it.

Both targets are in the test application's tests: `tests/Functional/Fixture/WhatsAppLinkTarget.php` and
`ProductReviewsLinkTarget.php`. The full contract is in [Link targets](../spec/extending.md#link-targets).
