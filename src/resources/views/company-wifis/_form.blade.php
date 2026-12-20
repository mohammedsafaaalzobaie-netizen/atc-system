{{-- Router of a company. Needs $wifi, $company, $action, $submitLabel. --}}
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
    <input type="hidden" name="company_id" value="{{ $company->id }}">

    <div class="form-grid form-grid--2">
        <div class="field">
            <label for="name">{{ __('اسم الشبكة (SSID)') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name', $wifi->name) }}" dir="ltr" maxlength="255" required autofocus>
        </div>

        <div class="field">
            <label for="password">{{ __('كلمة المرور') }}</label>
            {{-- Plain text on purpose: staff read it out. --}}
            <input id="password" type="text" name="password" value="{{ old('password', $wifi->password) }}" dir="ltr" autocomplete="off" maxlength="255" required>
        </div>

        <div class="field wide">
            <label for="description">{{ __('ملاحظات') }}</label>
            <input id="description" type="text" name="description" value="{{ old('description', $wifi->description) }}" maxlength="5000">
        </div>
    </div>

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ route('companies.show', $company) }}">{{ __('رجوع') }}</a>
        <button class="btn" type="submit">{{ $submitLabel }}</button>
    </div>
</form>
