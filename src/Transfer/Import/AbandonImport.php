<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Transfer\Import;

/**
 * The delayed Messenger message that abandons an import started in the admin that no one confirmed in time, deleting
 * its zip from the transfer storage (ImportQueueInterface::ABANDONED_AFTER). It's sent on Sylius's event bus and routed to
 * Sylius's main transport, and does nothing for an import that was confirmed or is done. See "Who runs it" in
 * docs/spec/transfer.md
 *
 * Its class name is promised, so a project can route it to another transport in its own framework.messenger.routing.
 * Its constructor and properties are internal. See "Messenger messages" in docs/spec/extending.md
 */
final readonly class AbandonImport
{
    /**
     * @internal
     */
    public function __construct(
        /** @internal */
        public string $importUuid,
    ) {
    }
}
