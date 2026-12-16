@extends('auth.layout')

@section('title', __('messages.login'))

@section('panel')
        <h2>{{ __('messages.login_title') }}</h2>
        <p class="text-secondary mb-4">{{ __('messages.login_description') }}</p>

        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('login.store') }}" class="vstack gap-3" id="main-login-form">
            @csrf
            <div>
                <label class="form-label" for="login-email">{{ __('messages.email') }}</label>
                <input class="form-control form-control-lg" type="email" id="login-email" name="email" value="{{ old('email') }}" placeholder="nama@tempest.ac.id" required autofocus autocomplete="username">
            </div>
            <div>
                <label class="form-label" for="login-password">{{ __('messages.password') }}</label>
                <input class="form-control form-control-lg" type="password" id="login-password" name="password" required autocomplete="current-password">
            </div>
            <div>
                <label class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="remember" value="1">
                    <span class="form-check-label small text-secondary">{{ __('messages.remember_me') }}</span>
                </label>
            </div>
            <button class="btn btn-primary btn-lg mt-2">{{ __('messages.login') }} <span aria-hidden="true">→</span></button>
        </form>

        <div class="login-hint mt-4">
            <strong class="d-block mb-1" style="color: var(--navy); font-size: 12.5px;">{{ __('messages.sso_portal') }}</strong>
            <p class="mb-3 text-secondary" style="font-size: 12px;">{{ __('messages.sso_portal_description') }}</p>
            <a class="btn btn-outline-primary w-100" href="{{ route('login.sso') }}">{{ __('messages.sso_continue') }} <span aria-hidden="true">→</span></a>
        </div>
@endsection
