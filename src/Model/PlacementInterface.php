<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Model;

use Sylius\Resource\Model\ResourceInterface;

/**
 * The showing of one snippet in one slot, limited by a page scope, at a position in the slot. It isn't part of the
 * snippet: it takes effect on save, outside the draft (ADR 0005), and it stores the slot's identifier, never a template
 * event's name (ADR 0004). Change placements through PlacementEditorInterface, which fires PlacementsChanged.
 * See "Placements" in docs/spec/slots.md
 */
interface PlacementInterface extends ResourceInterface
{
    public function getId(): ?int;

    public function getUuid(): string;

    /**
     * For a placement an import creates, which keeps the UUID it has in the export (docs/spec/transfer.md#placements)
     *
     * @internal
     */
    public function setUuid(string $uuid): void;

    public function getSnippet(): SnippetInterface;

    /**
     * The identifier of the slot it shows the snippet in, which the code may no longer declare
     */
    public function getSlot(): string;

    /**
     * The conditions on host-page context that decide which shop pages it shows on, in the stored condition format.
     * Empty means every page the slot appears on
     *
     * @return list<array<string, mixed>>
     */
    public function getPageScope(): array;

    /**
     * @param list<array<string, mixed>> $pageScope the conditions, in the stored condition format
     */
    public function setPageScope(array $pageScope): void;

    /**
     * Its place in the order of the slot's placements, from every snippet: lower comes first
     */
    public function getPosition(): int;

    public function setPosition(int $position): void;

    /**
     * Whether it's a capped slot's fallback: its page scope is empty and its snippet is published, enabled and for
     * everyone, so it matches every page and every shopper, wherever it sits in the slot. The one definition the
     * capped_slot_without_catch_all warning, who a placement wins for and the Order… dialog read. See "Capped slots" in
     * docs/spec/targeting.md
     */
    public function isCatchAll(): bool;
}
