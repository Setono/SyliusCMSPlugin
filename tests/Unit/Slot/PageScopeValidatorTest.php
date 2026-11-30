<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Slot;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusCMSPlugin\Condition\Kind\ProductInTaxonKind;
use Setono\SyliusCMSPlugin\Condition\Kind\TaxonKind;
use Setono\SyliusCMSPlugin\Field\ChoiceHandler;
use Setono\SyliusCMSPlugin\Field\DateHandler;
use Setono\SyliusCMSPlugin\Field\FieldHandlerLocator;
use Setono\SyliusCMSPlugin\Field\ListFieldHandler;
use Setono\SyliusCMSPlugin\Field\NumberHandler;
use Setono\SyliusCMSPlugin\Field\ToggleHandler;
use Setono\SyliusCMSPlugin\Localization\FallbackChain;
use Setono\SyliusCMSPlugin\Localization\FallbackValues;
use Setono\SyliusCMSPlugin\Registry\ConditionKindRegistry;
use Setono\SyliusCMSPlugin\Registry\ContextKeyRegistry;
use Setono\SyliusCMSPlugin\Registry\SlotRegistry;
use Setono\SyliusCMSPlugin\Slot\PageScopeValidator;
use Setono\SyliusCMSPlugin\Targeting\ChannelChoicesProvider;
use Setono\SyliusCMSPlugin\Tests\Support\Bindings;
use Setono\SyliusCMSPlugin\Tests\Support\Conditions;
use Setono\SyliusCMSPlugin\Tests\Support\Sources;
use Setono\SyliusCMSPlugin\Tests\Unit\Field\Fixture\StoreChannels;
use Setono\SyliusCMSPlugin\Tests\Unit\Slot\Fixture\DiscountedBy;
use Setono\SyliusCMSPlugin\Tests\Unit\Slot\Fixture\ReleasedBetween;
use Setono\SyliusCMSPlugin\Tests\Unit\Slot\Fixture\SoldIn;
use Setono\SyliusCMSPlugin\Validation\ConditionValidator;
use Setono\SyliusCMSPlugin\Validation\FieldConstraints;
use Setono\SyliusCMSPlugin\Validation\FieldValidator;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Resource\Translation\Provider\ImmutableTranslationLocaleProvider;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Validation;

/**
 * What a placement's page scope may hold: conditions in the stored condition format, of kinds that read the host page
 * and whose needs the slot provides, with parameter values their fields accept. See "Page scopes" in
 * docs/spec/slots.md
 */
