<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EventMessage extends Model
{
    protected $fillable = ['event_id', 'user_id', 'body', 'attachment', 'attachment_name',
        'attachment_kind', 'trim_start', 'trim_end', 'pinned', 'deleted_at', 'edited_at', 'hidden_for', 'reply_to', 'reactions'];

    protected function casts(): array
    {
        return ['pinned' => 'boolean', 'deleted_at' => 'datetime', 'edited_at' => 'datetime', 'reactions' => 'array'];
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Toggle $me's reaction: same emoji removes it, a new one replaces the old
    // (one reaction per user per message, like WhatsApp).
    public function toggleReaction(User $me, string $emoji): void
    {
        $map = collect($this->reactions ?? [])->map(fn ($ids) => array_values(array_map('intval', (array) $ids)))->all();
        $already = isset($map[$emoji]) && in_array($me->id, $map[$emoji], true);
        foreach ($map as $e => $ids) {
            $map[$e] = array_values(array_diff($ids, [$me->id]));
            if ($map[$e] === []) {
                unset($map[$e]);
            }
        }
        if (! $already) {
            $map[$emoji][] = $me->id;
        }
        $this->reactions = $map ?: null;
        $this->save();
    }

    public function reactions_out(User $me): array
    {
        return collect($this->reactions ?? [])
            ->filter(fn ($ids) => count((array) $ids) > 0)
            ->map(fn ($ids, $emoji) => [
                'emoji' => $emoji,
                'count' => count((array) $ids),
                'mine' => in_array($me->id, array_map('intval', (array) $ids), true),
            ])->values()->all();
    }

    public function replyTo()
    {
        return $this->belongsTo(EventMessage::class, 'reply_to');
    }

    public function attachmentUrl(): ?string
    {
        return $this->attachment ? Storage::url($this->attachment) : null;
    }

    public function hiddenFor(int $userId): bool
    {
        return in_array((string) $userId, array_filter(explode(',', (string) $this->hidden_for)));
    }

    public function reply_out(User $me): ?array
    {
        if (! $this->reply_to || ! $this->replyTo) {
            return null;
        }
        $r = $this->replyTo;

        return [
            'id' => $r->id,
            'mine' => $r->user_id === $me->id,
            'name' => $r->sender?->name ?? '',
            'body' => $r->deleted_at ? '' : (string) $r->body,
            'kind' => $r->attachment_kind,
            'deleted' => (bool) $r->deleted_at,
        ];
    }

    public function toChatArray(User $me): array
    {
        return [
            'id' => $this->id,
            'sender_id' => $this->user_id,
            'sender_name' => $this->sender?->name,
            'sender_photo' => $this->sender?->avatar ? Storage::url($this->sender->avatar) : null,
            'body' => $this->deleted_at ? '' : $this->body,
            'time' => $this->created_at->format('g:i A'),
            'at' => $this->created_at?->toIso8601String(),
            'attachment' => $this->attachmentUrl(),
            'attachment_name' => $this->attachment_name,
            'attachment_kind' => $this->attachment_kind,
            'trim_start' => $this->trim_start !== null ? (float) $this->trim_start : null,
            'trim_end' => $this->trim_end !== null ? (float) $this->trim_end : null,
            'pinned' => (bool) $this->pinned,
            'edited' => (bool) $this->edited_at,
            'deleted' => (bool) $this->deleted_at,
            'host' => $this->user_id === $this->event?->user_id,
            'reply' => $this->reply_out($me),
            'reactions' => $this->reactions_out($me),
        ];
    }
}
