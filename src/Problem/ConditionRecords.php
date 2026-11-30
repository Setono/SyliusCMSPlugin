<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

use Setono\SyliusCMSPlugin\Condition\StoredCondition;
use Setono\SyliusCMSPlugin\Field\Choice;
use Setono\SyliusCMSPlugin\Field\FieldHandlerLocator;
use Setono\SyliusCMSPlugin\Field\Reference;
use Setono\SyliusCMSPlugin\Registry\ConditionKindRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\FieldMetadata;
use Setono\SyliusCMSPlugin\Targeting\ChannelChoicesProvider;
use Setono\SyliusCMSPlugin\Targeting\CustomerGroupChoicesProvider;
use Setono\SyliusCMSPlugin\Targeting\CustomerGroupValue;
use Setono\SyliusCMSPlugin\Targeting\LocaleChoicesProvider;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Customer\Model\CustomerGroupInterface;
use Sylius\Component\Locale\Model\LocaleInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The records conditions name, of blocks and of page scopes alike, and which of them the store no longer has, for the
 * problem kinds that flag a broken reference in one: the codes of the store's channels, locales and customer groups in
 * a parameter that picks from them, such as the channel kind's, and the records a parameter's field type refers to,
 * such as the product kind's products. The store's channels, locales and customer groups are read once, until it's
 * reset. See "Deleted records in conditions" in docs/spec/targeting.md
 *
 * @internal
 */
final class ConditionRecords implements ResetInterface
{
    /** What a parameter that picks from the store's records names, by the choices provider it picks through */
    private const STORE_CHOICES = [
        ChannelChoicesProvider::class => ConditionRecord::CHANNEL,
        LocaleChoicesProvider::class => ConditionRecord::LOCALE,
        CustomerGroupChoicesProvider::class => ConditionRecord::CUSTOMER_GROUP,
    ];

    /** @var array<string, RepositoryInterface<ChannelInterface>|RepositoryInterface<LocaleInterface>|RepositoryInterface<CustomerGroupInterface>> by record type */
    private readonly array $storeRecords;

    /** @var array<string, array<string, true>> the codes of the store's records, by record type, as they were read */
    private array $codes = [];

    /**
     * @param RepositoryInterface<ChannelInterface> $channelRepository
     * @param RepositoryInterface<LocaleInterface> $localeRepository
     * @param RepositoryInterface<CustomerGroupInterface> $customerGroupRepository
     */
    public function __construct(
        private readonly ConditionKindRegistryInterface $conditionKinds,
        private readonly FieldHandlerLocator $fieldHandlers,
        private readonly BrokenReferences $brokenReferences,
        RepositoryInterface $channelRepository,
        RepositoryInterface $localeRepository,
        RepositoryInterface $customerGroupRepository,
    ) {
        $this->storeRecords = [
            ConditionRecord::CHANNEL => $channelRepository,
            ConditionRecord::LOCALE => $localeRepository,
            ConditionRecord::CUSTOMER_GROUP => $customerGroupRepository,
        ];
    }

    /**
     * The records a condition names in its parameters, in their order, each once a parameter: the store's records a
     * parameter picks from, and the references a parameter's field type holds. "@guest" and "@no_group" are no customer
     * groups. A condition that isn't in the stored condition format, or of a kind the code no longer has, names none
     *
     * @param mixed $value a condition as stored
     *
     * @return list<ConditionRecord>
     */
    public function named(mixed $value): array
    {
        $condition = StoredCondition::fromValue($value);
        $kind = null === $condition ? null : $this->conditionKinds->find($condition->kind);
        if (null === $condition || null === $kind) {
            return [];
        }

        $records = [];
        foreach ($kind->fields as $name => $parameter) {
            $paramValue = $condition->params[$name] ?? null;
            if (null !== $paramValue) {
                $records = [...$records, ...$this->storeRecordsIn($parameter, $paramValue), ...$this->referencesIn($parameter, $paramValue)];
            }
        }

        return $records;
    }

    /**
     * The records among these that the store no longer has, with their keys, in their order. A reference is checked
     * only when its type has a loader, with one query per type
     *
     * @template TKey of array-key
     *
     * @param array<TKey, ConditionRecord> $records
     *
     * @return array<TKey, ConditionRecord>
     */
    public function deleted(array $records): array
    {
        $references = [];
        foreach ($records as $key => $record) {
            if (!$record->isStoreChoice()) {
                $references[$key] = new Reference($record->type, $record->id, false);
            }
        }

        $broken = $this->brokenReferences->broken($references);

        return array_filter(
            $records,
            fn (ConditionRecord $record, int|string $key): bool => $record->isStoreChoice() ? !isset($this->codes($record->type)[$record->id]) : isset($broken[$key]),
            \ARRAY_FILTER_USE_BOTH,
        );
    }

    public function reset(): void
    {
        $this->codes = [];
    }

    /**
     * The store's records a parameter that picks from them names, each once
     *
     * @return list<ConditionRecord>
     */
    private function storeRecordsIn(FieldMetadata $parameter, mixed $value): array
    {
        $field = $parameter->field;
        if (!$field instanceof Choice) {
            return [];
        }

        $type = self::STORE_CHOICES[(string) $field->choicesProvider] ?? null;
        if (null === $type) {
            return [];
        }

        $named = $field->multiple ? (is_array($value) && array_is_list($value) ? $value : []) : [$value];
        $codes = array_unique(array_filter(
            $named,
            static fn (mixed $code): bool => is_string($code) && !(ConditionRecord::CUSTOMER_GROUP === $type && CustomerGroupValue::isReserved($code)),
        ));

        return array_values(array_map(static fn (string $code): ConditionRecord => new ConditionRecord($parameter, $type, $code), $codes));
    }

    /**
     * The references a parameter's field type holds
     *
     * @return list<ConditionRecord>
     */
    private function referencesIn(FieldMetadata $parameter, mixed $value): array
    {
        $records = [];
        foreach ($this->fieldHandlers->get($parameter->field)->references($parameter->field, $value) as $reference) {
            $records[] = new ConditionRecord($parameter, $reference->type, $reference->id);
        }

        return $records;
    }

    /**
     * The codes of the store's records of the type, read once until it's reset
     *
     * @return array<string, true>
     */
    private function codes(string $type): array
    {
        if (!isset($this->codes[$type])) {
            $this->codes[$type] = [];
            foreach ($this->storeRecords[$type]->findAll() as $record) {
                $code = $record->getCode();
                if (null !== $code) {
                    $this->codes[$type][$code] = true;
                }
            }
        }

        return $this->codes[$type];
    }
}
