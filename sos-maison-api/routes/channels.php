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

// Mission updates + call signaling, scoped to the two mission participants
// (Mission::participantIds()).
// Also doubles as the presence variant of the same channel (Echo strips
// the "private-"/"presence-" prefix before matching against this pattern,
// so one registration serves both): returning the user's id/name here
// satisfies the private-channel truthy check AND gives Reverb what it
// needs to track online members for Echo's .here()/.joining()/.leaving().
// A user's own channel — currently just SOS alerts; the future FCM hook too.
Broadcast::channel('user.{id}', fn (User $user, int $id) => $user->id === $id);

Broadcast::channel('mission.{missionId}', function (User $user, int $missionId) {
    $mission = Mission::find($missionId);

    if (! $mission || ! in_array($user->id, $mission->participantIds(), true)) {
        return false;
    }

    return ['id' => $user->id, 'name' => $user->name];
});

// One private chat thread per artisan on a mission (same rule as the REST
// messaging endpoints: Mission::hasThreadWith()). Private + presence, as above.
Broadcast::channel('mission.{missionId}.artisan.{artisanId}', function (User $user, int $missionId, int $artisanId) {
    $mission = Mission::find($missionId);

    if (! $mission
        || ! in_array($user->id, [$mission->particulier_id, $artisanId], true)
        || ! $mission->hasThreadWith($artisanId)) {
        return false;
    }

    return ['id' => $user->id, 'name' => $user->name];
});