final class PageScopeValidatorTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @test
     */
    public function it_accepts_an_empty_scope_and_conditions_on_the_context_the_slot_provides(): void
    {
        self::assertSame([], $this->validator()->validate('product.after_price', []));
        self::assertSame([], $this->validator()->validate('shop.footer', []));
        self::assertSame([], $this->validator()->validate('product.after_price', [
            self::inTaxons(['SHOES']),
            ['kind' => 'product_in_taxon', 'negate' => true, 'params' => ['taxons' => ['SALE'], 'includeChildren' => true]],
        ]));
    }

    /**
     * @test
     */
    public function it_refuses_a_condition_that_is_not_in_the_stored_condition_format(): void
    {
        $malformed = static fn (int $number): TranslatableMessage => new TranslatableMessage('setono_sylius_cms.page_scope.malformed', ['%number%' => $number], 'validators');

        self::assertEquals([$malformed(1), $malformed(2), $malformed(3), $malformed(4), $malformed(5)], $this->validator()->validate('product.after_price', [
            'product_in_taxon',
            ['kind' => 'Product in taxon', 'negate' => false, 'params' => ['taxons' => ['SHOES']]],
            ['kind' => 'product_in_taxon', 'negate' => 'no', 'params' => ['taxons' => ['SHOES']]],
            ['kind' => 'product_in_taxon', 'negate' => false, 'params' => [['SHOES']]],
            ['kind' => 'product_in_taxon', 'negate' => false],
        ]));
    }

    /**
     * @test
     */
    public function it_refuses_a_condition_of_a_kind_the_code_does_not_have(): void
    {
        self::assertEquals(
            [new TranslatableMessage('setono_sylius_cms.page_scope.unknown_kind', ['%number%' => 2, '%kind%' => 'brand'], 'validators')],
            $this->validator()->validate('product.after_price', [self::inTaxons(['SHOES']), ['kind' => 'brand', 'negate' => false, 'params' => []]]),
        );
    }

    /**
     * @test
     */
    public function it_refuses_a_condition_of_a_kind_that_does_not_read_the_host_page(): void
    {
        self::assertEquals(
            [new TranslatableMessage('setono_sylius_cms.page_scope.not_host_page', ['%number%' => 1, '%kind%' => new TranslatableMessage(Conditions::registry()->get('locale_is')->label)], 'validators')],
            $this->validator()->validate('product.after_price', [['kind' => 'locale_is', 'negate' => false, 'params' => ['locales' => ['da_DK']]]]),
        );
    }

    /**
     * @test
     */
    public function it_refuses_a_condition_whose_kind_needs_context_the_slot_does_not_provide(): void
    {
        self::assertEquals(
            [
                new TranslatableMessage('setono_sylius_cms.page_scope.needs', ['%number%' => 1, '%kind%' => new TranslatableMessage('setono_sylius_cms.condition_kind.product_in_taxon'), '%context%' => new TranslatableMessage('setono_sylius_cms.context_key.product')], 'validators'),
            ],
            $this->validator()->validate('shop.footer', [self::inTaxons(['SHOES'])]),
        );
        self::assertEquals(
            [
                new TranslatableMessage('setono_sylius_cms.page_scope.needs', ['%number%' => 1, '%kind%' => new TranslatableMessage('setono_sylius_cms.condition_kind.taxon'), '%context%' => new TranslatableMessage('setono_sylius_cms.context_key.taxon')], 'validators'),
            ],
            $this->validator()->validate('product.after_price', [['kind' => 'taxon', 'negate' => false, 'params' => ['taxons' => ['SHOES']]]]),
        );
    }

    /**
     * @test
     */
    public function it_refuses_parameter_values_the_kind_s_fields_refuse(): void
    {
        $field = static fn (string $message): TranslatableMessage => new TranslatableMessage('setono_sylius_cms.page_scope.field', [
            '%number%' => 1,
            '%kind%' => new TranslatableMessage('setono_sylius_cms.condition_kind.product_in_taxon'),
            '%field%' => new TranslatableMessage('setono_sylius_cms.field.product_in_taxon_condition.taxons'),
            '%message%' => $message,
        ], 'validators');

        self::assertEquals([$field('setono_sylius_cms.field.required')], $this->validator()->validate('product.after_price', [self::inTaxons([])]));
        self::assertEquals([$field('setono_sylius_cms.field.not_list')], $this->validator()->validate('product.after_price', [['kind' => 'product_in_taxon', 'negate' => false, 'params' => ['taxons' => 'SHOES']]]));
    }

    /**
     * The same checks as a block's visibility condition gets on publish
     *
     * @test
     */
    public function it_refuses_parameter_values_that_do_not_fit_together_such_as_a_span_that_ends_before_it_starts(): void
    {
        $kind = self::conditionKinds()->get('released_between');

        self::assertEquals(
            [new TranslatableMessage('setono_sylius_cms.page_scope.field', [
                '%number%' => 1,
                '%kind%' => new TranslatableMessage($kind->label),
                '%field%' => new TranslatableMessage($kind->fields['until']->field->label),
                '%message%' => 'setono_sylius_cms.field.ends_before_start',
            ], 'validators')],
            $this->validator()->validate('product.after_price', [['kind' => 'released_between', 'negate' => false, 'params' => ['from' => '2026-12-01', 'until' => '2026-11-01']]]),
        );
        self::assertSame([], $this->validator()->validate('product.after_price', [['kind' => 'released_between', 'negate' => false, 'params' => ['from' => '2026-11-01', 'until' => '2026-12-01']]]));
    }

    /**
     * A constraint on the parameters class may report a violation at no parameter
     *
     * @test
     */
    public function it_refuses_parameter_values_that_do_not_fit_together_at_the_condition_when_the_violation_is_at_no_parameter(): void
    {
        self::assertEquals(
            [new TranslatableMessage('setono_sylius_cms.page_scope.condition', [
                '%number%' => 1,
                '%kind%' => new TranslatableMessage(self::conditionKinds()->get('discounted_by')->label),
                '%message%' => 'setono_sylius_cms.block.exactly_one_of',
            ], 'validators')],
            $this->validator()->validate('product.after_price', [['kind' => 'discounted_by', 'negate' => false, 'params' => []]]),
        );
    }

    /**
     * A page scope keeps a channel the store no longer has, as a block's visibility condition does: the admin flags it
     * as a broken reference (BrokenPageScopeReference). A value that isn't a list of codes is still refused. See
     * "Deleted records in conditions" in docs/spec/targeting.md
     *
     * @test
     */
    public function it_accepts_a_channel_the_store_no_longer_has_and_refuses_what_is_not_a_channel_code(): void
    {
        $kind = self::conditionKinds()->get('sold_in');

        self::assertSame([], $this->validator()->validate('product.after_price', [['kind' => 'sold_in', 'negate' => false, 'params' => ['channels' => ['WEB', 'OUTLET']]]]));
        self::assertSame([], $this->validator()->validate('product.after_price', [['kind' => 'sold_in', 'negate' => false, 'params' => ['channels' => ['WEB', 'B2B']]]]));
        self::assertEquals(
            [new TranslatableMessage('setono_sylius_cms.page_scope.field', [
                '%number%' => 1,
                '%kind%' => new TranslatableMessage($kind->label),
                '%field%' => new TranslatableMessage($kind->fields['channels']->field->label),
                '%message%' => 'setono_sylius_cms.field.invalid_choice',
            ], 'validators')],
            $this->validator()->validate('product.after_price', [['kind' => 'sold_in', 'negate' => false, 'params' => ['channels' => ['WEB', 42]]]]),
        );
    }

    /**
     * A placement in a slot a deploy removed shows nothing, and can only lose its scope
     *
     * @test
     */
    public function it_refuses_every_condition_in_a_slot_the_code_does_not_declare(): void
    {
        self::assertSame([], $this->validator()->validate('shop.gone', []));
        self::assertEquals(
            [new TranslatableMessage('setono_sylius_cms.page_scope.removed_slot', ['%slot%' => 'shop.gone'], 'validators')],
            $this->validator()->validate('shop.gone', [self::inTaxons(['SHOES'])]),
        );
    }

    /**
     * @param list<string> $taxons
     *
     * @return array<string, mixed>
     */
    private static function inTaxons(array $taxons): array
    {
        return ['kind' => 'product_in_taxon', 'negate' => false, 'params' => ['taxons' => $taxons]];
    }

    private static function conditionKinds(): ConditionKindRegistry
    {
        return Conditions::registry(['product_in_taxon' => new ProductInTaxonKind(), 'taxon' => new TaxonKind(), 'released_between' => new ReleasedBetween(), 'discounted_by' => new DiscountedBy(), 'sold_in' => new SoldIn()]);
    }

    private function validator(): PageScopeValidator
    {
        $translator = new IdentityTranslator();
        // The store's channels, WEB and B2B
        $choiceHandler = new ChoiceHandler($translator, new ServiceLocator([ChannelChoicesProvider::class => static fn (): StoreChannels => new StoreChannels()]));
        $handlers = new FieldHandlerLocator(new ServiceLocator([
            ListFieldHandler::class => static fn (): ListFieldHandler => Sources::listFieldHandler(),
            ToggleHandler::class => static fn (): ToggleHandler => new ToggleHandler(),
            DateHandler::class => static fn (): DateHandler => new DateHandler(),
            NumberHandler::class => static fn (): NumberHandler => new NumberHandler(),
            ChoiceHandler::class => static fn (): ChoiceHandler => $choiceHandler,
        ]));

        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->setTranslator($translator)->setTranslationDomain('validators')->getValidator();

        $conditionKinds = self::conditionKinds();

        return new PageScopeValidator(
            $conditionKinds,
            new SlotRegistry([
                'shop.footer' => ['label' => 'setono_sylius_cms.slot.shop.footer', 'provides' => [], 'cap' => null],
                'product.after_price' => ['label' => 'setono_sylius_cms.slot.product.after_price', 'provides' => ['product'], 'cap' => null],
            ]),
            new ContextKeyRegistry([
                'product' => ['class' => ProductInterface::class, 'label' => 'setono_sylius_cms.context_key.product'],
                'taxon' => ['class' => TaxonInterface::class, 'label' => 'setono_sylius_cms.context_key.taxon'],
            ]),
            new ConditionValidator($conditionKinds, new FieldValidator(
                new FieldConstraints($handlers, $validator),
                new FallbackValues($handlers, new FallbackChain(new ImmutableTranslationLocaleProvider(['en_US'], 'en_US'))),
                $validator,
                $translator,
                Bindings::validator(),
            ), $choiceHandler, $translator),
        );
    }
}
