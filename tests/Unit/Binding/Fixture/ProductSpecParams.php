<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Binding\Fixture;

use Setono\SyliusCMSPlugin\Field\Text;

final class ProductSpecParams
{
    #[Text(label: 'app.binding.spec.name', required: true)]
    public ?string $name = null;
}
