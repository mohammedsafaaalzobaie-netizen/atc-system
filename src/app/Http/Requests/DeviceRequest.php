<?php

namespace App\Http\Requests;

use App\Models\Device;
use App\Models\DeviceWifiSsid;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class DeviceRequest extends FormRequest
{
    public const AUTH_PROTOCOLS = ['MD5', 'SHA'];
    public const PRIV_PROTOCOLS = ['DES', 'AES'];

    /** حقول سرّية: تركها فارغة عند التعديل تعني الإبقاء على القيمة المحفوظة. */
    public const SECRETS = ['password', 'snmp_community', 'snmp_v3_user', 'snmp_v3_auth_pass', 'snmp_v3_priv_pass'];

    /** حقول لها قيمة افتراضية في قاعدة البيانات ولا تقبل null. */
    private const NOT_NULL_DEFAULTS = ['snmp_port', 'api_port', 'winbox_port', 'ssh_port', 'web_port', 'check_interval_seconds'];

    public function authorize(): bool
    {
        // الصلاحيات تُفحص في الـ routes عبر middleware can:devices.*
        return true;
    }

    /** نتجاهل صفوف Wi-Fi الفارغة (التي لم يُكتب لها اسم). */
    protected function prepareForValidation(): void
    {
        $rows = collect($this->input('ssids', []))
            ->filter(fn ($row) => is_array($row) && filled($row['ssid_name'] ?? null))
            ->values()
            ->all();

        $this->merge(['ssids' => $rows]);
    }

    public function rules(): array
    {
        $protocol = $this->input('protocol');
        $device   = $this->route('device');

        // مطلوب حسب البروتوكول، إلا إذا كانت القيمة محفوظة مسبقاً (عند التعديل)
        $needs = fn (string $field, bool $condition) => Rule::requiredIf(
            $condition && ! ($device && filled($device->{$field}))
        );

        return [
            'name'            => ['required', 'string', 'max:255'],
            'hostname'        => ['nullable', 'string', 'max:255'],
            'device_category' => ['required', Rule::in(array_keys(Device::CATEGORIES))],
            'protocol'        => ['required', Rule::in(array_keys(Device::PROTOCOLS))],

            'vendor'        => ['nullable', 'string', 'max:255'],
            'model'         => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'location'      => ['nullable', 'string', 'max:255'],
            'block_id'      => ['nullable', 'integer', Rule::exists('blocks', 'id')],
            // الغرفة يجب أن تتبع البلوك المختار
            'room_id'       => ['nullable', 'integer', Rule::exists('rooms', 'id')->where(
                fn ($q) => filled($this->input('block_id')) ? $q->where('block_id', $this->input('block_id')) : $q
            )],
            'latitude'      => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'     => ['nullable', 'numeric', 'between:-180,180'],

            'ip_address'  => ['required', 'ip'],
            'subnet_cidr' => ['nullable', 'string', 'max:50', 'regex:/^[0-9a-fA-F:.]+\/\d{1,3}$/'],
            'gateway_ip'  => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'mac_address'],

            'monitored_interface' => ['nullable', 'string', 'max:255'],
            'interface_index'     => ['nullable', 'integer', 'min:1'],

            'snmp_port'             => ['nullable', 'integer', 'between:1,65535'],
            'snmp_community'        => ['nullable', 'string', 'max:255', $needs('snmp_community', in_array($protocol, ['snmp_v1', 'snmp_v2c'], true))],
            'snmp_v3_user'          => ['nullable', 'string', 'max:255', $needs('snmp_v3_user', $protocol === 'snmp_v3')],
            'snmp_v3_auth_protocol' => ['nullable', Rule::in(self::AUTH_PROTOCOLS)],
            'snmp_v3_auth_pass'     => ['nullable', 'string', 'min:8', 'max:255'],
            'snmp_v3_priv_protocol' => ['nullable', Rule::in(self::PRIV_PROTOCOLS)],
            'snmp_v3_priv_pass'     => ['nullable', 'string', 'min:8', 'max:255'],

            'username'    => ['nullable', 'string', 'max:255', Rule::requiredIf($protocol === 'mikrotik_api')],
            'password'    => ['nullable', 'string', 'max:255', $needs('password', $protocol === 'mikrotik_api')],
            'api_port'    => ['nullable', 'integer', 'between:1,65535'],
            'winbox_port' => ['nullable', 'integer', 'between:1,65535'],
            'ssh_port'    => ['nullable', 'integer', 'between:1,65535'],
            'web_port'    => ['nullable', 'integer', 'between:1,65535'],
            'use_ssl'     => ['nullable', 'boolean'],

            'is_monitoring_enabled'  => ['nullable', 'boolean'],
            'check_interval_seconds' => ['nullable', 'integer', 'between:60,86400'],
            'maintenance'            => ['nullable', 'boolean'],
            'notes'                  => ['nullable', 'string', 'max:5000'],

            'ssids'                 => ['nullable', 'array', 'max:20'],
            'ssids.*.id'            => ['nullable', 'integer'],
            'ssids.*.ssid_name'     => ['required', 'string', 'max:32'],
            'ssids.*.wifi_password' => ['nullable', 'string', 'min:8', 'max:63'],
            'ssids.*.band'          => ['nullable', Rule::in(DeviceWifiSsid::BANDS)],
            'ssids.*.security_type' => ['nullable', Rule::in(array_keys(DeviceWifiSsid::SECURITY_TYPES))],
            'ssids.*.vlan_id'       => ['nullable', 'integer', 'between:1,4094'],
            'ssids.*.is_hidden'     => ['nullable', 'boolean'],
            'ssids.*.is_guest'      => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('اسم الجهاز'), 'hostname' => 'Hostname', 'device_category' => __('نوع الجهاز'), 'protocol' => __('البروتوكول'),
            'vendor' => __('الشركة'), 'model' => __('الموديل'), 'serial_number' => __('الرقم التسلسلي'), 'location' => __('الموقع'), 'block_id' => __('البلوك'), 'room_id' => __('الغرفة'),
            'latitude' => __('خط العرض'), 'longitude' => __('خط الطول'),
            'ip_address' => __('عنوان IP'), 'subnet_cidr' => 'Subnet CIDR', 'gateway_ip' => 'Gateway', 'mac_address' => 'MAC',
            'monitored_interface' => __('المنفذ المراقَب'), 'interface_index' => 'Interface Index',
            'snmp_port' => __('منفذ SNMP'), 'snmp_community' => 'SNMP Community', 'snmp_v3_user' => __('مستخدم SNMP v3'),
            'snmp_v3_auth_protocol' => __('بروتوكول المصادقة'), 'snmp_v3_auth_pass' => __('كلمة مرور المصادقة'),
            'snmp_v3_priv_protocol' => __('بروتوكول التشفير'), 'snmp_v3_priv_pass' => __('كلمة مرور التشفير'),
            'username' => __('اسم المستخدم'), 'password' => __('كلمة المرور'),
            'api_port' => __('منفذ API'), 'winbox_port' => __('منفذ Winbox'), 'ssh_port' => __('منفذ SSH'), 'web_port' => __('منفذ الويب'),
            'check_interval_seconds' => __('فترة الفحص'), 'notes' => __('الملاحظات'),
            'ssids' => __('شبكات Wi-Fi'), 'ssids.*.ssid_name' => __('اسم الشبكة'), 'ssids.*.wifi_password' => __('كلمة مرور الشبكة'),
            'ssids.*.band' => __('النطاق'), 'ssids.*.security_type' => __('نوع الحماية'), 'ssids.*.vlan_id' => 'VLAN',
        ];
    }

    public function messages(): array
    {
        return [
            'required'    => __('حقل :attribute مطلوب.'),
            'string'      => __('حقل :attribute يجب أن يكون نصاً.'),
            'max'         => __('حقل :attribute أطول من المسموح.'),
            'min'         => __('حقل :attribute أقصر من المسموح (8 أحرف على الأقل لكلمات المرور).'),
            'between'     => __('قيمة :attribute خارج النطاق المسموح.'),
            'integer'     => __('حقل :attribute يجب أن يكون رقماً صحيحاً.'),
            'numeric'     => __('حقل :attribute يجب أن يكون رقماً.'),
            'ip'          => __('حقل :attribute يجب أن يكون عنوان IP صحيحاً.'),
            'mac_address' => __('حقل :attribute ليس عنوان MAC صحيحاً.'),
            'regex'       => __('صيغة :attribute غير صحيحة (مثال: 192.168.1.0/24).'),
            'in'          => __('القيمة المختارة في :attribute غير صحيحة.'),
            'array'       => __('حقل :attribute غير صالح.'),
            'exists'      => __('القيمة المختارة في :attribute غير صحيحة.'),
        ];
    }

    /** بيانات الجهاز جاهزة للحفظ بدون ssids و maintenance، مع تنظيف الحقول السرّية والافتراضية. */
    public function deviceData(): array
    {
        $data = Arr::except($this->validated(), ['ssids', 'maintenance']);

        // اختيار غرفة يحدد بلوكها تلقائياً
        if (filled($data['room_id'] ?? null)) {
            $data['block_id'] = Room::whereKey($data['room_id'])->value('block_id');
        }

        foreach (self::NOT_NULL_DEFAULTS as $key) {
            if (array_key_exists($key, $data) && $data[$key] === null) {
                unset($data[$key]);
            }
        }

        foreach (self::SECRETS as $key) {
            if (array_key_exists($key, $data) && blank($data[$key])) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
