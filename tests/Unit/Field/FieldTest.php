<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Setono\SyliusCMSPlugin\Attribute\FieldType;
use Setono\SyliusCMSPlugin\Binding\BindingType;
use Setono\SyliusCMSPlugin\Field\Link;
use Setono\SyliusCMSPlugin\Field\Products;
use Setono\SyliusCMSPlugin\Field\RichText;
use Setono\SyliusCMSPlugin\Tests\Unit\Field\Fixture\Fact;
use Setono\SyliusCMSPlugin\Tests\Unit\Field\Fixture\FactOfAKind;
use Setono\SyliusCMSPlugin\Tests\Unit\Field\Fixture\WithoutFieldType;

/**
 * What every field attribute has: its handler's service id, and its field type's declaration, which a handler reads,
 * such as the binding types a field of its type accepts. See "Adding a field type" in docs/spec/extending.md
 */
final class FieldTest extends TestCase
{
    /**
     * @test
     */
    public function it_gives_the_field_type_its_class_declares(): void
    {
        $fieldType = (new Link(label: 'app.cms.field.link'))->fieldType();

        self::assertSame('link', $fieldType->code);
        self::assertSame([BindingType::Url], $fieldType->bindable);
        self::assertSame([BindingType::Text, BindingType::Number], (new RichText(label: 'app.cms.field.text'))->fieldType()->bindable);
        self::assertSame(
            ['app_fact', true, [BindingType::Text, BindingType::Number], 'app-fact'],
            (static fn (FieldType $type): array => [$type->code, $type->translatable, $type->bindable, $type->control])((new Fact(label: 'app.cms.field.fact'))->fieldType()),
        );
    }

    /**
     * @test
     */
    public function it_gives_the_field_type_a_parent_class_declares_to_a_field_attribute_that_extends_it(): void
    {
        self::assertSame('products', (new Products(label: 'app.cms.field.products'))->fieldType()->code);
        self::assertSame('app_fact', (new FactOfAKind(label: 'app.cms.field.fact'))->fieldType()->code);
    }

    /**
     * @test
     */
    public function it_fails_for_a_field_attribute_without_a_field_type(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('The field attribute %s must carry #[FieldType]', WithoutFieldType::class));

        (new WithoutFieldType(label: 'app.cms.field.nothing'))->fieldType();
    }

    /**
     * @test
     */
    public function it_is_handled_by_the_service_named_after_its_class_by_default(): void
    {
        self::assertSame(Link::class . 'Handler', (new Link(label: 'app.cms.field.link'))->handledBy());
    }
}
