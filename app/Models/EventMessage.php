<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EventMessage extends Model
{
    protected $fillable = ['event_id', 'user_id', 'body', 'attachment', 'attachment_name',
        'attachment_kind', 'pinned', 'deleted_at', 'edited_at', 'hidden_for', 'reply_to'];

    protected function casts(): array
    {
        return ['pinned' => 'boolean', 'deleted_at' => 'datetime', 'edited_at' => 'datetime'];
    }

    public function event() { return $this->belongsTo(Event::class); }
    public function sender() { return $this->belongsTo(User::class, 'user_id'); }
    public function replyTo() { return $this->belongsTo(EventMessage::class, 'reply_to'); }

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
        if (! $this->reply_to || ! $this->replyTo) return null;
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
            'body' => $this->deleted_at ? '' : $this->body,
            'time' => $this->created_at->format('g:i A'),
            'attachment' => $this->attachmentUrl(),
            'attachment_name' => $this->attachment_name,
            'attachment_kind' => $this->attachment_kind,
            'pinned' => (bool) $this->pinned,
            'edited' => (bool) $this->edited_at,
            'deleted' => (bool) $this->deleted_at,
            'host' => $this->user_id === $this->event?->user_id,
            'reply' => $this->reply_out($me),
        ];
    }
}
