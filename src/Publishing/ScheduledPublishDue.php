<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Publishing;

/**
 * The delayed Messenger message that runs a scheduled publish when its time comes. It's sent on Sylius's event bus and
 * routed to Sylius's main transport, the way Sylius 1.14 schedules catalog promotions, so the shop needs a running
 * worker. It carries the scheduled publish's token, so the message of one that was cancelled or replaced does nothing.
 * See "Scheduled publishes" in docs/spec/publishing.md
 *
 * Its class name is promised, so a project can route it to another transport in its own framework.messenger.routing.
 * Its constructor and properties are internal. See "Messenger messages" in docs/spec/extending.md
 */
final readonly class ScheduledPublishDue
{
    /**
     * @internal
     */
    public function __construct(
        /** @internal */
        public string $entryUuid,
        /** @internal */
        public string $token,
    ) {
    }
}
