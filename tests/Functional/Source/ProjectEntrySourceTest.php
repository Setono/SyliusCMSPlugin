<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Source;

use Setono\SyliusCMSPlugin\Attribute\NoParams;
use Setono\SyliusCMSPlugin\Registry\SourceRegistryInterface;
use Setono\SyliusCMSPlugin\Tests\Application\Entity\StoreLocation;
use Setono\SyliusCMSPlugin\Tests\Functional\Fixture\IntegratingKernel;
use Setono\SyliusCMSPlugin\Tests\Support\Rendering;
use Setono\SyliusCMSPlugin\Tests\Support\StoreLocations;
use Sylius\Component\Channel\Repository\ChannelRepositoryInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A project's entry source lists its entries in the order their content type declares, through the promised
 * EntryOrderInterface, without the plugin's internals. See "Sources" in docs/spec/extending.md and "Entry sources" in
 * docs/spec/sources.md
 */
final class ProjectEntrySourceTest extends KernelTestCase
{
    use StoreLocations;

    protected static function getKernelClass(): string
    {
        return IntegratingKernel::class;
    }

    /**
     * Store locations declare #[ContentType(order: ['city' => 'ASC'])]
     *
     * @test
     */
    public function it_lists_the_visible_entries_in_their_content_type_s_order(): void
    {
        self::createStoreLocation('Strøget', 'stroget', 'Copenhagen', published: true);
        self::createStoreLocation('Strøget', 'stroget-aarhus', 'Aarhus', published: true);
        self::createStoreLocation('Vestergade', 'vestergade', 'Odense', published: true);
        self::createStoreLocation('Boulevarden', 'boulevarden', 'Aalborg');

        $registry = self::getContainer()->get(SourceRegistryInterface::class);
        self::assertInstanceOf(SourceRegistryInterface::class, $registry);
        $adapter = $registry->get('app_store_locations')->source->resolve(new NoParams(), Rendering::context(channel: self::channel()));

        $cities = [];
        foreach ($adapter->getSlice(0, 10) as $storeLocation) {
            self::assertInstanceOf(StoreLocation::class, $storeLocation);
            $cities[] = $storeLocation->getCity();
        }
        self::assertSame(['Aarhus', 'Copenhagen', 'Odense'], $cities);
        self::assertSame(3, $adapter->getNbResults());
    }

    private static function channel(): ChannelInterface
    {
        /** @var ChannelRepositoryInterface<ChannelInterface> $channels */
        $channels = self::getContainer()->get('sylius.repository.channel');
        $channel = $channels->findOneByCode('WEB');
        self::assertInstanceOf(ChannelInterface::class, $channel);

        return $channel;
    }
}
