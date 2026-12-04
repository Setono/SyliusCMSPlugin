<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\DependencyInjection\Compiler;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractCompilerPassTestCase;
use Setono\SyliusCMSPlugin\Command\LintCommand;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterProblemKindsPass;
use Setono\SyliusCMSPlugin\DependencyInjection\Compiler\RegisterReferenceTypeLoadersPass;
use Setono\SyliusCMSPlugin\Problem\Kind\BrokenConditionReference;
use Setono\SyliusCMSPlugin\Problem\Kind\BrokenPageScopeReference;
use Setono\SyliusCMSPlugin\Problem\Kind\BrokenReference;
use Setono\SyliusCMSPlugin\Problem\Kind\CappedSlotWithoutCatchAll;
use Setono\SyliusCMSPlugin\Problem\Kind\CategoryArchiveWithoutEntries;
use Setono\SyliusCMSPlugin\Problem\Kind\DeletedCustomerGroup;
use Setono\SyliusCMSPlugin\Problem\Kind\HomepageNotInChannel;
use Setono\SyliusCMSPlugin\Problem\Kind\MisfitValue;
use Setono\SyliusCMSPlugin\Problem\Kind\PageScopeMismatch;
use Setono\SyliusCMSPlugin\Problem\Kind\PlacementHiddenByHomepage;
use Setono\SyliusCMSPlugin\Problem\Kind\RemovedContextKey;
use Setono\SyliusCMSPlugin\Problem\Kind\RemovedLayout;
use Setono\SyliusCMSPlugin\Problem\Kind\RemovedSlot;
use Setono\SyliusCMSPlugin\Problem\Kind\ScheduledPublishFailed;
use Setono\SyliusCMSPlugin\Problem\Kind\ScheduledPublishOverdue;
use Setono\SyliusCMSPlugin\Problem\Kind\SnippetInsideItself;
use Setono\SyliusCMSPlugin\Problem\Kind\UnknownBindableProperty;
use Setono\SyliusCMSPlugin\Problem\Kind\UnknownBlockType;
use Setono\SyliusCMSPlugin\Problem\Kind\UnknownConditionKind;
use Setono\SyliusCMSPlugin\Problem\Kind\UnknownSource;
use Setono\SyliusCMSPlugin\Problem\Kind\UrlTakenByRoute;
use Setono\SyliusCMSPlugin\Problem\ProblemCountFingerprint;
use Setono\SyliusCMSPlugin\Problem\ProblemCountListener;
use Setono\SyliusCMSPlugin\Problem\ProblemCountProvider;
use Setono\SyliusCMSPlugin\Problem\ProblemCountUpdater;
use Setono\SyliusCMSPlugin\Problem\ProblemFinder;
use Setono\SyliusCMSPlugin\Problem\ProblemKindInterface;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\ChannelAndTaxonReferences;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\CustomerGroupReferences;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\EveryReferenceType;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\LintedKind;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\NotAKind;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\ProductCodeAndStateReferences;
use Setono\SyliusCMSPlugin\Tests\Unit\Problem\Fixture\UnlintedKind;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\Brand;
use Setono\SyliusCMSPlugin\Tests\Unit\Rendering\Fixture\BrandLoader;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Customer\Model\CustomerGroupInterface;
use Sylius\Component\Locale\Model\LocaleInterface;
use Sylius\Component\Product\Model\ProductInterface;
use Sylius\Component\Taxonomy\Model\TaxonInterface;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

