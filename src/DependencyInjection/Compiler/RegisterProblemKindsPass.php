<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\DependencyInjection\Compiler;

use Setono\SyliusCMSPlugin\Command\LintCommand;
use Setono\SyliusCMSPlugin\Problem\ProblemCountFingerprint;
use Setono\SyliusCMSPlugin\Problem\ProblemCountListener;
use Setono\SyliusCMSPlugin\Problem\ProblemCountProvider;
use Setono\SyliusCMSPlugin\Problem\ProblemCountUpdater;
use Setono\SyliusCMSPlugin\Problem\ProblemFinder;
use Setono\SyliusCMSPlugin\Problem\ProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\ReferenceProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\ReferenceTypesProblemKindInterface;
use Setono\SyliusCMSPlugin\Problem\TimeDependentProblemKindInterface;
use Setono\SyliusCMSPlugin\Registry\AttributeReader;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PriorityTaggedServiceTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Hands the problem kinds, the services tagged setono_sylius_cms.problem_kind, to the problem finder, which the
 * overview page reads every kind through, and those whose class has #[AsProblemKind(lint: true)] to setono:cms:lint.
 * The time-dependent kinds go to the problem count provider, which finds their problems when it reads the counts, and
 * the others to the problem count updater, which stores theirs, with their classes and a hash of each one's file to the
 * fingerprint of what the counts depend on, so a deploy that changes a kind's code counts every entry again.
 * Those of them about references go to the problem count listener, with the classes they reference and the fields
 * they refer to them by, which for a kind about every reference type include the records of each reference type
 * loader. A tag's `priority` orders them. See "Problem kinds" in docs/spec/extending.md and "Problems"
 * in docs/spec/admin.md
 *
 * @internal
 */
final class RegisterProblemKindsPass implements CompilerPassInterface
{
    use PriorityTaggedServiceTrait;

    public const TAG = 'setono_sylius_cms.problem_kind';

    public function process(ContainerBuilder $container): void
    {
        $kinds = $this->findAndSortTaggedServices(self::TAG, $container);
        $classes = TaggedClasses::of($container, self::TAG, 'problem kind');
        $linted = self::linted($kinds, $classes);

        if ($container->hasDefinition(ProblemFinder::class)) {
            $container->getDefinition(ProblemFinder::class)->setArgument(0, new IteratorArgument($kinds));
        }

        if ($container->hasDefinition(LintCommand::class)) {
            $container->getDefinition(LintCommand::class)->setArgument(5, new IteratorArgument($linted));
        }

        // A time-dependent kind's problems are found when the counts are read, and every other kind's are stored
        $timeDependent = $stored = [];
        foreach ($kinds as $kind) {
            if (is_a($classes[(string) $kind], TimeDependentProblemKindInterface::class, true)) {
                $timeDependent[] = $kind;
            } else {
                $stored[] = $kind;
            }
        }

        if ($container->hasDefinition(ProblemCountUpdater::class)) {
            $container->getDefinition(ProblemCountUpdater::class)->setArgument(0, new IteratorArgument($stored));
        }

        if ($container->hasDefinition(ProblemCountFingerprint::class)) {
            $container->getDefinition(ProblemCountFingerprint::class)->setArgument(0, self::fileHashesOf($container, array_map(static fn (Reference $kind): string => $classes[(string) $kind], $stored)));
        }

        if ($container->hasDefinition(ProblemCountProvider::class)) {
            $container->getDefinition(ProblemCountProvider::class)->setArgument(2, new IteratorArgument($timeDependent));
        }

        // What the kinds about references read is known now, so a flush is checked without building a kind
        if ($container->hasDefinition(ProblemCountListener::class)) {
            $loadedRecordFields = RegisterReferenceTypeLoadersPass::recordFields(RegisterReferenceTypeLoadersPass::loaders($container));
            $referenceKinds = $declared = $referencedClasses = [];
            foreach ($stored as $kind) {
                $class = $classes[(string) $kind];
                if (is_a($class, ReferenceProblemKindInterface::class, true)) {
                    $referenceKinds[] = $kind;
                    $declared[] = $kindDeclared = self::declaredReferences($class, $loadedRecordFields);
                    $referencedClasses = [...$referencedClasses, ...$kindDeclared[0]];
                }
            }

            $container->getDefinition(ProblemCountListener::class)
                ->setArgument(1, new IteratorArgument($referenceKinds))
                ->setArgument(2, array_values(array_unique($referencedClasses)))
                ->setArgument(3, self::referenceFields($declared))
                ->setArgument(4, $loadedRecordFields)
            ;
        }
    }

