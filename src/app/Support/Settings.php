<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * إعدادات التطبيق المحفوظة في جدول settings (تُعدّل من صفحة الإعدادات).
 * القيم السرية (كلمة مرور البريد، توكن تيليجرام) تُخزَّن مشفّرة.
 */
class Settings
{
    private const CACHE_KEY = 'app-settings';

    public const SECRET = ['mail_password', 'telegram_bot_token'];

    /** @return array<string, ?string> */
    public static function all(): array
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);

            if (is_array($cached)) {
                return $cached;
            }

            if (! Schema::hasTable('settings')) {
                return [];
            }

            $values = DB::table('settings')->pluck('value', 'key')->all();
            Cache::forever(self::CACHE_KEY, $values);

            return $values;
        } catch (Throwable) {
            return [];
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all()[$key] ?? null;

        if ($value === null || $value === '') {
            return $default;
        }

        if (in_array($key, self::SECRET, true)) {
            try {
                return Crypt::decryptString($value);
            } catch (Throwable) {
                return $default;
            }
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if ($value !== null && $value !== '' && in_array($key, self::SECRET, true)) {
                $value = Crypt::encryptString((string) $value);
            }

            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value === null ? null : (string) $value, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        Cache::forget(self::CACHE_KEY);
    }

    public static function appName(): string
    {
        return self::get('app_name') ?: __('نظام الإدارة');
    }

    /** عبارة تعريفية تظهر تحت اللوكو في صفحة الدخول وفي الفوتر. */
    public static function tagline(): ?string
    {
        return self::get('tagline');
    }

    public static function logoUrl(): ?string
    {
        $path = self::get('logo_path');

        return $path ? asset('storage/' . $path) . '?v=' . substr(md5($path), 0, 8) : null;
    }

    /**
     * مسار نسخة مصغّرة من اللوكو لملفات PDF (الأصلي قد يكون ضخماً فيكبر حجم الملف).
     * تُنشأ مرة واحدة بجانب الأصل في storage/app/mpdf.
     */
    public static function pdfLogoPath(): ?string
    {
        $path = self::get('logo_path');
        $original = $path ? storage_path('app/public/' . $path) : null;

        if (! $original || ! is_file($original)) {
            return null;
        }

        $dir = storage_path('app/mpdf');
        $small = $dir . '/logo-' . md5($path) . '.png';

        if (is_file($small)) {
            return $small;
        }

        try {
            $info = getimagesize($original);
            $src = match ($info[2] ?? null) {
                IMAGETYPE_PNG  => imagecreatefrompng($original),
                IMAGETYPE_JPEG => imagecreatefromjpeg($original),
                IMAGETYPE_WEBP => imagecreatefromwebp($original),
                default        => null,
            };

            if (! $src) {
                return $original;
            }

            [$w, $h] = [imagesx($src), imagesy($src)];
            $scale = min(1, 240 / max(1, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));

            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            imagepng($dst, $small, 9);

            return $small;
        } catch (Throwable) {
            return $original;
        }
    }

    /** @return list<string> */
    public static function alertEmails(): array
    {
        return self::splitList(self::get('alert_emails', ''));
    }

    /** @return list<string> */
    public static function splitList(?string $value): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) $value)))));
    }

    /**
     * ينقل الإعدادات المحفوظة إلى config (البريد والتنبيهات).
     * يُستدعى عند الإقلاع، ومن جديد قبل كل تنبيه لأن الـ queue worker يعمل طويلاً.
     */
    public static function applyToConfig(bool $fresh = false): void
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        $s = self::all();

        if (! $s) {
            return;
        }

        config(['app.name' => self::get('app_name') ?: config('app.name')]);

        // التنبيهات: صفحة الإعدادات لها الأولوية على .env
        if (array_key_exists('alerts_enabled', $s)) {
            config([
                'monitoring.alerts.enabled'            => (bool) self::get('alerts_enabled'),
                'monitoring.alerts.mail_to'            => implode(',', self::alertEmails()),
                'monitoring.alerts.telegram.bot_token' => self::get('telegram_bot_token'),
                'monitoring.alerts.telegram.chat_id'   => self::get('telegram_chat_id'),
            ]);
        }

        // البريد الصادر (SMTP)
        if ($host = self::get('mail_host')) {
            $encryption = self::get('mail_encryption', 'tls');

            config([
                'mail.default'                => 'smtp',
                'mail.mailers.smtp.host'      => $host,
                'mail.mailers.smtp.port'      => (int) self::get('mail_port', 587),
                'mail.mailers.smtp.username'  => self::get('mail_username'),
                'mail.mailers.smtp.password'  => self::get('mail_password'),
                'mail.mailers.smtp.scheme'    => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.from.address'           => self::get('mail_from_address') ?: self::get('mail_username') ?: config('mail.from.address'),
                'mail.from.name'              => self::appName(),
            ]);

            try {
                app('mail.manager')->purge('smtp');
            } catch (Throwable) {
            }
        }
    }
}
