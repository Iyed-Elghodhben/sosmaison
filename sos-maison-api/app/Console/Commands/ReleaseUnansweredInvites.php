<?php

namespace App\Console\Commands;

use App\Modules\Marketplace\Services\MissionInviteService;
use Illuminate\Console\Command;

class ReleaseUnansweredInvites extends Command
{
    protected $signature = 'missions:release-unanswered-invites';

    protected $description = 'Open directly-invited missions to everyone when the invited artisan did not answer in time';

    public function handle(MissionInviteService $service): int
    {
        $count = $service->releaseUnanswered();
        $this->info("Released {$count} unanswered invite(s).");

        return self::SUCCESS;
    }
}
