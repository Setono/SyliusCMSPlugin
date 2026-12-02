<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Field\Fixture;

use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Binding\BindingType;
use Setono\SyliusCMSPlugin\Field\Field;

/**
 * A project's own field type, as the test application's Fact field
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
#[FieldType(code: 'app_fact', translatable: true, bindable: [BindingType::Text, BindingType::Number], control: 'app-fact')]
class Fact extends Field
{
}
