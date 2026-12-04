<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture;

/**
 * A project's own record, which content refers to by its code
 */
final class Brand
{
    use Coded;

    public function __construct(string $code)
    {
        $this->code = $code;
    }
}
