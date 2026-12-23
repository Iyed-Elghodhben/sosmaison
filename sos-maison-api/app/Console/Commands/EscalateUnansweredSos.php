<?php

namespace App\Console\Commands;

use App\Modules\Marketplace\Services\MissionService;
use Illuminate\Console\Command;

class EscalateUnansweredSos extends Command
{
    protected $signature = 'missions:escalate-sos';

    protected $description = 'Widen the reach of an urgent mission that has gone unanswered for a while';

    public function handle(MissionService $service): int
    {
        $count = $service->escalateStaleUrgent();
        $this->info("Escalated {$count} unanswered SOS mission(s).");

        return self::SUCCESS;
    }
}
