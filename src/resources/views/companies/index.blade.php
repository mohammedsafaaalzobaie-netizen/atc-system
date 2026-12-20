@extends('layouts.app')

@section('title', __('الشركات'))

@section('content')
<main class="page page--wide">
    @include('wifi._tabs')

    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif

    <header class="page-head">
        <h1 class="page-title">{{ __('الشركات') }}</h1>
        <p class="page-lead">{{ __('كل شركة لها راوترات: اسم الشبكة وكلمة المرور.') }}</p>
    </header>

    <div class="toolbar">
        <form class="toolbar__search" method="GET" action="{{ route('companies.index') }}">
            <input class="input input--pill" type="search" name="q" value="{{ $search }}" placeholder="{{ __('ابحث بالاسم أو رقم الهاتف') }}" aria-label="{{ __('بحث') }}">
            <button class="btn btn--secondary" type="submit">{{ __('بحث') }}</button>
            @if ($search !== '')
                <a class="btn btn--ghost" href="{{ route('companies.index') }}">{{ __('مسح') }}</a>
            @endif
        </form>
        @can('companies.create')
            <a class="btn" href="{{ route('companies.create') }}">＋ {{ __('إضافة شركة') }}</a>
        @endcan
    </div>

    <div class="card card--flush">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('الشركة') }}</th>
                        <th>{{ __('رقم الهاتف') }}</th>
                        <th>{{ __('الراوترات') }}</th>
                        <th>{{ __('الملاحظات') }}</th>
                        <th>{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($companies as $company)
                        <tr>
                            <td class="cell-wide">
                                <a class="name link" href="{{ route('companies.show', $company) }}">{{ $company->name }}</a>
                            </td>
                            <td class="num">
                                @if ($company->phone)
                                    <a class="link" href="tel:{{ preg_replace('/[^0-9+]/', '', $company->phone) }}"><bdi dir="ltr">{{ $company->phone }}</bdi></a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="num">{{ $company->routers_count }}</td>
                            <td class="text">{{ $company->description ?: '—' }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn--secondary btn--sm" href="{{ route('companies.show', $company) }}">{{ __('عرض') }}</a>
                                    @can('companies.edit')
                                        <a class="btn btn--tint btn--sm" href="{{ route('companies.edit', $company) }}">{{ __('تعديل') }}</a>
                                    @endcan
                                    @can('companies.delete')
                                    <form method="POST" action="{{ route('companies.destroy', $company) }}"
                                          onsubmit="return confirm('{{ $company->routers_count ? __('ستُحذف الشركة مع :count راوتر. هل تريد الحذف؟', ['count' => $company->routers_count]) : __('هل تريد حذف الشركة؟') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn--danger btn--sm" type="submit">{{ __('حذف') }}</button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">{{ $search !== '' ? __('لا توجد نتائج مطابقة.') : __('لم تُضف شركات بعد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $companies->links() }}
</main>
@endsection
