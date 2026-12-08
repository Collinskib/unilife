<?php

namespace Tests\Feature;

use App\Channels\ExpoPushChannel;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\UniLifeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_message_notification_carries_inline_reply_payload(): void
    {
        Notification::fake();

        $sender = User::factory()->create([
            'name' => 'Grace Njeri',
            'avatar' => 'avatars/grace.jpg',
        ]);
        $recipient = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->participants()->attach([$sender->id, $recipient->id]);

        Sanctum::actingAs($sender);
        $this->postJson("/api/chat/{$conversation->id}", [
            'body' => 'Are we still on for lunch?',
        ])->assertOk();

        Notification::assertSentTo(
            $recipient,
            UniLifeNotification::class,
            function (UniLifeNotification $notification) use ($conversation, $sender) {
                $push = $notification->toExpoPush();
                $data = $push['data'];

                return $push['categoryId'] === 'CHAT_MESSAGE'
                    && $push['channelId'] === 'chat_messages'
                    && $push['threadId'] === 'chat-'.$conversation->id
                    && $push['collapseId'] === 'chat-'.$conversation->id
                    && $data['type'] === 'chat_message'
                    && $data['chat_id'] === $conversation->id
                    && $data['sender_id'] === $sender->id
                    && $data['sender_name'] === 'Grace Njeri'
                    && $data['message_body'] === 'Are we still on for lunch?'
                    && str_ends_with($data['sender_avatar_url'], '/storage/avatars/grace.jpg')
                    && $data['categoryIdentifier'] === 'CHAT_MESSAGE';
            }
        );
    }

    public function test_chat_read_action_marks_incoming_messages_read(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->participants()->attach([$sender->id, $recipient->id]);

        $message = $conversation->messages()->create([
            'user_id' => $sender->id,
            'body' => 'Are you around?',
        ]);

        Sanctum::actingAs($recipient);
        $this->postJson("/api/chat/{$conversation->id}", [
            'do' => 'read',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_expo_push_channel_sends_android_chat_messages_as_headless_payloads(): void
    {
        Http::fake([
            'https://exp.host/--/api/v2/push/send' => Http::response(['data' => [['status' => 'ok', 'id' => 'receipt-1']]]),
        ]);

        $user = User::factory()->create();
        $user->pushTokens()->create([
            'token' => 'ExponentPushToken[android-token]',
            'platform' => 'android',
        ]);

        app(ExpoPushChannel::class)->send($user, $this->chatNotification());

        Http::assertSent(function ($request) {
            $payload = json_decode($request->body(), true);
            $message = $payload[0] ?? [];

            return $request->url() === 'https://exp.host/--/api/v2/push/send'
                && ($message['to'] ?? null) === 'ExponentPushToken[android-token]'
                && ($message['categoryId'] ?? null) === 'CHAT_MESSAGE'
                && ($message['collapseId'] ?? null) === 'chat-12'
                && ! array_key_exists('title', $message)
                && ! array_key_exists('body', $message)
                && ! array_key_exists('sound', $message)
                && ! array_key_exists('channelId', $message)
                && ! array_key_exists('threadId', $message)
                && ($message['data']['type'] ?? null) === 'chat_message'
                && ($message['data']['chat_id'] ?? null) === 12
                && ($message['data']['sender_name'] ?? null) === 'Grace Njeri'
                && ($message['data']['message_body'] ?? null) === 'See you there'
                && ($message['data']['sender_avatar_url'] ?? null) === 'https://unilife.co.ke/storage/avatars/grace.jpg'
                && ($message['data']['url'] ?? null) === 'https://unilife.co.ke/messages/12';
        });
    }

    public function test_expo_push_channel_sends_ios_chat_messages_as_standard_actionable_payloads(): void
    {
        Http::fake([
            'https://exp.host/--/api/v2/push/send' => Http::response(['data' => [['status' => 'ok', 'id' => 'receipt-1']]]),
        ]);

        $user = User::factory()->create();
        $user->pushTokens()->create([
            'token' => 'ExponentPushToken[ios-token]',
            'platform' => 'ios',
        ]);

        app(ExpoPushChannel::class)->send($user, $this->chatNotification());

        Http::assertSent(function ($request) {
            $payload = json_decode($request->body(), true);
            $message = $payload[0] ?? [];

            return ($message['to'] ?? null) === 'ExponentPushToken[ios-token]'
                && ($message['title'] ?? null) === 'New message'
                && ($message['body'] ?? null) === 'Grace Njeri: See you there'
                && ($message['sound'] ?? null) === 'default'
                && ($message['categoryId'] ?? null) === 'CHAT_MESSAGE'
                && ($message['channelId'] ?? null) === 'chat_messages'
                && ($message['threadId'] ?? null) === 'chat-12'
                && ($message['collapseId'] ?? null) === 'chat-12'
                && ($message['data']['type'] ?? null) === 'chat_message'
                && ($message['data']['url'] ?? null) === 'https://unilife.co.ke/messages/12';
        });
    }

    private function chatNotification(): UniLifeNotification
    {
        return new UniLifeNotification(
            'New message',
            'Grace Njeri: See you there',
            'https://unilife.co.ke/messages/12',
            'message',
            pushData: [
                'type' => 'chat_message',
                'chat_id' => 12,
                'sender_name' => 'Grace Njeri',
                'message_body' => 'See you there',
                'sender_avatar_url' => 'https://unilife.co.ke/storage/avatars/grace.jpg',
                'categoryIdentifier' => 'CHAT_MESSAGE',
            ],
            pushCategoryId: 'CHAT_MESSAGE',
            pushChannelId: 'chat_messages',
            pushThreadId: 'chat-12',
            pushCollapseId: 'chat-12',
        );
    }
}
