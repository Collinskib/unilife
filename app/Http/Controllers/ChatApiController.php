<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Notifications\UniLifeNotification;
use App\Support\ImageUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatApiController extends Controller
{
    // GET /chat/{conversation}?after=N — poll new messages, edits, deletes, ticks, typing, presence
    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        abort_unless($conversation->hasParticipant($me), 403);

        $conversation->markDeliveredFor($me);
        $after = (int) $request->query('after', 0);

        $rows = $conversation->messages()->with(['sender', 'replyTo.sender'])
            ->where('id', '>', $after)->latest('id')->limit(50)->get()->sortBy('id')->values();
        $rows = $rows->reject(fn ($m) => $m->hiddenFor($me->id))->values();

        // fetching = read
        $conversation->markReadFor($me);

        $other = $conversation->is_group ? null : $conversation->otherParticipant($me);
        $presence = ['online' => false, 'lastSeen' => null];
        if ($other) {
            $seen = $other->last_seen_at;
            $presence = ['online' => $seen && $seen->gt(now()->subSeconds(90)), 'lastSeen' => $seen?->toDateTimeString()];
        }

        return response()->json([
            'typing' => $conversation->peerTyping($me),
            'muted' => $conversation->mutedFor($me),
            'presence' => $presence,
            'other' => $other ? [
                'id' => $other->id,
                'name' => $other->name,
                'avatar' => $other->avatar ? url(Storage::url($other->avatar)) : null,
            ] : null,
            'updates' => $conversation->updatesMap(),
            'messages' => $rows->map(fn ($m) => $m->toChatArray($me))->all(),
        ]);
    }

    // POST /chat/{conversation} — send | do=typing | do=edit | do=delete
    public function post(Request $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        abort_unless($conversation->hasParticipant($me), 403);
        $other = $conversation->is_group ? null : $conversation->otherParticipant($me);
        if ($other && ($me->hasBlocked($other) || $other->hasBlocked($me))) {
            abort(403, 'blocked');
        }

        switch ($request->input('do')) {
            case 'typing':
                $conversation->setTypingFor($me, true);

                return response()->json(['ok' => true]);

            case 'mute':
            case 'unmute':
                $conversation->setMutedFor($me, $request->input('do') === 'mute');

                return response()->json(['ok' => true, 'muted' => $request->input('do') === 'mute']);

            case 'read':
                // Inline notification replies happen outside the chat screen;
                // acknowledging them here keeps the once-per-unread-burst push
                // logic from suppressing the next message.
                $conversation->markReadFor($me);

                return response()->json(['ok' => true]);

            case 'clear':
                // "Delete chat" — hide the thread and its history for me only;
                // it resurfaces when a newer message arrives.
                $conversation->setChatDeletedFor($me);
                $conversation->messages()->orderBy('id')->chunk(200, function ($msgs) use ($me) {
                    foreach ($msgs as $m) {
                        if (! $m->hiddenFor($me->id)) {
                            $m->hidden_for = trim(($m->hidden_for ? $m->hidden_for.',' : '').$me->id, ',');
                            $m->save();
                        }
                    }
                });

                return response()->json(['ok' => true]);

            case 'edit':
                $body = trim((string) $request->input('body'));
                if ($body === '') {
                    return response()->json(['error' => 'Say something.'], 422);
                }
                $msg = Message::where('id', $request->input('id'))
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
                $msg = $conversation->messages()->where('id', (int) $request->input('id'))
                    ->whereNull('deleted_at')->first();
                if (! $msg) {
                    return response()->json(['error' => 'Cannot react to that message.'], 403);
                }
                $msg->toggleReaction($me, $emoji);

                return response()->json(['ok' => true, 'id' => $msg->id, 'reactions' => $msg->reactions_out($me)]);

            case 'delete':
                $ids = collect(explode(',', (string) ($request->input('ids') ?: $request->input('id'))))
                    ->map(fn ($i) => (int) trim($i))->filter()->unique()->values();
                if ($ids->isEmpty()) {
                    return response()->json(['error' => 'Nothing selected.'], 422);
                }

                if ($request->input('for') === 'everyone') {
                    $done = $conversation->messages()
                        ->whereIn('id', $ids)->where('user_id', $me->id)->whereNull('deleted_at')
                        ->update(['deleted_at' => now(), 'body' => '', 'attachment' => null,
                            'attachment_name' => null, 'attachment_kind' => null, 'view_once' => false, 'reactions' => null]);
                    $deleted = $conversation->messages()->whereIn('id', $ids)
                        ->where('user_id', $me->id)->whereNotNull('deleted_at')->pluck('id');
                    if ($deleted->isEmpty()) {
                        return response()->json(['error' => 'Cannot delete those messages.'], 403);
                    }

                    return response()->json(['ok' => true, 'deleted' => $deleted]);
                }

                // delete for me — append me to hidden_for
                $hidden = [];
                foreach ($conversation->messages()->whereIn('id', $ids)->get() as $m) {
                    if (! $m->hiddenFor($me->id)) {
                        $m->hidden_for = trim(($m->hidden_for ? $m->hidden_for.',' : '').$me->id, ',');
                        $m->save();
                    }
                    $hidden[] = $m->id;
                }

                return response()->json(['ok' => true, 'hidden' => $hidden]);
        }

        // ---- send ----
        $body = trim((string) $request->input('body', ''));
        $viewOnce = (bool) $request->input('view_once');

        [$att, $err] = $this->storeAttachment($request, $viewOnce);
        if ($err) {
            return response()->json(['error' => $err], 422);
        }
        if ($body === '' && ! $att) {
            return response()->json(['error' => 'empty'], 422);
        }
        if (! $att) {
            $viewOnce = false;
        }

        $replyTo = (int) $request->input('reply_to');
        if ($replyTo && ! $conversation->messages()->where('id', $replyTo)->exists()) {
            $replyTo = null;
        }

        // video trim range (seconds) — only meaningful for video attachments
        $isVideo = ($att[2] ?? null) === 'video';
        $trimStart = $isVideo && $request->filled('trim_start') ? (float) $request->input('trim_start') : null;
        $trimEnd = $isVideo && $request->filled('trim_end') ? (float) $request->input('trim_end') : null;
        if ($trimStart !== null && $trimEnd !== null && $trimEnd <= $trimStart) {
            $trimStart = $trimEnd = null;
        }

        $message = $conversation->messages()->create([
            'user_id' => $me->id,
            'body' => Str::limit($body, 1000, ''),
            'attachment' => $att[0] ?? null,
            'attachment_name' => $att[1] ?? null,
            'attachment_kind' => $att[2] ?? null,
            'view_once' => $viewOnce,
            'trim_start' => $trimStart,
            'trim_end' => $trimEnd,
            'reply_to' => $replyTo ?: null,
        ]);
        $conversation->setTypingFor($me, false);
        $conversation->touch();

        // notify the other party once per unread burst, unless muted
        if ($other) {
            $pending = $conversation->messages()->where('user_id', $me->id)->whereNull('read_at')->count();
            if ($pending === 1 && ! $conversation->mutedFor($other)) {
                $preview = $body !== '' ? Str::limit($body, 80) : match ($att[2] ?? '') {
                    'image' => 'sent you a photo', 'audio' => 'sent you a voice note',
                    'video' => 'sent you a video', 'file' => 'sent you a file',
                    default => 'sent you a message',
                };
                $other->notify(new UniLifeNotification(
                    'New message', "{$me->name}: {$preview}",
                    route('messages.show', $conversation), 'message',
                    pushData: [
                        'type' => 'chat_message',
                        'chat_id' => $conversation->id,
                        'sender_id' => $me->id,
                        'sender_name' => $me->name,
                        'message_body' => $body !== '' ? Str::limit($body, 180, '') : $preview,
                        'sender_avatar_url' => $me->avatar ? url(Storage::url($me->avatar)) : null,
                        'categoryIdentifier' => 'CHAT_MESSAGE',
                    ],
                    pushCategoryId: 'CHAT_MESSAGE',
                    pushChannelId: 'chat_messages',
                    pushThreadId: 'chat-'.$conversation->id,
                    pushCollapseId: 'chat-'.$conversation->id,
                ));
            }
        }

        $message->load(['sender', 'replyTo.sender']);

        return response()->json(['ok' => true, 'message' => $message->toChatArray($me)]);
    }

    // GET /chat/{conversation}/info/{message} — WhatsApp-style message info,
    // sender only: sent/delivered/read times plus a per-member read list.
    public function info(Request $request, Conversation $conversation, Message $message): JsonResponse
    {
        $me = $request->user();
        abort_unless($conversation->hasParticipant($me), 403);
        abort_unless($message->conversation_id === $conversation->id, 404);
        abort_unless($message->user_id === $me->id, 403);

        // A member counts as "read" once their pivot watermark passes the
        // message; the message-level delivered_at/read_at are exact for DMs
        // and a first-recipient approximation in groups.
        $readers = $conversation->participants()
            ->where('users.id', '!=', $me->id)->get()
            ->map(function ($u) use ($message) {
                $watermark = $u->pivot?->last_read_at ? Carbon::parse($u->pivot->last_read_at) : null;
                $read = $watermark && $message->created_at && $watermark->gte($message->created_at);

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'avatar' => $u->avatar ? url(Storage::url($u->avatar)) : null,
                    'read' => $read,
                    'read_at' => $read ? $watermark->toIso8601String() : null,
                ];
            })->values();

        return response()->json([
            'id' => $message->id,
            'sent_at' => $message->created_at?->toIso8601String(),
            'delivered_at' => $message->delivered_at?->toIso8601String(),
            'read_at' => $message->read_at?->toIso8601String(),
            'is_group' => (bool) $conversation->is_group,
            'readers' => $readers,
        ]);
    }

    // GET /chat/media/{message} — stream a view-once attachment exactly once, recipient only
    public function media(Request $request, Message $message)
    {
        $me = $request->user();
        $conv = $message->conversation;
        abort_unless($conv && $conv->hasParticipant($me), 403);
        abort_unless($message->attachment && $message->view_once, 404);
        abort_if($message->user_id === $me->id || $message->consumed_at, 410);
        abort_unless(Storage::disk('local')->exists($message->attachment), 410);

        $message->update(['consumed_at' => now()]);

        return Storage::disk('local')->response($message->attachment, $message->attachment_name ?? 'media', [
            'Cache-Control' => 'no-store',
            'Content-Disposition' => 'inline; filename="'.basename($message->attachment).'"',
        ]);
    }

    // Ported from nipange's upload_attachment(): kind sniffing, size caps, ext allowlist
    private function storeAttachment(Request $request, bool $private): array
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
            : (str_starts_with($mime, 'audio/') || $mime === 'application/ogg' ? 'audio'
            : (str_starts_with($mime, 'video/') ? 'video' : 'file'));
        // Clients may only disambiguate audio vs video (m4a sniffs as video/mp4);
        // every other kind stays server-detected.
        $declared = $request->input('kind');
        $kind = in_array($declared, ['audio', 'video'], true)
            && in_array($sniffed, ['audio', 'video'], true) ? $declared : $sniffed;
        $cap = ['image' => 10, 'audio' => 15, 'video' => 60, 'file' => 10][$kind] * 1024 * 1024;
        if ($f->getSize() > $cap) {
            return [null, 'File must be under '.intdiv($cap, 1048576).' MB.'];
        }

        if ($kind === 'file') {
            $allowed = ['pdf', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'];
            $ext = strtolower($f->getClientOriginalExtension());
            if (! in_array($ext, $allowed, true)) {
                return [null, 'Only images, PDFs, Office documents, audio and video.'];
            }
        }

        $dir = $private ? 'chat-private' : 'chat';
        $disk = $private ? 'local' : 'public';
        $path = $f->store($dir, $disk);
        if (! $path) {
            return [null, 'Could not store the file.'];
        }

        return [[$path, Str::limit(basename($f->getClientOriginalName()), 180, ''), $kind], null];
    }
}
