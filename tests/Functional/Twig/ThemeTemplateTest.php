<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Twig;

use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ThemeTemplateKernel;
use Setono\SyliusCMSPlugin\Tests\Support\Blog;
use Setono\SyliusCMSPlugin\Tests\Support\Entries;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * cms_field() and cms_value() print an entry's fields from a template the plugin didn't render, such as a theme's,
 * with the shop's render context, as cms_card() renders there. See "Twig" in docs/spec/extending.md
 */
final class ThemeTemplateTest extends WebTestCase
{
    use Blog;
    use Entries;

    protected static function getKernelClass(): string
    {
        return ThemeTemplateKernel::class;
    }

    /**
     * @test
     */
    public function it_prints_an_entry_s_fields_from_a_template_the_plugin_did_not_render(): void
    {
        $client = self::createClient();
        $post = self::createBlogPost('Autumn <sale>', 'autumn-sale', published: true, publishedAt: new \DateTimeImmutable('2026-10-01 09:00:00', new \DateTimeZone('UTC')), excerpt: 'Everything must go');

        $crawler = $client->request('GET', '/en_US/featured-post/' . $post->getUuid());

        self::assertResponseIsSuccessful();
        self::assertSame('Autumn <sale>', $crawler->filter('.app-featured-post__title')->text());
        self::assertSame('Everything must go', $crawler->filter('.app-featured-post__excerpt')->text());
        self::assertSame('2026-10-01', $crawler->filter('.app-featured-post__date')->text());
    }
}
