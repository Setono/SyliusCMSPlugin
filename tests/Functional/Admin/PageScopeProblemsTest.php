<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Admin;

use Setono\SyliusCMSPlugin\Model\PlacementInterface;
use Setono\SyliusCMSPlugin\Problem\ProblemCount;
use Setono\SyliusCMSPlugin\Problem\ProblemCountFingerprintInterface;
use Setono\SyliusCMSPlugin\Query\ProblemCountsQueryInterface;
use Setono\SyliusCMSPlugin\Tests\Support\Catalog;
use Setono\SyliusCMSPlugin\Tests\Support\Entries;
use Setono\SyliusCMSPlugin\Tests\Support\Placements;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A placement's page scope that names a deleted product, taxon, entry, media item, channel, locale or customer group
 * is a broken reference on its snippet, counted with its problems, and counted again when what it names is deleted or
 * given another code, or the placement is saved. See "Deleted records in conditions" in docs/spec/targeting.md and
 * "Problems" in docs/spec/admin.md
 */
final class PageScopeProblemsTest extends WebTestCase
{
    use Catalog;
    use Entries;
    use Placements;

    /**
     * @test
     */
    public function it_counts_a_snippet_whose_page_scope_names_a_deleted_product_and_taxon_again_and_editing_the_page_scope_clears_it(): void
    {
        self::bootKernel();
        $mug = self::createProduct('MUG', 'Mug');
        self::createProduct('CAP', 'Cap');
        $hats = self::createTaxon('HATS', 'Hats');
        $snippet = self::createSnippet('Free returns', published: true);
        $placement = self::place($snippet, 'product.after_price');
        self::scope($placement, [self::products(['MUG', 'CAP'], negate: true), self::productInTaxon(['HATS'])]);
        $other = self::createSnippet('Size guide', published: true);
        self::scope(self::place($other, 'product.after_price'), [self::products(['CAP'])]);
        self::query()->store([(int) $other->getId() => new ProblemCount(5, 4)], self::fingerprint());
        self::assertEquals(new ProblemCount(), self::storedCount($snippet));

        self::delete($hats);
        self::assertEquals(new ProblemCount(1, 0), self::storedCount($snippet));

        self::delete($mug);
        self::assertEquals(new ProblemCount(2, 0), self::storedCount($snippet));
        self::assertEquals(new ProblemCount(5, 4), self::storedCount($other), 'A snippet whose placements name neither isn\'t counted again');

        // Saving the placement counts its snippet again. The deleted product's variant is dropped from memory first
        self::entityManager()->clear();
        self::scope(self::reloaded($placement), [self::products(['CAP'], negate: true)]);
        self::assertEquals(new ProblemCount(), self::storedCount($snippet));
    }

    /**
     * A snippet still names the product by its former code
     *
     * @test
     */
    public function it_counts_a_snippet_whose_page_scope_names_a_product_again_when_the_product_gets_another_code(): void
    {
        self::bootKernel();
        $cap = self::createProduct('CAP', 'Cap');
        $snippet = self::createSnippet('Free returns', published: true);
        self::scope(self::place($snippet, 'product.after_price'), [self::products(['CAP'])]);
        self::assertEquals(new ProblemCount(), self::storedCount($snippet));

        $cap->setCode('BASEBALL_CAP');
        self::entityManager()->flush();

        self::assertEquals(new ProblemCount(1, 0), self::storedCount($snippet));
    }

    /**
     * @test
     */
    public function it_lists_the_broken_references_in_page_scopes_as_errors_on_the_snippet_s_overview_page_fixed_in_the_placements_section(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');
        $snippet = self::createSnippet('Free returns', published: true);
        self::scope(self::place($snippet, 'product.after_price'), [self::products(['HAT']), self::productInTaxon(['HATS'])]);
        self::scope(self::place($snippet, 'taxon.header'), [['kind' => 'taxon', 'negate' => true, 'params' => ['taxons' => ['HATS']]]]);

        $crawler = $client->request('GET', sprintf('/admin/cms/entry/%s', $snippet->getUuid()));

        self::assertResponseIsSuccessful();
        $fix = sprintf('/admin/cms/entry/%s#cms-section-placements', $snippet->getUuid());
        self::assertSame(
            [
                ['broken_page_scope_reference', 'error', 'Products in the page scope of the placement in "Product page: under the price" refers to a product that was deleted, so the condition no longer counts it.', $fix],
                ['broken_page_scope_reference', 'error', 'Taxons in the page scope of the placement in "Product page: under the price" refers to a taxon that was deleted, so the condition no longer counts it.', $fix],
                ['broken_page_scope_reference', 'error', 'Taxons in the page scope of the placement in "Taxon page: the header" refers to a taxon that was deleted, so the condition no longer counts it.', $fix],
            ],
            $crawler->filter('[data-section="problems"] [data-problem]')->each(static fn (Crawler $problem): array => [
                $problem->attr('data-problem'),
                $problem->attr('data-severity'),
                $problem->filter('.description')->text(),
                $problem->selectLink('Go to Placements')->attr('href'),
            ]),
        );
    }

    /**
     * @param list<string> $products product codes
     *
     * @return array<string, mixed>
     */
    private static function products(array $products, bool $negate = false): array
    {
        return ['kind' => 'product', 'negate' => $negate, 'params' => ['products' => $products]];
    }

    private static function reloaded(PlacementInterface $placement): PlacementInterface
    {
        $reloaded = self::placements()->findOneByUuid($placement->getUuid());
        self::assertNotNull($reloaded);

        return $reloaded;
    }

    private static function delete(object $record): void
    {
        self::entityManager()->remove($record);
        self::entityManager()->flush();
    }

    private static function query(): ProblemCountsQueryInterface
    {
        /** @var ProblemCountsQueryInterface $query */
        $query = self::getContainer()->get(ProblemCountsQueryInterface::class);

        return $query;
    }

    private static function fingerprint(): string
    {
        /** @var ProblemCountFingerprintInterface $fingerprint */
        $fingerprint = self::getContainer()->get(ProblemCountFingerprintInterface::class);

        return $fingerprint->get();
    }
}