    /**
     * The classes a kind about references reads, with the fields it refers to them by, by class: what it declares, and
     * for a kind about every reference type, the records of each reference type loader too
     *
     * @param class-string<ReferenceProblemKindInterface> $kind
     * @param array<class-string, list<string>> $loadedRecordFields
     *
     * @return array{list<class-string>, array<class-string, string|list<string>>}
     */
    private static function declaredReferences(string $kind, array $loadedRecordFields): array
    {
        $classes = $kind::getReferencedClasses();
        $fields = $kind::getReferenceFields();
        if (is_a($kind, ReferenceTypesProblemKindInterface::class, true)) {
            $classes = [...$classes, ...array_keys($loadedRecordFields)];
            $fields += $loadedRecordFields;
        }

        return [$classes, $fields];
    }

    /**
     * The referenced classes that every kind about them refers to by a field, with those fields, so a write of one that
     * neither deletes it nor changes a field counts nothing. A class any kind reads every write of is left out
     *
     * @param list<array{list<class-string>, array<class-string, string|list<string>>}> $declared what each kind about
     *                                                                                          references reads
     *
     * @return array<class-string, list<string>>
     */
    private static function referenceFields(array $declared): array
    {
        /** @var array<class-string, list<string>|null> $fields null for a class whose every write counts */
        $fields = [];
        foreach ($declared as [$classes, $byClass]) {
            foreach ($classes as $class) {
                $field = $byClass[$class] ?? null;
                $fields[$class] = null === $field || (array_key_exists($class, $fields) && null === $fields[$class])
                    ? null
                    : array_values(array_unique([...$fields[$class] ?? [], ...(array) $field]));
            }
        }

        return array_filter($fields, static fn (?array $classFields): bool => null !== $classFields);
    }

    /**
     * The kinds' classes, each with a hash of its file, which it registers as a resource of the container, so the
     * container is built again when one changes, as in development
     *
     * @param list<class-string> $classes
     *
     * @return array<class-string, string>
     */
    private static function fileHashesOf(ContainerBuilder $container, array $classes): array
    {
        $hashes = [];
        foreach ($classes as $class) {
            $file = (new \ReflectionClass($class))->getFileName();
            $hash = is_string($file) ? hash_file('xxh128', $file) : false;
            // Only PHP's own classes have no file
            if (!is_string($file) || !is_string($hash)) {
                throw new \LogicException(sprintf('The problem kind %s must be a class declared in a file', $class));
            }

            $container->addResource(new FileResource($file));
            $hashes[$class] = $hash;
        }

        return $hashes;
    }

    /**
     * The kinds whose class has #[AsProblemKind(lint: true)], in their order. Autoconfiguration tags a class for the
     * attribute alone, so one that isn't a problem kind fails here rather than when the admin first reads it
     *
     * @param array<Reference> $kinds
     * @param array<string, class-string> $classes by service id
     *
     * @return list<Reference>
     */
    private static function linted(array $kinds, array $classes): array
    {
        $linted = [];
        foreach ($kinds as $kind) {
            $class = $classes[(string) $kind];
            $attribute = AttributeReader::problemKind($class);
            if (null === $attribute) {
                continue;
            }

            if (!is_a($class, ProblemKindInterface::class, true)) {
                throw new \LogicException(sprintf('The class %s has #[AsProblemKind], so it must implement %s', $class, ProblemKindInterface::class));
            }

            if ($attribute->lint) {
                $linted[] = $kind;
            }
        }

        return $linted;
    }
}
