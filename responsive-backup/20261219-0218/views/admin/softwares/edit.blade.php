@extends('layouts.app')

@section('title', __('تعديل البرنامج'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <h1 class="page-title">{{ __('تعديل البرنامج') }}</h1>
        <p class="page-lead">{{ $software->name }}</p>
    </header>

    <form class="form card" method="POST" action="{{ route('admin.softwares.update', $software) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <h2 class="card-title">{{ __('تفاصيل البرنامج') }}</h2>

        @include('admin.softwares._form', ['software' => $software])

        <div class="form-actions">
            <a class="btn btn--secondary" href="{{ route('admin.softwares.index') }}">{{ __('رجوع') }}</a>
            <button class="btn" type="submit">{{ __('حفظ التعديلات') }}</button>
        </div>
    </form>
</main>
@endsection
