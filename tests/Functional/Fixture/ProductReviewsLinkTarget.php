<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsLinkTarget;
use Setono\SyliusCMSPlugin\Field\Reference;
use Setono\SyliusCMSPlugin\Link\ReferencingLinkTargetInterface;
use Setono\SyliusCMSPlugin\Link\ResolvedLink;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A project's link target to records the plugin loads before rendering, as a project adds one: the reviews of a product,
 * by its code. The plugin loads the products its links refer to with the tree's other products, in one query, and
 * builds each link from the product it loaded for the shopper, and the admin flags a link to a product that was deleted.
 * Only ProjectChecksKernel registers it
 */
#[AsLinkTarget(code: 'app_product_reviews', label: 'app.cms.link_target.product_reviews')]
final readonly class ProductReviewsLinkTarget implements ReferencingLinkTargetInterface
{
    /**
     * @param ProductRepositoryInterface<ProductInterface> $products
     */
    public function __construct(
        private ProductRepositoryInterface $products,
        private UrlGeneratorInterface $urlGenerator,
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
        $slug = $translation->getSlug();
        if (null === $slug) {
            return null;
        }

        return new ResolvedLink(
            'app_product_reviews',
            $ref,
            $this->urlGenerator->generate('sylius_shop_product_review_index', ['slug' => $slug, '_locale' => $context->localeCode]),
            (string) $translation->getName(),
        );
    }

    /**
     * Loads the one product itself, for a caller that has only the ref
     */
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
