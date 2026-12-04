<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem\Kind;

use Setono\SyliusCMSPlugin\Attribute\AsProblemKind;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Model\PlacementInterface;
use Setono\SyliusCMSPlugin\Model\SnippetInterface;
use Setono\SyliusCMSPlugin\Problem\BrokenReferences;
use Setono\SyliusCMSPlugin\Problem\ConditionRecord;
use Setono\SyliusCMSPlugin\Problem\ConditionRecords;
use Setono\SyliusCMSPlugin\Problem\Fix;
use Setono\SyliusCMSPlugin\Problem\Problem;
use Setono\SyliusCMSPlugin\Problem\ReferenceProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\ReferenceTypesProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\Severity;
use Setono\SyliusCMSPlugin\Registry\SlotMetadata;
use Setono\SyliusCMSPlugin\Registry\SlotRegistryInterface;
use Setono\SyliusCMSPlugin\Repository\PlacementRepositoryInterface;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Customer\Model\CustomerGroupInterface;
use Sylius\Component\Locale\Model\LocaleInterface;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * A snippet's placement whose page scope names a record the store no longer has: a broken reference, an error, as one
 * in a block's visibility condition is (BrokenConditionReference). Its code or UUID is left dangling (ADR 0002), and the
 * condition no longer counts it, so "is one of" no longer matches through it and "is not one of" no longer excludes
 * anything through it. Saving the placement keeps it (Slot\PageScopeValidator), and it's fixed by editing the page scope
 * in the Placements section of the snippet's overview page. The records are those a block's condition names
 * (ConditionRecords). A placement in a slot the code no longer declares, and a condition of a kind it no longer has,
 * aren't read: they show nothing, and are other kinds' problems (RemovedSlot, PageScopeMismatch). A record deleted, or
 * given another code or UUID, has the snippets whose placements may name it counted again. See "Deleted records in
 * conditions" in docs/spec/targeting.md and "Problems" in docs/spec/admin.md
 *
 * @internal
 */
#[AsProblemKind(lint: true)]
final readonly class BrokenPageScopeReference implements ReferenceProblemKindInterface, ReferenceTypesProblemKindInterface
{
    public const CODE = 'broken_page_scope_reference';

    /** The message naming a channel, locale or customer group the store no longer has, by its type */
    private const DELETED_STORE_CHOICES = [
        ConditionRecord::CHANNEL => 'setono_sylius_cms.problem.page_scope_deleted_channel',
        ConditionRecord::LOCALE => 'setono_sylius_cms.problem.page_scope_deleted_locale',
        ConditionRecord::CUSTOMER_GROUP => 'setono_sylius_cms.problem.page_scope_deleted_customer_group',
    ];

    public function __construct(
        private PlacementRepositoryInterface $placements,
        private SlotRegistryInterface $slots,
        private ConditionRecords $records,
        private BrokenReferences $brokenReferences,
    ) {
    }

    /**
     * The store's channels, locales and customer groups, besides the records of every reference type loader, which
     * condition parameters refer to as fields do
     */
    public static function getReferencedClasses(): array
    {
        return [ChannelInterface::class, LocaleInterface::class, CustomerGroupInterface::class];
    }

    /**
     * Page scopes name them by their codes (ADR 0002), so only deleting one or changing those breaks or mends a reference
     */
    public static function getReferenceFields(): array
    {
        return [ChannelInterface::class => 'code', LocaleInterface::class => 'code', CustomerGroupInterface::class => 'code'];
    }

    /**
     * A page scope is JSON that no portable query can search, and placements are few, so the placements in the slots the
     * code declares are loaded in one query and their page scopes checked here
     */
    public function findEntriesReferencing(array $referenced, array $formerValues = []): iterable
    {
        // The store's channels, locales or customer groups may have changed
        $this->records->reset();

        $ids = array_fill_keys($this->brokenReferences->idsOf($referenced, $formerValues), true);
        if ([] === $ids) {
            return [];
        }

        $slots = array_map(static fn (SlotMetadata $slot): string => $slot->identifier, $this->slots->all());

        $snippets = [];
        foreach ($this->placements->findBySlots($slots) as $placement) {
            if ($this->names($placement, $ids)) {
                $snippets[$placement->getSnippet()->getUuid()] ??= $placement->getSnippet();
            }
        }

        return array_values($snippets);
    }

    public function findIn(EntryInterface $entry): iterable
    {
        if (!$entry instanceof SnippetInterface) {
            return;
        }

        /** @var list<SlotMetadata> $slots the slot of each record */
        $slots = [];
        /** @var list<ConditionRecord> $named */
        $named = [];
        foreach ($this->placements->findBySnippet($entry) as $placement) {
            $slot = $this->slots->find($placement->getSlot());
            if (null === $slot) {
                continue;
            }

            foreach ($placement->getPageScope() as $condition) {
                foreach ($this->records->named($condition) as $record) {
                    $slots[] = $slot;
                    $named[] = $record;
                }
            }
        }

        foreach ($this->records->deleted($named) as $index => $record) {
            yield new Problem(self::CODE, Severity::Error, $entry, self::message($record, $slots[$index]), Fix::inPlacements($entry));
        }
    }

    /**
     * Whether the placement's page scope names any of the codes or UUIDs
     *
     * @param array<string, true> $ids
     */
    private function names(PlacementInterface $placement, array $ids): bool
    {
        foreach ($placement->getPageScope() as $condition) {
            foreach ($this->records->named($condition) as $record) {
                if (isset($ids[$record->id])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * A channel, locale or customer group is named by its code, as a block's condition names it, and any other record
     * by the parameter that refers to it and its type
     */
    private static function message(ConditionRecord $record, SlotMetadata $slot): TranslatableMessage
    {
        $slotLabel = new TranslatableMessage($slot->label);
        $deleted = self::DELETED_STORE_CHOICES[$record->type] ?? null;
        if (null !== $deleted) {
            return new TranslatableMessage($deleted, ['%code%' => $record->id, '%slot%' => $slotLabel]);
        }

        return new TranslatableMessage('setono_sylius_cms.problem.page_scope_broken_reference', [
            '%field%' => new TranslatableMessage($record->parameter->field->label),
            '%slot%' => $slotLabel,
            '%type%' => new TranslatableMessage(sprintf('setono_sylius_cms.reference_type.%s', $record->type)),
        ]);
    }
}
