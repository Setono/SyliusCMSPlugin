<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Support;

use Setono\SyliusCMSPlugin\Media\MediaItemReferenceLoader;
use Setono\SyliusCMSPlugin\Registry\AttributeReader;
use Setono\SyliusCMSPlugin\Rendering\EntryReferenceLoader;
use Setono\SyliusCMSPlugin\Rendering\ProductReferenceLoader;
use Setono\SyliusCMSPlugin\Rendering\TaxonReferenceLoader;

/**
 * The fields content refers to the shipped reference types' records by, read from the shipped loaders'
 * #[AsReferenceTypeLoader], as RegisterReferenceTypeLoadersPass hands them to BrokenReferences
 */
final class RecordFields
{
    private const SHIPPED_LOADERS = [EntryReferenceLoader::class, MediaItemReferenceLoader::class, ProductReferenceLoader::class, TaxonReferenceLoader::class];

    private function __construct()
    {
    }

    /**
     * @return array<class-string, list<string>>
     */
    public static function shipped(): array
    {
        $fields = [];
        foreach (self::SHIPPED_LOADERS as $loader) {
            $attribute = AttributeReader::referenceTypeLoader($loader) ?? throw new \LogicException(sprintf('The shipped reference type loader %s has no #[AsReferenceTypeLoader]', $loader));
            $fields[$attribute->of][] = $attribute->by;
        }

        return $fields;
    }
}
