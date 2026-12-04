<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

use Setono\SyliusCMSPlugin\Registry\BindablePropertyMetadata;
use Setono\SyliusCMSPlugin\Registry\BindablePropertyRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\BlockTypeRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\ConditionKindMetadata;
use Setono\SyliusCMSPlugin\Registry\ConditionKindRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\ContentTypeMetadata;
use Setono\SyliusCMSPlugin\Registry\ContentTypeRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\ContextKeyRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\LayoutRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\SlotRegistryInterface;
use Setono\SyliusCMSPlugin\Registry\SourceMetadata;
use Setono\SyliusCMSPlugin\Registry\SourceRegistryInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * A hash of the problem kinds whose problems are stored, with their code, of the reference type loaders and what they
 * load, which the broken reference kinds read, and of the registries the kinds read: the block types, content types,
 * layouts, condition kinds and sources, each with its fields, and so the field types, the slots, the context keys and
 * the bindable properties. A deploy that adds or removes any of them, switches one off, changes a kind's class, or
 * changes the records a loader loads or the field they're referred to by changes it. The routes aren't in it: setono:cms:check-routes counts again the entries it checks. It's
 * read once a request
 *
 * @internal
 */
final class ProblemCountFingerprint implements ProblemCountFingerprintInterface, ResetInterface
{
    /**
     * What's counted with the problems: raised when something more is counted, so every entry is counted again, such as
     * 2 for the locales each entry is complete in (Problem\EntryCounterInterface)
     */
    private const COUNTED = 2;

    /** @var non-empty-string|null */
    private ?string $fingerprint = null;

    /**
     * @param array<class-string, string> $kinds the classes of the kinds whose problems are stored, each with a hash of its
     *                                          file, which RegisterProblemKindsPass hands it
     * @param array<string, array{of: class-string, by: string}> $referenceTypes the reference type loaders by type, each
     *                                                                           with the class of its records and the
     *                                                                           field they're referred to by, which
     *                                                                           RegisterReferenceTypeLoadersPass hands it
     */
    public function __construct(
        private readonly array $kinds,
        private readonly array $referenceTypes,
        private readonly BlockTypeRegistryInterface $blockTypes,
        private readonly ContentTypeRegistryInterface $contentTypes,
        private readonly LayoutRegistryInterface $layouts,
        private readonly ConditionKindRegistryInterface $conditionKinds,
        private readonly ?SourceRegistryInterface $sources = null,
        private readonly ?SlotRegistryInterface $slots = null,
        private readonly ?ContextKeyRegistryInterface $contextKeys = null,
        private readonly ?BindablePropertyRegistryInterface $bindableProperties = null,
    ) {
    }

    public function get(): string
    {
        return $this->fingerprint ??= hash('xxh128', serialize([
            self::COUNTED,
            $this->kinds,
            $this->referenceTypes,
            $this->blockTypes->all(),
            $contentTypes = $this->contentTypes->all(),
            array_map(fn (ContentTypeMetadata $contentType): array => $this->layouts->all($contentType->code), $contentTypes),
            // What a condition kind declares, without its service
            array_map(static fn (ConditionKindMetadata $kind): array => [$kind->code, $kind->needs, $kind->reads, $kind->params, $kind->fields], $this->conditionKinds->all()),
            // What a source declares, without its service, and whether it's switched off
            array_map(static fn (SourceMetadata $source): array => [$source->code, $source->of, $source->needs, $source->params, $source->fields, $source->disabled], $this->sources?->all() ?? []),
            $this->slots?->all() ?? [],
            $this->contextKeys?->all() ?? [],
            // The bindings of the bindable properties, without their services
            array_map(static fn (BindablePropertyMetadata $property): string => $property->binding(), $this->bindableProperties?->all() ?? []),
        ]));
    }

    public function reset(): void
    {
        $this->fingerprint = null;
    }
}
