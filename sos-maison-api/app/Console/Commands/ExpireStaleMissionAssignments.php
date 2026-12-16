<?php

namespace App\Console\Commands;

use App\Modules\Marketplace\Services\MissionExpiryService;
use Illuminate\Console\Command;

class ExpireStaleMissionAssignments extends Command
{
    protected $signature = 'missions:expire-stale-assignments';

    protected $description = 'Reopen missions whose assigned artisan never accepted/declined in time';

    public function handle(MissionExpiryService $service): int
    {
        $count = $service->expireStaleAssignments();
        $this->info("Reopened {$count} stale mission assignment(s).");

        return self::SUCCESS;
    }
}
