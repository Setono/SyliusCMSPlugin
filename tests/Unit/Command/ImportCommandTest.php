<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Command;

use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Setono\SyliusCMSPlugin\Command\ImportCommand;
use Setono\SyliusCMSPlugin\Transfer\Format\ExportFormat;
use Setono\SyliusCMSPlugin\Transfer\Import\ConflictKind;
use Setono\SyliusCMSPlugin\Transfer\Import\ExportSources;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportAction;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportConflict;
use Setono\SyliusCMSPlugin\Transfer\Import\ImporterInterface;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportPlan;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportRefusal;
use Setono\SyliusCMSPlugin\Transfer\Import\ImportResult;
use Setono\SyliusCMSPlugin\Transfer\Import\PlannedRecord;
use Setono\SyliusCMSPlugin\Transfer\Import\RecordKind;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The code setono:cms:import exits with for the import's result, which a dry run exits with too, so it works as a gate
 * in CI and deploys. See "Commands" in docs/spec/transfer.md
 */
final class ImportCommandTest extends TestCase
{
    use ProphecyTrait;

    private const PAGE = '0193a5be-71b0-7a3c-9d4e-5f6a7b8c9d0e';

    /** @var ObjectProphecy<ImporterInterface> */
    private ObjectProphecy $importer;

    private string $export;

    protected function setUp(): void
    {
        $this->importer = $this->prophesize(ImporterInterface::class);

        // A folder with a manifest is an export the command opens. The importer reads it
        $this->export = sys_get_temp_dir() . '/cms-import-command-' . bin2hex(random_bytes(4));
        mkdir($this->export);
        touch($this->export . '/' . ExportFormat::MANIFEST);
    }

    protected function tearDown(): void
    {
        unlink($this->export . '/' . ExportFormat::MANIFEST);
        rmdir($this->export);
    }

    /**
     * @test
     */
    public function it_exits_with_0_when_it_applied_or_the_dry_run_would(): void
    {
        self::assertSame(0, $this->exitCodeFor(ImportResult::applied(self::plan(), dryRun: false)));
        self::assertSame(0, $this->exitCodeFor(ImportResult::applied(self::plan(), dryRun: true), ['--dry-run' => true]));
    }

    /**
     * @test
     */
    public function it_exits_with_2_when_what_it_read_is_not_an_export_it_reads(): void
    {
        self::assertSame(2, $this->exitCodeFor(ImportResult::invalid('The export has the format 2, but this version of the plugin reads format 1')));
    }

    /**
     * @test
     */
    public function it_exits_with_2_when_the_path_is_no_export(): void
    {
        $tester = new CommandTester(new ImportCommand($this->importer->reveal(), $this->prophesize(TranslatorInterface::class)->reveal(), new ExportSources(1024)));

        self::assertSame(2, $tester->execute(['path' => $this->export . '/nothing-here']));
    }

    /**
     * @test
     */
    public function it_exits_with_3_when_it_refused_only_because_of_conflicts_overwriting_resolves(): void
    {
        $plan = self::plan(conflicts: [self::conflict(ConflictKind::Draft), self::conflict(ConflictKind::ScheduledPublish), self::conflict(ConflictKind::Stale)]);

        self::assertSame(3, $this->exitCodeFor(ImportResult::refused($plan)));
        self::assertSame(3, ImportCommand::EXIT_CONFLICTS);
    }

    /**
     * @test
     */
    public function it_exits_with_1_when_it_refused_for_a_reason_overwriting_does_not_fix(): void
    {
        $refusal = new ImportRefusal(self::PAGE, new TranslatableMessage('setono_sylius_cms.import.unknown_block_type', ['%title%' => 'Autumn sale', '%type%' => 'countdown']));

        self::assertSame(1, $this->exitCodeFor(ImportResult::refused(self::plan(conflicts: [self::conflict(ConflictKind::Stale), self::conflict(ConflictKind::UrlClash)]))));
        self::assertSame(1, $this->exitCodeFor(ImportResult::refused(self::plan(refusals: [$refusal]))));
        self::assertSame(1, $this->exitCodeFor(ImportResult::refused(self::plan(conflicts: [self::conflict(ConflictKind::Draft)], refusals: [$refusal]))));
    }

    /**
     * @param array<string, bool> $options
     */
    private function exitCodeFor(ImportResult $result, array $options = []): int
    {
        $this->importer->import(Argument::cetera())->willReturn($result);
        $translator = $this->prophesize(TranslatorInterface::class);
        $translator->trans(Argument::cetera())->willReturnArgument(0);

        $tester = new CommandTester(new ImportCommand($this->importer->reveal(), $translator->reveal(), new ExportSources(1024)));

        return $tester->execute(['path' => $this->export, ...$options]);
    }

    /**
     * @param list<ImportConflict> $conflicts
     * @param list<ImportRefusal> $refusals
     */
    private static function plan(array $conflicts = [], array $refusals = []): ImportPlan
    {
        return new ImportPlan([new PlannedRecord(RecordKind::Entry, self::PAGE, 'Autumn sale', true, ImportAction::Update, 'page')], $conflicts, $refusals);
    }

    private static function conflict(ConflictKind $kind): ImportConflict
    {
        return new ImportConflict($kind, self::PAGE, new TranslatableMessage('setono_sylius_cms.import.conflict.' . $kind->value, ['%title%' => 'Autumn sale']));
    }
}
