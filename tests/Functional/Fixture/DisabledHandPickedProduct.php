<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Problem\Fix;
use Setono\SyliusCMSPlugin\Problem\Problem;
use Setono\SyliusCMSPlugin\Problem\ReferenceProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\Severity;
use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * A project's problem kind, as a project adds one: a product that a Products block hand-picks and that's disabled, which
 * the block leaves out, a warning. It reads products beside the entry, so it says which: a product's code, which blocks
 * name it by, and whether it's enabled. A product disabled or enabled again, deleted or given another code, has the
 * entries that may name it counted again. setono:cms:lint reports it too. Only ProjectChecksKernel registers it
 */
#[AsProblemKind(lint: true)]
final readonly class DisabledHandPickedProduct implements ReferenceProblemKindInterface
{
    public const CODE = 'app_disabled_product';

    /**
     * @param ProductRepositoryInterface<ProductInterface> $products
     */
    public function __construct(
        private ProductRepositoryInterface $products,
        private EntryRepositoryInterface $entries,
    ) {
    }

    public function findIn(EntryInterface $entry): iterable
    {
        foreach ($entry->getBlockTree()->allBlocks() as $block) {
            // A Products block filled by a source holds the source, not a list of codes
            $picked = $block->fields['products'] ?? null;
            if ('products' !== $block->type || !is_array($picked) || !array_is_list($picked)) {
                continue;
            }

            /** @var list<ProductInterface> $products */
            $products = $this->products->findBy(['code' => array_values(array_filter($picked, is_string(...)))]);
            foreach ($products as $product) {
                if ($product->isEnabled()) {
                    continue;
                }

                yield new Problem(
                    self::CODE,
                    Severity::Warning,
                    $entry,
                    new TranslatableMessage('app.cms.problem.disabled_product', ['%product%' => $product->getName() ?? $product->getCode()]),
                    Fix::inBuilder($entry, $block->key),
                    $block->key,
                    'products',
                );
            }
        }
    }

    public static function getReferencedClasses(): array
    {
        return [ProductInterface::class];
    }

    /**
     * Blocks name a product by its code, and the kind reads whether it's enabled, so only a delete or a change of one of
     * those counts the entries again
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
}
