@extends('layouts.app')

@section('title', __('لوحة تحكم المدير'))

@section('content')
<main class="page">
    <header class="page-head">
        <h1 class="page-title">{{ __('مرحبًا،') }} {{ auth()->user()?->name }}</h1>
        <p class="page-lead">{{ __('مرحباً بك في لوحة التحكم.') }}</p>
    </header>
</main>
@endsection
