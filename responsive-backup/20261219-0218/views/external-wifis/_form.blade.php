{{-- Camp-wide external network. Needs $wifi, $action, $submitLabel. --}}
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

    <div class="form-grid form-grid--2">
        <div class="field">
            <label for="name">{{ __('اسم الشبكة (SSID)') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name', $wifi->name) }}" dir="ltr" maxlength="255" required autofocus>
        </div>

        <div class="field">
            <label for="password">{{ __('كلمة المرور') }}</label>
            <input id="password" type="text" name="password" value="{{ old('password', $wifi->password) }}" dir="ltr" autocomplete="off" maxlength="255" required>
        </div>


        <div class="field wide">
            <label for="description">{{ __('ملاحظات') }}</label>
            <textarea id="description" name="description" rows="3" maxlength="5000" placeholder="{{ __('مثال: تغطي الساحة الخارجية والمطعم') }}">{{ old('description', $wifi->description) }}</textarea>
        </div>
    </div>

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ route('external-wifis.index') }}">{{ __('رجوع') }}</a>
        <button class="btn" type="submit">{{ $submitLabel }}</button>
    </div>
</form>
