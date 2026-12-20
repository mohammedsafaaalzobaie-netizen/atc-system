<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeviceRequest;
use App\Models\Block;
use App\Models\Device;
use App\Models\DeviceWifiSsid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->string('q')->trim()->toString();

        $devices = Device::query()
            ->with(['block', 'room'])
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('ip_address', 'like', "%{$term}%")
                        ->orWhere('hostname', 'like', "%{$term}%")
                        ->orWhere('location', 'like', "%{$term}%")
                        ->orWhereHas('block', fn ($b) => $b->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('room', fn ($r) => $r->where('room_number', 'like', "%{$term}%"));
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('devices.index', ['devices' => $devices, 'term' => $term]);
    }

    public function create()
    {
        return view('devices.create', ['device' => null] + $this->options());
    }

    public function store(DeviceRequest $request)
    {
        DB::transaction(function () use ($request) {
            $data = $request->deviceData();

            if ($request->boolean('maintenance')) {
                $data['status'] = 'maintenance';
            }

            $device = Device::create($data);
            $this->syncSsids($device, $request->validated('ssids') ?? []);
        });

        return redirect()->route('devices.index')->with('success', __('تمت إضافة الجهاز'));
    }

    public function edit(Device $device)
    {
        $device->load('wifiSsids');

        return view('devices.edit', ['device' => $device] + $this->options());
    }

    public function update(DeviceRequest $request, Device $device)
    {
        DB::transaction(function () use ($request, $device) {
            $device->fill($request->deviceData());

            // وضع الصيانة يدوي: التفعيل يثبّت الحالة، والإلغاء يعيدها ليحدّدها الفحص التالي
            if ($request->boolean('maintenance')) {
                $device->status = 'maintenance';
            } elseif ($device->getOriginal('status') === 'maintenance') {
                $device->status = 'offline';
            }

            // تغيير ما يؤثر على العدّادات يبطل القراءات السابقة فلا تظهر سرعة خاطئة
            if ($device->isDirty(['protocol', 'ip_address', 'monitored_interface', 'interface_index'])) {
                $device->forceFill([
                    'last_rx_octets' => null,
                    'last_tx_octets' => null,
                    'counters_at'    => null,
                    'current_rx_bps' => 0,
                    'current_tx_bps' => 0,
                ]);
            }

            // إعادة الفحص قريباً لتظهر نتيجة الإعدادات الجديدة
            $device->forceFill(['last_polled_at' => null, 'consecutive_failures' => 0])->save();

            // الصيانة أو إيقاف المراقبة ينهي أي انقطاع مفتوح حتى لا يُحسب على نسبة التشغيل
            if ($device->status === 'maintenance' || ! $device->is_monitoring_enabled) {
                $device->outages()->open()->update(['ended_at' => now()]);
            }

            $this->syncSsids($device, $request->validated('ssids') ?? []);
        });

        return redirect()->route('devices.index')->with('success', __('تم حفظ الجهاز'));
    }

    public function destroy(Device $device)
    {
        $device->outages()->open()->update(['ended_at' => now()]);
        $device->delete(); // حذف ناعم: يمكن استرجاعه من قاعدة البيانات

        return redirect()->route('devices.index')->with('success', __('تم حذف الجهاز'));
    }

    /** يطابق شبكات Wi-Fi المرسلة مع المحفوظة: تعديل الموجود، إضافة الجديد، حذف الغائب. */
    private function syncSsids(Device $device, array $rows): void
    {
        $keep = [];

        foreach ($rows as $row) {
            $data = [
                'ssid_name'     => $row['ssid_name'],
                'band'          => $row['band'] ?? 'Dual/Auto',
                'security_type' => $row['security_type'] ?? null,
                'vlan_id'       => $row['vlan_id'] ?? null,
                'is_hidden'     => (bool) ($row['is_hidden'] ?? false),
                'is_guest'      => (bool) ($row['is_guest'] ?? false),
            ];

            // كلمة مرور فارغة = إبقاء المحفوظة
            if (filled($row['wifi_password'] ?? null)) {
                $data['wifi_password'] = $row['wifi_password'];
            }

            $ssid = filled($row['id'] ?? null)
                ? $device->wifiSsids()->whereKey($row['id'])->first()
                : null;

            if ($ssid) {
                $ssid->update($data);
            } else {
                $ssid = $device->wifiSsids()->create($data);
            }

            $keep[] = $ssid->id;
        }

        $device->wifiSsids()->whereNotIn('id', $keep)->delete();
    }

    private function options(): array
    {
        return [
            'categories'    => Device::CATEGORIES,
            'protocols'     => Device::PROTOCOLS,
            'bands'         => DeviceWifiSsid::BANDS,
            'securityTypes' => DeviceWifiSsid::SECURITY_TYPES,
            'authProtocols' => DeviceRequest::AUTH_PROTOCOLS,
            'privProtocols' => DeviceRequest::PRIV_PROTOCOLS,
            'blocks'        => Block::with('rooms')->orderBy('name')->get(),
        ];
    }
}
