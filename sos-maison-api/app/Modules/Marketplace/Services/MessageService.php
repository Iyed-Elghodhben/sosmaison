<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Events\MessageSent;
use App\Modules\Marketplace\Events\MessagesRead;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Message;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A mission holds one private thread per artisan. The artisan always talks
 * in their own thread; the particulier picks one with $artisanId (defaults
 * to the assigned artisan). No artisan can ever read another one's thread,
 * including the artisan who ends up assigned.
 */
class MessageService
{
    public function list(Mission $mission, User $user, ?int $artisanId = null): Collection
    {
        $artisanId = $this->resolveThread($mission, $user, $artisanId);

        return $this->thread($mission->id, $artisanId)->with(['sender', 'receiver'])->oldest()->get();
    }

    public function send(Mission $mission, User $sender, string $body, ?int $artisanId = null): Message
    {
        $artisanId = $this->resolveThread($mission, $sender, $artisanId);

        $message = Message::create([
            'mission_id' => $mission->id,
            'sender_id' => $sender->id,
            'receiver_id' => $sender->id === $mission->particulier_id ? $artisanId : $mission->particulier_id,
            'body' => $body,
        ]);

        broadcast(new MessageSent($message, $artisanId))->toOthers();

        return $message;
    }

    public function markRead(Mission $mission, User $user, ?int $artisanId = null): void
    {
        $artisanId = $this->resolveThread($mission, $user, $artisanId);

        $readAt = Carbon::now();

        $updated = $this->thread($mission->id, $artisanId)
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => $readAt]);

        if ($updated > 0) {
            broadcast(new MessagesRead($mission->id, $artisanId, $user->id, $readAt->toIso8601String()))->toOthers();
        }
    }

    /**
     * Threads the particulier can currently open on this mission, with their
     * unread count — the assigned artisan's only, once there is one.
     */
    public function conversations(Mission $mission): Collection
    {
        $artisans = $mission->assigned_artisan_id !== null
            ? User::whereKey($mission->assigned_artisan_id)->get()
            : User::whereIn('id', $mission->interests()->select('artisan_id'))->get();

        $unread = Message::where('mission_id', $mission->id)
            ->where('receiver_id', $mission->particulier_id)
            ->whereNull('read_at')
            ->get(['sender_id'])
            ->countBy('sender_id');

        return $artisans->map(fn (User $artisan) => [
            'artisan_id' => $artisan->id,
            'name' => $artisan->name,
            'unread_count' => $unread->get($artisan->id, 0),
        ])->values();
    }

    private function resolveThread(Mission $mission, User $user, ?int $artisanId): int
    {
        if ($user->id !== $mission->particulier_id) {
            $artisanId = $user->id;
        } else {
            $artisanId ??= $mission->assigned_artisan_id;

            if ($artisanId === null) {
                throw new MissionStateException('This mission has no counterpart to message yet.');
            }
        }

        if (! $mission->hasThreadWith($artisanId)) {
            throw new MissionStateException('You are not a participant of this mission.', 403);
        }

        return $artisanId;
    }

    /** Every message has the thread's artisan on one side or the other. */
    private function thread(int $missionId, int $artisanId): Builder
    {
        return Message::where('mission_id', $missionId)
            ->where(fn ($q) => $q->where('sender_id', $artisanId)->orWhere('receiver_id', $artisanId));
    }
}
