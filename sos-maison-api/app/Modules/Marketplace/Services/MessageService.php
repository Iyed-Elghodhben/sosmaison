<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Events\MessageSent;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Message;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Support\Collection;

class MessageService
{
    public function list(Mission $mission, User $user): Collection
    {
        $this->assertParticipant($mission, $user);

        return Message::where('mission_id', $mission->id)->with(['sender', 'receiver'])->oldest()->get();
    }

    public function send(Mission $mission, User $sender, string $body): Message
    {
        $this->assertParticipant($mission, $sender);

        $receiverId = $sender->id === $mission->particulier_id
            ? $mission->assigned_artisan_id
            : $mission->particulier_id;

        if (! $receiverId) {
            throw new MissionStateException('This mission has no counterpart to message yet.');
        }

        $message = Message::create([
            'mission_id' => $mission->id,
            'sender_id' => $sender->id,
            'receiver_id' => $receiverId,
            'body' => $body,
        ]);

        broadcast(new MessageSent($message))->toOthers();

        return $message;
    }

    private function assertParticipant(Mission $mission, User $user): void
    {
        if (! in_array($user->id, $mission->participantIds(), true)) {
            throw new MissionStateException('You are not a participant of this mission.', 403);
        }
    }
}
