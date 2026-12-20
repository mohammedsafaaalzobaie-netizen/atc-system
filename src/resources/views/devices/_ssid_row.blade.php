@php
    $truthy = fn ($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN);
@endphp
<div class="ssid-row" data-ssid-row>
    <input type="hidden" name="ssids[{{ $i }}][id]" value="{{ $row['id'] ?? '' }}">

    <div class="form-grid">
        <div>
            <label>{{ __('اسم الشبكة (SSID)') }}</label>
            <input class="input" type="text" name="ssids[{{ $i }}][ssid_name]" value="{{ $row['ssid_name'] ?? '' }}" maxlength="32">
        </div>
        <div>
            <label>{{ __('كلمة مرور الشبكة') }}</label>
            <input class="input" type="password" autocomplete="new-password" name="ssids[{{ $i }}][wifi_password]" maxlength="63"
                   placeholder="{{ ! empty($row['has_password']) ? __('•••••••• محفوظة — اتركها فارغة للإبقاء عليها') : '' }}">
        </div>
        <div>
            <label>{{ __('النطاق') }}</label>
            <select class="input" name="ssids[{{ $i }}][band]">
                @foreach ($bands as $band)
                    <option value="{{ $band }}" @selected(($row['band'] ?? 'Dual/Auto') === $band)>{{ $band }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>{{ __('نوع الحماية') }}</label>
            <select class="input" name="ssids[{{ $i }}][security_type]">
                <option value="">{{ __('غير محدد') }}</option>
                @foreach ($securityTypes as $key => $label)
                    <option value="{{ $key }}" @selected(($row['security_type'] ?? null) === $key)>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>VLAN</label>
            <input class="input" type="number" min="1" max="4094" name="ssids[{{ $i }}][vlan_id]" value="{{ $row['vlan_id'] ?? '' }}">
        </div>
        <div class="checks wide">
            <label class="check">
                <input type="hidden" name="ssids[{{ $i }}][is_hidden]" value="0">
                <input type="checkbox" name="ssids[{{ $i }}][is_hidden]" value="1" @checked($truthy($row['is_hidden'] ?? false))> {{ __('شبكة مخفية') }}
            </label>
            <label class="check">
                <input type="hidden" name="ssids[{{ $i }}][is_guest]" value="0">
                <input type="checkbox" name="ssids[{{ $i }}][is_guest]" value="1" @checked($truthy($row['is_guest'] ?? false))> {{ __('شبكة ضيوف') }}
            </label>
        </div>
    </div>

    <button class="btn btn--danger btn--sm" type="button" data-remove-ssid>{{ __('حذف الشبكة') }}</button>
</div>
