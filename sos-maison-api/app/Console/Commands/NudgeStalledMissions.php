<?php

namespace App\Console\Commands;

use App\Modules\Marketplace\Services\MissionStallService;
use Illuminate\Console\Command;

class NudgeStalledMissions extends Command
{
    protected $signature = 'missions:nudge-stalled-quotes';

    protected $description = 'Remind particuliers who have pending quotes on an open mission but haven\'t picked one yet';

    public function handle(MissionStallService $service): int
    {
        $count = $service->nudgeStalled();
        $this->info("Nudged {$count} stalled mission(s).");

        return self::SUCCESS;
    }
}
