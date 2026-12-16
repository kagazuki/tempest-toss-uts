@extends('layouts.app')

@section('content')
<main class="login-page">
    <section class="login-story">
        <div class="story-header">
            <div class="d-inline-flex align-items-center gap-2 mb-3">
                <span class="brand-mark">T</span>
                <span class="fw-bold tracking-tight text-white fs-5">TEMPEST UNIVERSITY</span>
            </div>
        </div>

        <div class="story-copy my-auto">
            <span class="eyebrow text-danger-subtle fw-bold" style="letter-spacing: .14em;">{{ __('messages.eyebrow') }}</span>
            <h1>{{ __('messages.login_story_title') }}</h1>
            <p>{{ __('messages.login_story_description') }}</p>
        </div>

        <div class="story-foot pt-4 border-top border-danger-subtle border-opacity-10">
            <small class="text-danger-subtle">{{ __('messages.portal_login_hint') }}</small>
        </div>
    </section>

    <section class="login-panel">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a class="brand" href="{{ route('login') }}"><span class="brand-mark">T</span><span>Tempest <small>{{ __('messages.brand') }}</small></span></a>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-light btn-sm theme-toggle-btn" data-theme-toggle aria-label="{{ __('messages.toggle_theme') }}" title="{{ __('messages.toggle_theme') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </button>
                <form method="POST" action="{{ route('locale.update') }}">
                    @csrf
                    <label class="visually-hidden" for="login-locale">{{ __('messages.language') }}</label>
                    <select class="form-select form-select-sm locale-switch" id="login-locale" name="locale" onchange="this.form.submit()">
                        <option value="id" @selected(app()->getLocale() === 'id')>ID</option>
                        <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                    </select>
                </form>
            </div>
        </div>

        @yield('panel')
    </section>
</main>

@endsection
