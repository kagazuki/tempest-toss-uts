@extends('layouts.app')

@section('title', __('messages.applications'))

@section('content')
@php
    $isCoordinator = auth()->user()->isCoordinator();
@endphp
<section class="page-heading">
    <div><span class="eyebrow">{{ __('messages.eyebrow') }}</span><h1>{{ __($isCoordinator ? 'messages.all_requests' : 'messages.my_requests') }}</h1><p class="text-secondary">{{ __($isCoordinator ? 'messages.coordinator_requests_description' : 'messages.my_requests_description') }}</p></div>
</section>

@if($isCoordinator)
    @php
        $activeTab = request('signed') === 'pending' ? 'signed' : (in_array(request('status'), ['waiting', 'approved', 'rejected'], true) ? request('status') : 'all');
        $tabs = [
            'waiting' => [__('messages.needs_review'), ['status' => 'waiting']],
            'signed' => [__('messages.files_to_check'), ['signed' => 'pending']],
            'approved' => [__('messages.status_approved'), ['status' => 'approved']],
            'rejected' => [__('messages.status_rejected'), ['status' => 'rejected']],
            'all' => [__('messages.all_requests'), []],
        ];
    @endphp
    <nav class="queue-tabs mb-3" aria-label="{{ __('messages.filter_status') }}">
        @foreach($tabs as $key => [$label, $params])
            <a @class(['queue-tab', 'active' => $activeTab === $key]) href="{{ route('applications.index', $params) }}" @if($activeTab === $key) aria-current="page" @endif>
                {{ $label }}<span @class(['queue-count', 'is-alert' => $key === 'signed' && $tabCounts['signed'] > 0])>{{ $tabCounts[$key] }}</span>
            </a>
        @endforeach
    </nav>
@endif

@if(auth()->user()->role === 'student' && auth()->user()->student?->academic_status === 'active')
    <section class="content-card mb-4">
        <div class="section-heading"><div><h2>{{ __('messages.start_request') }}</h2><p>{{ __('messages.choose_type') }}</p></div></div>
        <div class="type-chips">
            @foreach($letterTypes as $type)
                <a class="type-chip" href="{{ route('applications.create', $type) }}">{{ $type->name }} <span>+</span></a>
            @endforeach
        </div>
    </section>
@endif

<section class="content-card">
    <form class="filter-row mb-3" method="GET" action="{{ route('applications.index') }}">
        <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('messages.search_application') }}">
        @if($isCoordinator)
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        @else
            <select class="form-select" name="status" aria-label="{{ __('messages.filter_status') }}">
                <option value="">{{ __('messages.all_statuses') }}</option>
                @foreach(['waiting', 'approved', 'rejected', 'cancelled'] as $value)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ __('messages.status_'.$value) }}</option>
                @endforeach
            </select>
        @endif
        @if(request('signed') === 'pending')<input type="hidden" name="signed" value="pending">@endif
        <button class="btn btn-outline-primary">{{ __('messages.apply_filter') }}</button>
    </form>
    <div class="table-responsive">
        <table class="table app-table align-middle">
            <thead><tr><th>{{ __('messages.number') }}</th>@if(auth()->user()->role !== 'student')<th>{{ __('messages.student') }}</th>@endif<th>{{ __('messages.letter_type') }}</th><th>{{ __('messages.submitted') }}</th><th>{{ __('messages.status') }}</th><th>{{ __('messages.action') }}</th></tr></thead>
            <tbody>
            @forelse($applications as $application)
                @php
                    $flagUpload = auth()->user()->isCoordinator() && $application->pending_signed_count > 0;
                @endphp
                <tr @class(['row-flagged' => $flagUpload])>
                    <td class="fw-semibold">{{ $application->application_number }}</td>
                    @if(auth()->user()->role !== 'student')<td>{{ $application->student?->user?->full_name ?? __('messages.profile_unavailable') }}</td>@endif
                    <td>{{ __('messages.service_'.$application->letterType->code) }}</td><td>{{ $application->submitted_at->format('d M Y') }}</td>
                    <td><span class="status-badge status-{{ $application->status }}"><span class="badge-dot"></span>{{ __('messages.status_'.$application->status) }}</span>@if($flagUpload)<span class="upload-flag ms-1" title="{{ __('messages.signed_pending_title') }}">{{ __('messages.new_file') }} · {{ $application->pending_signed_count }}</span>@endif</td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('applications.show', $application) }}">{{ __('messages.detail') }} →</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">{{ __('messages.no_matching_requests') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $applications->links() }}
</section>
@endsection
