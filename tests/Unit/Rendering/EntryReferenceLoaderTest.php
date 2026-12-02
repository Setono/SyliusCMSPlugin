<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Unit\Rendering;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Setono\SyliusCMSPlugin\Query\VisibleEntriesQueryInterface;
use Setono\SyliusCMSPlugin\Registry\ContentTypeRegistryInterface;
use Setono\SyliusCMSPlugin\Rendering\EntryReferenceLoader;
use Setono\SyliusCMSPlugin\Repository\EntryRepositoryInterface;
use Setono\SyliusCMSPlugin\Tests\Support\Rendering;

/**
 * The entries references name that the shopper may see. What it loaded for a render context it keeps until the request
 * ends, or the entity manager flushes or clears, so an entry's URL, which EntryUrlGeneratorInterface gives only while
 * the shopper may see the entry, costs no query for an entry the page's references loaded. These entries don't exist,
 * so the visible entries query isn't asked
 */
final class EntryReferenceLoaderTest extends TestCase
{
    use ProphecyTrait;

    private const ABOUT = '0193a5be-0000-7000-8000-000000000001';

    private const CONTACT = '0193a5be-0000-7000-8000-000000000002';

    private const FAQ = '0193a5be-0000-7000-8000-000000000003';

    /** @var ObjectProphecy<EntryRepositoryInterface> */
    private ObjectProphecy $entries;

    protected function setUp(): void
    {
        $this->entries = $this->prophesize(EntryRepositoryInterface::class);
    }

    /**
     * @test
     */
    public function it_loads_only_what_it_has_not_loaded_for_the_render_context_yet(): void
    {
        $this->entries->findByUuids([self::ABOUT, self::CONTACT])->willReturn([])->shouldBeCalledOnce();
        $this->entries->findByUuids([self::FAQ])->willReturn([])->shouldBeCalledOnce();
        $loader = $this->loader();
        $context = Rendering::context();

        self::assertSame([], $loader->load([self::ABOUT, self::CONTACT], $context));
        self::assertSame([], $loader->load([self::CONTACT], $context));
        self::assertSame([], $loader->load([self::ABOUT, self::FAQ], $context));
    }

    /**
     * @test
     */
    public function it_loads_again_for_another_render_context_and_once_the_request_ends(): void
    {
        $this->entries->findByUuids([self::ABOUT])->willReturn([])->shouldBeCalledTimes(3);
        $loader = $this->loader();
        $context = Rendering::context();

        $loader->load([self::ABOUT], $context);
        $loader->load([self::ABOUT], Rendering::context(customerGroup: '@no_group'));
        $loader->reset();
        $loader->load([self::ABOUT], $context);
    }

    /**
     * A flush may change what the shopper may see, such as a publish, and a clear detaches the entries it loaded
     *
     * @test
     */
    public function it_loads_again_for_the_same_render_context_once_the_entity_manager_flushes_or_clears(): void
    {
        $this->entries->findByUuids([self::ABOUT])->willReturn([])->shouldBeCalledTimes(3);
        $loader = $this->loader();
        $context = Rendering::context();

        $loader->load([self::ABOUT], $context);
        $loader->postFlush();
        $loader->load([self::ABOUT], $context);
        $loader->onClear();
        $loader->load([self::ABOUT], $context);
    }

    private function loader(): EntryReferenceLoader
    {
        return new EntryReferenceLoader(
            $this->entries->reveal(),
            $this->prophesize(ContentTypeRegistryInterface::class)->reveal(),
            $this->prophesize(VisibleEntriesQueryInterface::class)->reveal(),
        );
    }
}
