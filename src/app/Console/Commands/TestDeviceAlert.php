<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Notifications\DeviceStatusChanged;
use Illuminate\Console\Command;

class TestDeviceAlert extends Command
{
    protected $signature = 'devices:test-alert';

    protected $description = 'يرسل تنبيهاً تجريبياً إلى قنوات تنبيه الأجهزة المضبوطة (Telegram / الإيميل)';

    public function handle(): int
    {
        $device = Device::query()->first() ?? new Device(['name' => 'Test', 'ip_address' => '127.0.0.1']);

        if (! DeviceStatusChanged::sendToConfiguredRecipients($device, 'test')) {
            $this->components->warn('التنبيهات غير مفعّلة أو لم تُضبط أي قناة (راجع DEVICE_ALERTS_* في .env).');

            return self::FAILURE;
        }

        $this->components->info('أُرسل التنبيه التجريبي.');

        return self::SUCCESS;
    }
}
