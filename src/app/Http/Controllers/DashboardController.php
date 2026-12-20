<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Company;
use App\Models\DailyReport;
use App\Models\Device;
use App\Models\DeviceOutage;
use App\Services\Monitoring\UptimeCalculator;
use App\Models\Software;
use App\Models\User;
use App\Models\Wifi;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    /**
     * لوحة التحكم: عدد السجلات في كل قسم يظهر داخل مربعه.
     */
    public function __invoke()
    {
        $counts = [
            'devices'   => Device::count(),
            'reports'   => DailyReport::count(),
            'wifis'     => Wifi::count(),
            'blocks'    => Block::count(),
            'companies' => Company::count(),
            'users'     => User::count(),
            'roles'     => Role::count(),
            'softwares' => Software::count(),
        ];

        // حالة الأجهزة: فقط لمن عنده صلاحية عرض الأجهزة (الرسبشن لا يرى شيئاً منها)
        $deviceStatus = auth()->user()?->can('devices.view') ? $this->deviceStatus() : null;

        return view('dashboard', compact('counts', 'deviceStatus'));
    }

    private function deviceStatus(): array
    {
        $order = ['offline' => 0, 'warning' => 1, 'online' => 2, 'maintenance' => 3];

        $devices = Device::query()->with(['block', 'room'])->get()
            ->sortBy(fn (Device $d) => [$d->is_monitoring_enabled ? 0 : 1, $order[$d->status] ?? 9, $d->name])
            ->values();

        $openSince = DeviceOutage::query()->open()
            ->whereIn('device_id', $devices->pluck('id'))
            ->pluck('started_at', 'device_id');

        $uptime = UptimeCalculator::forDevices($devices, now()->subDay(), now());

        $byStatus = $devices->countBy('status');

        return [
            'devices'   => $devices,
            'openSince' => $openSince,
            'uptime'    => $uptime,
            'online'    => $byStatus->get('online', 0),
            'offline'   => $byStatus->get('offline', 0),
            'warning'   => $byStatus->get('warning', 0),
            'maintenance' => $byStatus->get('maintenance', 0),
            'total'     => $devices->count(),
        ];
    }
}
