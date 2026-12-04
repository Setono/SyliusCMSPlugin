<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Support;

use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Model\MediaItemInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;

/**
 * The fields content refers to the shipped reference types' records by, as RegisterReferenceTypeLoadersPass hands them
 * to BrokenReferences from the shipped loaders' #[AsReferenceTypeLoader]
 */
final class RecordFields
{
    public const SHIPPED = [
        EntryInterface::class => ['uuid'],
        MediaItemInterface::class => ['uuid'],
        ProductInterface::class => ['code'],
        TaxonInterface::class => ['code'],
    ];

    private function __construct()
    {
    }
}
