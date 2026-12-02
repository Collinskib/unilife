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

        $title = (string) ($data['title'] ?? 'UniLife');
        $body = (string) ($data['body'] ?? '');
        $url = $data['url'] ?? null;

        $tokens = $notifiable->pushTokens()->pluck('token')->all();
        if ($tokens === []) {
            return;
        }

        $messages = array_map(fn (string $to) => array_filter([
            'to' => $to,
            'title' => $title,
            'body' => Str::limit($body, 180, ''),
            'sound' => 'default',
            'priority' => 'high',
            'data' => array_filter(['url' => $url, 'icon' => $data['icon'] ?? null]),
        ]), $tokens);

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
