@extends('layouts.app')

@section('title', __('messages.dashboard'))

@section('content')
@php
    $latest = $applications->first();
    $signed = $latest?->signedLetters->first();
    // Tahap: done = sudah lewat, current = sedang ditunggu, failed = ditolak, todo = belum sampai
    $steps = $latest ? [
        [__('messages.step_submitted'), 'done'],
        [__('messages.step_reviewed'), ['waiting' => 'current', 'approved' => 'done', 'rejected' => 'failed'][$latest->status] ?? 'todo'],
        [__('messages.step_issued'), $latest->status === 'approved' ? 'done' : 'todo'],
        [__('messages.step_signed'), $latest->status !== 'approved' ? 'todo' : (['approved' => 'done', 'rejected' => 'failed'][$signed?->review_status] ?? 'current')],
    ] : [];
@endphp
<section class="dash-hero is-student" id="application-stats" data-stats-url="{{ route('dashboard.stats') }}" data-auto-refresh="true" data-refresh-error="{{ __('messages.stats_error') }}">
    <div class="dash-hero-main">
        <span class="dash-hero-eyebrow">{{ __('messages.student_space') }}</span>
        <h1>{{ __('messages.hello') }}, {{ rtrim(explode(' ', auth()->user()->full_name)[0], ',.') }}</h1>
        <p>{{ __('messages.student_intro') }}</p>
        <div class="dash-pills">
            @foreach(['waiting', 'approved', 'rejected'] as $status)
                <a class="dash-pill is-{{ $status }}" href="{{ route('applications.index', ['status' => $status]) }}"><strong data-stat="{{ $status }}">{{ $counts[$status] ?? 0 }}</strong> {{ __('messages.'.$status) }}</a>
            @endforeach
        </div>
    </div>
    <div class="dash-hero-card">
        <span class="dash-hero-card-label">{{ __('messages.latest_application') }}</span>
        @if($latest)
            <strong>{{ $latest->letterType->name }}</strong>
            <small>{{ $latest->application_number }} · {{ $latest->submitted_at->translatedFormat('d M Y') }}</small>
            <ol class="journey">
                @foreach($steps as [$label, $state])
                    <li class="is-{{ $state }}">{{ $label }}</li>
                @endforeach
            </ol>
            <a class="btn btn-sm btn-light" href="{{ route('applications.show', $latest) }}">{{ __('messages.open') }} →</a>
        @else
            <p class="mb-0">{{ __('messages.no_application_yet') }}</p>
        @endif
    </div>
</section>

<div class="row g-4 mt-1">
    <div class="col-xl-8">
        <section class="content-card h-100">
    <div class="section-heading">
        <div>
            <h2>{{ __('messages.services') }}</h2>
            <p>{{ __('messages.services_description') }}</p>
        </div>
        <div class="service-search-wrap">
                <input class="form-control form-control-sm" type="search" data-service-search placeholder="{{ __('messages.search_service') }}">
                <small class="service-count">{{ __('messages.service_count', ['count' => \App\Models\LetterType::where('is_active', true)->count()]) }}</small>
        </div>
    </div>
    <div class="service-grid">
            @php
                $tags = [
                    'internship' => 'Kerja Praktik',
                    'active' => 'Keterangan',
                    'research' => 'Tugas Akhir',
                    'scholarship' => 'Rekomendasi',
                    'course' => 'Perkuliahan',
                    'dispensation' => 'Dispensasi',
                    'good_conduct' => 'Pernyataan',
                    'competition' => 'Delegasi'
                ];
            @endphp
            @if(auth()->user()->student?->academic_status !== 'active')
                <p class="empty-state">{{ __('messages.active_student_only') }}</p>
            @else
            @forelse(\App\Models\LetterType::where('is_active', true)->orderBy('name')->get() as $type)
                <a class="service-card" href="{{ route('applications.create', $type) }}" data-service-card data-search="{{ strtolower($type->name.' '.$type->code) }} {{ strtolower(__('messages.service_'.$type->code)) }}">
                    <div class="service-header-row">
                        <div class="service-icon-box">
                            @if($type->code === 'internship')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="7" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                            @elseif($type->code === 'active')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            @elseif($type->code === 'research')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18h8"/><path d="M3 22h18"/><path d="m14 22-.5-4.5"/><path d="M9 14a5 5 0 0 1 5-5V7a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v2a5 5 0 0 1 3 5Z"/></svg>
                            @elseif($type->code === 'scholarship')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                            @elseif($type->code === 'course')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>
                            @elseif($type->code === 'dispensation')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            @elseif($type->code === 'good_conduct')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                            @else
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                            @endif
                        </div>
                        <span class="service-tag">{{ $tags[$type->code] ?? 'Layanan' }}</span>
                    </div>
                    <strong>{{ __('messages.service_'.$type->code) }}</strong>
                    <small>{{ __('messages.service_description_'.$type->code) }}</small>
                    <span class="service-arrow">
                        {{ __('messages.start_application') }}
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </span>
                </a>
            @empty
                <p class="empty-state">{{ __('messages.no_active_services') }}</p>
            @endforelse
            @endif
            <p class="empty-state service-search-empty" hidden>{{ __('messages.search_empty') }}</p>
        </div>
</section>
    </div>
    <div class="col-xl-4">
        <section class="content-card">
            <div class="section-heading">
                <div>
                    <h2>{{ __('messages.recent_applications') }}</h2>
                    <p>{{ __('messages.recent_applications_mine') }}</p>
                </div>
                <a class="text-link" href="{{ route('applications.index') }}">{{ __('messages.view_all') }} →</a>
            </div>
            <div class="dash-list">
                @forelse($applications as $application)
                    <a class="dash-list-item" href="{{ route('applications.show', $application) }}">
                        <span class="dash-dot is-{{ $application->status }}"></span>
                        <span class="dash-list-body">
                            <strong>{{ $application->letterType->name }}</strong>
                            <small>{{ $application->application_number }}</small>
                            <small><span class="dash-status is-{{ $application->status }}">{{ __('messages.status_'.$application->status) }}</span> · {{ $application->submitted_at->diffForHumans() }}</small>
                        </span>
                    </a>
                @empty
                    <p class="empty-state">{{ __('messages.no_application_yet') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
<div class="text-end mt-3"><small class="stats-refresh-error text-danger me-2" aria-live="polite"></small><button class="btn btn-sm btn-outline-secondary" type="button" data-refresh-stats>{{ __('messages.refresh_summary') }}</button></div>
@endsection
