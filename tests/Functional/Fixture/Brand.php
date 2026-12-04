<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

/**
 * A project's own record, which its Brands list field lists. The test keeps the store's brands in code, where a project
 * would keep them in a table
 */
final readonly class Brand
{
    public function __construct(
        public string $code,
        public string $name,
    ) {
    }

    /**
     * @return array<string, self> by code, in the order the All brands source lists them
     */
    public static function all(): array
    {
        return [
            'ACME' => new self('ACME', 'Acme'),
            'GLOBEX' => new self('GLOBEX', 'Globex'),
            'INITECH' => new self('INITECH', 'Initech'),
            'UMBRELLA' => new self('UMBRELLA', 'Umbrella'),
        ];
    }
}
