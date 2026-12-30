<?php

namespace App\Jobs;

use App\Services\AutomationEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunAutomationRulesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3; // safe to retry: a run is one transaction

    public function __construct(public int $ticketId, public string $trigger) {}

    public function handle(AutomationEngine $engine): void
    {
        $engine->run($this->ticketId, $this->trigger);
    }
}
