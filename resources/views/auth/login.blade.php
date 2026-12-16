@extends('layouts.auth')

@section('title', 'Login | ')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/sign-in.css') }}">
@endpush

@section('content')
    <main class="signin">
        <div class="signin-panel">
            <header class="signin-brand">
                <img src="{{ site_logo ?: asset('assets/media/no_image.png') }}" alt="Site logo">
                <h1>Webinar<br>workspace</h1>
            </header>
            <form method="post" action="{{ route('admin.post_login') }}" id="kt_sign_in_form" novalidate>
                @csrf
                <h2>Sign in</h2>
                <div class="alert alert-danger d-none" id="kt_sign_in_errors" role="alert">
                    <div id="kt_sign_in_error_message"></div>
                </div>
                <div class="fv-row mb-7">
                    <label for="email">Email address</label>
                    <input class="form-control" id="email" name="email" type="email" autocomplete="username" required>
                </div>
                <div class="fv-row mb-8">
                    <label for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="btn w-100" type="submit" id="kt_sign_in_submit">
                    <span class="indicator-label">Sign in</span>
                    <span class="indicator-progress">Signing in… <span class="spinner-border spinner-border-sm ms-2"></span></span>
                </button>
            </form>
        </div>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/custom/authentication/sign-in/general.js') }}"></script>
@endpush
