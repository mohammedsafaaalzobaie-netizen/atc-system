@extends('layouts.app')

@section('title', __('إدارة البرامج'))

@section('content')
<main class="page page--wide">
    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif

    <header class="page-head">
        <h1 class="page-title">{{ __('إدارة البرامج') }}</h1>
        <p class="page-lead">{{ __('إضافة البرامج والتطبيقات وإدارة تفاصيلها وملفات التحميل.') }}</p>
    </header>

    <div class="toolbar">
        <label class="toolbar__search">
            <span class="visually-hidden">{{ __('بحث') }}</span>
            <input class="input input--pill" type="search" id="search" placeholder="{{ __('ابحث عن برنامج...') }}">
        </label>
        @can('softwares.create')
            <a class="btn" href="{{ route('admin.softwares.create') }}">＋ {{ __('إضافة برنامج جديد') }}</a>
        @endcan
    </div>

    <div class="card card--flush">
        <div class="table-wrap">
            <table class="data-table" id="softwareTable">
                <thead>
                    <tr>
                        <th>{{ __('البرنامج') }}</th>
                        <th>{{ __('التصنيف') }}</th>
                        <th>{{ __('النظام') }}</th>
                        <th>{{ __('الإصدار') }}</th>
                        <th>{{ __('التحميلات') }}</th>
                        <th>{{ __('الحالة') }}</th>
                        <th>{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($softwares as $software)
                        <tr>
                            <td>
                                <div class="cell-media">
                                    <span class="icon-badge">
                                        @if ($software->icon)
                                            <img src="{{ asset('storage/' . $software->icon) }}" alt="">
                                        @else
                                            ✦
                                        @endif
                                    </span>
                                    <strong class="name">{{ $software->name }}</strong>
                                </div>
                            </td>
                            <td>{{ __($software->category) }}</td>
                            <td>{{ __($software->platform) }}</td>
                            <td class="num">{{ $software->version ?? '—' }}</td>
                            <td class="num">{{ $software->downloads }}</td>
                            <td>
                                @if ($software->is_published)
                                    <span class="badge">{{ __('منشور') }}</span>
                                @else
                                    <span class="badge badge--warn">{{ __('مخفي') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    @can('softwares.edit')
                                        <a class="btn btn--tint btn--sm" href="{{ route('admin.softwares.edit', $software) }}">{{ __('تعديل') }}</a>
                                    @endcan
                                    @can('softwares.delete')
                                    <form method="POST" action="{{ route('admin.softwares.destroy', $software) }}" onsubmit="return confirm('{{ __('هل تريد حذف هذا البرنامج؟') }}')">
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
                            <td colspan="7" class="empty">{{ __('لا توجد برامج مضافة حالياً. ابدأ بإضافة أول برنامج إلى موقعك.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $softwares->links() }}
</main>
@endsection

@push('scripts')
<script>
    document.getElementById('search')?.addEventListener('input', function () {
        const value = this.value.toLowerCase();
        document.querySelectorAll('#softwareTable tbody tr').forEach((row) => {
            row.hidden = !row.innerText.toLowerCase().includes(value);
        });
    });
</script>
@endpush
