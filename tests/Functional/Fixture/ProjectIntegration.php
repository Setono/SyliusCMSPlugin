<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Homepage\HomepageProviderInterface;
use Setono\SyliusCMSPlugin\Media\MediaUploaderInterface;
use Setono\SyliusCMSPlugin\Publishing\EntryPublisherInterface;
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
    ) {
    }
}
