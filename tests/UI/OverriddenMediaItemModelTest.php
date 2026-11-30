<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\UI;

use Doctrine\Persistence\ObjectManager;
use Playwright\Assertions\Expect;
use Setono\SyliusCMSPlugin\Repository\MediaItemRepositoryInterface;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\CustomMediaItem\MediaItem;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\OverriddenMediaItemKernel;
use Setono\SyliusCMSPlugin\Tests\Support\MediaItems;
use Setono\SyliusCMSPlugin\Tree\StoredBlock;

/**
 * With the media_item model overridden by a project's class, as a project overrides any shipped resource's model, the
 * media library still works in a browser, and the storefront shows what the project's class adds. See "Resources" in
 * docs/spec/extending.md
 */
final class OverriddenMediaItemModelTest extends UITestCase
{
    use MediaItems;

    private const BLOCK = '0193a5be-6f1c-7d2e-9b41-6a8f0c2d3e70';

    protected static function getKernelClass(): string
    {
        return OverriddenMediaItemKernel::class;
    }

    /**
     * @test
     */
    public function it_lets_an_editor_upload_an_image_and_give_it_alt_text_in_the_media_library_and_a_page_shows_it(): void
    {
        $this->signInAsAdmin();

        $browser = $this->visit('/admin/cms/media');
        $dropZone = $browser->getByTestId('media-drop-zone');
        $browser->locator('input[type="file"]')->first()->setInputFiles($this->fileToUpload('summer-sale.png', self::png(80, 40)));
        $item = $dropZone->locator('[data-media-item]')->filter(['hasText' => 'summer-sale']);
        Expect::locator($item)->toContainText('No alt text');

        $item->click();
        $details = $browser->getByRole('complementary', ['name' => 'summer-sale']);
        $details->getByLabel('English (United States)')->fill('Summer sale');
        $details->getByRole('button', ['name' => 'Save'])->click();
        Expect::locator($details->getByRole('status'))->toHaveText('Saved');
        Expect::locator($item)->not()->toContainText('No alt text');

        $uuid = $item->getAttribute('data-media-item');
        self::assertIsString($uuid);
        /** @var ObjectManager $manager */
        $manager = self::getContainer()->get('setono_sylius_cms.manager.media_item');
        $manager->clear();
        /** @var MediaItemRepositoryInterface $mediaItems */
        $mediaItems = self::getContainer()->get(MediaItemRepositoryInterface::class);
        $mediaItem = $mediaItems->findOneByUuid($uuid);
        self::assertInstanceOf(MediaItem::class, $mediaItem);
        self::assertSame('Summer sale', $mediaItem->getAltText('en_US'));

        // A page's block gets it as the project's class
        self::createPageWithBlocks('Sale', 'sale', [new StoredBlock(self::BLOCK, 'media_orientation', 1, fields: ['image' => $uuid])], published: true);
        $page = $this->visit('/en_US/sale');
        Expect::locator($page->locator('.cms-tree .app-media-orientation'))->toHaveText('landscape');
    }
}
