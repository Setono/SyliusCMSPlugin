<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\UI;

use Playwright\Assertions\Expect;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ProjectChecksKernel;
use Setono\SyliusCMSPlugin\Tests\Support\Catalog;
use Setono\SyliusCMSPlugin\Tree\StoredBlock;

/**
 * A project's own problem kind shows in the admin as the shipped ones do (ProjectChecksKernel's
 * DisabledHandPickedProduct): its warning in the entry overview's Problems section, whose fix opens the builder at the
 * block. See "Problem kinds" in docs/spec/extending.md and "Problems" in docs/spec/admin.md
 */
final class ProjectProblemKindTest extends UITestCase
{
    use Catalog;

    private const PRODUCTS = '0193a5be-6f1c-7d2e-9b41-6a8f0c2d3e50';

    protected static function getKernelClass(): string
    {
        return ProjectChecksKernel::class;
    }

    /**
     * @test
     */
    public function it_lists_the_warning_of_a_project_problem_kind_on_the_entry_overview_and_opens_the_builder_at_its_block(): void
    {
        $this->signInAsAdmin();
        self::createProduct('MUG', 'Mug', enabled: false);
        $page = self::createPageWithBlocks('Gifts', 'gifts', [new StoredBlock(self::PRODUCTS, 'products', 1, fields: ['products' => ['MUG']])], published: true);

        $browser = $this->visit(sprintf('/admin/cms/entry/%s', $page->getUuid()));

        $problems = $browser->getByRole('region', ['name' => 'Problems']);
        Expect::locator($problems)->toContainText('Warning');
        Expect::locator($problems)->toContainText('The Products block hand-picks "Mug", which is disabled, so it leaves it out.');

        $problems->getByRole('link', ['name' => 'Fix in builder'])->click();
        $tree = $browser->getByRole('navigation', ['name' => 'Blocks']);
        Expect::locator($tree->getByRole('button', ['name' => 'Products', 'exact' => false]))->toHaveAttribute('aria-pressed', 'true');
    }
}
