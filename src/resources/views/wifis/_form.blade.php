{{-- Router of a block. Needs $wifi, $block, $rooms (existing room names, for suggestions), $action, $submitLabel. --}}
@php
    $backUrl = $block ? route('blocks.show', $block) : route('blocks.index');
@endphp

@if ($errors->any())
    <div class="alert alert--error" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<form class="form card" method="POST" action="{{ $action }}">
    @csrf
    @if ($wifi->exists)
        @method('PUT')
    @endif
    <input type="hidden" name="block_id" value="{{ $block?->id }}">

    <div class="form-grid form-grid--2">
        <div class="field wide">
            <label for="room_number">{{ __('الغرفة') }}</label>
            <input id="room_number" type="text" name="room_number" list="room-options" dir="auto" maxlength="50" required autofocus
                   value="{{ old('room_number', $wifi->room?->room_number) }}" placeholder="{{ __('مثال: 01-02 أو الاستقبال') }}">
            <datalist id="room-options">
                @foreach ($rooms as $roomName)
                    <option value="{{ $roomName }}"></option>
                @endforeach
            </datalist>
            <span class="hint">{{ __('اكتب اسم الغرفة. إن لم تكن موجودة في البلوك ستُضاف تلقائياً.') }}</span>
        </div>

        <div class="field">
            <label for="name">{{ __('اسم الشبكة (SSID)') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name', $wifi->name) }}" dir="ltr" maxlength="255" required>
        </div>

        <div class="field">
            <label for="password">{{ __('كلمة المرور') }}</label>
            {{-- Plain text on purpose: the front desk reads it out to guests. --}}
            <input id="password" type="text" name="password" value="{{ old('password', $wifi->password) }}" dir="ltr" autocomplete="off" maxlength="255" required>
        </div>


        <div class="field wide">
            <label for="description">{{ __('ملاحظات') }}</label>
            <input id="description" type="text" name="description" value="{{ old('description', $wifi->description) }}" maxlength="5000">
        </div>
    </div>

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ $backUrl }}">{{ __('رجوع') }}</a>
        <button class="btn" type="submit">{{ $submitLabel }}</button>
    </div>
</form>
