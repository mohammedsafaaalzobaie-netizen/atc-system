@php
    $isEdit = $device !== null;

    // قيمة الحقل: المدخل القديم عند فشل التحقق، ثم قيمة الجهاز، ثم الافتراضية
    $v = fn (string $key, $default = null) => old($key, $device?->{$key} ?? $default);
    $saved = fn (string $key) => $isEdit && filled($device->{$key});
    $savedHint = __('•••••••• محفوظ — اتركه فارغاً للإبقاء عليه');

    $ssidRows = old('ssids', $isEdit
        ? $device->wifiSsids->map(fn ($s) => [
            'id'            => $s->id,
            'ssid_name'     => $s->ssid_name,
            'band'          => $s->band,
            'security_type' => $s->security_type,
            'vlan_id'       => $s->vlan_id,
            'is_hidden'     => $s->is_hidden,
            'is_guest'      => $s->is_guest,
            'has_password'  => filled($s->wifi_password),
        ])->all()
        : []);
@endphp

@if ($errors->any())
    <div class="alert alert--error" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<form class="form" method="POST" action="{{ $action }}">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- الهوية والتصنيف --}}
    <section class="card form-card">
        <h3>{{ __('الهوية والتصنيف') }}</h3>
        <div class="form-grid">
            <div>
                <label for="name">{{ __('اسم الجهاز') }}</label>
                <input class="input" id="name" type="text" name="name" value="{{ $v('name') }}" maxlength="255" required>
            </div>
            <div>
                <label for="hostname">Hostname</label>
                <input class="input" id="hostname" type="text" name="hostname" value="{{ $v('hostname') }}" maxlength="255">
            </div>
            <div>
                <label for="device_category">{{ __('نوع الجهاز') }}</label>
                <select class="input" id="device_category" name="device_category">
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected($v('device_category', 'other') === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="protocol">{{ __('بروتوكول المراقبة') }}</label>
                <select class="input" id="protocol" name="protocol">
                    @foreach ($protocols as $key => $label)
                        <option value="{{ $key }}" @selected($v('protocol', 'icmp_ping') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    {{-- الشركة والموقع --}}
    <section class="card form-card">
        <h3>{{ __('الشركة والموقع') }}</h3>
        <div class="form-grid">
            <div><label for="vendor">{{ __('الشركة المصنّعة') }}</label><input class="input" id="vendor" type="text" name="vendor" value="{{ $v('vendor') }}" maxlength="255"></div>
            <div><label for="model">{{ __('الموديل') }}</label><input class="input" id="model" type="text" name="model" value="{{ $v('model') }}" maxlength="255"></div>
            <div><label for="serial_number">{{ __('الرقم التسلسلي') }}</label><input class="input" id="serial_number" type="text" name="serial_number" value="{{ $v('serial_number') }}" maxlength="255"></div>
            <div>
                <label for="block_id">{{ __('البلوك') }}</label>
                <select class="input" id="block_id" name="block_id">
                    <option value="">{{ __('— بدون —') }}</option>
                    @foreach ($blocks as $block)
                        <option value="{{ $block->id }}" @selected((string) $v('block_id') === (string) $block->id)>{{ $block->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="room_id">{{ __('الغرفة') }}</label>
                <select class="input" id="room_id" name="room_id">
                    <option value="">{{ __('— بدون —') }}</option>
                    @foreach ($blocks as $block)
                        @foreach ($block->rooms as $room)
                            <option value="{{ $room->id }}" data-block="{{ $block->id }}" @selected((string) $v('room_id') === (string) $room->id)>{{ $room->room_number }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div><label for="location">{{ __('الموقع') }}</label><input class="input" id="location" type="text" name="location" value="{{ $v('location') }}" maxlength="255"></div>
            <div><label for="latitude">{{ __('خط العرض (Latitude)') }}</label><input class="input" id="latitude" type="number" step="any" name="latitude" value="{{ $v('latitude') }}"></div>
            <div><label for="longitude">{{ __('خط الطول (Longitude)') }}</label><input class="input" id="longitude" type="number" step="any" name="longitude" value="{{ $v('longitude') }}"></div>
        </div>
    </section>

    {{-- الشبكة --}}
    <section class="card form-card">
        <h3>{{ __('الشبكة') }}</h3>
        <div class="form-grid">
            <div><label for="ip_address">{{ __('عنوان IP') }}</label><input class="input" id="ip_address" type="text" name="ip_address" value="{{ $v('ip_address') }}" dir="ltr" maxlength="45" required></div>
            <div><label for="subnet_cidr">Subnet CIDR</label><input class="input" id="subnet_cidr" type="text" name="subnet_cidr" value="{{ $v('subnet_cidr') }}" dir="ltr" placeholder="192.168.1.0/24"></div>
            <div><label for="gateway_ip">Gateway</label><input class="input" id="gateway_ip" type="text" name="gateway_ip" value="{{ $v('gateway_ip') }}" dir="ltr" maxlength="45"></div>
            <div><label for="mac_address">MAC</label><input class="input" id="mac_address" type="text" name="mac_address" value="{{ $v('mac_address') }}" dir="ltr" maxlength="17" placeholder="AA:BB:CC:DD:EE:FF"></div>
        </div>
    </section>

    {{-- إعدادات تظهر حسب البروتوكول: كل قسم مستقل، والحقول المخفية تُعطَّل فلا تُرسل --}}
    <section class="card form-card" data-protocols="icmp_ping">
        <h3>{{ __('إعدادات البروتوكول') }}</h3>
        <p class="muted">{{ __('لا يحتاج ICMP Ping إلى إعدادات إضافية: يُفحص الجهاز بـ ping لقياس التوفر وزمن الاستجابة ونسبة فقدان الحزم.') }}</p>
    </section>

    <section class="card form-card" data-protocols="mikrotik_api snmp_v1 snmp_v2c snmp_v3">
        <h3>{{ __('المنفذ المراقَب') }}</h3>
        <div class="form-grid">
            <div>
                <label for="monitored_interface">{{ __('اسم المنفذ (Interface)') }}</label>
                <input class="input" id="monitored_interface" type="text" name="monitored_interface" value="{{ $v('monitored_interface') }}" dir="ltr" placeholder="ether1">
            </div>
        </div>
    </section>

    <section class="card form-card" data-protocols="snmp_v1 snmp_v2c snmp_v3">
        <h3>SNMP</h3>
        <div class="form-grid">
            <div><label for="snmp_port">{{ __('منفذ SNMP') }}</label><input class="input" id="snmp_port" type="number" min="1" max="65535" name="snmp_port" value="{{ $v('snmp_port', 161) }}"></div>
            <div><label for="interface_index">{{ __('Interface Index (اختياري)') }}</label><input class="input" id="interface_index" type="number" min="1" name="interface_index" value="{{ $v('interface_index') }}"></div>
        </div>
        <p class="muted">{{ __('إن تُرك Interface Index فارغاً يُستنتج تلقائياً من اسم المنفذ.') }}</p>
    </section>

    <section class="card form-card" data-protocols="snmp_v1 snmp_v2c">
        <h3>SNMP Community</h3>
        <div class="form-grid">
            <div>
                <label for="snmp_community">Community</label>
                <input class="input" id="snmp_community" type="password" autocomplete="new-password" name="snmp_community" maxlength="255" dir="ltr" placeholder="{{ $saved('snmp_community') ? $savedHint : '' }}">
            </div>
        </div>
    </section>

    <section class="card form-card" data-protocols="snmp_v3">
        <h3>SNMP v3</h3>
        <div class="form-grid">
            <div>
                <label for="snmp_v3_user">{{ __('اسم المستخدم') }}</label>
                <input class="input" id="snmp_v3_user" type="password" autocomplete="new-password" name="snmp_v3_user" maxlength="255" dir="ltr" placeholder="{{ $saved('snmp_v3_user') ? $savedHint : '' }}">
            </div>
            <div>
                <label for="snmp_v3_auth_protocol">{{ __('بروتوكول المصادقة') }}</label>
                <select class="input" id="snmp_v3_auth_protocol" name="snmp_v3_auth_protocol">
                    <option value="">{{ __('بدون') }}</option>
                    @foreach ($authProtocols as $proto)
                        <option value="{{ $proto }}" @selected($v('snmp_v3_auth_protocol') === $proto)>{{ $proto }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="snmp_v3_auth_pass">{{ __('كلمة مرور المصادقة') }}</label>
                <input class="input" id="snmp_v3_auth_pass" type="password" autocomplete="new-password" name="snmp_v3_auth_pass" maxlength="255" dir="ltr" placeholder="{{ $saved('snmp_v3_auth_pass') ? $savedHint : __('8 أحرف على الأقل') }}">
            </div>
            <div>
                <label for="snmp_v3_priv_protocol">{{ __('بروتوكول التشفير') }}</label>
                <select class="input" id="snmp_v3_priv_protocol" name="snmp_v3_priv_protocol">
                    <option value="">{{ __('بدون') }}</option>
                    @foreach ($privProtocols as $proto)
                        <option value="{{ $proto }}" @selected($v('snmp_v3_priv_protocol') === $proto)>{{ $proto }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="snmp_v3_priv_pass">{{ __('كلمة مرور التشفير') }}</label>
                <input class="input" id="snmp_v3_priv_pass" type="password" autocomplete="new-password" name="snmp_v3_priv_pass" maxlength="255" dir="ltr" placeholder="{{ $saved('snmp_v3_priv_pass') ? $savedHint : __('8 أحرف على الأقل') }}">
            </div>
        </div>
    </section>

    <section class="card form-card" data-protocols="mikrotik_api ssh rest_api">
        <h3>{{ __('بيانات الدخول') }}</h3>
        <div class="form-grid">
            <div><label for="username">{{ __('اسم المستخدم') }}</label><input class="input" id="username" type="text" autocomplete="off" name="username" value="{{ $v('username') }}" maxlength="255" dir="ltr"></div>
            <div>
                <label for="password">{{ __('كلمة المرور') }}</label>
                <input class="input" id="password" type="password" autocomplete="new-password" name="password" maxlength="255" dir="ltr" placeholder="{{ $saved('password') ? $savedHint : '' }}">
            </div>
        </div>
    </section>

    <section class="card form-card" data-protocols="mikrotik_api">
        <h3>{{ __('منافذ MikroTik') }}</h3>
        <div class="form-grid">
            <div><label for="api_port">{{ __('منفذ API') }}</label><input class="input" id="api_port" type="number" min="1" max="65535" name="api_port" value="{{ $v('api_port', 8728) }}"></div>
            <div><label for="winbox_port">{{ __('منفذ Winbox') }}</label><input class="input" id="winbox_port" type="number" min="1" max="65535" name="winbox_port" value="{{ $v('winbox_port', 8291) }}"></div>
            <div><label for="mt_ssh_port">{{ __('منفذ SSH') }}</label><input class="input" id="mt_ssh_port" type="number" min="1" max="65535" name="ssh_port" value="{{ $v('ssh_port', 22) }}"></div>
            <div><label for="mt_web_port">{{ __('منفذ الويب') }}</label><input class="input" id="mt_web_port" type="number" min="1" max="65535" name="web_port" value="{{ $v('web_port', 80) }}"></div>
        </div>
        <div class="checks">
            <label class="check">
                <input type="hidden" name="use_ssl" value="0">
                <input type="checkbox" name="use_ssl" value="1" @checked(filter_var($v('use_ssl', false), FILTER_VALIDATE_BOOLEAN))> {{ __('استخدام SSL (api-ssl، عادةً المنفذ 8729)') }}
            </label>
        </div>
    </section>

    <section class="card form-card" data-protocols="ssh">
        <h3>{{ __('منفذ SSH') }}</h3>
        <div class="form-grid">
            <div><label for="ssh_port">{{ __('منفذ SSH') }}</label><input class="input" id="ssh_port" type="number" min="1" max="65535" name="ssh_port" value="{{ $v('ssh_port', 22) }}"></div>
        </div>
        <p class="muted">{{ __('يُفحص توفر المنفذ وزمن الاتصال فقط.') }}</p>
    </section>

    <section class="card form-card" data-protocols="rest_api">
        <h3>REST API</h3>
        <div class="form-grid">
            <div><label for="web_port">{{ __('منفذ الويب') }}</label><input class="input" id="web_port" type="number" min="1" max="65535" name="web_port" value="{{ $v('web_port', 80) }}"></div>
        </div>
        <div class="checks">
            <label class="check">
                <input type="hidden" name="use_ssl" value="0">
                <input type="checkbox" name="use_ssl" value="1" @checked(filter_var($v('use_ssl', false), FILTER_VALIDATE_BOOLEAN))> {{ __('استخدام SSL') }}
            </label>
        </div>
        <p class="muted">{{ __('يُفحص توفر المنفذ وزمن الاتصال فقط.') }}</p>
    </section>

    {{-- المراقبة --}}
    <section class="card form-card">
        <h3>{{ __('المراقبة') }}</h3>
        <div class="form-grid">
            <div>
                <label for="check_interval_seconds">{{ __('فترة الفحص (بالثواني، 60 فأكثر)') }}</label>
                <input class="input" id="check_interval_seconds" type="number" min="60" max="86400" name="check_interval_seconds" value="{{ $v('check_interval_seconds', 60) }}">
            </div>
        </div>
        <div class="checks">
            <label class="check">
                <input type="hidden" name="is_monitoring_enabled" value="0">
                <input type="checkbox" name="is_monitoring_enabled" value="1" @checked(filter_var($v('is_monitoring_enabled', true), FILTER_VALIDATE_BOOLEAN))> {{ __('تفعيل المراقبة') }}
            </label>
            <label class="check">
                <input type="hidden" name="maintenance" value="0">
                <input type="checkbox" name="maintenance" value="1" @checked(filter_var(old('maintenance', $isEdit && $device->status === 'maintenance'), FILTER_VALIDATE_BOOLEAN))> {{ __('وضع الصيانة (يثبّت الحالة ولا يغيّرها الفحص)') }}
            </label>
        </div>
    </section>

    {{-- شبكات Wi-Fi --}}
    <details class="card form-card" @if (count($ssidRows)) open @endif>
        <summary>{{ __('شبكات Wi-Fi (يمكن إضافة أكثر من شبكة لكل جهاز)') }}</summary>

        <div id="ssid-list" class="ssid-list">
            @foreach ($ssidRows as $i => $row)
                @include('devices._ssid_row', ['i' => $i, 'row' => $row])
            @endforeach
        </div>

        <button class="btn btn--tint" type="button" id="add-ssid">＋ {{ __('إضافة شبكة') }}</button>

        <template id="ssid-template">
            @include('devices._ssid_row', ['i' => '__INDEX__', 'row' => []])
        </template>
    </details>

    {{-- ملاحظات --}}
    <section class="card form-card">
        <h3>{{ __('ملاحظات') }}</h3>
        <textarea class="input" name="notes" rows="3" maxlength="5000" aria-label="{{ __('الملاحظات') }}">{{ $v('notes') }}</textarea>
    </section>

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ route('devices.index') }}">{{ __('إلغاء') }}</a>
        <button class="btn" type="submit">{{ $submitLabel }}</button>
    </div>
</form>

@push('scripts')
<script>
    // إظهار الأقسام المناسبة للبروتوكول المختار، وتعطيل حقول الأقسام المخفية حتى لا تُرسل
    const protocolSelect = document.getElementById('protocol');
    const sections = document.querySelectorAll('[data-protocols]');

    function applyProtocol() {
        const protocol = protocolSelect.value;
        sections.forEach((section) => {
            const show = section.dataset.protocols.split(' ').includes(protocol);
            section.hidden = !show;
            section.querySelectorAll('input, select, textarea').forEach((el) => { el.disabled = !show; });
        });
    }
    protocolSelect.addEventListener('change', applyProtocol);
    applyProtocol();

    // الغرفة: إظهار غرف البلوك المختار فقط
    const blockSelect = document.getElementById('block_id');
    const roomSelect = document.getElementById('room_id');

    function applyBlock() {
        const block = blockSelect.value;
        roomSelect.querySelectorAll('option[data-block]').forEach((option) => {
            const show = block !== '' && option.dataset.block === block;
            option.hidden = !show;
            option.disabled = !show;
            if (!show && option.selected) roomSelect.value = '';
        });
        roomSelect.disabled = block === '';
    }
    blockSelect.addEventListener('change', applyBlock);
    applyBlock();

    // شبكات Wi-Fi: إضافة وحذف
    const ssidList = document.getElementById('ssid-list');
    const ssidTemplate = document.getElementById('ssid-template');
    let nextSsid = 1000;

    document.getElementById('add-ssid').addEventListener('click', () => {
        ssidList.insertAdjacentHTML('beforeend', ssidTemplate.innerHTML.replaceAll('__INDEX__', nextSsid++));
    });

    ssidList.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-ssid]');
        if (button) button.closest('[data-ssid-row]').remove();
    });
</script>
@endpush
