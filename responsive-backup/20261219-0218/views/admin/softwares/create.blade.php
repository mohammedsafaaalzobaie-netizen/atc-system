@extends('layouts.app')

@section('title', __('إضافة برنامج'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <h1 class="page-title">{{ __('إضافة برنامج جديد') }}</h1>
        <p class="page-lead">{{ __('أضف برامجك وتطبيقاتك واجعلها متاحة للتحميل.') }}</p>
    </header>

    <form class="form card" method="POST" action="{{ route('admin.softwares.store') }}" enctype="multipart/form-data">
        @csrf
        <h2 class="card-title">{{ __('تفاصيل البرنامج') }}</h2>

        @include('admin.softwares._form', ['software' => null])

        <div class="form-actions">
            <a class="btn btn--secondary" href="{{ route('admin.softwares.index') }}">{{ __('رجوع') }}</a>
            <button class="btn" type="submit">{{ __('إضافة البرنامج') }}</button>
        </div>
    </form>
</main>
@endsection
