<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** يرسل رسالة نصية عبر Telegram Bot API إلى chat_id المحدد في routeNotificationFor('telegram'). */
class TelegramChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $chatIds = (array) $notifiable->routeNotificationFor('telegram', $notification);
        $token   = config('monitoring.alerts.telegram.bot_token');

        if (! $token || ! $chatIds) {
            return;
        }

        $text = $notification->toTelegram($notifiable);

        foreach (array_filter($chatIds) as $chatId) {
            $response = Http::timeout(10)->asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'                  => $chatId,
                'text'                     => $text,
                'parse_mode'               => 'HTML',
                'disable_web_page_preview' => 'true',
            ]);

            if (! $response->successful()) {
                throw new RuntimeException('Telegram: ' . ($response->json('description') ?? $response->status()));
            }
        }
    }
}
