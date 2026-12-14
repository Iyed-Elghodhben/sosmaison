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
// Also doubles as the presence variant of the same channel (Echo strips
// the "private-"/"presence-" prefix before matching against this pattern,
// so one registration serves both): returning the user's id/name here
// satisfies the private-channel truthy check AND gives Reverb what it
// needs to track online members for Echo's .here()/.joining()/.leaving().
Broadcast::channel('mission.{missionId}', function (User $user, int $missionId) {
    $mission = Mission::find($missionId);

    if (! $mission || ! in_array($user->id, $mission->participantIds(), true)) {
        return false;
    }

    return ['id' => $user->id, 'name' => $user->name];
});