final class RegisterProblemKindsPassTest extends AbstractCompilerPassTestCase
{
    protected function registerCompilerPass(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RegisterProblemKindsPass());
    }

    /**
     * @test
     */
    public function it_hands_every_kind_to_the_problem_finder_and_those_whose_class_opts_into_lint_to_the_lint_command_by_priority(): void
    {
        $this->setDefinition(ProblemFinder::class, new Definition(ProblemFinder::class, [[], null]));
        $this->setDefinition(LintCommand::class, new Definition(LintCommand::class, [null, null, null, null, null, []]));
        $this->setDefinition('app.without_attribute', (new Definition(RemovedLayout::class))->addTag('setono_sylius_cms.problem_kind'));
        $this->setDefinition('app.linted', (new Definition(LintedKind::class))->addTag('setono_sylius_cms.problem_kind'));
        $this->setDefinition('app.first', (new Definition(LintedKind::class))->addTag('setono_sylius_cms.problem_kind', ['priority' => 10]));
        $this->setDefinition('app.unlinted', (new Definition(UnlintedKind::class))->addTag('setono_sylius_cms.problem_kind'));
        // Autoconfiguration tags a kind for its interface and for its attribute
        $this->setDefinition('app.tagged_twice', (new Definition(LintedKind::class))->addTag('setono_sylius_cms.problem_kind')->addTag('setono_sylius_cms.problem_kind'));

        $this->compile();

        self::assertEquals(
            new IteratorArgument([new Reference('app.first'), new Reference('app.without_attribute'), new Reference('app.linted'), new Reference('app.unlinted'), new Reference('app.tagged_twice')]),
            $this->container->getDefinition(ProblemFinder::class)->getArgument(0),
        );
        self::assertEquals(
            new IteratorArgument([new Reference('app.first'), new Reference('app.linted'), new Reference('app.tagged_twice')]),
            $this->container->getDefinition(LintCommand::class)->getArgument(5),
        );
    }

    /**
     * Lint reports what's wrong with the stored content. A warning about something a project may do on purpose, such as
     * removing a layout, and an error of the admin's, such as an overdue scheduled publish, are left out
     *
     * @test
     */
    public function it_hands_the_lint_command_the_shipped_kinds_about_stored_content(): void
    {
        $linted = [
            UnknownBlockType::class, UnknownSource::class, UnknownBindableProperty::class, MisfitValue::class,
            DeletedCustomerGroup::class, BrokenReference::class, BrokenConditionReference::class,
            BrokenPageScopeReference::class, SnippetInsideItself::class,
        ];
        $notLinted = [
            UnknownConditionKind::class, RemovedLayout::class, CategoryArchiveWithoutEntries::class, RemovedSlot::class,
            PageScopeMismatch::class, CappedSlotWithoutCatchAll::class, PlacementHiddenByHomepage::class,
            HomepageNotInChannel::class, RemovedContextKey::class, UrlTakenByRoute::class, ScheduledPublishOverdue::class,
            ScheduledPublishFailed::class,
        ];
        $this->setDefinition(LintCommand::class, new Definition(LintCommand::class, [null, null, null, null, null, []]));
        foreach ([...$linted, ...$notLinted] as $kind) {
            $this->setDefinition($kind, (new Definition($kind))->addTag('setono_sylius_cms.problem_kind'));
        }

        $this->compile();

        self::assertEquals(
            new IteratorArgument(array_map(static fn (string $kind): Reference => new Reference($kind), $linted)),
            $this->container->getDefinition(LintCommand::class)->getArgument(5),
        );
    }

    /**
     * @test
     */
    public function it_refuses_a_class_with_the_attribute_that_is_not_a_problem_kind(): void
    {
        $this->setDefinition('app.not_a_kind', (new Definition(NotAKind::class))->addTag('setono_sylius_cms.problem_kind'));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('The class %s has #[AsProblemKind], so it must implement %s', NotAKind::class, ProblemKindInterface::class));

        $this->compile();
    }

    /**
     * @test
     */
    public function it_hands_the_kinds_whose_problems_are_stored_to_the_count_updater_and_their_classes_to_the_fingerprint_and_the_time_dependent_ones_to_the_count_provider(): void
    {
        $this->setDefinition(ProblemCountUpdater::class, new Definition(ProblemCountUpdater::class, [[], null, null, null]));
        $this->setDefinition(ProblemCountFingerprint::class, new Definition(ProblemCountFingerprint::class, [[], [], null, null, null, null]));
        $this->setDefinition(ProblemCountProvider::class, new Definition(ProblemCountProvider::class, [null, null, [], null]));
        $this->setParameter('app.kind.class', MisfitValue::class);
        $this->setDefinition('app.unknown', (new Definition(UnknownBlockType::class))->addTag('setono_sylius_cms.problem_kind'));
        $this->setDefinition('app.overdue', (new Definition(ScheduledPublishOverdue::class))->addTag('setono_sylius_cms.problem_kind'));
        $this->setDefinition('app.misfit', (new Definition('%app.kind.class%'))->addTag('setono_sylius_cms.problem_kind', ['priority' => 10]));

        $this->compile();

        self::assertEquals(
            new IteratorArgument([new Reference('app.misfit'), new Reference('app.unknown')]),
            $this->container->getDefinition(ProblemCountUpdater::class)->getArgument(0),
        );
        self::assertSame([MisfitValue::class, UnknownBlockType::class], array_keys(self::fingerprintedKinds($this->container)));
        self::assertEquals(new IteratorArgument([new Reference('app.overdue')]), $this->container->getDefinition(ProblemCountProvider::class)->getArgument(2));
    }

    /**
     * A deploy that changes a kind's code, not only one that adds or removes a kind, counts every entry again, so the
     * fingerprint gets a hash of each stored kind's class file, and the container is built again when one changes
     *
     * @test
     */
    public function it_hands_the_fingerprint_a_hash_of_the_file_of_each_kind_whose_problems_are_stored(): void
    {
        $this->setDefinition(ProblemCountFingerprint::class, new Definition(ProblemCountFingerprint::class, [[], [], null, null, null, null]));
        $this->setDefinition('app.unknown', (new Definition(UnknownBlockType::class))->addTag('setono_sylius_cms.problem_kind'));
        $this->setDefinition('app.misfit', (new Definition(MisfitValue::class))->addTag('setono_sylius_cms.problem_kind'));

        $this->compile();

        $kinds = self::fingerprintedKinds($this->container);
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $kinds[UnknownBlockType::class] ?? '');
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $kinds[MisfitValue::class] ?? '');
        self::assertNotSame($kinds[UnknownBlockType::class], $kinds[MisfitValue::class]);

        $tracked = array_map(strval(...), $this->container->getResources());
        self::assertContains((string) (new \ReflectionClass(UnknownBlockType::class))->getFileName(), $tracked);
        self::assertContains((string) (new \ReflectionClass(MisfitValue::class))->getFileName(), $tracked);
    }

    /**
     * What each kind about references reads is worked out here, once, so a flush is checked without building a kind:
     * each class, with the fields it refers to its records by, or null when any write of one counts
     *
     * @test
     */
    public function it_hands_the_count_listener_each_kind_about_what_entries_reference_with_what_it_reads(): void
    {
        $this->setDefinition(ProblemCountListener::class, new Definition(ProblemCountListener::class, [null, [], []]));
        $this->setDefinition('app.unknown', (new Definition(UnknownBlockType::class))->addTag('setono_sylius_cms.problem_kind'));
        $this->setDefinition('app.customer_groups', (new Definition(CustomerGroupReferences::class))->addTag('setono_sylius_cms.problem_kind', ['priority' => 10]));
        $this->setDefinition('app.codes', (new Definition(ProductCodeAndStateReferences::class))->addTag('setono_sylius_cms.problem_kind'));
        $this->setDefinition('app.channels_and_taxons', (new Definition(ChannelAndTaxonReferences::class))->addTag('setono_sylius_cms.problem_kind'));

        $this->compile();

        $listener = $this->container->getDefinition(ProblemCountListener::class);
        self::assertEquals(new IteratorArgument([
            'app.customer_groups' => new Reference('app.customer_groups'),
            'app.codes' => new Reference('app.codes'),
            'app.channels_and_taxons' => new Reference('app.channels_and_taxons'),
        ]), $listener->getArgument(1));
        self::assertSame([
            'app.customer_groups' => [CustomerGroupInterface::class => null],
            'app.codes' => [ProductInterface::class => ['code', 'enabled']],
            'app.channels_and_taxons' => [ChannelInterface::class => null, TaxonInterface::class => null],
        ], $listener->getArgument(2));
    }

    /**
     * A broken reference may be to a project's own record, so a kind about every reference type reads the records each
     * reference type loader gathers, by the field references name them by, besides what it declares itself, as the
     * shipped kinds about broken references in fields, conditions and page scopes do
     *
     * @test
     */
    public function it_has_a_kind_about_every_reference_type_read_the_records_of_each_reference_type_loader(): void
    {
        $this->container->addCompilerPass(new RegisterReferenceTypeLoadersPass(), priority: 1);
        $this->setDefinition(ProblemCountListener::class, new Definition(ProblemCountListener::class, [null, [], []]));
        $this->setDefinition('app.brands', (new Definition(BrandLoader::class))->addTag('setono_sylius_cms.reference_type_loader'));
        $this->setDefinition('app.every_type', (new Definition(EveryReferenceType::class))->addTag('setono_sylius_cms.problem_kind'));
        foreach ([BrokenReference::class, BrokenConditionReference::class, BrokenPageScopeReference::class] as $kind) {
            $this->setDefinition($kind, (new Definition($kind))->addTag('setono_sylius_cms.problem_kind'));
        }

        $this->compile();

        self::assertSame([
            'app.every_type' => [Brand::class => ['code']],
            BrokenReference::class => [Brand::class => ['code']],
            BrokenConditionReference::class => [ChannelInterface::class => ['code'], LocaleInterface::class => ['code'], Brand::class => ['code']],
            BrokenPageScopeReference::class => [ChannelInterface::class => ['code'], LocaleInterface::class => ['code'], CustomerGroupInterface::class => ['code'], Brand::class => ['code']],
        ], $this->container->getDefinition(ProblemCountListener::class)->getArgument(2));
    }

    /**
     * @test
     */
    public function it_refuses_a_kind_whose_class_has_no_file(): void
    {
        $this->setDefinition(ProblemCountFingerprint::class, new Definition(ProblemCountFingerprint::class, [[], [], null, null, null, null]));
        $this->setDefinition('app.internal', (new Definition(\ArrayObject::class))->addTag('setono_sylius_cms.problem_kind'));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The problem kind ArrayObject must be a class declared in a file');

        $this->compile();
    }

    /**
     * @return array<string, string> the classes of the kinds the fingerprint gets, with a hash of each one's file
     */
    private static function fingerprintedKinds(ContainerBuilder $container): array
    {
        $argument = $container->getDefinition(ProblemCountFingerprint::class)->getArgument(0);
        self::assertIsArray($argument);

        $kinds = [];
        foreach ($argument as $class => $hash) {
            self::assertIsString($hash);
            $kinds[(string) $class] = $hash;
        }

        return $kinds;
    }

    /**
     * @test
     */
    public function it_does_nothing_without_the_services_it_hands_the_kinds_to(): void
    {
        $this->setDefinition('app.kind', (new Definition(UnknownBlockType::class))->addTag('setono_sylius_cms.problem_kind'));

        $this->compile();

        $this->assertContainerBuilderNotHasService(ProblemFinder::class);
        $this->assertContainerBuilderNotHasService(LintCommand::class);
        $this->assertContainerBuilderNotHasService(ProblemCountUpdater::class);
        $this->assertContainerBuilderNotHasService(ProblemCountFingerprint::class);
        $this->assertContainerBuilderNotHasService(ProblemCountProvider::class);
        $this->assertContainerBuilderNotHasService(ProblemCountListener::class);
    }
}
