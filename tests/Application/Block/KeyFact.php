<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Application\Block;

use Setono\SyliusCMSPlugin\Attribute\BlockType;
use Setono\SyliusCMSPlugin\Tests\Application\Field\Fact;
use Setono\SyliusCMSPlugin\Tests\Application\Value\Fact as FactValue;

/**
 * The test application's own block type with a field of its own field type that holds a binding inside its value, a
 * fact
 */
#[BlockType(code: 'app_key_fact', label: 'app.cms.block_type.key_fact', template: 'cms/block/key_fact.html.twig')]
final class KeyFact
{
    #[Fact(label: 'app.cms.field.fact')]
    public ?FactValue $fact = null;
}
