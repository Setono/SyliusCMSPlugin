<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tree;

/**
 * An entry's block tree in the stored block tree format. See "The tree" in docs/spec/content-model.md
 */
final class StoredTree
{
    /**
     * @internal
     *
     * @param list<StoredBlock> $blocks the top-level blocks, in order
     */
    public function __construct(
        public ?StoredLayout $layout,
        public array $blocks,
    ) {
    }

    /**
     * A clone is a deep copy, so changing it leaves the original as it is
     *
     * @internal
     */
    public function __clone()
    {
        if (null !== $this->layout) {
            $this->layout = clone $this->layout;
        }

        $this->blocks = array_map(static fn (StoredBlock $block): StoredBlock => clone $block, $this->blocks);
    }

    /**
     * @internal
     */
    public function findBlock(string $key): ?StoredBlock
    {
        return self::find($this->blocks, $key);
    }

    /**
     * Inserts a block at $index, clamped to the list, at the top level or into the children of the block with the key $parent
     *
     * @internal
     *
     * @return bool whether it was inserted, which it isn't when the tree has no block with the key $parent
     */
    public function insertBlock(StoredBlock $block, int $index, ?string $parent = null): bool
    {
        if (null === $parent) {
            self::insert($this->blocks, $block, $index);

            return true;
        }

        $parentBlock = $this->findBlock($parent);
        if (null === $parentBlock) {
            return false;
        }

        self::insert($parentBlock->children, $block, $index);

        return true;
    }

    /**
     * Removes the block with this key, wherever it is, together with its children
     *
     * @internal
     *
     * @return bool whether a block was removed
     */
    public function removeBlock(string $key): bool
    {
        return self::remove($this->blocks, $key);
    }

    /**
     * @return list<StoredBlock> every block in the tree, depth first
     */
    public function allBlocks(): array
    {
        $all = [];
        $walk = static function (array $blocks) use (&$all, &$walk): void {
            /** @var list<StoredBlock> $blocks */
            foreach ($blocks as $block) {
                $all[] = $block;
                $walk($block->children);
            }
        };
        $walk($this->blocks);

        return $all;
    }

    /**
     * @internal
     *
     * @return list<string> every block key in the tree, depth first
     */
    public function keys(): array
    {
        $keys = [];
        foreach ($this->blocks as $block) {
            $keys = [...$keys, ...$block->keys()];
        }

        return $keys;
    }

    /**
     * @param list<StoredBlock> $blocks
     */
    private static function insert(array &$blocks, StoredBlock $block, int $index): void
    {
        array_splice($blocks, max(0, min($index, count($blocks))), 0, [$block]);
    }

    /**
     * @param list<StoredBlock> $blocks
     */
    private static function find(array $blocks, string $key): ?StoredBlock
    {
        foreach ($blocks as $block) {
            if ($block->key === $key) {
                return $block;
            }

            $found = self::find($block->children, $key);
            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @param list<StoredBlock> $blocks
     */
    private static function remove(array &$blocks, string $key): bool
    {
        foreach ($blocks as $index => $block) {
            if ($block->key === $key) {
                array_splice($blocks, $index, 1);

                return true;
            }

            if (self::remove($block->children, $key)) {
                return true;
            }
        }

        return false;
    }
}
