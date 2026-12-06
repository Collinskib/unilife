<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    private function convList(Request $request)
    {
        $user = $request->user();

        return $user->conversations()
            ->with(['participants', 'latestMessage.sender'])
            ->get()
            ->reject(function ($c) use ($user) {
                // "Delete chat" hides the thread until a newer message lands
                $raw = $c->participants->firstWhere('id', $user->id)?->pivot?->chat_deleted_at;
                $del = $raw ? Carbon::parse($raw) : null;
                if (! $del) {
                    return false;
                }
                $latest = $c->latestMessage?->created_at;

                return ! $latest || $latest->lte($del);
            })
            ->map(function ($c) use ($user) {
                $c->unread = $c->unreadCountFor($user);
                $c->other = $c->is_group ? null : $c->otherParticipant($user);
                $c->muted = $c->mutedFor($user);

                return $c;
            })
            ->sortByDesc(fn ($c) => $c->latestMessage?->created_at ?? $c->created_at)
            ->values();
    }

    // events I'm hosting or attending — their group chats
    private function eventChats(Request $request)
    {
        $user = $request->user();
        $going = \DB::table('event_user')->where('user_id', $user->id)->where('type', 'going')->pluck('event_id');

        return Event::query()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('id', $going))
            ->where('status', 'active')->where('starts_at', '>', now()->subDays(7))
            ->get()
            ->map(function ($e) use ($user) {
                $last = $e->chatMessages()->latest('id')->first();
                $state = \DB::table('event_chat_state')->where('event_id', $e->id)->where('user_id', $user->id)->first();
                $e->last_msg = $last ? ($last->body ?: '📎 attachment') : null;
                $e->last_msg_id = $last?->id ?? 0;
                $e->unread = $e->chatMessages()->where('id', '>', $state?->last_read_id ?? 0)->count();
                $e->muted = (bool) ($state?->muted);
                // "Delete chat" on a group hides it until a newer message lands
                $hiddenAt = $state?->hidden_at ? Carbon::parse($state->hidden_at) : null;
                $e->chat_hidden = $hiddenAt && (! $last || $last->created_at->lte($hiddenAt));

                return $e;
            })
            ->reject(fn ($e) => $e->chat_hidden)
            ->sortByDesc('last_msg_id')
            ->values();
    }

    public function index(Request $request)
    {
        return view('messages.chat', [
            'conversation' => null,
            'other' => null,
            'conversations' => $this->convList($request),
            'eventChats' => $this->eventChats($request),
            'tab' => $request->query('tab') === 'groups' ? 'groups' : 'chats',
        ]);
    }

    public function to(User $user)
    {
        $me = auth()->user();
        abort_if($user->id === $me->id, 422);
        abort_if($me->hasBlocked($user) || $user->hasBlocked($me), 403);

        $conversation = Conversation::where('is_group', false)
            ->whereHas('participants', fn ($q) => $q->where('users.id', $me->id))
            ->whereHas('participants', fn ($q) => $q->where('users.id', $user->id))
            ->first();

        if (! $conversation) {
            $conversation = Conversation::create(['is_group' => false, 'created_by' => $me->id]);
            $conversation->participants()->attach([$me->id, $user->id]);
        }

        return redirect()->route('messages.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->hasParticipant($user), 403);

        $conversation->markReadFor($user);
        $conversation->load(['messages.sender', 'messages.replyTo.sender']);
        $other = $conversation->is_group ? null : $conversation->otherParticipant($user);
        if ($other && ($user->hasBlocked($other) || $other->hasBlocked($user))) {
            return redirect()->route('messages.index')->with('error', 'That conversation is unavailable.');
        }

        return view('messages.chat', [
            'conversation' => $conversation,
            'other' => $other,
            'conversations' => $this->convList($request),
            'eventChats' => collect(),
            'tab' => 'chats',
            'muted' => $conversation->mutedFor($user),
        ]);
    }

    public function mute(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->hasParticipant($user), 403);
        $muted = $request->input('do') === 'mute';
        $conversation->setMutedFor($user, $muted);

        return back()->with('status', $muted ? 'Conversation muted.' : 'Conversation unmuted.');
    }

    // Forward targets for the web forward picker — DMs + event group chats,
    // already filtered to exclude deleted/hidden threads.
    public function forwardTargets(Request $request)
    {
        $targets = [];
        foreach ($this->convList($request) as $c) {
            $targets[] = [
                'type' => 'conversation',
                'id' => $c->id,
                'title' => $c->is_group ? ($c->name ?: 'Group chat') : ($c->other?->name ?? 'Conversation'),
                'sub' => $c->latestMessage?->body
                    ? Str::limit($c->latestMessage->body, 60)
                    : ($c->latestMessage ? '📎 attachment' : null),
            ];
        }
        foreach ($this->eventChats($request) as $e) {
            $targets[] = ['type' => 'event', 'id' => $e->id, 'title' => $e->title, 'sub' => 'Group chat'];
        }

        return response()->json(['targets' => $targets]);
    }
}
