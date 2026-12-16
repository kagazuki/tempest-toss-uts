<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · Tempest University</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <script>
        // Loader ditutup saat CSS, font & gambar benar-benar selesai dimuat; batas 6 dtk agar CDN lambat tidak mengunci layar.
        // Blok sendiri: error di skrip lain (mis. localStorage diblokir) tidak boleh membuat loader macet.
        (function() {
            function done() { document.documentElement.classList.add('is-loaded'); }
            window.addEventListener('load', done);
            window.addEventListener('pageshow', function(e) { if (e.persisted) done(); });
            setTimeout(done, 6000);
        })();
    </script>
    <script>
        (function() {
            var savedTheme = null;
            try { savedTheme = localStorage.getItem('tempest_theme'); } catch (e) {}
            var theme = savedTheme ? savedTheme : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    {{-- Gaya loader ditulis inline karena harus tampil sebelum app.css & Bootstrap selesai dimuat. --}}
    <style>
        .page-loader { position: fixed; inset: 0; z-index: 3000; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 22px; background: #f4f6fb; transition: opacity .35s ease, visibility .35s ease; }
        [data-bs-theme="dark"] .page-loader { background: #090d16; }
        html.is-loaded .page-loader { opacity: 0; visibility: hidden; pointer-events: none; }
        .page-loader-mark { display: grid; place-items: center; width: 56px; height: 56px; border-radius: 14px 14px 14px 5px; background: linear-gradient(135deg, #b91c1c, #7f1d1d); color: #fff; font: 700 30px/1 Georgia, serif; box-shadow: 0 10px 30px rgba(127, 29, 29, .3); animation: loaderPulse 1.4s ease-in-out infinite; }
        .page-loader-bar { position: relative; width: 140px; height: 3px; overflow: hidden; border-radius: 3px; background: rgba(100, 116, 139, .2); }
        .page-loader-bar::after { content: ""; position: absolute; inset: 0 auto 0 0; width: 40%; border-radius: 3px; background: #b91c1c; animation: loaderSlide 1.1s ease-in-out infinite; }
        [data-bs-theme="dark"] .page-loader-bar::after { background: #ef4444; }
        .page-loader-text { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
        @keyframes loaderPulse { 50% { transform: scale(.92); } }
        @keyframes loaderSlide { from { transform: translateX(-100%); } to { transform: translateX(250%); } }
        @media (prefers-reduced-motion: reduce) { .page-loader-mark, .page-loader-bar::after { animation: none; } }
    </style>
    <noscript><style>.page-loader { display: none; }</style></noscript>
</head>
<body data-request-failed="{{ __('messages.request_failed') }}" data-loading-text="{{ __('messages.loading') }}">
<div class="page-loader" role="status" aria-live="polite">
    <span class="page-loader-mark" aria-hidden="true">T</span>
    <span class="page-loader-bar" aria-hidden="true"></span>
    <span class="page-loader-text">{{ __('messages.loading') }}</span>
</div>
<nav class="navbar navbar-expand-lg app-nav">
    <div class="container-fluid px-4">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">T</span><span>Tempest <small>{{ __('messages.brand') }}</small></span></a>
        @auth
            <div class="d-flex align-items-center gap-2 ms-auto">
                <button type="button" class="btn btn-light btn-sm theme-toggle-btn" data-theme-toggle aria-label="{{ __('messages.toggle_theme') }}" title="{{ __('messages.toggle_theme') }}">
                    <svg class="theme-icon-dark" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </button>
                <form method="POST" action="{{ route('locale.update') }}" class="d-flex align-items-center gap-1">
                    @csrf
                    <label class="visually-hidden" for="locale-switch">{{ __('messages.language') }}</label>
                    <select class="form-select form-select-sm locale-switch" id="locale-switch" name="locale" onchange="this.form.submit()">
                        <option value="id" @selected(app()->getLocale() === 'id')>ID</option>
                        <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                    </select>
                </form>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm notification-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('messages.notifications') }}">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        @if($unreadNotificationCount > 0)<span class="notification-count">{{ $unreadNotificationCount }}</span>@endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notification-menu p-2">
                        <div class="d-flex justify-content-between align-items-center px-2 py-1">
                            <strong>{{ __('messages.notifications') }}</strong>
                            @if($unreadNotifications->isNotEmpty())
                                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-link btn-sm p-0">{{ __('messages.mark_all_read') }}</button></form>
                            @endif
                        </div>
                        @forelse($unreadNotifications as $notification)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                @php($status = $notification->data['status'] ?? 'waiting')
                                <button class="notification-item" type="submit">
                                    <span class="notification-dot is-{{ $status }}"></span>
                                    <span class="notification-body">
                                        <strong>{{ __('messages.new_status_notification', ['number' => $notification->data['application_number'] ?? '']) }}</strong>
                                        <small>{{ __('messages.service_'.($notification->data['letter_code'] ?? 'active')) }} · <b class="notification-status is-{{ $status }}">{{ __('messages.status_'.$status) }}</b></small>
                                        @if(!empty($notification->data['note']))<small class="notification-note">{{ $notification->data['note'] }}</small>@endif
                                        <small class="notification-time">{{ $notification->created_at->diffForHumans() }}</small>
                                    </span>
                                </button>
                            </form>
                        @empty
                            <p class="small text-secondary px-2 mb-1">{{ __('messages.no_notifications') }}</p>
                        @endforelse
                    </div>
                </div>
                <a href="{{ route('profile.edit') }}" class="d-none d-md-inline-flex align-items-center gap-2 small text-secondary text-decoration-none user-nav-link" title="{{ __('messages.edit_profile') }}">
                    <span class="user-nav-avatar">{{ strtoupper(substr(auth()->user()->full_name, 0, 1)) }}</span>
                    <span>{{ auth()->user()->full_name }}</span> · <span class="role-badge" style="font-size: 10px; padding: 2px 7px;">{{ auth()->user()->roleLabel() }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm">{{ __('messages.logout') }}</button></form>
            </div>
        @endauth
    </div>
</nav>
@auth
<div class="app-shell">
    <aside class="sidebar">
        <p class="side-label">{{ __('messages.menu') }}</p>
        <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>{{ __('messages.dashboard') }}</span>
        </a>
        @if(auth()->user()->isStudent())
        <a class="side-link {{ request()->routeIs('applications.*') ? 'active' : '' }}" href="{{ route('applications.index') }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <span>{{ __('messages.my_requests') }}</span>
        </a>
        @endif
        <a class="side-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>{{ __('messages.profile') }}</span>
        </a>
        @if(auth()->user()->isCoordinator())
            @php($onApplications = request()->routeIs('applications.index'))
            <p class="side-label mt-4">{{ __('messages.work') }}</p>
            <a class="side-link {{ $onApplications && request('status') === 'waiting' ? 'active' : '' }}" href="{{ route('applications.index', ['status' => 'waiting']) }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>{{ __('messages.needs_review') }}</span>
            </a>
            <a class="side-link {{ request('signed') === 'pending' ? 'active' : '' }}" href="{{ route('applications.index', ['signed' => 'pending']) }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="m9 15 3-3 3 3"/></svg>
                <span>{{ __('messages.verify_files') }}</span>
                @if($pendingSignedLetterCount > 0)<span class="alert-count ms-auto" title="{{ __('messages.files_pending_count', ['count' => $pendingSignedLetterCount]) }}">{{ $pendingSignedLetterCount }}</span>@endif
            </a>
            <a class="side-link {{ request()->routeIs('applications.*') && ! request('status') && ! request('signed') ? 'active' : '' }}" href="{{ route('applications.index') }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span>{{ __('messages.all_requests') }}</span>
            </a>
        @endif
        @if(auth()->user()->isAdmin())
            <p class="side-label mt-4">{{ __('messages.management') }}</p>
            <a class="side-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>{{ __('messages.users') }}</span>
            </a>
        @endif
        <div class="sidebar-note mt-auto">
            <div class="note-icon">i</div>
            <strong>{{ __('messages.help') }}</strong>
            <p>{{ __('messages.help_description') }}</p>
        </div>
    </aside>
    <main class="main-content">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->has('message'))<div class="alert alert-danger">{{ $errors->first('message') }}</div>@endif
        @yield('content')
        <footer class="app-footer">Tempest University · {{ __('messages.footer') }}</footer>
    </main>
</div>
@else
    @yield('content')
@endauth
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
