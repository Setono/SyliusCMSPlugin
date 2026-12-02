<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Command;

use Doctrine\Persistence\ObjectManager;
use Setono\SyliusCMSPlugin\Registry\ContentTypeRegistryInterface;
use Setono\SyliusCMSPlugin\Repository\EditorPresetRepositoryInterface;
use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Setono\SyliusCMSPlugin\Upgrade\EntryRewriterInterface;
use Setono\SyliusCMSPlugin\Upgrade\PresetRewriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Runs the upgraders over all stored data and writes it back: the rows, drafts and revisions of every entry, and every
 * editor preset. See "Console commands" in docs/spec/extending.md
 *
 * @internal
 */
#[AsCommand(name: 'setono:cms:upgrade', description: 'Runs the upgraders over all stored CMS data and writes it back')]
final class UpgradeCommand extends Command
{
    /**
     * @param ObjectManager $manager the manager of entries, drafts, revisions and editor presets
     */
    public function __construct(
        private readonly EntryRepositoryInterface $entries,
        private readonly EntryRewriterInterface $rewriter,
        private readonly ContentTypeRegistryInterface $contentTypes,
        private readonly ObjectManager $manager,
        private readonly EditorPresetRepositoryInterface $presets,
        private readonly PresetRewriter $presetRewriter,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Reports what would be upgraded, and writes nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = true === $input->getOption('dry-run');
        $verb = $dryRun ? 'Would upgrade' : 'Upgraded';

        $blockTrees = $drafts = $revisions = 0;
        foreach (Batches::of($this->entries->iterateAll(), fn () => $this->writeBatch($dryRun)) as $entry) {
            $rewrite = $this->rewriter->rewrite($entry);
            $what = sprintf('the %s %s', $this->contentTypes->getByEntry($entry)->code, $entry->getUuid());

            if ($rewrite->blockTree) {
                ++$blockTrees;
                $io->writeln(sprintf('%s the block tree of %s', $verb, $what));
            }

            if ($rewrite->draft) {
                ++$drafts;
                $io->writeln(sprintf('%s the draft of %s', $verb, $what));
            }

            if ($rewrite->revisions > 0) {
                $revisions += $rewrite->revisions;
                $io->writeln(sprintf('%s %s of %s', $verb, self::count($rewrite->revisions, 'revision'), $what));
            }

            foreach ($rewrite->newer as $newer) {
                $io->warning(sprintf('In %s: %s. It\'s kept as it is', $what, $newer));
            }
        }

        $this->writeBatch($dryRun);

        // Editor presets are few, so they're written in one go
        $presets = 0;
        $editorPresets = $this->presets->findAllInCreationOrder();
        foreach ($editorPresets as $preset) {
            $what = sprintf('the editor preset %s', $preset->getUuid());
            $rewrite = $this->presetRewriter->rewrite($preset);
            if ($rewrite->rewritten) {
                ++$presets;
                $io->writeln(sprintf('%s %s', $verb, $what));
            }

            foreach ($rewrite->newer as $newer) {
                $io->warning(sprintf('In %s: %s. It\'s kept as it is', $what, $newer));
            }
        }

        if ([] !== $editorPresets) {
            $this->writeBatch($dryRun);
        }

        $counts = self::list(array_filter([
            0 === $blockTrees ? null : self::count($blockTrees, 'block tree'),
            0 === $drafts ? null : self::count($drafts, 'draft'),
            0 === $revisions ? null : self::count($revisions, 'revision'),
            0 === $presets ? null : self::count($presets, 'editor preset'),
        ], static fn (?string $count): bool => null !== $count));
        if ('' === $counts) {
            $io->success('Everything is up to date.');
        } elseif ($dryRun) {
            $io->success(sprintf('Dry run: %s would be upgraded. Nothing was written.', $counts));
        } else {
            $io->success(sprintf('Upgraded %s.', $counts));
        }

        return Command::SUCCESS;
    }

    /**
     * Writes the batch, unless it's a dry run, and clears the manager, which drops a dry run's changes
     */
    private function writeBatch(bool $dryRun): void
    {
        if (!$dryRun) {
            $this->manager->flush();
        }

        $this->manager->clear();
    }

    /**
     * @param array<array-key, string> $items
     */
    private static function list(array $items): string
    {
        $last = array_pop($items);

        return [] === $items ? (string) $last : sprintf('%s and %s', implode(', ', $items), $last);
    }

    private static function count(int $count, string $noun): string
    {
        return sprintf('%d %s%s', $count, $noun, 1 === $count ? '' : 's');
    }
}
