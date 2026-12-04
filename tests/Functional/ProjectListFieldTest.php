<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional;

use Setono\SyliusCMSPlugin\Json\CanonicalJson;
use Setono\SyliusCMSPlugin\Problem\ProblemCount;
use Setono\SyliusCMSPlugin\Publishing\InvalidEntryException;
use Setono\SyliusCMSPlugin\Tests\Application\Entity\Brand;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ProjectListFieldKernel;
use Setono\SyliusCMSPlugin\Tests\Support\CommandOutput;
use Setono\SyliusCMSPlugin\Tests\Support\Entries;
use Setono\SyliusCMSPlugin\Tests\Support\OverviewProblems;
use Setono\SyliusCMSPlugin\Tests\Support\TemporaryDirectory;
use Setono\SyliusCMSPlugin\Tree\StoredBlock;
use Setono\SyliusCMSPlugin\Validation\ValidationError;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A project's list field of its own records, the test application's brands, which extends ListField: its reference
 * type loader loads the hand-picked brands wherever the plugin loads references, a snippet's tree inside a page too, a
 * source that lists brands fills it, and publish holds it to its max and sources options as it holds the shipped list
 * fields. A brand that's deleted, or given another code, is a broken reference, flagged and counted as a deleted
 * product is, setono:cms:lint reports one that's gone, and an import lists one the target lacks. See "A list field of a
 * project's records" and "Reference types" in docs/spec/extending.md
 */
final class ProjectListFieldTest extends WebTestCase
{
    use CommandOutput;
    use Entries;
    use TemporaryDirectory;

    private const BRANDS = '0193a5be-0000-7000-8000-0000000000e1';

    private const OTHER = '0193a5be-0000-7000-8000-0000000000e2';

    private const SNIPPET = '0193a5be-0000-7000-8000-0000000000e3';

    protected static function getKernelClass(): string
    {
        return ProjectListFieldKernel::class;
    }

    /**
     * @test
     */
    public function it_shows_the_hand_picked_records_its_loader_loads_in_the_editors_order_leaving_out_the_others(): void
    {
        $client = self::createClient();
        self::createBrands(['ACME' => 'Acme', 'UMBRELLA' => 'Umbrella'], disabled: ['INITECH' => 'Initech']);
        self::createPageWithBlocks('Brands', 'brands', [self::favouriteBrands(self::BRANDS, ['UMBRELLA', 'GONE', 'INITECH', 'ACME'])], published: true);

        $crawler = $client->request('GET', '/en_US/brands');

        self::assertResponseIsSuccessful();
        self::assertSame(['Umbrella', 'Acme'], self::names($crawler));
    }

    /**
     * The references of a snippet's tree load with the page's, through the same loaders
     *
     * @test
     */
    public function it_shows_the_hand_picked_records_inside_a_snippet_that_a_snippet_block_shows(): void
    {
        $client = self::createClient();
        self::createBrands(['ACME' => 'Acme', 'GLOBEX' => 'Globex']);
        $snippet = self::createSnippet('Our brands', [self::favouriteBrands(self::BRANDS, ['GLOBEX', 'ACME'])], published: true);
        self::createPageWithBlocks('Brands', 'brands', [new StoredBlock(self::SNIPPET, 'snippet', 1, fields: ['snippet' => $snippet->getUuid()])], published: true);

        $crawler = $client->request('GET', '/en_US/brands');

        self::assertResponseIsSuccessful();
        self::assertSame(['Globex', 'Acme'], self::names($crawler));
    }

