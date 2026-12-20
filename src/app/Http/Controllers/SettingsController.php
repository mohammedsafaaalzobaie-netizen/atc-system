<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Notifications\DeviceStatusChanged;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

/** صفحة الإعدادات (للسوبر أدمن): اسم التطبيق واللوكو، وتنبيهات الأجهزة، والبريد الصادر. */
class SettingsController extends Controller
{
    public function edit()
    {
        return view('settings.edit', [
            's' => [
                'app_name'           => Settings::get('app_name', ''),
                'tagline'            => Settings::get('tagline', ''),
                'logo_url'           => Settings::logoUrl(),
                'alerts_enabled'     => (bool) Settings::get('alerts_enabled', false),
                'alert_emails'       => implode("\n", Settings::alertEmails()),
                'telegram_chat_id'   => Settings::get('telegram_chat_id', ''),
                'has_telegram_token' => (bool) Settings::get('telegram_bot_token'),
                'mail_host'          => Settings::get('mail_host', ''),
                'mail_port'          => Settings::get('mail_port', '587'),
                'mail_encryption'    => Settings::get('mail_encryption', 'tls'),
                'mail_username'      => Settings::get('mail_username', ''),
                'mail_from_address'  => Settings::get('mail_from_address', ''),
                'has_mail_password'  => (bool) Settings::get('mail_password'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'app_name'          => ['nullable', 'string', 'max:60'],
            'tagline'           => ['nullable', 'string', 'max:120'],
            'logo'              => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo'       => ['nullable', 'boolean'],
            'alerts_enabled'    => ['nullable', 'boolean'],
            'alert_emails'      => ['nullable', 'string', 'max:2000'],
            'telegram_bot_token'=> ['nullable', 'string', 'max:200'],
            'telegram_chat_id'  => ['nullable', 'string', 'max:200'],
            'mail_host'         => ['nullable', 'string', 'max:190'],
            'mail_port'         => ['nullable', 'integer', 'between:1,65535'],
            'mail_encryption'   => ['nullable', Rule::in(['tls', 'ssl', 'none'])],
            'mail_username'     => ['nullable', 'string', 'max:190'],
            'mail_password'     => ['nullable', 'string', 'max:190'],
            'mail_from_address' => ['nullable', 'email', 'max:190'],
        ], [], [
            'app_name'          => __('اسم التطبيق'),
            'logo'              => __('اللوكو'),
            'alert_emails'      => __('إيميلات التنبيهات'),
            'mail_host'         => __('سيرفر SMTP'),
            'mail_port'         => __('المنفذ'),
            'mail_from_address' => __('إيميل المرسِل'),
        ]);

        $emails = Settings::splitList($data['alert_emails'] ?? '');
        $bad = array_filter($emails, fn ($e) => ! filter_var($e, FILTER_VALIDATE_EMAIL));

        if ($bad) {
            return back()->withInput()->withErrors(['alert_emails' => __('إيميل غير صحيح: :e', ['e' => implode('، ', $bad)])]);
        }

        $values = [
            'app_name'          => trim((string) ($data['app_name'] ?? '')) ?: null,
            'tagline'           => trim((string) ($data['tagline'] ?? '')) ?: null,
            'alerts_enabled'    => $request->boolean('alerts_enabled') ? '1' : '0',
            'alert_emails'      => implode(',', $emails) ?: null,
            'telegram_chat_id'  => trim((string) ($data['telegram_chat_id'] ?? '')) ?: null,
            'mail_host'         => trim((string) ($data['mail_host'] ?? '')) ?: null,
            'mail_port'         => $data['mail_port'] ?? null,
            'mail_encryption'   => $data['mail_encryption'] ?? 'tls',
            'mail_username'     => trim((string) ($data['mail_username'] ?? '')) ?: null,
            'mail_from_address' => $data['mail_from_address'] ?? null,
        ];

        // الحقول السرية: الفارغ يعني إبقاء القيمة المحفوظة، و"مسح" يحذفها
        foreach (['mail_password', 'telegram_bot_token'] as $secret) {
            if ($request->boolean("clear_{$secret}")) {
                $values[$secret] = null;
            } elseif (filled($data[$secret] ?? null)) {
                $values[$secret] = $data[$secret];
            }
        }

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('branding', 'public');
            if ($path === false) {
                return back()->withInput()->withErrors(['logo' => __('تعذّر حفظ اللوكو على السيرفر.')]);
            }
            $this->deleteLogo();
            $values['logo_path'] = $path;
        } elseif ($request->boolean('remove_logo')) {
            $this->deleteLogo();
            $values['logo_path'] = null;
        }

        Settings::set($values);

        return redirect()->route('settings.edit')->with('success', __('تم حفظ الإعدادات'));
    }

    public function testAlert()
    {
        $device = Device::query()->first() ?? new Device(['name' => 'Test', 'ip_address' => '127.0.0.1']);

        try {
            $sent = DeviceStatusChanged::sendToConfiguredRecipients($device, 'test');
        } catch (Throwable $e) {
            return redirect()->route('settings.edit')->with('error', __('فشل الإرسال: :m', ['m' => $e->getMessage()]));
        }

        return $sent
            ? redirect()->route('settings.edit')->with('success', __('أُرسل تنبيه تجريبي. تحقّق من صندوق الوارد.'))
            : redirect()->route('settings.edit')->with('error', __('التنبيهات غير مفعّلة أو لم تُضف أي إيميل أو قناة.'));
    }

    private function deleteLogo(): void
    {
        $old = Settings::get('logo_path');

        if ($old && str_starts_with($old, 'branding/')) {
            Storage::disk('public')->delete($old);
        }
    }
}
