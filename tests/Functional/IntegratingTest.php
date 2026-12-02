<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional;

use Doctrine\Persistence\ObjectManager;
use Setono\SyliusCMSPlugin\Event\EntryPublished;
use Setono\SyliusCMSPlugin\Event\EntrySettingsChanged;
use Setono\SyliusCMSPlugin\Event\MediaItemSaved;
use Setono\SyliusCMSPlugin\Media\InvalidMediaChangeException;
use Setono\SyliusCMSPlugin\Media\MediaItemMetadata;
use Setono\SyliusCMSPlugin\Model\EntryAudienceGroup;
use Setono\SyliusCMSPlugin\Model\EntryChannel;
use Setono\SyliusCMSPlugin\Model\EntryTranslationInterface;
use Setono\SyliusCMSPlugin\Model\PageInterface;
use Setono\SyliusCMSPlugin\Publishing\EntrySettings;
use Setono\SyliusCMSPlugin\Publishing\InvalidEntrySettingsException;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\IntegratingKernel;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\ProjectIntegration;
use Setono\SyliusCMSPlugin\Tests\Support\Entries;
use Setono\SyliusCMSPlugin\Tests\Support\MediaItems;
use Setono\SyliusCMSPlugin\Tests\Support\Rendering;
use Sylius\Component\Channel\Repository\ChannelRepositoryInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A project's service, such as an SEO or sitemap plugin or a PIM import, gets each promised integration service from the
 * container by its interface and uses it. See "Integrating" in docs/spec/extending.md
 */
final class IntegratingTest extends KernelTestCase
{
    use Entries;
    use MediaItems;

    protected static function getKernelClass(): string
    {
        return IntegratingKernel::class;
    }

    /**
     * @test
     */
    public function it_gives_an_entry_s_url_while_the_shopper_may_see_it(): void
    {
        $aboutUs = self::createPage('About us', 'about-us', published: true);
        $draft = self::createPage('Coming soon', 'coming-soon');

        self::assertSame('/en_US/about-us', self::integration()->entryUrls->generate($aboutUs, self::context()));
        self::assertSame('http://localhost/en_US/about-us', self::integration()->entryUrls->generate($aboutUs, self::context(), UrlGeneratorInterface::ABSOLUTE_URL));
        self::assertNull(self::integration()->entryUrls->generate($draft, self::context()));
    }

    /**
     * @test
     */
    public function it_gives_an_entry_s_meta_title_and_meta_description(): void
    {
        $aboutUs = self::createPage('About us', 'about-us', published: true);
        $translation = $aboutUs->getTranslation('en_US');
        self::assertInstanceOf(EntryTranslationInterface::class, $translation);
        $translation->setMetaDescription('Who we are, since 1998.');
        self::manager()->flush();

        self::assertSame('About us | Setono CMS Test Store', self::integration()->metaValues->title($aboutUs, self::channel(), 'en_US'));
        self::assertSame('Who we are, since 1998.', self::integration()->metaValues->description($aboutUs, 'en_US'));
    }

    /**
     * @test
     */
    public function it_gives_an_entry_s_canonical_url_and_the_channel_s_root_for_its_homepage(): void
    {
        $aboutUs = self::createPage('About us', 'about-us', published: true);
        $home = self::createPage('Home', 'home', published: true);
        self::setHomepageOf($home, 'WEB');

        self::assertSame('http://localhost/en_US/about-us', self::integration()->canonicalUrls->generate($aboutUs, self::channel(), 'en_US'));
        self::assertSame('http://localhost/en_US/', self::integration()->canonicalUrls->generate($home, self::channel(), 'en_US'));
    }

    /**
     * @test
     */
    public function it_finds_the_page_that_is_the_channel_s_homepage(): void
    {
        self::assertNull(self::integration()->homepages->getHomepage(self::context()));

        $home = self::createPage('Home', 'home', published: true);
        self::setHomepageOf($home, 'WEB');

        $homepage = self::integration()->homepages->getHomepage(self::context());
        self::assertInstanceOf(PageInterface::class, $homepage);
        self::assertSame($home->getUuid(), $homepage->getUuid());
        self::assertSame('/en_US/', self::integration()->entryUrls->generate($homepage, self::context()));
    }

    /**
     * @test
     */
    public function it_publishes_an_entry_and_dispatches_entry_published(): void
    {
        $page = self::createPage('Imported from the PIM', 'imported-from-the-pim');
        /** @var list<EntryPublished> $published */
        $published = [];
        self::eventDispatcher()->addListener(EntryPublished::class, static function (EntryPublished $event) use (&$published): void {
            $published[] = $event;
        });

        self::integration()->publisher->publish($page);

        self::assertTrue($page->isPublished());
        self::assertCount(1, $published);
        self::assertSame($page->getUuid(), $published[0]->uuid);
        self::assertSame('/en_US/imported-from-the-pim', self::integration()->entryUrls->generate($page, self::context()));
    }

    /**
     * A project that holds on to a render context, such as a script that publishes what a PIM sends and prints the URLs,
     * gets the URL of an entry published since it asked, and none for one disabled since
     *
     * @test
     */
    public function it_gives_the_url_of_an_entry_published_or_disabled_since_it_was_asked_for_in_the_same_render_context(): void
    {
        $page = self::createPage('Imported from the PIM', 'imported-from-the-pim');
        $context = self::context();
        self::assertNull(self::integration()->entryUrls->generate($page, $context));

        self::integration()->publisher->publish($page);
        self::assertSame('/en_US/imported-from-the-pim', self::integration()->entryUrls->generate($page, $context));

        $settings = EntrySettings::of($page);
        self::integration()->settingsSaver->save($page, new EntrySettings(enabled: false, dateWindow: $settings->dateWindow, channels: $settings->channels, audience: $settings->audience));
        self::assertNull(self::integration()->entryUrls->generate($page, $context));
    }

