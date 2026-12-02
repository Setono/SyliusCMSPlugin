<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Transfer\Import;

/**
 * How an import ended, with its plan. A refusal is a result, not an error, so the admin's import on the Messenger
 * worker records it rather than Messenger retrying it (#281). See "Who runs it" and "Commands" in
 * docs/spec/transfer.md
 *
 * ImportFinished carries it to listeners, to whom of(), created(), updated(), unchanged() and unresolvedReferences()
 * are promised. The rest is internal. See "Events" in docs/spec/extending.md
 */
final readonly class ImportResult
{
    /**
     * @param ImportPlan|null $plan null for an export it can't read, and for a result built with of()
     * @param string|null $invalid why it can't read the export, in English, as the code says it
     * @param list<string> $created
     * @param list<string> $updated
     * @param list<string> $unchanged
     * @param list<UnresolvedReference> $unresolvedReferences
     */
    private function __construct(
        /** @internal */
        public ImportStatus $status,
        /** @internal */
        public ?ImportPlan $plan,
        /** @internal */
        public ?string $invalid = null,
        private array $created = [],
        private array $updated = [],
        private array $unchanged = [],
        private array $unresolvedReferences = [],
    ) {
    }

    /**
     * The result of an import that applied, with the records it created, updated and left unchanged and the references
     * that don't resolve, such as a test of an ImportFinished listener builds. Only the plugin builds one with its plan
     *
     * @param list<string> $created UUIDs, entries first
     * @param list<string> $updated UUIDs, entries first
     * @param list<string> $unchanged UUIDs, entries first
     * @param list<UnresolvedReference> $unresolvedReferences
     */
    public static function of(array $created = [], array $updated = [], array $unchanged = [], array $unresolvedReferences = []): self
    {
        return new self(ImportStatus::Applied, null, null, $created, $updated, $unchanged, $unresolvedReferences);
    }

    /**
     * @internal
     */
    public static function applied(ImportPlan $plan, bool $dryRun): self
    {
        return self::withPlan($dryRun ? ImportStatus::WouldApply : ImportStatus::Applied, $plan);
    }

    /**
     * @internal
     */
    public static function refused(ImportPlan $plan): self
    {
        return self::withPlan(ImportStatus::Refused, $plan);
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
        return $this->created;
    }

    /**
     * @return list<string> the UUIDs of the records it updated, or a dry run would, entries first
     */
    public function updated(): array
    {
        return $this->updated;
    }

    /**
     * @return list<string> the UUIDs of the records the target has identical, which it skipped
     */
    public function unchanged(): array
    {
        return $this->unchanged;
    }

    /**
     * @return list<UnresolvedReference>
     */
    public function unresolvedReferences(): array
    {
        return $this->unresolvedReferences;
    }

    private static function withPlan(ImportStatus $status, ImportPlan $plan): self
    {
        return new self(
            $status,
            $plan,
            created: $plan->uuids(ImportAction::Create),
            updated: $plan->uuids(ImportAction::Update),
            unchanged: $plan->uuids(ImportAction::Unchanged),
            unresolvedReferences: $plan->unresolvedReferences,
        );
    }
}
