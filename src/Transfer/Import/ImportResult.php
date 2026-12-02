<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Transfer\Import;

/**
 * How an import ended, with its plan. A refusal is a result, not an error, so the admin's import on the Messenger
 * worker records it rather than Messenger retrying it (#281). See "Who runs it" and "Commands" in
 * docs/spec/transfer.md
 *
 * ImportFinished carries it to listeners, to whom created(), updated(), unchanged() and unresolvedReferences() are
 * promised. The rest is internal. See "Events" in docs/spec/extending.md
 */
final readonly class ImportResult
{
    /**
     * @param ImportPlan|null $plan null for an export it can't read
     * @param string|null $invalid why it can't read the export, in English, as the code says it
     */
    private function __construct(
        /** @internal */
        public ImportStatus $status,
        /** @internal */
        public ?ImportPlan $plan,
        /** @internal */
        public ?string $invalid = null,
    ) {
    }

    /**
     * @internal
     */
    public static function applied(ImportPlan $plan, bool $dryRun): self
    {
        return new self($dryRun ? ImportStatus::WouldApply : ImportStatus::Applied, $plan);
    }

    /**
     * @internal
     */
    public static function refused(ImportPlan $plan): self
    {
        return new self(ImportStatus::Refused, $plan);
    }

    /**
     * @internal
     */
    public static function invalid(string $reason): self
    {
        return new self(ImportStatus::Invalid, null, $reason);
    }

    /**
     * @return list<string> the UUIDs of the records it created, or a dry run would, entries first
     */
    public function created(): array
    {
        return $this->plan?->uuids(ImportAction::Create) ?? [];
    }

    /**
     * @return list<string> the UUIDs of the records it updated, or a dry run would, entries first
     */
    public function updated(): array
    {
        return $this->plan?->uuids(ImportAction::Update) ?? [];
    }

    /**
     * @return list<string> the UUIDs of the records the target has identical, which it skipped
     */
    public function unchanged(): array
    {
        return $this->plan?->uuids(ImportAction::Unchanged) ?? [];
    }

    /**
     * @return list<UnresolvedReference>
     */
    public function unresolvedReferences(): array
    {
        return $this->plan->unresolvedReferences ?? [];
    }
}
