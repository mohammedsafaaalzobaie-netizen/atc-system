@extends('layouts.app')

@section('title', __('إدارة الأدوار والصلاحيات'))

@section('content')
<main class="page page--wide">
    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert--error" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">{{ $errors->first() }}</div>
    @endif

    <header class="page-head">
        <p class="eyebrow">{{ __('إدارة النظام') }}</p>
        <h1 class="page-title">{{ __('الأدوار والصلاحيات') }}</h1>
        <p class="page-lead">{{ __('إدارة أدوار المستخدمين والتحكم بالصلاحيات الممنوحة لكل دور.') }}</p>
        @role('Super Admin')
            <div class="page-actions">
                <a class="btn btn--lg" href="{{ route('roles.create') }}">＋ {{ __('إنشاء دور جديد') }}</a>
            </div>
        @endrole
    </header>

    <div class="card card--flush">
        <div class="card-head">
            <h2>{{ __('الأدوار المسجلة') }}</h2>
            <span class="muted">{{ __('عدد الأدوار:') }} {{ $roles->count() }}</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>{{ __('اسم الدور') }}</th><th>{{ __('المستخدمون') }}</th><th>{{ __('الصلاحيات') }}</th><th>{{ __('الإجراءات') }}</th></tr>
                </thead>
                <tbody>
                @forelse ($roles as $role)
                    <tr>
                        <td>
                            <span class="tag">{{ $role->name }}</span>
                            @if ($role->name === 'Super Admin') <small class="muted">{{ __('دور النظام الأساسي') }}</small> @endif
                        </td>
                        <td class="num">{{ $role->users_count }}</td>
                        <td class="num">{{ $role->permissions_count }}</td>
                        <td>
                            <div class="row-actions">
                                @role('Super Admin')
                                    <a class="btn btn--tint btn--sm" href="{{ route('roles.edit', $role) }}">{{ __('تعديل الصلاحيات') }}</a>
                                    @if ($role->name !== 'Super Admin' && $role->users_count === 0)
                                        <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('{{ __('هل أنت متأكد من حذف هذا الدور؟') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn--danger btn--sm" type="submit">{{ __('حذف') }}</button>
                                        </form>
                                    @endif
                                @else
                                    <span class="muted">{{ __('عرض فقط') }}</span>
                                @endrole
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">{{ __('لا توجد أدوار مسجلة حتى الآن.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</main>
@endsection
