@extends('layouts.app')

@section('title', __('messages.dashboard'))

@section('content')
@php
    $roleKeys = [
        \App\Models\User::ROLE_STUDENT => 'student_role',
        \App\Models\User::ROLE_COORDINATOR => 'coordinator',
        \App\Models\User::ROLE_ADMIN => 'administrator',
    ];
    $total = max(1, array_sum(array_intersect_key($userStats, $roleKeys)));
@endphp
<section class="dash-hero is-admin" id="application-stats" data-stats-url="{{ route('dashboard.stats') }}" data-auto-refresh="true" data-refresh-error="{{ __('messages.stats_error') }}">
    <div class="dash-hero-main">
        <span class="dash-hero-eyebrow">{{ __('messages.admin_console') }}</span>
        <h1>{{ __('messages.hello') }}, {{ rtrim(explode(' ', auth()->user()->full_name)[0], ',.') }}</h1>
        <p>{{ __('messages.admin_intro') }}</p>
        <a class="btn btn-light" href="{{ route('admin.users.create') }}">{{ __('messages.add_user') }} +</a>
    </div>
    <div class="dash-composition">
        <div class="d-flex justify-content-between align-items-baseline">
            <span class="dash-hero-card-label">{{ __('messages.user_composition') }}</span>
            <small>{{ __('messages.total_accounts', ['count' => array_sum(array_intersect_key($userStats, $roleKeys))]) }}</small>
        </div>
        <div class="composition-bar" role="img" aria-label="{{ __('messages.user_composition') }}">
            @foreach($roleKeys as $role => $key)
                <span class="is-{{ $role }}" style="width: {{ round($userStats[$role] / $total * 100, 1) }}%"></span>
            @endforeach
        </div>
        <ul class="composition-legend">
            @foreach($roleKeys as $role => $key)
                <li><a href="{{ route('admin.users.index', ['role' => $role]) }}"><span class="legend-dot is-{{ $role }}"></span>{{ __('messages.'.$key) }}<strong data-stat="{{ $role }}">{{ $userStats[$role] }}</strong></a></li>
            @endforeach
            <li><span class="legend-dot is-inactive"></span>{{ __('messages.inactive') }}<strong data-stat="inactive">{{ $userStats['inactive'] }}</strong></li>
        </ul>
    </div>
</section>

<div class="row g-4 mt-1">
    <div class="col-xl-4">
        <section class="content-card h-100">
            <div class="section-heading">
                <div>
                    <h2>{{ __('messages.quick_actions') }}</h2>
                    <p>{{ __('messages.quick_actions_description') }}</p>
                </div>
            </div>
            <div class="quick-actions">
                @foreach($roleKeys as $role => $key)
                    <a class="quick-action" href="{{ route('admin.users.create', ['role' => $role]) }}">
                        <span class="legend-dot is-{{ $role }}"></span>
                        <span>{{ __('messages.add_role_account', ['role' => __('messages.'.$key)]) }}</span>
                        <span aria-hidden="true">+</span>
                    </a>
                @endforeach
                <a class="quick-action" href="{{ route('admin.users.index') }}">
                    <span class="legend-dot"></span>
                    <span>{{ __('messages.user_management') }}</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </section>
    </div>
    <div class="col-xl-8">
        <section class="content-card h-100">
            <div class="section-heading">
                <div>
                    <h2>{{ __('messages.recent_users') }}</h2>
                    <p>{{ __('messages.recent_users_description') }}</p>
                </div>
                <a class="text-link" href="{{ route('admin.users.index') }}">{{ __('messages.view_all') }} →</a>
            </div>
            <div class="dash-list">
                @forelse($recentUsers as $user)
                    <a class="dash-list-item" href="{{ route('admin.users.edit', $user) }}">
                        <span class="dash-avatar is-{{ $user->role }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->full_name, 0, 1)) }}</span>
                        <span class="dash-list-body">
                            <strong>{{ $user->full_name }}</strong>
                            <small>{{ $user->email }} · {{ $user->student?->student_number ?? $user->staff_number ?? '—' }}</small>
                        </span>
                        <span class="role-badge">{{ $user->roleLabel() }}</span>
                        @unless($user->is_active)<span class="status-badge status-rejected">{{ __('messages.inactive') }}</span>@endunless
                    </a>
                @empty
                    <p class="empty-state">{{ __('messages.no_users') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
<div class="text-end mt-3"><small class="stats-refresh-error text-danger me-2" aria-live="polite"></small><button class="btn btn-sm btn-outline-secondary" type="button" data-refresh-stats>{{ __('messages.refresh_summary') }}</button></div>
@endsection