    /**
     * @test
     */
    public function it_uploads_a_media_file_and_answers_with_the_media_item_already_holding_the_same_content(): void
    {
        $file = new \SplFileInfo($this->fileToUpload('red-square.png', self::png()));

        $uploaded = self::integration()->uploader->upload($file, 'red-square.png', null);
        $again = self::integration()->uploader->upload($file, 'red-square.png', null);

        self::assertFalse($uploaded->duplicate);
        self::assertSame('red-square', $uploaded->mediaItem->getName());
        self::assertTrue($again->duplicate);
        self::assertSame($uploaded->mediaItem->getUuid(), $again->mediaItem->getUuid());
    }

    /**
     * @test
     */
    public function it_saves_an_entry_s_settings_as_the_admin_does_and_dispatches_entry_settings_changed(): void
    {
        $page = self::createPage('About us', 'about-us', published: true);
        $page->setChangedAt(new \DateTimeImmutable('2020-01-01T00:00:00Z'));
        self::manager()->flush();
        $changed = self::dispatched(EntrySettingsChanged::class);

        $settings = EntrySettings::of($page);
        self::integration()->settingsSaver->save($page, new EntrySettings(enabled: false, dateWindow: $settings->dateWindow, channels: $settings->channels, audience: $settings->audience));

        self::assertFalse($page->isEnabled());
        self::assertGreaterThan(new \DateTimeImmutable('2020-01-01T00:00:00Z'), $page->getChangedAt());
        self::assertEquals([new EntrySettingsChanged($page->getUuid(), [EntrySettingsChanged::ENABLED])], $changed->getArrayCopy());
        self::assertNull(self::integration()->entryUrls->generate($page, self::context()));

        $this->expectException(InvalidEntrySettingsException::class);
        self::integration()->settingsSaver->save($page, new EntrySettings(enabled: true, dateWindow: $settings->dateWindow, channels: $settings->channels, audience: $settings->audience, position: 1));
    }

    /**
     * @test
     */
    public function it_saves_a_media_item_s_metadata_as_the_library_does_and_dispatches_media_item_saved(): void
    {
        $mediaItem = self::integration()->uploader->upload(new \SplFileInfo($this->fileToUpload('red-square.png', self::png())), 'red-square.png', null)->mediaItem;
        $mediaItem->setChangedAt(new \DateTimeImmutable('2020-01-01T00:00:00Z'));
        $saved = self::dispatched(MediaItemSaved::class);

        self::integration()->mediaItemSaver->save($mediaItem, MediaItemMetadata::of($mediaItem)->withAltTexts(['en_US' => 'A red square']));

        self::assertSame('A red square', $mediaItem->getAltText('en_US'));
        self::assertGreaterThan(new \DateTimeImmutable('2020-01-01T00:00:00Z'), $mediaItem->getChangedAt());
        self::assertEquals([new MediaItemSaved($mediaItem->getUuid())], $saved->getArrayCopy());

        $this->expectException(InvalidMediaChangeException::class);
        $metadata = MediaItemMetadata::of($mediaItem);
        self::integration()->mediaItemSaver->save($mediaItem, new MediaItemMetadata(name: '', folder: null, credit: null, altTexts: $metadata->altTexts, focalPoint: $metadata->focalPoint, poster: null));
    }

    /**
     * @test
     */
    public function it_creates_the_rows_of_an_entry_s_channels_and_audience_groups_of_the_configured_models(): void
    {
        $page = self::createPage('About us', 'about-us', channels: ['WEB']);

        $channel = self::integration()->entryChannels->createForEntry($page, 'MOBILE');
        $group = self::integration()->entryAudienceGroups->createForEntry($page, '@guest');

        self::assertInstanceOf(EntryChannel::class, $channel);
        self::assertSame([$page, 'MOBILE'], [$channel->getEntry(), $channel->getCode()]);
        self::assertInstanceOf(EntryAudienceGroup::class, $group);
        self::assertSame([$page, '@guest'], [$group->getEntry(), $group->getCode()]);
    }

    private static function integration(): ProjectIntegration
    {
        $integration = self::getContainer()->get(ProjectIntegration::class);
        self::assertInstanceOf(ProjectIntegration::class, $integration);

        return $integration;
    }

    /**
     * A guest's, now, in the channel WEB and en_US, as a sitemap lists what anyone may see
     */
    private static function context(): RenderContext
    {
        return Rendering::context(channel: self::channel());
    }

    private static function channel(): ChannelInterface
    {
        /** @var ChannelRepositoryInterface<ChannelInterface> $channels */
        $channels = self::getContainer()->get('sylius.repository.channel');
        $channel = $channels->findOneByCode('WEB');
        self::assertInstanceOf(ChannelInterface::class, $channel);

        return $channel;
    }

    private static function manager(): ObjectManager
    {
        /** @var ObjectManager $manager */
        $manager = self::getContainer()->get('setono_sylius_cms.manager.page');

        return $manager;
    }

    private static function eventDispatcher(): EventDispatcherInterface
    {
        /** @var EventDispatcherInterface $eventDispatcher */
        $eventDispatcher = self::getContainer()->get('event_dispatcher');

        return $eventDispatcher;
    }

    /**
     * The events of the class dispatched from now on, in order
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return \ArrayObject<int, T>
     */
    private static function dispatched(string $class): \ArrayObject
    {
        /** @var \ArrayObject<int, T> $events */
        $events = new \ArrayObject();
        self::eventDispatcher()->addListener($class, static function (object $event) use ($class, $events): void {
            \assert($event instanceof $class);
            $events->append($event);
        });

        return $events;
    }
}
