<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Attribute\BlockType;
use Setono\SyliusCMSPlugin\Field\Media;
use Setono\SyliusCMSPlugin\Model\MediaItemInterface;

/**
 * A project's block type whose template prints its image's orientation, which only the project's own media item model
 * (CustomMediaItem\MediaItem) has. Only OverriddenMediaItemKernel registers it
 */
#[BlockType(code: 'media_orientation', label: 'app.cms.block_type.media_orientation', template: 'cms/block/media_orientation.html.twig')]
final class MediaOrientation
{
    #[Media(label: 'app.cms.field.image')]
    public ?MediaItemInterface $image = null;
}
