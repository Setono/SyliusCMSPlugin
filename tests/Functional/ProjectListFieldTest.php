<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional;

use Setono\SyliusCMSPlugin\Publishing\InvalidEntryException;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ProjectListFieldKernel;
use Setono\SyliusCMSPlugin\Tests\Support\Entries;
use Setono\SyliusCMSPlugin\Tree\StoredBlock;
use Setono\SyliusCMSPlugin\Validation\ValidationError;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A project's list field of its own records, brands, which extends ListField: hand-picked brands come from the reference
 * map its decorator of the reference loader fills, a source that lists brands fills it, and publish holds it to its max
 * and sources options as it holds the shipped list fields. See "A list field of a project's records" in
 * docs/spec/extending.md
 */
final class ProjectListFieldTest extends WebTestCase
{
    use Entries;

    private const BRANDS = '0193a5be-0000-7000-8000-0000000000e1';

    private const OTHER = '0193a5be-0000-7000-8000-0000000000e2';

    protected static function getKernelClass(): string
    {
        return ProjectListFieldKernel::class;
    }

    /**
     * @test
     */
    public function it_shows_the_hand_picked_records_in_the_editors_order_leaving_out_one_the_project_does_not_load(): void
    {
        $client = self::createClient();
        self::createPageWithBlocks('Brands', 'brands', [self::favouriteBrands(self::BRANDS, ['UMBRELLA', 'GONE', 'ACME'])], published: true);

        $crawler = $client->request('GET', '/en_US/brands');

        self::assertResponseIsSuccessful();
        self::assertSame(['Umbrella', 'Acme'], self::names($crawler));
    }

    /**
     * @test
     */
    public function it_shows_the_first_limit_records_a_source_of_them_lists(): void
    {
        $client = self::createClient();
        self::createPageWithBlocks('Brands', 'brands', [
            self::favouriteBrands(self::BRANDS, ['$source' => 'app_all_brands', '$params' => [], '$limit' => 2]),
        ], published: true);

        $crawler = $client->request('GET', '/en_US/brands');

        self::assertResponseIsSuccessful();
        self::assertSame(['Acme', 'Globex'], self::names($crawler));
    }

    /**
     * @test
     */
    public function it_refuses_to_publish_more_records_than_its_max_and_a_source_its_sources_option_does_not_allow(): void
    {
        self::bootKernel();
        $page = self::createPageWithBlocks('Brands', 'brands', [
            self::favouriteBrands(self::BRANDS, ['ACME', 'GLOBEX', 'INITECH', 'UMBRELLA']),
            self::favouriteBrands(self::OTHER, ['$source' => 'newest_products', '$params' => [], '$limit' => 2]),
        ]);

        try {
            self::publishEntry($page);
            self::fail('Publish refuses the brands');
        } catch (InvalidEntryException $exception) {
            self::assertSame([
                [self::BRANDS, 'brands', 'This list has too many items. It should have 3 items or less.'],
                [self::OTHER, 'brands', 'Newest can\'t fill this list. Pick its items by hand, or another source.'],
            ], array_map(static fn (ValidationError $error): array => [$error->block, $error->field, $error->message], $exception->errors));
        }
    }

    /**
     * @param list<string>|array<string, mixed> $brands
     */
    private static function favouriteBrands(string $key, array $brands): StoredBlock
    {
        return new StoredBlock($key, 'app_favourite_brands', 1, fields: ['brands' => $brands]);
    }

    /**
     * @return list<string>
     */
    private static function names(Crawler $crawler): array
    {
        return array_values($crawler->filter('.app-favourite-brands__name')->each(static fn (Crawler $name): string => $name->text()));
    }
}
