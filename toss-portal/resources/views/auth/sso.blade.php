@extends('auth.layout')

@section('title', __('messages.sso_portal'))

@section('panel')
        <a class="text-link small d-inline-block mb-3" href="{{ route('login') }}">← {{ __('messages.sso_back') }}</a>
        <h2>{{ __('messages.sso_title') }}</h2>
        <p class="text-secondary mb-4">{{ __('messages.sso_portal_description') }}</p>

        @if($errors->sso->any())<div class="alert alert-danger">{{ $errors->sso->first() }}</div>@endif

        @if($savedAccounts->isNotEmpty())
            <p class="sso-section-label">{{ __('messages.sso_saved_title') }}</p>
            <div class="sso-saved mb-2">
                @foreach($savedAccounts as $account)
                    <div class="sso-saved-item">
                        <form method="POST" action="{{ route('login.sso.saved', $account) }}" class="w-100">
                            @csrf
                            <button class="sso-saved-login">
                                <span class="sso-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($account->full_name, 0, 1)) }}</span>
                                <span class="text-start">
                                    <strong>{{ $account->full_name }}</strong>
                                    <small>{{ $account->roleLabel() }} · {{ $account->student?->student_number ?? $account->staff_number }}</small>
                                </span>
                                <span class="sso-saved-go">{{ __('messages.sso_saved_login') }} →</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
            <p class="sso-divider"><span>{{ __('messages.sso_other_account') }}</span></p>
        @endif

        <form method="POST" action="{{ route('login.sso.store') }}" class="vstack gap-3">
            @csrf
            <div>
                <label class="form-label" for="sso-id">{{ __('messages.sso_id') }}</label>
                <input class="form-control form-control-lg" id="sso-id" name="sso_id" value="{{ old('sso_id') }}" maxlength="30" required @if($savedAccounts->isEmpty()) autofocus @endif autocomplete="username">
            </div>
            <div>
                <label class="form-label" for="sso-password">{{ __('messages.password') }}</label>
                <input class="form-control form-control-lg" type="password" id="sso-password" name="sso_password" required autocomplete="current-password">
            </div>
            <button class="btn btn-primary btn-lg mt-2">{{ __('messages.sso_title') }} <span aria-hidden="true">→</span></button>
        </form>
@endsection
