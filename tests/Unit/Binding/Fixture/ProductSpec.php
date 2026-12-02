<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Binding\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsBindableProperty;
use Setono\SyliusCMSPlugin\Binding\BindablePropertyInterface;
use Setono\SyliusCMSPlugin\Binding\BindingType;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A project's product property with a required parameter: one of the product's specs, by its name
 */
#[AsBindableProperty(contextKey: 'product', code: 'spec', label: 'app.binding.spec', type: BindingType::Text, params: ProductSpecParams::class)]
final class ProductSpec implements BindablePropertyInterface
{
    public function resolve(object $subject, object $params, RenderContext $context): ?string
    {
        return $params instanceof ProductSpecParams ? $params->name : null;
    }
}
