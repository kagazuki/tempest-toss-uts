@extends('layouts.app')

@section('title', __('messages.dashboard'))

@section('content')
@php($oldest = $queue->first())
<section class="dash-hero is-coordinator" id="application-stats" data-stats-url="{{ route('dashboard.stats') }}" data-auto-refresh="true" data-refresh-error="{{ __('messages.stats_error') }}">
    <div class="dash-hero-main">
        <span class="dash-hero-eyebrow">{{ __('messages.coordinator_desk') }}</span>
        <h1>{{ __('messages.hello') }}, {{ rtrim(explode(' ', auth()->user()->full_name)[0], ',.') }}</h1>
        <p>{{ __('messages.staff_intro') }}</p>
        <a class="btn btn-light" href="{{ route('applications.index', ['status' => 'waiting']) }}">{{ __('messages.start_reviewing') }} <span aria-hidden="true">→</span></a>
    </div>
    <div class="dash-counter">
        <strong data-stat="waiting">{{ $reviewStats['waiting'] }}</strong>
        <span>{{ __('messages.review_queue') }}</span>
        @if($oldest)<small>{{ __('messages.oldest_waiting', ['time' => $oldest->submitted_at->diffForHumans()]) }}</small>@endif
    </div>
    <div class="dash-tally">
        <span class="dash-hero-card-label">{{ __('messages.today') }}</span>
        <div><span class="dash-dot is-approved"></span>{{ __('messages.approved_today') }}<strong data-stat="approved_today">{{ $reviewStats['approved_today'] }}</strong></div>
        <div><span class="dash-dot is-rejected"></span>{{ __('messages.rejected_today') }}<strong data-stat="rejected_today">{{ $reviewStats['rejected_today'] }}</strong></div>
        <div><span class="dash-dot"></span>{{ __('messages.my_decisions') }}<strong data-stat="mine">{{ $reviewStats['mine'] }}</strong></div>
    </div>
</section>

<div class="row g-4 mt-1">
    <div class="col-xl-8">
        <section class="content-card">
            <div class="section-heading">
                <div>
                    <h2>{{ __('messages.review_queue') }}</h2>
                    <p>{{ __('messages.review_queue_list_description') }}</p>
                </div>
                <a class="text-link" href="{{ route('applications.index', ['status' => 'waiting']) }}">{{ __('messages.waiting_queue') }} →</a>
            </div>
            <div class="dash-list">
                @forelse($queue as $application)
                    @php($days = (int) $application->submitted_at->diffInDays(now()))
                    <a @class(["dash-list-item task-item", "is-overdue" => $days >= 3]) href="{{ route('applications.show', $application) }}">
                        <span class="task-age">{{ $days === 0 ? __('messages.today') : __('messages.days_waiting', ['count' => $days]) }}</span>
                        <span class="dash-list-body">
                            <strong>{{ $application->student?->user?->full_name ?? __('messages.profile_unavailable') }}</strong>
                            <small>{{ $application->letterType->name }} · {{ $application->application_number }}</small>
                        </span>
                        <span class="btn btn-sm btn-primary">{{ __('messages.review_request') }} →</span>
                    </a>
                @empty
                    <p class="empty-state">{{ __('messages.queue_empty') }}</p>
                @endforelse
            </div>
        </section>
    </div>
    <div class="col-xl-4 d-flex flex-column gap-4">
        <section class="content-card">
            <div class="section-heading">
                <div>
                    <h2>{{ __('messages.signed_review_title') }} @if($pendingSignedLetterCount > 0)<span class="alert-count align-middle">{{ $pendingSignedLetterCount }}</span>@endif</h2>
                    <p>{{ __('messages.signed_review_description') }}</p>
                </div>
            </div>
            <div class="dash-list">
                @forelse($pendingSignedLetters as $document)
                    <a class="dash-list-item" href="{{ route('applications.show', $document->application) }}">
                        <span class="dash-dot is-waiting"></span>
                        <span class="dash-list-body">
                            <strong>{{ $document->application->student?->user?->full_name ?? __('messages.profile_unavailable') }}</strong>
                            <small>{{ $document->application->application_number }} · {{ $document->uploaded_at->diffForHumans() }}</small>
                        </span>
                        <span class="text-link small">{{ __('messages.check') }} →</span>
                    </a>
                @empty
                    <p class="empty-state">{{ __('messages.signed_review_empty') }}</p>
                @endforelse
            </div>
        </section>
        <section class="content-card flex-grow-1">
            <div class="section-heading">
                <div>
                    <h2>{{ __('messages.my_recent_decisions') }}</h2>
                    <p>{{ __('messages.my_recent_decisions_description') }}</p>
                </div>
            </div>
            <div class="dash-list">
                @forelse($myDecisions->filter->application as $approval)
                    <a class="dash-list-item" href="{{ route('applications.show', $approval->application) }}">
                        <span class="dash-dot is-{{ $approval->decision }}"></span>
                        <span class="dash-list-body">
                            <strong>{{ $approval->application->student?->user?->full_name ?? __('messages.profile_unavailable') }}</strong>
                            <small>{{ __('messages.status_'.$approval->decision) }} · {{ $approval->decided_at?->diffForHumans() }}</small>
                        </span>
                    </a>
                @empty
                    <p class="empty-state">{{ __('messages.no_decisions_yet') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
<div class="text-end mt-3"><small class="stats-refresh-error text-danger me-2" aria-live="polite"></small><button class="btn btn-sm btn-outline-secondary" type="button" data-refresh-stats>{{ __('messages.refresh_summary') }}</button></div>
@endsection
