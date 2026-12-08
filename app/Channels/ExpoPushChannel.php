<?php

namespace App\Channels;

use App\Models\PushToken;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Delivers UniLifeNotification to the Expo push service. Tokens are
 * ExponentPushToken[…] strings registered by the mobile app; stale tokens
 * are pruned when Expo reports DeviceNotRegistered.
 */
class ExpoPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $data = method_exists($notification, 'toArray')
            ? $notification->toArray($notifiable)
            : [];
        $push = method_exists($notification, 'toExpoPush')
            ? $notification->toExpoPush()
            : [];

        $title = (string) ($data['title'] ?? 'UniLife');
        $body = (string) ($data['body'] ?? '');
        $url = $data['url'] ?? null;
        $payloadData = array_merge(
            array_filter(['url' => $url, 'icon' => $data['icon'] ?? null], fn ($value) => $value !== null),
            $push['data'] ?? [],
        );

        $devices = $notifiable->pushTokens()->get(['token', 'platform'])->values();
        if ($devices->isEmpty()) {
            return;
        }

        $messages = $devices->map(function ($device) use ($title, $body, $push, $payloadData) {
            // Android only shows notification actions when expo-notifications
            // builds the notification itself. Send interactive chat pushes as
            // data-only/headless messages; the app's background task presents
            // the actionable local notification. iOS can render category
            // actions directly from the standard APNs payload.
            if (strtolower((string) $device->platform) === 'android' && ($push['categoryId'] ?? null)) {
                return array_filter([
                    'to' => $device->token,
                    'priority' => 'high',
                    'categoryId' => $push['categoryId'] ?? null,
                    'collapseId' => $push['collapseId'] ?? null,
                    'data' => $payloadData,
                ], fn ($value) => $value !== null);
            }

            return array_filter([
                'to' => $device->token,
                'title' => $title,
                'body' => Str::limit($body, 180, ''),
                'sound' => 'default',
                'priority' => 'high',
                'categoryId' => $push['categoryId'] ?? null,
                'channelId' => $push['channelId'] ?? null,
                'threadId' => $push['threadId'] ?? null,
                'collapseId' => $push['collapseId'] ?? null,
                'data' => $payloadData,
            ], fn ($value) => $value !== null);
        })->all();
        $tokens = $devices->pluck('token')->all();

        try {
            $response = Http::timeout(10)
                ->withHeaders(['Accept' => 'application/json', 'Accept-Encoding' => 'gzip, deflate'])
                ->post('https://exp.host/--/api/v2/push/send', $messages);

            $tickets = $response->json('data', []);
            foreach ($tickets as $i => $ticket) {
                if (($ticket['status'] ?? '') === 'error'
                    && ($ticket['details']['error'] ?? '') === 'DeviceNotRegistered') {
                    PushToken::where('token', $tokens[$i] ?? '')->delete();
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
