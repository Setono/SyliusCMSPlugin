<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Field;

/**
 * The types of reference the shipped field types and link targets hold, which the shipped reference type loaders load
 * (their #[AsReferenceTypeLoader]'s type) and the reference_type.* translations name. See "References" in docs/spec/content-model.md
 *
 * @internal
 */
final class ReferenceType
{
    public const ENTRY = 'entry';

    public const MEDIA_ITEM = 'media_item';

    public const PRODUCT = 'product';

    public const TAXON = 'taxon';

    private function __construct()
    {
    }
}
