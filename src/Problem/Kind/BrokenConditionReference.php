<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem\Kind;

use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Problem\BrokenReferences;
use Setono\SyliusCMSPlugin\Problem\ConditionRecord;
use Setono\SyliusCMSPlugin\Problem\ConditionRecords;
use Setono\SyliusCMSPlugin\Problem\Fix;
use Setono\SyliusCMSPlugin\Problem\Problem;
use Setono\SyliusCMSPlugin\Problem\ReferenceProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\ReferenceTypesProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\Severity;
use Setono\SyliusCMSPlugin\Registry\BlockTypeRegistryInterface;
use Setono\SyliusCMSPlugin\Tree\StoredBlock;
use Setono\SyliusCMSPlugin\Tree\TreeValues;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Locale\Model\LocaleInterface;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * A block's visibility condition that names a channel or a locale the store no longer has, or whose parameter refers to
 * a record that was deleted, such as the products of a product condition: a broken reference, an error. The code is
 * left dangling (ADR 0002), and the condition no longer counts it, so "is one of" no longer matches through it and "is
 * not one of" no longer excludes anything through it. Publish keeps it (Validation\ConditionValidator), and it's fixed
 * in the builder, at the block. The records are read through ConditionRecords, which a placement's page scope shares
 * (BrokenPageScopeReference), with one query per reference type per entry, as BrokenReference checks fields. A deleted
 * customer group is DeletedCustomerGroup's problem. A condition of a kind the code no longer has, and a block of a type
 * it no longer has with what's inside it, aren't read. A channel, locale or any record BrokenReference reads deleted,
 * or given another code or UUID, has the entries that may name it counted again. See "Deleted records in conditions"
 * in docs/spec/targeting.md and "Problems" in docs/spec/admin.md
 *
 * @internal
 */
#[AsProblemKind(lint: true)]
final readonly class BrokenConditionReference implements ReferenceProblemKindInterface, ReferenceTypesProblemKindInterface
{
    public const CODE = 'broken_condition_reference';

    /** The message naming a channel or locale the store no longer has, by its type */
    private const DELETED_STORE_CHOICES = [
        ConditionRecord::CHANNEL => 'setono_sylius_cms.problem.deleted_channel_in_condition',
        ConditionRecord::LOCALE => 'setono_sylius_cms.problem.deleted_locale_in_condition',
    ];

    public function __construct(
        private TreeValues $treeValues,
        private BlockTypeRegistryInterface $blockTypes,
        private ConditionRecords $records,
        private BrokenReferences $brokenReferences,
    ) {
    }

    /**
     * The store's channels and locales, besides the records of every reference type loader, which condition parameters
     * refer to as fields do
     */
    public static function getReferencedClasses(): array
    {
        return [ChannelInterface::class, LocaleInterface::class];
    }

    /**
     * Conditions name them by their codes (ADR 0002), so only deleting one or changing those breaks or mends a reference
     */
    public static function getReferenceFields(): array
    {
        return [ChannelInterface::class => 'code', LocaleInterface::class => 'code'];
    }

    public function findEntriesReferencing(array $referenced, array $formerValues = []): iterable
    {
        // The store's channels or locales may have changed
        $this->records->reset();

        return $this->brokenReferences->entriesReferencing($referenced, $formerValues);
    }

    public function findIn(EntryInterface $entry): iterable
    {
        /** @var list<StoredBlock> $blocks the block of each record */
        $blocks = [];
        /** @var list<ConditionRecord> $named */
        $named = [];
        foreach ($this->treeValues->shownBlocks($entry->getBlockTree()->blocks) as $block) {
            foreach ($block->conditions as $condition) {
                foreach ($this->records->named($condition) as $record) {
                    // A deleted customer group is DeletedCustomerGroup's problem
                    if (ConditionRecord::CUSTOMER_GROUP !== $record->type) {
                        $blocks[] = $block;
                        $named[] = $record;
                    }
                }
            }
        }

        foreach ($this->records->deleted($named) as $index => $record) {
            $block = $blocks[$index];

            yield new Problem(self::CODE, Severity::Error, $entry, $this->message($record, $block), Fix::inBuilder($entry, $block->key), $block->key);
        }
    }

    /**
     * A channel or locale is named by its code, and any other record by the parameter that refers to it and its type
     */
    private function message(ConditionRecord $record, StoredBlock $block): TranslatableMessage
    {
        $blockLabel = new TranslatableMessage($this->blockTypes->get($block->type)->label);
        $deleted = self::DELETED_STORE_CHOICES[$record->type] ?? null;
        if (null !== $deleted) {
            return new TranslatableMessage($deleted, ['%code%' => $record->id, '%block%' => $blockLabel]);
        }

        return new TranslatableMessage('setono_sylius_cms.problem.broken_condition_reference', [
            '%field%' => new TranslatableMessage($record->parameter->field->label),
            '%block%' => $blockLabel,
            '%type%' => new TranslatableMessage(sprintf('setono_sylius_cms.reference_type.%s', $record->type)),
        ]);
    }
}
