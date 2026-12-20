@php
    // الحقول المشتركة بين نموذج الإضافة ونموذج التعديل
    $dateValue   = $report ? $report->report_date->format('Y-m-d') : old('report_date');
    $typeValue   = $report ? $report->type : old('type');
    $clientValue = $report ? $report->client_name : old('client_name');
    $problem     = $report ? $report->problem : old('problem');
    $solution    = $report ? $report->solution : old('solution');
    $notes       = $report ? $report->notes : old('notes');
@endphp

<div class="form-grid form-grid--3">
    <div>
        <label for="{{ $idp }}-date">{{ __('تاريخ اليوم') }}</label>
        <input class="input" id="{{ $idp }}-date" type="date" name="report_date" value="{{ $dateValue }}" data-today required>
    </div>

    <div>
        <label for="{{ $idp }}-type">{{ __('اختيار الحدث') }}</label>
        <select class="input @if ($typeValue && isset($types[$typeValue])) typed c-{{ $types[$typeValue]['color'] }} @endif" id="{{ $idp }}-type" name="type" data-typed required>
            <option value="" disabled @selected(! $typeValue)>{{ __('اختر الحدث') }}</option>
            @foreach ($types as $key => $type)
                <option class="typed c-{{ $type['color'] }}" value="{{ $key }}" data-color="{{ $type['color'] }}" @if (in_array($key, \App\Models\DailyReport::PROBLEM_REQUIRED, true)) data-needs-problem @endif @selected($typeValue === $key)>{{ $type['label'] }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="{{ $idp }}-client">{{ __('اسم الكلاينت أو الشركة') }}</label>
        <input class="input" id="{{ $idp }}-client" type="text" name="client_name" value="{{ $clientValue }}" maxlength="255">
    </div>

    <div class="wide">
        @php($needsProblem = in_array($typeValue, \App\Models\DailyReport::PROBLEM_REQUIRED, true))
        <label for="{{ $idp }}-problem">{{ __('المشكلة') }} <span class="req-mark" data-problem-mark @unless ($needsProblem) hidden @endunless>{{ __('(مطلوب)') }}</span></label>
        <textarea class="input" id="{{ $idp }}-problem" name="problem" rows="2" maxlength="5000" data-problem @required($needsProblem)>{{ $problem }}</textarea>
    </div>

    <div class="wide">
        <label for="{{ $idp }}-solution">{{ __('حل المشكلة') }}</label>
        <textarea class="input" id="{{ $idp }}-solution" name="solution" rows="2" maxlength="5000">{{ $solution }}</textarea>
    </div>

    <div class="wide">
        <label for="{{ $idp }}-notes">{{ __('الملاحظات') }}</label>
        <textarea class="input" id="{{ $idp }}-notes" name="notes" rows="2" maxlength="5000">{{ $notes }}</textarea>
    </div>
</div>
