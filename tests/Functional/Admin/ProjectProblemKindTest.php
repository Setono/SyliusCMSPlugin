<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Admin;

use Setono\SyliusCMSPlugin\Problem\ProblemCount;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ProjectChecksKernel;
use Setono\SyliusCMSPlugin\Tests\Support\Catalog;
use Setono\SyliusCMSPlugin\Tests\Support\Entries;
use Setono\SyliusCMSPlugin\Tree\StoredBlock;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A project's own problem kind, registered by autoconfiguration (ProjectChecksKernel's DisabledHandPickedProduct): its
 * problems are counted with the entry's and listed on its overview page, and counted again when a product it reads is
 * written. See "Problem kinds" in docs/spec/extending.md and "Problems" in docs/spec/admin.md
 */
final class ProjectProblemKindTest extends WebTestCase
{
    use Catalog;
    use Entries;

    private const PRODUCTS = '0193a5be-6f1c-7d2e-9b41-6a8f0c2d3e50';

    protected static function getKernelClass(): string
    {
        return ProjectChecksKernel::class;
    }

    /**
     * @test
     */
    public function it_lists_a_problem_of_a_project_kind_on_the_entry_overview_and_counts_it_in_the_lists(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');
        self::createProduct('MUG', 'Mug', enabled: false);
        $page = self::createPageWithBlocks('Gifts', 'gifts', [self::handPicked('MUG')], published: true);

        $crawler = $client->request('GET', sprintf('/admin/cms/entry/%s', $page->getUuid()));

        self::assertResponseIsSuccessful();
        self::assertSame(
            [['app_disabled_product', 'warning', self::PRODUCTS, 'The Products block hand-picks "Mug", which is disabled, so it leaves it out.', sprintf('/admin/cms/entry/%s/builder?block=%s', $page->getUuid(), self::PRODUCTS)]],
            $crawler->filter('[data-section="problems"] [data-problem]')->each(static fn (Crawler $problem): array => [
                $problem->attr('data-problem'),
                $problem->attr('data-severity'),
                $problem->attr('data-block'),
                $problem->filter('.description')->text(),
                $problem->selectLink('Fix in builder')->attr('href'),
            ]),
        );

        $marker = $client->request('GET', '/admin/cms/entries/page')->filter('[data-column="problems"] a');
        self::assertSame(['1', 'No errors, 1 warning'], [trim($marker->text()), $marker->attr('title')]);
    }

    /**
     * Needs attention names the group of a project's kind by setono_sylius_cms.problem_kind.<code>, which the project
     * translates
     *
     * @test
     */
    public function it_groups_the_problems_of_a_project_kind_under_its_name_in_needs_attention(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');
        self::createProduct('MUG', 'Mug', enabled: false);
        $page = self::createPageWithBlocks('Gifts', 'gifts', [self::handPicked('MUG')], published: true);

        $panel = $client->request('GET', '/admin/cms')->filter('[data-panel="needs_attention"]');

        self::assertResponseIsSuccessful();
        self::assertSame(
            [['app_disabled_product', 'warning', 'Disabled hand-picked products 1', [[
                'Gifts',
                'The Products block hand-picks "Mug", which is disabled, so it leaves it out.',
                sprintf('/admin/cms/entry/%s/builder?block=%s', $page->getUuid(), self::PRODUCTS),
            ]]]],
            $panel->filter('[data-problem-kind]')->each(static fn (Crawler $group): array => [
                $group->attr('data-problem-kind'),
                $group->attr('data-severity'),
                $group->filter('h3')->text(),
                $group->filter('[data-entry]')->each(static fn (Crawler $problem): array => [
                    $problem->filter('a.header')->text(),
                    $problem->filter('.description')->text(),
                    $problem->filter('a.button')->attr('href'),
                ]),
            ]),
        );
    }

    /**
     * It reads whether a product is enabled, so disabling one counts the entries that may pick it again, and so does
     * enabling it again, while an entry that doesn't pick it isn't counted again
     *
     * @test
     */
    public function it_counts_the_entries_again_when_a_product_the_kind_reads_is_disabled_or_enabled(): void
    {
        self::bootKernel();
        $mug = self::createProduct('MUG', 'Mug');
        $gifts = self::createPageWithBlocks('Gifts', 'gifts', [self::handPicked('MUG', 'CAP')], published: true);
        $other = self::createPageWithBlocks('Caps', 'caps', [self::handPicked('CAP')], published: true);
        self::assertEquals(new ProblemCount(1, 0), self::storedCount($gifts), 'There\'s no product "CAP"');
        self::assertEquals(new ProblemCount(1, 0), self::storedCount($other));

        $mug->setEnabled(false);
        self::entityManager()->flush();

        self::assertEquals(new ProblemCount(1, 1), self::storedCount($gifts));
        self::assertEquals(new ProblemCount(1, 0), self::storedCount($other));

        $mug->setEnabled(true);
        self::entityManager()->flush();

        self::assertEquals(new ProblemCount(1, 0), self::storedCount($gifts));
    }

    /**
     * @test
     */
    public function it_reports_a_project_kind_tagged_for_it_in_setono_cms_lint(): void
    {
        $kernel = self::bootKernel();
        self::createProduct('MUG', 'Mug', enabled: false);
        $page = self::createPageWithBlocks('Gifts', 'gifts', [self::handPicked('MUG')], published: true);

        $tester = new CommandTester((new Application($kernel))->find('setono:cms:lint'));
        $tester->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString(
            sprintf('%s published %s products The Products block hand-picks "Mug", which is disabled, so it leaves it out.', $page->getUuid(), self::PRODUCTS),
            (string) preg_replace('/\s+/', ' ', $tester->getDisplay()),
        );
    }

    private static function handPicked(string ...$codes): StoredBlock
    {
        return new StoredBlock(self::PRODUCTS, 'products', 1, fields: ['products' => $codes]);
    }
}
