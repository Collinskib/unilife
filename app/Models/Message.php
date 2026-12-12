<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Message extends Model
{
    protected $fillable = [
        'conversation_id', 'user_id', 'body', 'attachment', 'attachment_name',
        'attachment_kind', 'view_once', 'trim_start', 'trim_end', 'consumed_at', 'delivered_at', 'read_at',
        'edited_at', 'deleted_at', 'hidden_for', 'reply_to', 'reactions',
    ];

    protected function casts(): array
    {
        return [
            'view_once' => 'boolean',
            'consumed_at' => 'datetime', 'delivered_at' => 'datetime',
            'read_at' => 'datetime', 'edited_at' => 'datetime', 'deleted_at' => 'datetime',
            'reactions' => 'array',
        ];
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replyTo()
    {
        return $this->belongsTo(Message::class, 'reply_to');
    }

    public function attachmentUrl(): ?string
    {
        if (! $this->attachment) {
            return null;
        }
        // view-once media is private — gated stream route instead
        if ($this->view_once) {
            return route('chat.media', $this->id);
        }

        return Storage::url($this->attachment);
    }

    public function status(): string
    {
        if ($this->read_at) {
            return 'read';
        }
        if ($this->delivered_at) {
            return 'delivered';
        }

        return 'sent';
    }

    public function hiddenFor(int $userId): bool
    {
        return in_array((string) $userId, array_filter(explode(',', (string) $this->hidden_for)));
    }

    // JSON shape matching nipange's chat poll response
    public function toChatArray(User $me): array
    {
        return [
            'id' => $this->id,
            'sender_id' => $this->user_id,
            'sender_name' => $this->sender?->name,
            'sender_photo' => $this->sender?->avatar ? Storage::url($this->sender->avatar) : null,
            'body' => $this->body,
            'time' => $this->created_at->format('g:i A'),
            'at' => $this->created_at?->toIso8601String(),
            'attachment' => $this->attachmentUrl(),
            'attachment_name' => $this->attachment_name,
            'attachment_kind' => $this->attachment_kind,
            'view_once' => (bool) $this->view_once,
            'trim_start' => $this->trim_start !== null ? (float) $this->trim_start : null,
            'trim_end' => $this->trim_end !== null ? (float) $this->trim_end : null,
            'consumed_at' => $this->consumed_at?->toDateTimeString(),
            'status' => $this->status(),
            'edited' => (bool) $this->edited_at,
            'deleted' => (bool) $this->deleted_at,
            'reply' => $this->reply_out($me),
            'reactions' => $this->reactions_out($me),
        ];
    }

    // Toggle $me's reaction: same emoji removes it, a new one replaces the old
    // (WhatsApp allows exactly one reaction per user per message).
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

    // [{emoji, count, mine}] — ready for the reaction pills under a bubble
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
}
