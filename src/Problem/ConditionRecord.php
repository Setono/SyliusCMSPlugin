<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

use Setono\SyliusCMSPlugin\Registry\FieldMetadata;

/**
 * A record that a condition, of a block or of a page scope, names in one of its parameters, by its code or UUID (ADR
 * 0002). ConditionRecords finds them, and which of them the store no longer has
 *
 * @internal
 */
final readonly class ConditionRecord
{
    public const CHANNEL = 'channel';

    public const LOCALE = 'locale';

    public const CUSTOMER_GROUP = 'customer_group';

    /**
     * @param FieldMetadata $parameter the parameter that names it
     * @param string $type what it is: one of the store's channels, locales or customer groups, which a parameter picks
     *                     from by their codes (self::CHANNEL, self::LOCALE, self::CUSTOMER_GROUP), or else the type of
     *                     reference a parameter's field type holds, such as "product"
     * @param string $id its code, or a CMS record's UUID
     */
    public function __construct(
        public FieldMetadata $parameter,
        public string $type,
        public string $id,
    ) {
    }

    /**
     * Whether it's one of the store's channels, locales or customer groups, which a parameter picks from by their codes,
     * rather than a reference a parameter's field type holds
     */
    public function isStoreChoice(): bool
    {
        return in_array($this->type, [self::CHANNEL, self::LOCALE, self::CUSTOMER_GROUP], true);
    }
}
