<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Transfer\Import;

/**
 * A reference an imported record holds that doesn't resolve in the target: a Sylius code the target lacks, or a CMS
 * UUID that's neither in the export nor in the target. It imports unchanged, and the admin flags it as a broken
 * reference. ImportFinished's result lists them, so its properties are promised. See "References that don't resolve"
 * in docs/spec/transfer.md and "Events" in docs/spec/extending.md
 */
final readonly class UnresolvedReference
{
    /**
     * @internal
     */
    public const CHANNEL = 'channel';

    /**
     * @internal
     */
    public const CUSTOMER_GROUP = 'customer_group';

    /**
     * @internal
     */
    public const LOCALE = 'locale';

    /**
     * @internal
     */
    public const PRODUCT_ATTRIBUTE = 'product_attribute';

    /**
     * @internal
     *
     * @param string $uuid the record that holds it
     * @param string $label what names that record
     * @param string $type a reference type (Field\ReferenceType), or channel, customer_group, locale or
     *                     product_attribute
     * @param string $id the code or UUID it refers by
     */
    public function __construct(
        public string $uuid,
        public string $label,
        public string $type,
        public string $id,
    ) {
    }
}
