<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Factory\EntryAudienceGroupFactoryInterface;
use Setono\SyliusCMSPlugin\Factory\EntryChannelFactoryInterface;
use Setono\SyliusCMSPlugin\Homepage\HomepageProviderInterface;
use Setono\SyliusCMSPlugin\Media\MediaItemSaverInterface;
use Setono\SyliusCMSPlugin\Media\MediaUploaderInterface;
use Setono\SyliusCMSPlugin\Publishing\EntryPublisherInterface;
use Setono\SyliusCMSPlugin\Publishing\EntrySettingsSaverInterface;
use Setono\SyliusCMSPlugin\Routing\EntryUrlGeneratorInterface;
use Setono\SyliusCMSPlugin\Seo\CanonicalUrlGeneratorInterface;
use Setono\SyliusCMSPlugin\Seo\MetaValuesInterface;

/**
 * A project's service, as an SEO or sitemap plugin or a PIM import writes one: it injects each promised integration
 * service by its interface, with explicit arguments. Only IntegratingKernel registers it
 */
final readonly class ProjectIntegration
{
    public function __construct(
        public EntryUrlGeneratorInterface $entryUrls,
        public CanonicalUrlGeneratorInterface $canonicalUrls,
        public MetaValuesInterface $metaValues,
        public HomepageProviderInterface $homepages,
        public EntryPublisherInterface $publisher,
        public MediaUploaderInterface $uploader,
        public EntrySettingsSaverInterface $settingsSaver,
        public MediaItemSaverInterface $mediaItemSaver,
        public EntryChannelFactoryInterface $entryChannels,
        public EntryAudienceGroupFactoryInterface $entryAudienceGroups,
    ) {
    }
}
