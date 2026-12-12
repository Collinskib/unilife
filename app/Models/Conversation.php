<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['is_group', 'name', 'created_by'];

    protected function casts(): array
    {
        return ['is_group' => 'boolean'];
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'conversation_user')
            ->withPivot('last_read_at', 'muted', 'typing_at', 'chat_deleted_at')->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasParticipant(User $user): bool
    {
        return $this->participants()->where('users.id', $user->id)->exists();
    }

    public function otherParticipant(User $user): ?User
    {
        return $this->participants()->where('users.id', '!=', $user->id)->first();
    }

    public function unreadCountFor(User $user): int
    {
        $pivot = $this->participants()->where('users.id', $user->id)->first()?->pivot;
        $since = $pivot?->last_read_at;
        $muted = (bool) ($pivot?->muted);
        if ($muted) {
            return 0;
        }

        return $this->messages()
            ->where('user_id', '!=', $user->id)
            ->whereNull('read_at')
            ->get()
            ->reject(fn ($m) => $m->hiddenFor($user->id))
            ->when($since, fn ($c) => $c->filter(fn ($m) => $m->created_at > $since))
            ->count();
    }

    public function mutedFor(User $user): bool
    {
        return (bool) $this->participants()->where('users.id', $user->id)->first()?->pivot?->muted;
    }

    public function setMutedFor(User $user, bool $muted): void
    {
        $this->participants()->updateExistingPivot($user->id, ['muted' => $muted]);
    }

    public function setTypingFor(User $user, bool $typing): void
    {
        $this->participants()->updateExistingPivot($user->id, ['typing_at' => $typing ? now() : null]);
    }

    // "Delete chat" for one participant — hides the thread until a newer message arrives
    public function setChatDeletedFor(User $user): void
    {
        $this->participants()->updateExistingPivot($user->id, ['chat_deleted_at' => now()]);
    }

    public function peerTyping(User $user): bool
    {
        $peer = $this->participants()->where('users.id', '!=', $user->id)->first();
        $t = $peer?->pivot?->typing_at;

        return $t && Carbon::parse($t)->gt(now()->subSeconds(6));
    }

    public function markReadFor(User $user): void
    {
        $this->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);
        $this->messages()->where('user_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function markDeliveredFor(User $user): void
    {
        $this->messages()->where('user_id', '!=', $user->id)->whereNull('delivered_at')->update(['delivered_at' => now()]);
    }

    // id → {sender,status,edited,deleted,body} for the most recent messages
    public function updatesMap(int $limit = 40): array
    {
        return $this->messages()->orderByDesc('id')->limit($limit)->get()
            ->mapWithKeys(fn ($m) => [$m->id => [
                'sender' => $m->user_id,
                'status' => $m->status(),
                'edited' => (bool) $m->edited_at,
                'deleted' => (bool) $m->deleted_at,
                'body' => $m->deleted_at ? '' : $m->body,
                'reactions' => $m->deleted_at ? null : ($m->reactions ?: null),
            ]])->all();
    }
}
