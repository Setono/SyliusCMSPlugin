<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Transfer\Import;

use PHPUnit\Framework\TestCase;
use Setono\SyliusCMSPlugin\Event\ImportFinished;
use Setono\SyliusCMSPlugin\Transfer\Import\ConflictKind;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportAction;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportConflict;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportPlan;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportRefusal;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportResult;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportStatus;
use Setono\SyliusCMSPlugin\Transfer\Import\PlannedRecord;
use Setono\SyliusCMSPlugin\Transfer\Import\RecordKind;
use Setono\SyliusCMSPlugin\Transfer\Import\UnresolvedReference;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * An import's result. ImportCommandTest has the exit code setono:cms:import exits with for it
 */
final class ImportResultTest extends TestCase
{
    private const PAGE = '0193a5be-71b0-7a3c-9d4e-5f6a7b8c9d0e';

    private const SNIPPET = '0193a5be-7255-7f00-8a1b-2c3d4e5f6a7b';

    private const PRESET = '0193a5be-7400-7d3e-8f4a-5b6c7d8e9f0a';

    /**
     * @test
     */
    public function it_applied_or_the_dry_run_would(): void
    {
        self::assertSame(ImportStatus::Applied, ImportResult::applied(self::plan(), dryRun: false)->status);
        self::assertSame(ImportStatus::WouldApply, ImportResult::applied(self::plan(), dryRun: true)->status);
    }

    /**
     * @test
     */
    public function it_is_invalid_without_a_plan_when_what_it_read_is_not_an_export_it_reads(): void
    {
        $result = ImportResult::invalid('The export has the format 2, but this version of the plugin reads format 1');

        self::assertSame(ImportStatus::Invalid, $result->status);
        self::assertSame('The export has the format 2, but this version of the plugin reads format 1', $result->invalid);
        self::assertNull($result->plan);
        self::assertSame([], $result->created());
        self::assertSame([], $result->unresolvedReferences());
    }

    /**
     * @test
     */
    public function it_refused_with_its_plan(): void
    {
        $plan = self::plan(conflicts: [self::conflict(ConflictKind::Draft)]);

        self::assertSame(ImportStatus::Refused, ImportResult::refused($plan)->status);
        self::assertSame($plan, ImportResult::refused($plan)->plan);
    }

    /**
     * @test
     */
    public function it_lists_the_records_it_created_updated_and_left_unchanged(): void
    {
        $result = ImportResult::applied(self::plan(), dryRun: false);

        self::assertSame([self::SNIPPET], $result->created());
        self::assertSame([self::PAGE, self::PRESET], $result->updated());
        self::assertSame([], $result->unchanged());
    }

    /**
     * What a listener of ImportFinished reads, as its test builds it. See "Events" in docs/spec/extending.md
     *
     * @test
     */
    public function it_is_built_with_the_records_and_references_of_an_import_that_applied(): void
    {
        $reference = new UnresolvedReference(uuid: self::PAGE, label: 'Autumn sale', type: 'taxon', id: 't_shirts');
        $result = ImportResult::of(created: [self::SNIPPET], updated: [self::PAGE], unchanged: [self::PRESET], unresolvedReferences: [$reference]);

        self::assertSame([self::SNIPPET], $result->created());
        self::assertSame([self::PAGE], $result->updated());
        self::assertSame([self::PRESET], $result->unchanged());
        self::assertSame([$reference], $result->unresolvedReferences());
        self::assertSame([self::SNIPPET, self::PAGE], (new ImportFinished($result))->getAffectedUuids());

        $nothing = ImportResult::of();
        self::assertSame([], $nothing->created());
        self::assertSame([], $nothing->updated());
        self::assertSame([], $nothing->unchanged());
        self::assertSame([], $nothing->unresolvedReferences());
    }

    /**
     * @test
     */
    public function it_is_refused_while_a_conflict_blocks_it_unless_overwriting_resolves_each(): void
    {
        $plan = self::plan(conflicts: [self::conflict(ConflictKind::Draft)]);
        self::assertTrue($plan->isRefused(overwrite: false));
        self::assertFalse($plan->isRefused(overwrite: true));

        self::assertTrue(self::plan(conflicts: [self::conflict(ConflictKind::UrlClash)])->isRefused(overwrite: true));
        self::assertTrue(self::plan(refusals: [new ImportRefusal(null, new TranslatableMessage('setono_sylius_cms.import.unknown_block_type', ['%title%' => 'Autumn sale', '%type%' => 'countdown']))])->isRefused(overwrite: true));
        self::assertFalse(self::plan()->isRefused(overwrite: false));
    }

    /**
     * @param list<ImportConflict> $conflicts
     * @param list<ImportRefusal> $refusals
     */
    private static function plan(array $conflicts = [], array $refusals = []): ImportPlan
    {
        return new ImportPlan(
            [
                new PlannedRecord(RecordKind::Entry, self::PAGE, 'Autumn sale', true, ImportAction::Update, 'page'),
                new PlannedRecord(RecordKind::Entry, self::SNIPPET, 'Autumn banner', false, ImportAction::Create, 'snippet'),
                new PlannedRecord(RecordKind::Preset, self::PRESET, 'Autumn hero', true, ImportAction::Update),
            ],
            $conflicts,
            $refusals,
        );
    }

    private static function conflict(ConflictKind $kind): ImportConflict
    {
        return new ImportConflict($kind, self::PAGE, new TranslatableMessage('setono_sylius_cms.import.conflict.' . $kind->value, ['%title%' => 'Autumn sale']));
    }
}
