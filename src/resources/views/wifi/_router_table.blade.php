{{--
    Routers as a table: [room] | network name | password | QR code | notes | actions.
    Needs $wifis. Optional: $roomColumn (bool), $editRoute / $deleteRoute (route names), $emptyText.
--}}
@php
    $roomColumn ??= false;
    $editRoute ??= null;
    $deleteRoute ??= null;
    $hasActions = $editRoute || $deleteRoute;
    $columns = 4 + ($roomColumn ? 1 : 0) + ($hasActions ? 1 : 0);
@endphp
<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table router-table">
            <thead>
                <tr>
                    @if ($roomColumn)
                        <th>{{ __('الغرفة') }}</th>
                    @endif
                    <th>{{ __('اسم الشبكة') }}</th>
                    <th>{{ __('كلمة المرور') }}</th>
                    <th>{{ __('رمز QR') }}</th>
                    <th>{{ __('ملاحظات') }}</th>
                    @if ($hasActions)
                        <th>{{ __('الإجراءات') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($wifis as $wifi)
                    <tr id="wifi-{{ $wifi->id }}">
                        @if ($roomColumn)
                            <td class="name"><bdi>{{ $wifi->room?->room_number ?? '—' }}</bdi></td>
                        @endif
                        <td>
                            <div class="copy-cell">
                                <bdi class="router__name" dir="ltr">{{ $wifi->name }}</bdi>
                                <button type="button" class="copy-btn" data-copy="{{ $wifi->name }}" data-done="{{ __('تم النسخ') }}" aria-label="{{ __('نسخ اسم الشبكة') }}">{{ __('نسخ') }}</button>
                            </div>
                        </td>
                        <td>
                            <div class="copy-cell">
                                <bdi class="router__secret" dir="ltr">{{ $wifi->password }}</bdi>
                                <button type="button" class="copy-btn" data-copy="{{ $wifi->password }}" data-done="{{ __('تم النسخ') }}" aria-label="{{ __('نسخ كلمة المرور') }}">{{ __('نسخ') }}</button>
                            </div>
                        </td>
                        <td>
                            <div class="table-qr" data-wifi-qr data-ssid="{{ $wifi->name }}" data-password="{{ $wifi->password }}"
                                 role="button" tabindex="0" title="{{ __('اضغط للتكبير') }}" aria-label="{{ __('رمز QR للاتصال بالشبكة') }}" hidden>
                                <div class="router__qr-code"></div>
                            </div>
                            <a class="btn btn--tint btn--sm qr-download" href="{{ route('wifi.card', $wifi) }}" download aria-label="{{ __('تنزيل بطاقة الواي فاي') }}">{{ __('تنزيل PDF') }}</a>
                        </td>
                        <td class="text">{{ $wifi->description ?: '—' }}</td>
                        @if ($hasActions)
                            <td>
                                <div class="row-actions">
                                    @if ($editRoute)
                                        <a class="btn btn--tint btn--sm" href="{{ route($editRoute, $wifi) }}">{{ __('تعديل') }}</a>
                                    @endif
                                    @if ($deleteRoute)
                                        <form method="POST" action="{{ route($deleteRoute, $wifi) }}" onsubmit="return confirm('{{ __('هل تريد حذف الراوتر؟') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn--danger btn--sm" type="submit">{{ __('حذف') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $columns }}" class="empty">{{ $emptyText ?? __('لا توجد راوترات بعد.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@once
    @push('scripts')
        <script src="{{ asset('js/vendor/qrcode.js') }}?v={{ @filemtime(public_path('js/vendor/qrcode.js')) }}"></script>
        <script src="{{ asset('js/wifi-qr.js') }}?v={{ @filemtime(public_path('js/wifi-qr.js')) }}"></script>
    @endpush
@endonce
