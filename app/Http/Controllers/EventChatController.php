<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use App\Notifications\UniLifeNotification;
use App\Support\ImageUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventChatController extends Controller
{
    // GET /events/{event}/chat?after=N — poll group chat
    public function poll(Request $request, Event $event): JsonResponse
    {
        $me = $request->user();
        abort_unless($event->canChat($me), 403);

        $after = (int) $request->query('after', 0);
        $rows = $event->chatMessages()->with(['sender', 'replyTo.sender'])
            ->where('id', '>', $after)->latest('id')->limit(60)->get()->sortBy('id')->values();
        $rows = $rows->reject(fn ($m) => $m->hiddenFor($me->id))->values();

        \DB::table('event_chat_state')->updateOrInsert(
            ['event_id' => $event->id, 'user_id' => $me->id],
            ['last_read_id' => max($after, $event->chatMessages()->max('id') ?? 0)]
        );

        $pin = $event->chatMessages()->with('sender')->where('pinned', true)->whereNull('deleted_at')->latest('id')->first();

        return response()->json([
            'muted' => $this->muted($event, $me),
            'host' => $event->user_id === $me->id,
            'pinned' => $pin ? ['id' => $pin->id, 'body' => $pin->body, 'sender_name' => $pin->sender?->name] : null,
            'updates' => $this->updatesMap($event),
            'messages' => $rows->map(fn ($m) => $m->toChatArray($me))->all(),
        ]);
    }

    // POST /events/{event}/chat — send | do=edit | do=delete | do=pin|unpin | do=mute|unmute
    public function post(Request $request, Event $event): JsonResponse
    {
        $me = $request->user();
        abort_unless($event->canChat($me), 403);
        $isHost = $event->user_id === $me->id;

        switch ($request->input('do')) {
            case 'edit':
                $body = trim((string) $request->input('body'));
                if ($body === '') {
                    return response()->json(['error' => 'Say something.'], 422);
                }
                $msg = $event->chatMessages()->where('id', $request->input('mid'))
                    ->where('user_id', $me->id)->whereNull('deleted_at')->first();
                if (! $msg) {
                    return response()->json(['error' => 'Cannot edit that message.'], 403);
                }
                $msg->update(['body' => Str::limit($body, 1000, ''), 'edited_at' => now()]);

                return response()->json(['ok' => true]);

            case 'react':
                $emoji = trim((string) $request->input('emoji'));
                if ($emoji === '' || mb_strlen($emoji) > 8) {
                    return response()->json(['error' => 'Pick an emoji.'], 422);
                }
                $msg = $event->chatMessages()->where('id', (int) $request->input('mid'))
                    ->whereNull('deleted_at')->first();
                if (! $msg) {
                    return response()->json(['error' => 'Cannot react to that message.'], 403);
                }
                $msg->toggleReaction($me, $emoji);

                return response()->json(['ok' => true, 'id' => $msg->id, 'reactions' => $msg->reactions_out($me)]);

            case 'delete':
                $ids = collect(explode(',', (string) $request->input('ids')))
                    ->map(fn ($i) => (int) trim($i))->filter()->unique()->values();
                if ($ids->isEmpty()) {
                    return response()->json(['error' => 'Nothing selected.'], 422);
                }

                if ($request->input('for') === 'everyone') {
                    // own messages; host may delete anyone's
                    $q = $event->chatMessages()->whereIn('id', $ids)->whereNull('deleted_at');
                    if (! $isHost) {
                        $q->where('user_id', $me->id);
                    }
                    $q->update(['deleted_at' => now(), 'body' => '', 'attachment' => null,
                        'attachment_name' => null, 'attachment_kind' => null, 'pinned' => false, 'reactions' => null]);
                    $deleted = $event->chatMessages()->whereIn('id', $ids)->whereNotNull('deleted_at')
                        ->when(! $isHost, fn ($q) => $q->where('user_id', $me->id))->pluck('id');
                    if ($deleted->isEmpty()) {
                        return response()->json(['error' => 'Cannot delete those messages.'], 403);
                    }

                    return response()->json(['ok' => true, 'deleted' => $deleted]);
                }

                $hidden = [];
                foreach ($event->chatMessages()->whereIn('id', $ids)->get() as $m) {
                    if (! $m->hiddenFor($me->id)) {
                        $m->hidden_for = trim(($m->hidden_for ? $m->hidden_for.',' : '').$me->id, ',');
                        $m->save();
                    }
                    $hidden[] = $m->id;
                }

                return response()->json(['ok' => true, 'hidden' => $hidden]);

            case 'pin':
            case 'unpin':
                abort_unless($isHost, 403);
                $mid = (int) $request->input('mid');
                $msg = $event->chatMessages()->where('id', $mid)->first();
                if (! $msg) {
                    return response()->json(['error' => 'no message'], 404);
                }
                if ($request->input('do') === 'pin') {
                    $event->chatMessages()->update(['pinned' => false]);
                    $msg->update(['pinned' => true]);
                    foreach ($this->audience($event, $me) as $uid) {
                        User::find($uid)?->notify(new UniLifeNotification(
                            'Pinned in "'.$event->title.'"', Str::limit($msg->body, 70),
                            route('events.show', $event).'#chat', 'pin'));
                    }
                } else {
                    $msg->update(['pinned' => false]);
                }

                return response()->json(['ok' => true]);

            case 'mute':
            case 'unmute':
                \DB::table('event_chat_state')->updateOrInsert(
                    ['event_id' => $event->id, 'user_id' => $me->id],
                    ['muted' => $request->input('do') === 'mute']
                );

                return response()->json(['ok' => true]);

            case 'hide':
                // "Delete chat" for a group — hide the thread and its history
                // for me only; it resurfaces when a newer message arrives.
                $lastId = $event->chatMessages()->max('id') ?? 0;
                \DB::table('event_chat_state')->updateOrInsert(
                    ['event_id' => $event->id, 'user_id' => $me->id],
                    ['hidden_at' => now(), 'last_read_id' => $lastId]
                );
                $event->chatMessages()->orderBy('id')->chunk(200, function ($msgs) use ($me) {
                    foreach ($msgs as $m) {
                        if (! $m->hiddenFor($me->id)) {
                            $m->hidden_for = trim(($m->hidden_for ? $m->hidden_for.',' : '').$me->id, ',');
                            $m->save();
                        }
                    }
                });

                return response()->json(['ok' => true]);
        }

        // ---- send ----
        abort_if($event->status === 'cancelled', 409);
        $body = trim((string) $request->input('body', ''));
        [$att, $err] = $this->storeAttachment($request);
        if ($err) {
            return response()->json(['error' => $err], 422);
        }
        if ($body === '' && ! $att) {
            return response()->json(['error' => 'empty'], 422);
        }

        $replyTo = (int) $request->input('reply_to');
        if ($replyTo && ! $event->chatMessages()->where('id', $replyTo)->exists()) {
            $replyTo = null;
        }

        // video trim range (seconds) — only meaningful for video attachments
        $isVideo = ($att[2] ?? null) === 'video';
        $trimStart = $isVideo && $request->filled('trim_start') ? (float) $request->input('trim_start') : null;
        $trimEnd = $isVideo && $request->filled('trim_end') ? (float) $request->input('trim_end') : null;
        if ($trimStart !== null && $trimEnd !== null && $trimEnd <= $trimStart) {
            $trimStart = $trimEnd = null;
        }

        $message = $event->chatMessages()->create([
            'user_id' => $me->id,
            'body' => Str::limit($body, 1000, ''),
            'attachment' => $att[0] ?? null,
            'attachment_name' => $att[1] ?? null,
            'attachment_kind' => $att[2] ?? null,
            'trim_start' => $trimStart,
            'trim_end' => $trimEnd,
            'reply_to' => $replyTo ?: null,
        ]);

        // host messages → all unmuted participants; attendee messages → host only
        $targets = $isHost ? $this->audience($event, $me)
            : ($event->user_id !== $me->id && ! $this->muted($event, $event->organizer) ? [$event->user_id] : []);
        foreach ($targets as $uid) {
            User::find($uid)?->notify(new UniLifeNotification(
                "{$me->name} in \"{$event->title}\"", Str::limit($body ?: '📎 attachment', 60),
                route('events.show', $event).'#chat', 'message'));
        }

        $message->load(['sender', 'replyTo.sender']);

        return response()->json(['ok' => true, 'message' => $message->toChatArray($me)]);
    }

    private function muted(Event $event, User $user): bool
    {
        return (bool) \DB::table('event_chat_state')
            ->where('event_id', $event->id)->where('user_id', $user->id)->value('muted');
    }

    // unmuted participants except $except
    private function audience(Event $event, User $except): array
    {
        $ids = $event->attendees()->pluck('users.id')->push($event->user_id)->unique()
            ->reject(fn ($id) => $id === $except->id);
        $muted = \DB::table('event_chat_state')->where('event_id', $event->id)
            ->where('muted', true)->pluck('user_id');

        return $ids->reject(fn ($id) => $muted->contains($id))->values()->all();
    }

    private function updatesMap(Event $event, int $limit = 40): array
    {
        return $event->chatMessages()->orderByDesc('id')->limit($limit)->get()
            ->mapWithKeys(fn ($m) => [$m->id => [
                'edited' => (bool) $m->edited_at,
                'deleted' => (bool) $m->deleted_at,
                'pinned' => (bool) $m->pinned,
                'body' => $m->deleted_at ? '' : $m->body,
                'reactions' => $m->deleted_at ? null : ($m->reactions ?: null),
            ]])->all();
    }

    private function storeAttachment(Request $request): array
    {
        if (! $request->hasFile('attach')) {
            return [null, null];
        }
        $f = ImageUploads::normalize($request->file('attach'));
        if (! $f->isValid()) {
            return [null, 'Upload failed — try a smaller file.'];
        }
        $mime = $f->getMimeType() ?: 'application/octet-stream';
        $sniffed = str_starts_with($mime, 'image/') ? 'image'
            : (str_starts_with($mime, 'audio/') ? 'audio'
            : (str_starts_with($mime, 'video/') ? 'video' : 'file'));
        $declared = $request->input('kind');
        $kind = in_array($declared, ['audio', 'video'], true)
            && in_array($sniffed, ['audio', 'video'], true) ? $declared : $sniffed;
        $cap = ['image' => 10, 'audio' => 15, 'video' => 60, 'file' => 10][$kind] * 1024 * 1024;
        if ($f->getSize() > $cap) {
            return [null, 'File must be under '.intdiv($cap, 1048576).' MB.'];
        }
        if ($kind === 'file') {
            $allowed = ['pdf', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'];
            if (! in_array(strtolower($f->getClientOriginalExtension()), $allowed, true)) {
                return [null, 'Only images, PDFs, Office documents, audio and video.'];
            }
        }
        $path = $f->store('event-chat', 'public');
        if (! $path) {
            return [null, 'Could not store the file.'];
        }

        return [[$path, Str::limit(basename($f->getClientOriginalName()), 180, ''), $kind], null];
    }
}
