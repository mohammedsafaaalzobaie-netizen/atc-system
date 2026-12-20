<?php

namespace App\Console\Commands;

use App\Jobs\PollDeviceJob;
use App\Models\Device;
use Illuminate\Console\Command;

class PollDevices extends Command
{
    protected $signature = 'devices:poll
        {--device= : فحص جهاز واحد بالرقم}
        {--force : تجاهل فترة الفحص وفحص كل الأجهزة المفعّلة للمراقبة}
        {--sync : التنفيذ مباشرة وعرض النتائج بدل إرسالها إلى الطابور (للاختبار)}';

    protected $description = 'يرسل الأجهزة التي حان وقت فحصها إلى الطابور، مهمة مستقلة لكل جهاز';

    public function handle(): int
    {
        $query = Device::query();

        if ($id = $this->option('device')) {
            $query->whereKey($id);
        } elseif ($this->option('force')) {
            $query->monitored();
        } else {
            $query->due();
        }

        $ids = $query->pluck('id');

        if ($ids->isEmpty()) {
            $this->components->info('لا توجد أجهزة مستحقة للفحص.');

            return self::SUCCESS;
        }

        if ($this->option('sync')) {
            foreach ($ids as $deviceId) {
                PollDeviceJob::dispatchSync($deviceId);
            }

            $this->printResults($ids->all());

            return self::SUCCESS;
        }

        foreach ($ids as $deviceId) {
            PollDeviceJob::dispatch($deviceId)->onQueue(config('monitoring.queue', 'default'));
        }

        // نعلّم الأجهزة فوراً حتى لا يعاد إرسالها في الدقيقة التالية قبل أن يبدأ الـ worker
        Device::whereIn('id', $ids)->update(['last_polled_at' => now()]);

        $this->components->info("أُرسل {$ids->count()} جهاز إلى الطابور.");

        return self::SUCCESS;
    }

    private function printResults(array $ids): void
    {
        $rows = Device::whereIn('id', $ids)->get()->map(fn (Device $d) => [
            $d->id,
            $d->name,
            $d->protocol_label,
            $d->status_label,
            $d->last_ping_ms !== null ? $d->last_ping_ms . ' ms' : '—',
            $d->rx_formatted,
            $d->tx_formatted,
        ])->all();

        $this->table(['#', 'الاسم', 'البروتوكول', 'الحالة', 'Ping', 'RX', 'TX'], $rows);
    }
}