    /**
     * @test
     */
    public function it_shows_the_first_limit_records_a_source_of_them_lists(): void
    {
        $client = self::createClient();
        self::createBrands(['UMBRELLA' => 'Umbrella', 'GLOBEX' => 'Globex', 'ACME' => 'Acme'], disabled: ['AAA' => 'Aaa']);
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
        self::createBrands(['ACME' => 'Acme', 'GLOBEX' => 'Globex', 'INITECH' => 'Initech', 'UMBRELLA' => 'Umbrella']);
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
     * @test
     */
    public function it_flags_a_hand_picked_record_that_was_deleted_on_the_entry_overview_counting_the_entry_again_at_once(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');
        [$acme] = self::createBrands(['ACME' => 'Acme', 'GLOBEX' => 'Globex']);
        $page = self::createPageWithBlocks('Brands', 'brands', [self::favouriteBrands(self::BRANDS, ['ACME', 'GLOBEX'])], published: true);
        $other = self::createPageWithBlocks('Other brands', 'other-brands', [self::favouriteBrands(self::BRANDS, ['GLOBEX'])], published: true);
        self::assertEquals(new ProblemCount(), self::storedCount($page));

        self::entityManager()->remove($acme);
        self::entityManager()->flush();

        self::assertEquals(new ProblemCount(1, 0), self::storedCount($page), 'Deleting the brand counts the entries that name it again');
        self::assertEquals(new ProblemCount(), self::storedCount($other));
        self::assertSame(
            [['broken_reference', 'error', self::BRANDS, 'Brands in the Favourite brands block refers to a brand that was deleted, so it isn\'t shown.']],
            OverviewProblems::listedOn($client->request('GET', '/admin/cms/entry/' . $page->getUuid()), 'kind', 'severity', 'block', 'description'),
        );
    }

    /**
     * Entries name a brand by its code, so one given another code leaves the entries that named it with a broken
     * reference, which they're counted again for
     *
     * @test
     */
    public function it_counts_the_entries_that_name_a_records_former_code_again_when_its_code_changes(): void
    {
        self::bootKernel();
        [$acme] = self::createBrands(['ACME' => 'Acme']);
        $page = self::createPageWithBlocks('Brands', 'brands', [self::favouriteBrands(self::BRANDS, ['ACME'])], published: true);
        self::assertEquals(new ProblemCount(), self::storedCount($page));

        $acme->setCode('ACME_CORP');
        self::entityManager()->flush();

        self::assertEquals(new ProblemCount(1, 0), self::storedCount($page));
    }

    /**
     * A broken reference to a project's record is a problem of the stored content, which lint reports
     *
     * @test
     */
    public function it_has_setono_cms_lint_report_a_hand_picked_record_that_is_gone(): void
    {
        $kernel = self::bootKernel();
        self::createBrands(['ACME' => 'Acme']);
        $page = self::createPageWithBlocks('Brands', 'brands', [self::favouriteBrands(self::BRANDS, ['ACME', 'GONE'])], published: true);

        $tester = new CommandTester((new Application($kernel))->find('setono:cms:lint'));
        $tester->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString(
            sprintf('%s published %s brands Brands in the Favourite brands block refers to a brand that was deleted, so it isn\'t shown.', $page->getUuid(), self::BRANDS),
            self::display($tester),
        );
    }

    /**
     * An export leaves a project's references as they are, and the target's loader tells which resolve
     *
     * @test
     */
    public function it_lists_a_hand_picked_record_the_target_lacks_among_the_references_an_import_does_not_resolve(): void
    {
        $kernel = self::bootKernel();
        self::createBrands(['ACME' => 'Acme']);
        $page = self::createPageWithBlocks('Brands', 'brands', [self::favouriteBrands(self::BRANDS, ['ACME'])], published: true);
        $export = $this->temporaryDirectory() . '/export';
        self::assertSame(Command::SUCCESS, (new CommandTester((new Application($kernel))->find('setono:cms:export')))->execute(['dir' => $export, '--entry' => [$page->getUuid()]]));
        $path = sprintf('%s/entries/%s.json', $export, $page->getUuid());
        /** @var array{entry: array{tree: array{blocks: list<array{fields: array<string, mixed>}>}}} $file */
        $file = CanonicalJson::decode((string) file_get_contents($path));
        $file['entry']['tree']['blocks'][0]['fields']['brands'] = ['ACME', 'GONE'];
        file_put_contents($path, CanonicalJson::encodeFile($file));

        $tester = new CommandTester((new Application($kernel))->find('setono:cms:import'));
        $tester->execute(['path' => $export, '--dry-run' => true, '--overwrite' => true], ['decorated' => false]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('Brands: app brand "GONE"', self::display($tester));
        self::assertStringNotContainsString('"ACME"', self::display($tester));
    }

    /**
     * @param array<string, string> $enabled names by code
     * @param array<string, string> $disabled names by code
     *
     * @return list<Brand>
     */
    private static function createBrands(array $enabled, array $disabled = []): array
    {
        $brands = [];
        foreach ([[$enabled, true], [$disabled, false]] as [$names, $isEnabled]) {
            foreach ($names as $code => $name) {
                $brands[] = $brand = new Brand($code, $name, $isEnabled);
                self::entityManager()->persist($brand);
            }
        }
        self::entityManager()->flush();

        return $brands;
    }

    /**
     * @param list<string>|array<string, mixed> $brands
     */
    private static function favouriteBrands(string $key, array $brands): StoredBlock
    {
        return new StoredBlock($key, 'app_favourite_brands', 1, fields: ['brands' => $brands]);
    }

    /**
     * The names of the brands the block shows, in its order
     *
     * @return array<mixed>
     */
    private static function names(Crawler $crawler): array
    {
        return $crawler->filter('.app-favourite-brands__name')->each(static fn (Crawler $name): string => $name->text());
    }
}
