<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Admin\Api;

use Setono\SyliusCMSPlugin\Problem\ProblemCount;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ProjectChecksKernel;
use Setono\SyliusCMSPlugin\Tests\Support\Catalog;
use Setono\SyliusCMSPlugin\Tree\StoredBlock;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A project's own link targets take part in the plugin's checks through the optional interfaces they implement
 * (ProjectChecksKernel): WhatsApp refuses a ref that isn't a phone number on publish, and Product reviews refers to
 * products, which the plugin loads before rendering and flags once they're deleted. See "Link targets" in
 * docs/spec/extending.md
 */
final class ProjectLinkTargetChecksTest extends BuilderApiTestCase
{
    use Catalog;

    private const BUTTON = '0193a5be-0000-7000-8000-0000000000a1';

    private const RICH_TEXT = '0193a5be-0000-7000-8000-0000000000a2';

    protected static function getKernelClass(): string
    {
        return ProjectChecksKernel::class;
    }

    /**
     * @test
     */
    public function it_refuses_to_publish_a_ref_the_link_target_refuses_in_a_link_field_and_in_rich_text(): void
    {
        $client = self::createClient();
        $page = self::createPageWithBlocks('Talk to us', 'talk-to-us', [
            self::button(['target' => 'app_whatsapp', 'ref' => ['en_US' => 'call us'], 'anchor' => null, 'label' => ['en_US' => 'Chat with us']]),
            self::richText(['type' => 'cmsLink', 'attrs' => ['target' => 'app_whatsapp', 'ref' => 'call us', 'anchor' => null]]),
        ]);
        $csrfToken = self::openBuilder($client, $page);

        $response = self::json($client, 'POST', sprintf('/admin/cms/api/entries/%s/publish', $page->getUuid()), null, $csrfToken);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['error' => '2 errors need fixing', 'errors' => [
            ['block' => self::BUTTON, 'field' => 'link', 'locale' => null, 'message' => 'Enter a phone number in international format, such as +45 12 34 56 78.'],
            ['block' => self::RICH_TEXT, 'field' => 'content', 'locale' => 'en_US', 'message' => 'Enter a phone number in international format, such as +45 12 34 56 78.'],
        ]], $response);
    }

    /**
     * @test
     */
    public function it_publishes_a_ref_the_link_target_takes_and_renders_its_link(): void
    {
        $client = self::createClient();
        $page = self::createPageWithBlocks('Talk to us', 'talk-to-us', [
            self::button(['target' => 'app_whatsapp', 'ref' => ['en_US' => '+45 12 34 56 78'], 'anchor' => null, 'label' => ['en_US' => 'Chat with us']]),
        ]);
        $csrfToken = self::openBuilder($client, $page);

        self::json($client, 'POST', sprintf('/admin/cms/api/entries/%s/publish', $page->getUuid()), null, $csrfToken);
        self::assertResponseIsSuccessful();

        $button = $client->request('GET', '/en_US/talk-to-us')->filter('.cms-tree > a.cms-button');
        self::assertSame(['Chat with us', 'https://wa.me/4512345678'], [$button->text(), $button->attr('href')]);
    }

    /**
     * The product was loaded before rendering, with the tree's other references, and the link is built from it
     *
     * @test
     */
    public function it_renders_a_link_of_a_link_target_that_refers_to_a_product_from_the_product_it_loaded(): void
    {
        $client = self::createClient();
        self::createProduct('MUG', 'Mug');
        self::createPageWithBlocks('Reviews', 'reviews', [self::button(['target' => 'app_product_reviews', 'ref' => 'MUG', 'anchor' => null, 'label' => []])], published: true);

        $button = $client->request('GET', '/en_US/reviews')->filter('.cms-tree > a.cms-button');

        self::assertResponseIsSuccessful();
        self::assertSame(['Mug', '/en_US/products/mug/reviews/'], [$button->text(), $button->attr('href')]);
    }

    /**
     * @test
     */
    public function it_flags_a_link_of_a_link_target_that_refers_to_a_product_that_was_deleted_as_a_broken_reference(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');
        $mug = self::createProduct('MUG', 'Mug');
        $page = self::createPageWithBlocks('Reviews', 'reviews', [self::button(['target' => 'app_product_reviews', 'ref' => 'MUG', 'anchor' => null, 'label' => []])], published: true);
        self::assertEquals(new ProblemCount(), self::storedCount($page));

        self::entityManager()->remove($mug);
        self::entityManager()->flush();

        self::assertEquals(new ProblemCount(1, 0), self::storedCount($page), 'Deleting the product counts the entries that link to it again');
        $problems = $client->request('GET', sprintf('/admin/cms/entry/%s', $page->getUuid()))->filter('[data-section="problems"] [data-problem]');
        self::assertSame(
            [['broken_reference', 'error', self::BUTTON, 'Link in the Button block refers to a product that was deleted, so it isn\'t shown.']],
            $problems->each(static fn (Crawler $problem): array => [$problem->attr('data-problem'), $problem->attr('data-severity'), $problem->attr('data-block'), $problem->filter('.description')->text()]),
        );
        self::assertCount(0, $client->request('GET', '/en_US/reviews')->filter('.cms-tree > a.cms-button'), 'The link isn\'t rendered');
    }

    /**
     * @param array<string, mixed> $link
     */
    private static function button(array $link): StoredBlock
    {
        return new StoredBlock(self::BUTTON, 'button', 1, fields: ['link' => $link]);
    }

    /**
     * @param array<string, mixed> $link
     */
    private static function richText(array $link): StoredBlock
    {
        return new StoredBlock(self::RICH_TEXT, 'rich_text', 1, fields: ['content' => ['en_US' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'Chat with us', 'marks' => [$link]],
        ]]]]]]);
    }
}
