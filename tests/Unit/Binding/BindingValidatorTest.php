<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Binding;

use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusCMSPlugin\Binding\BindingType;
use Setono\SyliusCMSPlugin\Binding\StoredBinding;
use Setono\SyliusCMSPlugin\Tests\Support\Bindings;
use Setono\SyliusCMSPlugin\Tests\Support\Violations;
use Setono\SyliusCMSPlugin\Tests\Unit\Binding\Fixture\ProductBrand;
use Setono\SyliusCMSPlugin\Tests\Unit\Binding\Fixture\ProductSpec;
use Setono\SyliusCMSPlugin\Tests\Unit\Binding\Fixture\StockLevel;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * What publish checks of a binding, wherever a field holds it: a property the code has, of a type the field accepts,
 * with its required parameters, each of which its field type takes. Through BindingValidatorInterface, which a project
 * field type's handler injects. See "Bindings" in docs/spec/slots.md and "Field types" in docs/spec/extending.md
 */
final class BindingValidatorTest extends TestCase
{
    use ProphecyTrait;
    use Violations;

    /**
     * @test
     */
    public function it_accepts_a_binding_of_a_property_the_code_has_of_a_type_the_field_accepts(): void
    {
        $context = $this->prophesize(ExecutionContextInterface::class);
        $context->buildViolation(Argument::any())->shouldNotBeCalled();
        $validator = Bindings::validator([new ProductBrand(), new StockLevel(), new ProductSpec()]);

        $validator->validate(new StoredBinding('product.brand'), [BindingType::Text, BindingType::Number], $context->reveal());
        $validator->validate(new StoredBinding('product.stock_level', ['warehouse' => 'outlet']), [BindingType::Number], $context->reveal());
        $validator->validate(new StoredBinding('product.spec', ['name' => 'Material']), [BindingType::Text], $context->reveal());
    }

    /**
     * @test
     */
    public function it_refuses_a_property_the_code_no_longer_has(): void
    {
        $this->expectViolation('setono_sylius_cms.field.unknown_binding', ['{{ binding }}' => 'product.colour'], static fn (ExecutionContextInterface $context) => Bindings::validator([new ProductBrand()])->validate(new StoredBinding('product.colour'), [BindingType::Text], $context));
    }

    /**
     * @test
     */
    public function it_refuses_a_property_of_a_type_the_field_does_not_accept(): void
    {
        $this->expectViolation('setono_sylius_cms.field.binding_not_accepted', ['{{ binding }}' => 'app.binding.brand'], static fn (ExecutionContextInterface $context) => Bindings::validator([new ProductBrand()])->validate(new StoredBinding('product.brand'), [BindingType::Url], $context));
    }

    /**
     * @test
     */
    public function it_refuses_a_binding_without_a_required_parameter(): void
    {
        $this->expectViolation('setono_sylius_cms.field.binding_parameter_required', ['{{ parameter }}' => 'app.binding.spec.name'], static fn (ExecutionContextInterface $context) => Bindings::validator([new ProductSpec()])->validate(new StoredBinding('product.spec'), [BindingType::Text], $context));
    }

    /**
     * @test
     */
    public function it_checks_each_parameter_as_its_field_type_does(): void
    {
        $this->expectViolation('setono_sylius_cms.field.invalid_choice', null, static fn (ExecutionContextInterface $context) => Bindings::validator([new StockLevel()])->validate(new StoredBinding('product.stock_level', ['warehouse' => 'attic']), [BindingType::Number], $context));
    }
}
