<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Admin\Api;

use Setono\SyliusCMSPlugin\Model\MediaItemInterface;
use Setono\SyliusCMSPlugin\Problem\ProblemCount;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ProjectChecksKernel;
use Setono\SyliusCMSPlugin\Tree\StoredBlock;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A project's own field type takes part in the plugin's checks through the optional interfaces its handler implements:
 * the test application's opening hours say which of their values hold nothing, which fit, and what's saved, and refer
 * to a photo, which the admin flags once it's deleted. ProjectChecksKernel adds a block type whose opening hours are
 * required. See "Adding a field type" in docs/spec/extending.md
 */
final class ProjectFieldTypeChecksTest extends MediaApiTestCase
{
    private const BLOCK = '0193a5be-0000-7000-8000-0000000000a1';

    private const PHOTO = '0193a5be-0000-7000-8000-0000000000b1';

    protected static function getKernelClass(): string
    {
        return ProjectChecksKernel::class;
    }

    /**
     * @test
     */
    public function it_refuses_to_publish_a_required_field_holding_a_value_its_field_type_calls_empty(): void
    {
        $client = self::createClient();
        $page = self::createPageWithBlocks('Visit us', 'visit-us', [new StoredBlock(self::BLOCK, 'app_opening_times', 1, fields: ['hours' => ['days' => []]])]);
        $csrfToken = self::openBuilder($client, $page);

        $response = self::json($client, 'POST', sprintf('/admin/cms/api/entries/%s/publish', $page->getUuid()), null, $csrfToken);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['error' => 'One error needs fixing', 'errors' => [
            ['block' => self::BLOCK, 'field' => 'hours', 'locale' => null, 'message' => 'This field is required.'],
        ]], $response);
    }

    /**
     * Its handler refuses on publish what doesn't fit, and the admin flags it as a value that doesn't fit
     *
     * @test
     */
    public function it_refuses_to_publish_a_value_that_does_not_fit_the_field_type_and_flags_it_on_the_overview_page(): void
    {
        $client = self::createClient();
        $page = self::createPageWithBlocks('Visit us', 'visit-us', [self::storeHours(['days' => 'monday'])]);
        $csrfToken = self::openBuilder($client, $page);

        $response = self::json($client, 'POST', sprintf('/admin/cms/api/entries/%s/publish', $page->getUuid()), null, $csrfToken);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['error' => 'One error needs fixing', 'errors' => [
            ['block' => self::BLOCK, 'field' => 'hours', 'locale' => null, 'message' => 'These aren\'t opening hours.'],
        ]], $response);
        self::assertSame(
            [['misfit_value', 'error', 'Opening hours in the Store hours block holds a value that doesn\'t fit its field type, so it counts as empty.']],
            self::problems($client, $page->getUuid()),
        );
    }

    /**
     * @test
     */
    public function it_saves_a_value_as_the_field_types_handler_cleans_it_up(): void
    {
        $client = self::createClient();
        $page = self::createPageWithBlocks('Visit us', 'visit-us', [self::storeHours([])]);
        $csrfToken = self::openBuilder($client, $page);

        self::json($client, 'PATCH', '/admin/cms/api/entries/' . $page->getUuid(), ['lockToken' => self::lockToken($client, $page), 'changes' => [
            ['op' => 'set_value', 'key' => self::BLOCK, 'field' => 'hours', 'locale' => null, 'value' => ['photo' => strtoupper(self::PHOTO), 'days' => [
                'saturday' => ['opens' => '10:00', 'closes' => '14:00'],
                'tuesday' => ['opens' => '', 'closes' => ''],
                'monday' => ['opens' => '09:00', 'closes' => '17:00'],
            ]]],
        ]], $csrfToken);
        self::assertResponseIsSuccessful();

        /** @var array{entry: array{tree: array{blocks: list<array{fields: array<string, mixed>}>}}} $response */
        $response = self::json($client, 'GET', '/admin/cms/api/entries/' . $page->getUuid());
        // Stored as canonical JSON, with the keys sorted
        self::assertSame(['hours' => ['days' => [
            'monday' => ['closes' => '17:00', 'opens' => '09:00'],
            'saturday' => ['closes' => '14:00', 'opens' => '10:00'],
        ], 'photo' => self::PHOTO]], $response['entry']['tree']['blocks'][0]['fields']);
    }

    /**
     * @test
     */
    public function it_flags_a_reference_of_the_field_types_value_to_a_media_item_that_was_deleted(): void
    {
        $client = self::createClient();
        $client->loginUser(self::admin(), 'admin');
        $photo = $this->uploadMediaItem('shopfront.png', self::png());
        $page = self::createPageWithBlocks('Visit us', 'visit-us', [self::storeHours(['photo' => $photo->getUuid()])], published: true);
        self::assertEquals(new ProblemCount(), self::storedCount($page));

        self::deleteMediaItem($photo);

        self::assertEquals(new ProblemCount(1, 0), self::storedCount($page), 'Deleting the media item counts the entries that refer to it again');
        self::assertSame(
            [['broken_reference', 'error', 'Opening hours in the Store hours block refers to a media item that was deleted, so it isn\'t shown.']],
            self::problems($client, $page->getUuid()),
        );
    }

    /**
     * @param array<string, mixed> $hours
     */
    private static function storeHours(array $hours): StoredBlock
    {
        return new StoredBlock(self::BLOCK, 'app_store_hours', 1, fields: [] === $hours ? [] : ['hours' => $hours]);
    }

    /**
     * The problems the entry's overview page lists: their kind, severity and description
     *
     * @return list<array{string|null, string|null, string}>
     */
    private static function problems(KernelBrowser $client, string $uuid): array
    {
        $client->loginUser(self::admin(), 'admin');
        $crawler = $client->request('GET', sprintf('/admin/cms/entry/%s', $uuid));
        self::assertResponseIsSuccessful();

        return array_values($crawler->filter('[data-section="problems"] [data-problem]')->each(static fn (Crawler $problem): array => [
            $problem->attr('data-problem'),
            $problem->attr('data-severity'),
            $problem->filter('.description')->text(),
        ]));
    }

    private static function deleteMediaItem(MediaItemInterface $mediaItem): void
    {
        $manager = self::entityManager();
        $manager->remove($mediaItem);
        $manager->flush();
    }
}
