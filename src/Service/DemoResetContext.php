<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Lets DemoResetCommand tell DemoActivityTrackerListener "the writes
 * happening right now are the reseed itself, not real user activity" —
 * otherwise every reset would immediately re-mark itself dirty.
 */
class DemoResetContext
{
    private bool $resetting = false;

    public function startReset(): void
    {
        $this->resetting = true;
    }

    public function endReset(): void
    {
        $this->resetting = false;
    }

    public function isResetting(): bool
    {
        return $this->resetting;
    }
}
