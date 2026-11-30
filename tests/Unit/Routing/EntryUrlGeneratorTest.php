<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusCMSPlugin\Model\Page;
use Setono\SyliusCMSPlugin\Model\PageTranslation;
use Setono\SyliusCMSPlugin\Registry\ContentTypeRegistry;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Setono\SyliusCMSPlugin\Routing\EntryUrlGenerator;
use Setono\SyliusCMSPlugin\Seo\CanonicalUrlGenerator;
use Setono\SyliusCMSPlugin\Tests\Support\Rendering;
use Setono\SyliusCMSPlugin\Tests\Unit\Registry\Fixture\Recipe;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * An entry's URL in PHP, as cms_url() gives it: its path in the render context's channel and locale while the shopper
 * may see it there. See "Integrating" in docs/spec/extending.md
 */
final class EntryUrlGeneratorTest extends TestCase
{
    use ProphecyTrait;

    /** @var array<string, object> the entries the shopper may see, by UUID */
    private array $visible = [];

    /**
     * @test
     */
    public function it_is_the_path_of_an_entry_the_shopper_may_see_in_the_context_s_locale(): void
    {
        $page = $this->visible(self::page(['en_US' => 'about-us', 'da_DK' => 'om-os']));

        self::assertSame('/en_US/about-us', $this->generator()->generate($page, Rendering::context()));
        self::assertSame('/da_DK/om-os', $this->generator()->generate($page, Rendering::context(localeCode: 'da_DK')));
    }

    /**
     * A sitemap or an SEO plugin asks for the absolute URL
     *
     * @test
     */
    public function it_is_the_absolute_url_when_asked_for_one(): void
    {
        $page = $this->visible(self::page(['en_US' => 'about-us']));

        self::assertSame('https://shop.example/en_US/about-us', $this->generator()->generate($page, Rendering::context(), UrlGeneratorInterface::ABSOLUTE_URL));
    }

    /**
     * @test
     */
    public function it_is_null_for_an_entry_the_shopper_may_not_see(): void
    {
        $page = self::page(['en_US' => 'about-us']);

        self::assertNull($this->generator()->generate($page, Rendering::context()));
        self::assertNull($this->generator()->generate($page, Rendering::context(), UrlGeneratorInterface::ABSOLUTE_URL));
    }

    /**
     * @test
     */
    public function it_is_null_for_an_entry_of_a_content_type_without_a_url_of_its_own(): void
    {
        $recipe = new Recipe();
        $recipe->setCurrentLocale('en_US');
        $recipe->setSlug('pancakes');

        self::assertNull($this->generator()->generate($this->visible($recipe), Rendering::context()));
    }

    /**
     * The URL shoppers reach the entry at is its published one, so a working copy with a changed slug, as the builder's
     * preview renders, still leads there
     *
     * @test
     */
    public function it_is_the_url_of_the_entry_as_published_for_a_working_copy(): void
    {
        $page = $this->visible(self::page(['en_US' => 'about-us']));
        $workingCopy = clone $page;
        $workingCopy->setCurrentLocale('en_US');
        $workingCopy->setSlug('about-the-team');

        self::assertSame('/en_US/about-us', $this->generator()->generate($workingCopy, Rendering::context()));
    }

    /**
     * @template T of Page|Recipe
     *
     * @param T $entry
     *
     * @return T
     */
    private function visible(Page|Recipe $entry): Page|Recipe
    {
        $this->visible[$entry->getUuid()] = $entry;

        return $entry;
    }

    private function generator(): EntryUrlGenerator
    {
        // Prophecy binds the promise to the double, so the entries are reached through a reference
        $visible = &$this->visible;
        $entries = $this->prophesize(ReferenceTypeLoaderInterface::class);
        $entries->load(Argument::type('array'), Argument::type(RenderContext::class))->will(static function (array $arguments) use (&$visible): array {
            /** @var list<string> $uuids */
            $uuids = $arguments[0];

            return array_intersect_key($visible, array_flip($uuids));
        });

        $routes = new RouteCollection();
        $routes->add('setono_sylius_cms_shop_entry', new Route('/{_locale}/{path}', requirements: ['path' => '.+(?<!/)']));

        return new EntryUrlGenerator($entries->reveal(), new CanonicalUrlGenerator(
            new ContentTypeRegistry([
                'page' => ['model' => Page::class, 'translation' => PageTranslation::class, 'resource' => 'setono_sylius_cms.page'],
                'recipe' => ['model' => Recipe::class, 'translation' => null, 'resource' => 'app.recipe'],
            ]),
            new UrlGenerator($routes, new RequestContext(host: 'shop.example', scheme: 'https')),
        ));
    }

    /**
     * @param array<string, string> $slugs by locale
     */
    private static function page(array $slugs): Page
    {
        $page = new Page();
        foreach ($slugs as $locale => $slug) {
            $translation = new PageTranslation();
            $translation->setLocale($locale);
            $translation->setTitle('Title');
            $translation->setSlug($slug);
            $page->addTranslation($translation);
        }

        return $page;
    }
}
