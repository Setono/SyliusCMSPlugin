<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

use Psr\Container\ContainerInterface;
use Setono\SyliusCMSPlugin\Field\Reference;
use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Rendering\ReferenceLoader;
use Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface;
use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Sylius\Resource\Model\CodeAwareInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * What the problem kinds that flag broken references share: which references no longer resolve, and which entries may
 * refer to a record that was deleted or given another code or UUID. Content refers to Sylius's records by their codes
 * and to the CMS's by their UUIDs (ADR 0002), and to a project's by the field its reference type loader names. See
 * "References" in docs/spec/content-model.md and "Reference types" in docs/spec/extending.md
 *
 * @internal
 */
final readonly class BrokenReferences
{
    private PropertyAccessorInterface $propertyAccessor;

    /**
     * @param ContainerInterface $typeLoaders the ReferenceTypeLoaderInterface of each reference type, by type
     * @param array<class-string, list<string>> $recordFields the fields content refers to the records of each loader's
     *                                                        class by, as its #[AsReferenceTypeLoader] names them
     */
    public function __construct(
        private ContainerInterface $typeLoaders,
        private EntryRepositoryInterface $entries,
        private array $recordFields = [],
    ) {
        $this->propertyAccessor = PropertyAccess::createPropertyAccessor();
    }

    /**
     * The references among these that no longer resolve, as the store no longer has their records, with their keys. Only
     * a reference of a type with a loader is checked, with one query per type
     *
     * @template TKey of array-key
     *
     * @param array<TKey, Reference> $references
     *
     * @return array<TKey, Reference>
     */
    public function broken(array $references): array
    {
        $checked = array_filter($references, fn (Reference $reference): bool => $this->typeLoaders->has($reference->type));

        $existing = [];
        foreach (ReferenceLoader::idsByType($checked) as $type => $ids) {
            $loader = $this->typeLoaders->get($type);
            if ($loader instanceof ReferenceTypeLoaderInterface) {
                $existing[$type] = array_fill_keys($loader->existing($ids), true);
            }
        }

        return array_filter($checked, static fn (Reference $reference): bool => !isset($existing[$reference->type][$reference->id]));
    }

    /**
     * The entries that may refer to one of the records, by its code or UUID now, or by a former one, as they may still and
     * now hold a broken reference
     *
     * @param iterable<object> $records
     * @param list<string> $formerValues the codes or UUIDs they had before
     *
     * @return iterable<EntryInterface>
     */
    public function entriesReferencing(iterable $records, array $formerValues = []): iterable
    {
        $ids = $this->idsOf($records, $formerValues);

        return [] === $ids ? [] : $this->entries->findReferencing($ids);
    }

    /**
     * The codes and UUIDs content may refer to the records by, now or before, each once
     *
     * @param iterable<object> $records
     * @param list<string> $formerValues the codes or UUIDs they had before
     *
     * @return list<string>
     */
    public function idsOf(iterable $records, array $formerValues = []): array
    {
        $ids = $formerValues;
        foreach ($records as $record) {
            foreach ($this->fieldsOf($record) as $field) {
                $id = $this->propertyAccessor->isReadable($record, $field) ? $this->propertyAccessor->getValue($record, $field) : null;
                if (is_string($id) || is_int($id)) {
                    $ids[] = (string) $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * The fields content refers to the record by: those its reference type loaders name for its class, and a Sylius
     * record's code, as conditions name channels, locales and customer groups by theirs
     *
     * @return list<string>
     */
    private function fieldsOf(object $record): array
    {
        $fields = $record instanceof CodeAwareInterface ? ['code'] : [];
        foreach ($this->recordFields as $class => $classFields) {
            if ($record instanceof $class) {
                $fields = [...$fields, ...$classFields];
            }
        }

        return array_values(array_unique($fields));
    }
}
