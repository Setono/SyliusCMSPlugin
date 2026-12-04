<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Attribute;

/**
 * Registers a reference type loader: a service implementing Setono\SyliusCMSPlugin\Rendering\ReferenceTypeLoaderInterface,
 * which loads the records that references of its type name, such as a project's own records a list field of them holds.
 * See "Reference types" in docs/spec/extending.md
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsReferenceTypeLoader
{
    /**
     * @param string $type the type of the references it loads, such as "app_brand"; matches ^[a-z][a-z0-9_]*$ and never
     *                     changes
     * @param class-string $of the class or interface of its records, such as a Doctrine entity: a flush that deletes one,
     *                         or changes $by, has the entries that may refer to it counted again
     * @param string $by the field that references name a record by, such as "code", which a getter or a public property
     *                   reads
     */
    public function __construct(
        public string $type,
        public string $of,
        public string $by,
    ) {
    }
}
