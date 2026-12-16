<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Service\DemoResetContext;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;

/**
 * Marks demo_reset_state.dirty=1 whenever a real ORM write happens, so the
 * hourly demo-reset job knows whether it actually needs to do anything.
 * Writes raw SQL via Connection (not through the EntityManager) so this
 * never triggers a second onFlush and can't recurse.
 */
#[AsDoctrineListener(event: Events::onFlush)]
class DemoActivityTrackerListener
{
    private bool $markedThisRequest = false;

    public function __construct(
        private readonly Connection $connection,
        private readonly DemoResetContext $resetContext,
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        if ($this->markedThisRequest || $this->resetContext->isResetting()) {
            return;
        }

        $uow = $args->getObjectManager()->getUnitOfWork();

        $hasChanges = $uow->getScheduledEntityInsertions()
            || $uow->getScheduledEntityUpdates()
            || $uow->getScheduledEntityDeletions()
            || $uow->getScheduledCollectionUpdates()
            || $uow->getScheduledCollectionDeletions();

        if (!$hasChanges) {
            return;
        }

        $this->markedThisRequest = true;

        // Never let this optional tracking break a real write — e.g. if
        // migrations haven't been run yet and demo_reset_state doesn't exist.
        try {
            $this->connection->executeStatement('UPDATE demo_reset_state SET dirty = 1 WHERE id = 1');
        } catch (\Throwable) {
        }
    }
}
