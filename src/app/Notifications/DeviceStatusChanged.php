<?php

namespace App\Notifications;

use App\Models\Device;
use App\Models\DeviceOutage;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * تنبيه انقطاع جهاز (down) أو رجوعه (up).
 * القنوات والمستلمون من config/monitoring.php => alerts (متغيرات .env).
 */
class DeviceStatusChanged extends Notification
{
    public function __construct(
        public Device $device,
        public string $event,          // down | up | test
        public ?DeviceOutage $outage = null,
    ) {
    }

    /** يرسل إلى القنوات المفعّلة في الإعدادات؛ لا يفعل شيئاً إن لم تُضبط أي قناة. */
    public static function sendToConfiguredRecipients(Device $device, string $event, ?DeviceOutage $outage = null): bool
    {
        $notifiable = self::configuredNotifiable();

        if (! $notifiable) {
            return false;
        }

        NotificationFacade::sendNow($notifiable, new self($device, $event, $outage));

        return true;
    }

    public static function configuredNotifiable(): ?AnonymousNotifiable
    {
        // الـ worker يعمل لساعات: نقرأ آخر ما حُفظ في صفحة الإعدادات
        \App\Support\Settings::applyToConfig(true);

        $cfg = config('monitoring.alerts');

        if (! ($cfg['enabled'] ?? false)) {
            return null;
        }

        $notifiable = new AnonymousNotifiable();
        $any = false;

        $mailTo = array_values(array_filter(array_map('trim', explode(',', (string) ($cfg['mail_to'] ?? '')))));
        if ($mailTo) {
            $notifiable->route('mail', $mailTo);
            $any = true;
        }

        $chatIds = array_values(array_filter(array_map('trim', explode(',', (string) ($cfg['telegram']['chat_id'] ?? '')))));
        if ($chatIds && ($cfg['telegram']['bot_token'] ?? null)) {
            $notifiable->route('telegram', $chatIds);
            $any = true;
        }

        return $any ? $notifiable : null;
    }

    public function via(object $notifiable): array
    {
        $channels = [];

        if ($notifiable->routeNotificationFor('mail', $this)) {
            $channels[] = 'mail';
        }

        if ($notifiable->routeNotificationFor('telegram', $this)) {
            $channels[] = TelegramChannel::class;
        }

        return $channels;
    }

    private function tz(): string
    {
        return config('monitoring.display_timezone', 'Asia/Baghdad');
    }

    private function headline(): string
    {
        return match ($this->event) {
            'down'  => "🔴 انقطع الجهاز: {$this->device->name}",
            'up'    => "🟢 رجع الجهاز: {$this->device->name}",
            default => "🔔 تنبيه تجريبي من نظام مراقبة الأجهزة",
        };
    }

    /** @return array<string,string> */
    private function lines(): array
    {
        $lines = [
            'عنوان IP' => $this->device->ip_address,
        ];

        if ($place = $this->device->place_label ?: $this->device->location) {
            $lines['المكان'] = $place;
        }

        if ($this->outage) {
            $lines['بدأ الانقطاع'] = $this->outage->started_at->timezone($this->tz())->format('Y-m-d H:i');

            if ($this->event === 'up' && $this->outage->ended_at) {
                $lines['رجع'] = $this->outage->ended_at->timezone($this->tz())->format('Y-m-d H:i');
                $lines['مدة الانقطاع'] = $this->outage->duration_human;
            }
        }

        return $lines;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())->subject($this->headline())->greeting($this->headline());

        foreach ($this->lines() as $label => $value) {
            $mail->line("{$label}: {$value}");
        }

        return $mail->line('التفاصيل في صفحة «سجل التوقف» داخل النظام.')->salutation(\App\Support\Settings::appName());
    }

    public function toTelegram(object $notifiable): string
    {
        $text = '<b>' . e($this->headline()) . '</b>';

        foreach ($this->lines() as $label => $value) {
            $text .= "\n" . e($label) . ': ' . e($value);
        }

        return $text;
    }
}
