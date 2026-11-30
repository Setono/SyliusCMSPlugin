<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Query;

use Setono\SyliusCMSPlugin\Profiler\CMSDataCollector;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\DecoratedVisibleEntriesKernel;
use Setono\SyliusCMSPlugin\Tests\Support\Entries;
use Setono\SyliusCMSPlugin\Tests\Support\Placements;
use Setono\SyliusCMSPlugin\Tests\Unit\Query\Fixture\HiddenEntriesQuery;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Profiler\Profile;

/**
 * A project decorates the visible entries query with createQueryBuilder() alone, as "Sources" in docs/spec/extending.md
 * promises it: the shop shows what the decorator lets through, and the profiler panel still says why a placement's
 * snippet isn't visible, from the plugin's own rules. See "Profiler panel" in docs/spec/rendering.md
 */
final class DecoratedVisibleEntriesQueryTest extends WebTestCase
{
    use Entries;
    use Placements;

    protected static function getKernelClass(): string
    {
        return DecoratedVisibleEntriesKernel::class;
    }

    /**
     * @test
     */
    public function it_shows_the_snippets_a_project_s_decorator_of_the_visible_entries_query_lets_through(): void
    {
        $client = self::createClient();
        self::place(self::createSnippet('Free shipping', [self::heading('0193a5be-0000-7000-8000-000000000001', 'Free shipping')], published: true), 'shop.footer');
        $hidden = self::place(self::createSnippet('Winter sale', [self::heading('0193a5be-0000-7000-8000-000000000002', 'Winter sale')], published: true), 'shop.footer');
        self::decorator()->hide($hidden->getSnippet()->getUuid());

        $crawler = $client->request('GET', '/en_US/');

        self::assertResponseIsSuccessful();
        self::assertSame(['Free shipping'], $crawler->filter('.cms-slot--shop-footer .cms-heading')->each(static fn (Crawler $heading): string => $heading->text()));
    }

    /**
     * The decorator has no say in the reasons, so a snippet only it hides has none
     *
     * @test
     */
    public function it_still_says_in_the_profiler_panel_why_a_placement_s_snippet_is_not_visible(): void
    {
        $client = self::createClient();
        $shown = self::place(self::createSnippet('Free shipping', [self::heading('0193a5be-0000-7000-8000-000000000001', 'Free shipping')], published: true), 'shop.footer');
        $draft = self::place(self::createSnippet('Draft', [self::heading('0193a5be-0000-7000-8000-000000000002', 'Draft')]), 'shop.footer');
        $hidden = self::place(self::createSnippet('Winter sale', [self::heading('0193a5be-0000-7000-8000-000000000003', 'Winter sale')], published: true), 'shop.footer');
        self::decorator()->hide($hidden->getSnippet()->getUuid());

        $client->enableProfiler();
        $client->request('GET', '/en_US/');

        self::assertResponseIsSuccessful();
        $profile = $client->getProfile();
        self::assertInstanceOf(Profile::class, $profile);
        $collector = $profile->getCollector(CMSDataCollector::NAME);
        self::assertInstanceOf(CMSDataCollector::class, $collector);
        $footer = array_values(array_filter($collector->getSlots(), static fn (array $slot): bool => 'shop.footer' === $slot['identifier']))[0] ?? null;
        self::assertNotNull($footer);
        self::assertSame([
            [$shown->getUuid(), 'Free shipping', 'wins', null],
            [$draft->getUuid(), 'Draft', 'snippet_not_visible', 'not_published'],
            [$hidden->getUuid(), 'Winter sale', 'snippet_not_visible', null],
        ], array_map(static fn (array $candidate): array => [$candidate['placement'], $candidate['title'], $candidate['outcome'], $candidate['reason']], $footer['candidates'] ?? []));
    }

    private static function decorator(): HiddenEntriesQuery
    {
        $decorator = self::getContainer()->get(HiddenEntriesQuery::class);
        self::assertInstanceOf(HiddenEntriesQuery::class, $decorator);

        return $decorator;
    }
}
