@if ($errors->any())
    <div class="alert alert--error" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<form class="form card" method="POST" action="{{ $action }}">
    @csrf
    @if ($company->exists)
        @method('PUT')
    @endif
    @if (request('return_to'))
        <input type="hidden" name="return_to" value="{{ request('return_to') }}">
    @endif

    <div class="form-grid form-grid--2">
        <div class="field">
            <label for="name">{{ __('اسم الشركة') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name', $company->name) }}" maxlength="255" placeholder="{{ __('اسم الشركة') }}" required autofocus>
        </div>

        <div class="field">
            <label for="phone">{{ __('رقم الهاتف') }}</label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone', $company->phone) }}" maxlength="50" dir="ltr" placeholder="07XX XXX XXXX">
        </div>

        <div class="field wide">
            <label for="description">{{ __('ملاحظات') }}</label>
            <textarea id="description" name="description" rows="4" maxlength="5000" placeholder="{{ __('أي معلومات عن الشركة') }}">{{ old('description', $company->description) }}</textarea>
        </div>
    </div>

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ request('return_to') ?: ($company->exists ? route('companies.show', $company) : route('companies.index')) }}">{{ __('رجوع') }}</a>
        <button class="btn" type="submit">{{ $submitLabel }}</button>
    </div>
</form>
