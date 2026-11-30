<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture\CustomMediaItem;

use Doctrine\ORM\Mapping as ORM;
use Setono\SyliusCMSPlugin\Model\MediaItem as BaseMediaItem;

/**
 * A project's own MediaItem model, which OverriddenMediaItemKernel overrides the media_item resource with, mapped to the
 * shipped model's table, as Sylius has a project map an overridden model. It adds no columns, so the schema stays the
 * same, only a method its templates call
 */
#[ORM\Entity]
#[ORM\Table(name: 'setono_sylius_cms__media_item')]
class MediaItem extends BaseMediaItem
{
    /**
     * landscape, portrait or square, or null when its dimensions couldn't be read
     */
    public function getOrientation(): ?string
    {
        $width = $this->getWidth();
        $height = $this->getHeight();
        if (null === $width || null === $height) {
            return null;
        }

        return match ($width <=> $height) {
            1 => 'landscape',
            -1 => 'portrait',
            default => 'square',
        };
    }
}
