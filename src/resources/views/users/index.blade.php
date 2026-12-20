@extends('layouts.app')

@section('title', __('إدارة المستخدمين'))

@section('content')
<main class="page">
    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert--error" role="alert">{{ session('error') }}</div>
    @endif

    <header class="page-head">
        <h1 class="page-title">{{ __('إدارة المستخدمين') }}</h1>
        <p class="page-lead">{{ __('الحسابات والأدوار والصلاحيات في مكان واحد.') }}</p>
        @role('Super Admin')
            <div class="page-actions">
                <a class="btn btn--lg" href="{{ route('users.create') }}">＋ {{ __('إضافة مستخدم') }}</a>
            </div>
        @endrole
    </header>

    <div class="toolbar toolbar--center">
    <form class="toolbar__search" method="GET" action="{{ route('users.index') }}">
        <input class="input input--pill" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('ابحث بالاسم أو البريد الإلكتروني') }}" aria-label="{{ __('بحث') }}">
        <button class="btn" type="submit">{{ __('بحث') }}</button>
        @if (request('search'))
            <a class="btn btn--secondary" href="{{ route('users.index') }}">{{ __('مسح') }}</a>
        @endif
    </form>
    </div>

    <div class="card card--flush">
        <div class="card-head">
            <h2>{{ __('الحسابات') }}</h2>
            <span class="muted">{{ __('العدد:') }} {{ $users->total() }}</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('المستخدم') }}</th>
                        <th>{{ __('البريد الإلكتروني') }}</th>
                        <th>{{ __('الأدوار') }}</th>
                        <th class="num">{{ __('الصلاحيات المباشرة') }}</th>
                        <th class="num">{{ __('تاريخ الإنشاء') }}</th>
                        @if (auth()->user()->hasRole('Super Admin'))
                            <th class="actions">{{ __('الإجراءات') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="cell-wide">
                                <div class="cell-media">
                                    @include('layouts.partials.avatar', ['user' => $user, 'class' => 'avatar--md'])
                                    <div>
                                        <span class="name">{{ $user->name }}</span>
                                        @if (auth()->id() === $user->id)
                                            <small>{{ __('أنت') }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><bdi dir="ltr">{{ $user->email }}</bdi></td>
                            <td>
                                <div class="tags">
                                    @forelse ($user->roles as $role)
                                        <span class="tag">{{ $role->name }}</span>
                                    @empty
                                        <span class="muted">—</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="num">{{ $user->permissions->count() }}</td>
                            <td class="num"><bdi dir="ltr">{{ $user->created_at?->format('Y-m-d') ?? '—' }}</bdi></td>
                            @if (auth()->user()->hasRole('Super Admin'))
                                <td class="actions">
                                    <div class="row-actions">
                                        <a class="btn btn--secondary btn--sm" href="{{ route('users.edit', $user) }}">{{ __('تعديل المعلومات') }}</a>
                                        <a class="btn btn--tint btn--sm" href="{{ route('users.permissions.edit', $user) }}">{{ __('تعديل الصلاحيات') }}</a>
                                        @if (auth()->id() !== $user->id)
                                            <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('{{ __('هل أنت متأكد من حذف المستخدم؟') }}')">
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
                            <td colspan="6" class="empty">{{ __('لا يوجد مستخدمون.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($users->hasPages())
        <nav class="pager" aria-label="{{ __('الصفحات') }}">
            @if (! $users->onFirstPage())
                <a class="btn btn--secondary" href="{{ $users->previousPageUrl() }}">{{ __('السابق') }}</a>
            @endif
            <span class="muted">{{ $users->currentPage() }} {{ __('من') }} {{ $users->lastPage() }}</span>
            @if ($users->hasMorePages())
                <a class="btn btn--secondary" href="{{ $users->nextPageUrl() }}">{{ __('التالي') }}</a>
            @endif
        </nav>
    @endif
</main>
@endsection
