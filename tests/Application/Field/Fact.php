<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Application\Field;

use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Binding\BindingType;
use Setono\SyliusCMSPlugin\Field\Field;

/**
 * The test application's own field type whose values hold a binding inside them, as a project adds one: a fact, a label
 * and its value, such as "Material: Cotton", whose value can show a property of the page's product, the channel or the
 * customer instead. Its handler is FactHandler, and editors enter it with its field control, the app-fact custom element
 * that public/cms/fact.js defines and setono_sylius_cms.builder.scripts loads
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
#[FieldType(code: 'app_fact', translatable: true, bindable: [BindingType::Text, BindingType::Number], control: 'app-fact')]
final class Fact extends Field
{
}
