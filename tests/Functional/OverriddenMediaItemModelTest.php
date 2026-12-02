<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional;

use Setono\SyliusCMSPlugin\Tests\Functional\Admin\Api\MediaApiTestCase;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\CustomMediaItem\MediaItem;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\OverriddenMediaItemKernel;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * A project overrides a shipped resource's model in the plugin's resources config, as with any Sylius resource, and the
 * admin and the storefront use its class. Here it's the media item, which isn't a content type. See "Resources" in
 * docs/spec/extending.md
 */
final class OverriddenMediaItemModelTest extends MediaApiTestCase
{
    /**
     * @test
     */
    public function it_boots_with_the_media_item_model_overridden_and_creates_media_items_of_the_project_class(): void
    {
        self::bootKernel();

        self::assertSame(MediaItem::class, self::getContainer()->getParameter('setono_sylius_cms.model.media_item.class'));
        /** @var FactoryInterface<object> $factory */
        $factory = self::getContainer()->get('setono_sylius_cms.factory.media_item');
        self::assertInstanceOf(MediaItem::class, $factory->createNew());
    }

    /**
     * @test
     */
    public function it_stores_a_file_uploaded_in_the_media_library_as_the_project_class_and_lists_it(): void
    {
        $client = self::createClient();
        $config = self::openMediaLibrary($client);

        $answer = self::upload($client, $config['csrfToken'], [$this->uploadedFile('summer-sale.png', self::png(80, 40))]);

        self::assertCount(1, $answer['created']);
        $uuid = $answer['created'][0]['uuid'];
        self::assertIsString($uuid);
        self::assertInstanceOf(MediaItem::class, self::reloadedMediaItem($uuid));

        $listed = self::json($client, 'GET', '/admin/cms/api/media');
        self::assertResponseIsSuccessful();
        self::assertIsArray($listed);
        self::assertIsArray($listed['items'] ?? null);
        self::assertSame([$uuid], array_column($listed['items'], 'uuid'));
    }

    /**
     * @test
     */
    public function it_gives_a_block_on_the_storefront_its_media_item_as_the_project_class(): void
    {
        $client = self::createClient();
        $uuid = $this->uploadMediaItem('summer-sale.png', self::png(80, 40))->getUuid();
        self::createPageWithBlocks('Sale', 'sale', [self::blockShowing('media_orientation', $uuid)], published: true);

        $client->request('GET', '/en_US/sale');

        self::assertResponseIsSuccessful();
        // Only the project's class has getOrientation()
        self::assertSelectorTextSame('.cms-tree .app-media-orientation', 'landscape');
    }

    protected static function getKernelClass(): string
    {
        return OverriddenMediaItemKernel::class;
    }
}
