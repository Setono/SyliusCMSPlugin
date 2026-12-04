# Adding a problem kind

A problem kind is one kind of the errors and warnings the admin flags, such as a block of a type the code no longer
has. A project adds its own as a service that implements `Setono\SyliusCMSPlugin\Problem\ProblemKindInterface`. Its
problems show and count as the shipped kinds' do: in the Problems section of the entry's overview page, by the lists'
problem marker and their Needs attention filter, in the Overview's Needs attention and in the Content badge.

This guide adds a warning for a product that a Products block hand-picks and that's disabled, which the block leaves
out without a word.

## The kind

```php
// src/CMS/Problem/DisabledHandPickedProduct.php
namespace App\CMS\Problem;

use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Problem\Fix;
use Setono\SyliusCMSPlugin\Problem\Problem;
use Setono\SyliusCMSPlugin\Problem\ProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\Severity;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Symfony\Component\Translation\TranslatableMessage;

final class DisabledHandPickedProduct implements ProblemKindInterface
{
    public const CODE = 'app_disabled_product';

    /**
     * @param ProductRepositoryInterface<ProductInterface> $products
     */
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function findIn(EntryInterface $entry): iterable
    {
        foreach ($entry->getBlockTree()->allBlocks() as $block) {
            // A Products block filled by a source holds the source, not a list of codes
            $picked = $block->fields['products'] ?? null;
            if ('products' !== $block->type || !is_array($picked) || !array_is_list($picked)) {
                continue;
            }

            foreach ($this->products->findBy(['code' => $picked]) as $product) {
                if ($product->isEnabled()) {
                    continue;
                }

                yield new Problem(
                    self::CODE,
                    Severity::Warning,
                    $entry,
                    new TranslatableMessage('app.cms.problem.disabled_product', ['%product%' => $product->getName()]),
                    Fix::inBuilder($entry, $block->key),
                    $block->key,
                    'products',
                );
            }
        }
    }
}
```

- **`findIn()`** gets the entry as it's checked: in the admin its working copy, the draft when there is one. Read its
  blocks from `getBlockTree()`, whose `allBlocks()` lists every block at any depth. A block's `type`, `key`, `fields`
  and `children` are its [stored format](../spec/content-model.md#a-block): values aren't hydrated, so a hand-picked
  Products field holds product codes, and a translatable field holds a value per locale code.
- **It only reads.** It runs whenever the entry is counted, such as on every autosave, so keep it to the queries it
  needs. If it throws while an entry is counted, the error is logged and the entry keeps the counts it had.
- **A `Problem`** has the kind's code, prefixed such as `app_disabled_product`, a `Severity` (`Error` for something
  broken, `Warning` for something to look at), the entry, the message to show, and optionally where it's fixed and the
  block, field and locale it's in.
- **`Fix::inBuilder($entry, $block, $locale)`** opens the builder at the block, in the locale. `Fix::inPublishing()` and
  `Fix::inPlacements()` go to those sections of the overview page, and `new Fix($label, $route, $parameters)` to any
  admin page, such as the product's.

Autoconfiguration registers a service that implements the interface, so a class under a resource your `services.yaml`
loads needs nothing more.

## Labels

```yaml
# translations/messages.en.yaml
app:
    cms:
        problem:
            disabled_product: The Products block hand-picks "%product%", which is disabled, so it leaves it out.
setono_sylius_cms:
    # The name of the kind's group in the Overview's Needs attention, by its code
    problem_kind:
        app_disabled_product: Disabled hand-picked products
```

## Counted again when a product changes

The overview page finds an entry's problems as they are now, but the lists' marker, their Needs attention filter and
the Content badge read counts stored with each entry. Those are counted when the entry is written, and every entry again
after a deploy that adds, removes or changes a kind. This kind also reads products, so disabling one leaves the counts
stale, until it says what it reads with `ReferenceProblemKindInterface`:

```php
use Setono\SyliusCMSPlugin\Problem\ReferenceProblemKindInterface;
use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;

final class DisabledHandPickedProduct implements ReferenceProblemKindInterface
{
    /**
     * @param ProductRepositoryInterface<ProductInterface> $products
     */
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly EntryRepositoryInterface $entries,
    ) {
    }

    public static function getReferencedClasses(): array
    {
        return [ProductInterface::class];
    }

    /**
     * Blocks name a product by its code, and the kind reads whether it's enabled
     */
    public static function getReferenceFields(): array
    {
        return [ProductInterface::class => ['code', 'enabled']];
    }

    public function findEntriesReferencing(array $referenced, array $formerValues = []): iterable
    {
        $codes = $formerValues;
        foreach ($referenced as $product) {
            if ($product instanceof ProductInterface && null !== $product->getCode()) {
                $codes[] = $product->getCode();
            }
        }

        return $this->entries->findReferencing(array_values(array_unique($codes)));
    }

    // findIn() as above
}
```

- **`getReferencedClasses()`** lists the Doctrine entities it reads. They're read while the container builds, so a flush
  that writes none of them costs nothing.
- **`getReferenceFields()`** gives, by class, the fields that entries refer to its records by and the others the kind's
  problems depend on. Only a flush that deletes a product, or changes its code or whether it's enabled, counts entries
  again, so a product import that changes prices runs no query. Leave a class out to count on every write of it.
- **`findEntriesReferencing()`** gives the entries whose problems the flush may have changed. `$formerValues` holds what
  the fields held before, such as a product's former code, which content may still name.
  `EntryRepositoryInterface::findReferencing()` finds the entries whose block tree or draft holds one of the codes or
  UUIDs, whose indexed `Entries` field does in their published content, or whose own `Entry` or `Snippet` field does.
  It doesn't search the columns of a content type's other own fields, such as a `Product` field, which a kind about
  them searches itself. More entries than changed is fine: they're only counted again.

## Problems that come with time

A kind whose problems arrive with nothing written, such as a sale that ended, implements
`TimeDependentProblemKindInterface` instead. Its problems aren't stored: `getCondition()` gives a DQL condition on the
entries as of a time, which the lists and the Content badge query, and `getSeverity()` how bad they are. The overview
page still calls `findIn()`.

## Presets

A kind of problem a preset can have, code presets and editor presets alike, implements
`Setono\SyliusCMSPlugin\Problem\PresetProblemKindInterface`, whose `findIn(Preset $preset)` gives `PresetProblem`s. The
Overview's Needs attention lists them, and `Fix::onPresetsScreen($preset)` leads to an editor preset.

## In `setono:cms:lint`

The lint command reports the shipped kinds about stored content. To have it report yours too, give your kind the
`AsProblemKind` attribute with `lint: true`:

```php
use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;

#[AsProblemKind(lint: true)]
final class DisabledHandPickedProduct implements ReferenceProblemKindInterface
```

The plugin's service tags are internal, every one of them, so a kind opts in with the attribute, not with a tag.

The shipped kinds are listed in [Admin](../spec/admin.md#problems), and the contract is in
[Problem kinds](../spec/extending.md#problem-kinds). The test application's copy of this kind is
`tests/Functional/Fixture/DisabledHandPickedProduct.php`.
