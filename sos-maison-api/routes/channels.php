<?php

use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// Chat + call-signaling channel, scoped to the two mission participants
// (same rule as the REST messaging endpoints: Mission::participantIds()).
Broadcast::channel('mission.{missionId}', function (User $user, int $missionId) {
    $mission = Mission::find($missionId);

    return $mission && in_array($user->id, $mission->participantIds(), true);
});
