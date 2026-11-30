<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Link;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusCMSPlugin\Field\Reference;
use Setono\SyliusCMSPlugin\Link\LinkResolver;
use Setono\SyliusCMSPlugin\Link\ResolvedLink;
use Setono\SyliusCMSPlugin\Rendering\ReferenceMap;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ProductReviewsLinkTarget;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\WhatsAppLinkTarget;
use Setono\SyliusCMSPlugin\Tests\Support\Links;
use Setono\SyliusCMSPlugin\Tests\Support\Rendering;
use Setono\SyliusCMSPlugin\Tests\Unit\Link\Fixture\StoreLinkTarget;
use Sylius\Component\Core\Model\Product;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A project's link target takes part in what the plugin does with links through two optional interfaces: one that
 * refuses some refs on publish, and one whose refs refer to records the plugin loads before rendering. See "Link
 * targets" in docs/spec/extending.md
 */
final class LinkResolverTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @test
     */
    public function it_gives_why_a_project_link_target_refuses_a_ref(): void
    {
        $resolver = $this->resolver();

        self::assertSame('app.cms.whatsapp.not_a_number', $resolver->refError('app_whatsapp', 'call us'));
        self::assertNull($resolver->refError('app_whatsapp', '+45 12 34 56 78'));
    }

    /**
     * @test
     */
    public function it_takes_any_ref_of_a_link_target_that_does_not_check_its_refs_or_that_the_code_no_longer_has(): void
    {
        $resolver = $this->resolver();

        self::assertNull($resolver->refError('app_store', 'anything at all'));
        self::assertNull($resolver->refError('removed', 'anything at all'));
    }

    /**
     * @test
     */
    public function it_gives_the_record_a_project_link_targets_ref_refers_to(): void
    {
        $resolver = $this->resolver();

        self::assertEquals(new Reference('product', 'MUG', false), $resolver->reference('app_product_reviews', 'MUG'));
        self::assertNull($resolver->reference('app_product_reviews', ''));
        self::assertNull($resolver->reference('app_store', 'copenhagen'), 'A target that refers to no records');
        self::assertNull($resolver->reference('removed', 'MUG'));
    }

    /**
     * The record was loaded before rendering, with every other reference of the tree, so it's never loaded again
     *
     * @test
     */
    public function it_builds_a_project_link_targets_link_from_the_record_loaded_before_rendering(): void
    {
        $mug = new Product();
        $mug->setCurrentLocale('en_US');
        $mug->setFallbackLocale('en_US');
        $mug->setCode('MUG');
        $mug->setName('Mug');
        $mug->setSlug('mug');
        $context = Rendering::hydrationContext(references: (new ReferenceMap())->with('product', ['MUG' => $mug]));

        self::assertEquals(
            new ResolvedLink('app_product_reviews', 'MUG', '/en_US/products/mug/reviews/#latest', 'Mug'),
            $this->resolver()->resolve('app_product_reviews', 'MUG', 'latest', $context),
        );
    }

    /**
     * The product was deleted, or the shopper may not see it: the link isn't rendered
     *
     * @test
     */
    public function it_resolves_no_link_of_a_project_link_target_whose_record_was_not_loaded(): void
    {
        self::assertNull($this->resolver()->resolve('app_product_reviews', 'MUG', null, Rendering::hydrationContext()));
    }

    /**
     * @test
     */
    public function it_resolves_a_link_of_a_link_target_that_refers_to_no_records_through_the_target(): void
    {
        self::assertEquals(
            new ResolvedLink('app_whatsapp', '+45 12 34 56 78', 'https://wa.me/4512345678', '+45 12 34 56 78'),
            $this->resolver()->resolve('app_whatsapp', '+45 12 34 56 78', null, Rendering::hydrationContext()),
        );
        self::assertNull($this->resolver()->resolve('removed', 'MUG', null, Rendering::hydrationContext()));
    }

    private function resolver(): LinkResolver
    {
        $products = $this->prophesize(ProductRepositoryInterface::class);
        $urlGenerator = $this->prophesize(UrlGeneratorInterface::class);
        $urlGenerator->generate('sylius_shop_product_review_index', ['slug' => 'mug', '_locale' => 'en_US'])->willReturn('/en_US/products/mug/reviews/');

        return new LinkResolver(Links::registry([
            'app_whatsapp' => new WhatsAppLinkTarget(),
            'app_product_reviews' => new ProductReviewsLinkTarget($products->reveal(), $urlGenerator->reveal()),
            'app_store' => new StoreLinkTarget(),
        ]));
    }
}
