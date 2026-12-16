@extends('layouts.app')

@section('title', __('messages.application_detail'))

@section('content')
<section class="page-heading d-flex justify-content-between align-items-start application-tracking" data-tracking-url="{{ route('applications.show', $application) }}" data-tracking-message="{{ __('messages.realtime_tracking') }}" data-tracking-error="{{ __('messages.tracking_error') }}">
    <div><span class="eyebrow">{{ __('messages.application_detail') }} · {{ $application->application_number }}</span><h1>{{ __('messages.service_'.$application->letterType->code) }}</h1><p class="text-secondary">{{ __('messages.submitted_at', ['date' => $application->submitted_at->format('d F Y, H:i')]) }}</p><small class="tracking-hint">{{ __('messages.realtime_tracking') }}</small></div>
    <div class="d-flex align-items-center gap-2">
        <span class="status-badge status-{{ $application->status }}" data-live-status>
            <span class="badge-dot"></span>
            {{ __('messages.status_'.$application->status) }}
        </span>
    </div>
</section>
<div class="row g-4">
    <div class="col-lg-7">
        <section class="content-card">
            <div class="section-heading"><div><h2>{{ __('messages.request_info') }}</h2><p>{{ __('messages.provided_data') }}</p></div></div>
            @if(auth()->user()->role !== 'student')
                <div class="detail-line"><span>{{ __('messages.student') }}</span><strong>{{ $application->student?->user?->full_name }}</strong></div>
                <div class="detail-line"><span>{{ __('messages.nim') }}</span><strong>{{ $application->student?->student_number }}</strong></div>
            @endif
            <div class="detail-line"><span>{{ __('messages.letter_type') }}</span><strong>{{ __('messages.service_'.$application->letterType->code) }}</strong></div>
            <div class="detail-line"><span>{{ __('messages.letter_language') }}</span><strong>{{ $application->document_language === 'id' ? __('messages.language_id') : __('messages.language_en') }}</strong></div>
            @foreach($application->letter_details as $key => $value)
                @if($value)
                    <div class="detail-line"><span>{{ __('messages.'.$key) }}</span><strong>{{ $value }}</strong></div>
                @endif
            @endforeach
            @if($application->status === 'approved')
                <div class="official-letter-banner mt-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon green official-doc-icon" style="width: 44px; height: 44px;">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                        </div>
                        <div>
                            <strong class="d-block text-success fw-bold" style="font-size: 13.5px;">{{ __('messages.letter_issued') }}</strong>
                            <small class="text-secondary">{{ __('messages.letter_versions_hint') }}</small>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach(['digital' => 'Digital', 'manual' => 'Manual'] as $version => $label)
                            <div class="d-flex align-items-center justify-content-sm-end gap-2">
                                <small class="text-secondary fw-semibold" style="min-width: 52px;">{{ $label }}</small>
                                <a class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" href="{{ route('applications.pdf', [$application, 'version' => $version, 'stream' => 1]) }}" target="_blank">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    {{ __('messages.preview') }}
                                </a>
                                <a class="btn btn-primary btn-sm text-nowrap btn-download-pdf d-inline-flex align-items-center gap-1" href="{{ route('applications.pdf', [$application, 'version' => $version]) }}">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                    {{ __('messages.download_pdf') }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="signed-letters mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong style="font-size: 13.5px;">{{ __('messages.signed_letter') }}</strong>
                        <small class="text-secondary">{{ __('messages.signed_letter_hint') }}</small>
                    </div>
                    @forelse($application->signedLetters as $document)
                        @php($review = ['pending' => ['waiting', __('messages.review_pending')], 'approved' => ['approved', __('messages.review_approved')], 'rejected' => ['rejected', __('messages.review_rejected')]][$document->review_status])
                        <div class="signed-letter-item">
                            <div class="min-w-0">
                                <span class="fw-semibold d-block text-truncate">{{ $document->original_filename }}</span>
                                <span class="status-badge status-{{ $review[0] }} my-1"><span class="badge-dot"></span>{{ $review[1] }}</span>
                                <small class="text-secondary">{{ number_format($document->file_size_bytes / 1024, 0, ',', '.') }} KB · {{ __('messages.uploaded_by', ['name' => $document->uploader?->full_name ?? __('messages.deleted_user')]) }} · {{ $document->uploaded_at->translatedFormat('d M Y, H:i') }}</small>
                                @if($document->review_status === 'rejected' && $document->review_note)
                                    <small class="d-block text-danger">{{ __('messages.rejection_reason') }}: {{ $document->review_note }}</small>
                                @elseif($document->review_status !== 'pending' && $document->reviewer && $document->reviewer->isNot($document->uploader))
                                    <small class="d-block text-secondary">{{ __('messages.verified_by', ['name' => $document->reviewer->full_name]) }} · {{ $document->reviewed_at?->translatedFormat('d M Y, H:i') }}</small>
                                @endif
                                @if(auth()->user()->isCoordinator() && $document->review_status === 'pending')
                                    <form method="POST" action="{{ route('applications.signed-letters.review', [$application, $document]) }}" class="signed-letter-review mt-2">
                                        @csrf
                                        <label class="visually-hidden" for="review_note_{{ $document->id }}">{{ __('messages.review_note') }}</label>
                                        <input class="form-control form-control-sm" id="review_note_{{ $document->id }}" name="review_note" maxlength="500" placeholder="{{ __('messages.review_note_placeholder') }}">
                                        <button class="btn btn-primary btn-sm" name="decision" value="approved">{{ __('messages.approve') }}</button>
                                        <button class="btn btn-outline-danger btn-sm" name="decision" value="rejected">{{ __('messages.reject') }}</button>
                                    </form>
                                @endif
                            </div>
                            <div class="d-flex gap-2 flex-none">
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('applications.signed-letters.show', [$application, $document]) }}" target="_blank">{{ __('messages.view_download') }}</a>
                                @if($document->canBeDeletedBy(auth()->user()))
                                    <form method="POST" action="{{ route('applications.signed-letters.destroy', [$application, $document]) }}" data-confirm="{{ __('messages.confirm_delete_file', ['name' => $document->original_filename]) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">{{ __('messages.delete') }}</button></form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="small text-secondary mb-2">{{ __(auth()->user()->isCoordinator() ? 'messages.no_signed_file_coordinator' : 'messages.no_signed_file_student') }}</p>
                    @endforelse
                    @error('review_note')<div class="text-danger small">{{ $message }}</div>@enderror
                    @if(auth()->user()->isStudent())
                        <small class="d-block text-secondary mt-2">{{ __('messages.signed_upload_review_hint') }}</small>
                    @endif
                    <form method="POST" action="{{ route('applications.signed-letters.store', $application) }}" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row gap-2 mt-2">
                        @csrf
                        <label class="visually-hidden" for="signed_letter">{{ __('messages.signed_letter_file') }}</label>
                        <input class="form-control form-control-sm" type="file" id="signed_letter" name="signed_letter" accept=".pdf,.jpg,.jpeg,.png" required>
                        <button class="btn btn-primary btn-sm text-nowrap">{{ __('messages.upload') }}</button>
                    </form>
                    <small class="text-secondary">{{ __('messages.signed_file_rules') }}</small>
                    @error('signed_letter')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            @endif
            @if(auth()->user()->role === 'student' && $application->status === 'waiting')
                <div class="d-flex gap-2 mt-4">
                    <a class="btn btn-outline-primary" href="{{ route('applications.edit', $application) }}">{{ __('messages.edit') }}</a>
                    <form method="POST" action="{{ route('applications.destroy', $application) }}" data-confirm="{{ __('messages.confirm_delete_application') }}">@csrf @method('DELETE')<button class="btn btn-outline-danger">{{ __('messages.delete') }}</button></form>
                </div>
            @endif
        </section>
        @if(auth()->user()->isCoordinator() && $application->status === 'waiting')
            <section class="content-card mt-4">
                <div class="section-heading"><div><h2>{{ __('messages.review_request') }}</h2><p>{{ __('messages.review_description') }}</p></div></div>
                <form method="POST" action="{{ route('applications.review', $application) }}" class="row g-3" data-json-form data-json-method="POST">
                    @csrf
                    <div class="col-md-5"><label class="form-label" for="decision">{{ __('messages.decision') }}</label><select class="form-select" id="decision" name="decision" required><option value="approved">{{ __('messages.accept') }}</option><option value="rejected">{{ __('messages.decline') }}</option></select></div>
                    <div class="col-12"><label class="form-label" for="note">{{ __('messages.note') }}</label><textarea class="form-control" id="note" name="note" rows="3" required>{{ old('note') }}</textarea>@error('note')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                    <div class="col-12"><button class="btn btn-primary">{{ __('messages.save_decision') }}</button></div>
                </form>
            </section>
        @endif
    </div>
    <div class="col-lg-5">
        <section class="content-card">
            <div class="section-heading"><div><h2>{{ __('messages.request_history') }}</h2><p>{{ __('messages.request_history_description') }}</p></div></div>
            <div class="timeline" data-status-history>
                @forelse($application->timeline() as $history)
                    <div class="timeline-item is-{{ $history->tone }}"><span class="timeline-dot"></span><strong>{{ $history->label }}</strong><small>{{ $history->changed_at->format('d M Y, H:i') }} · {{ $history->changedBy?->full_name ?? 'System' }}</small>@if($history->note)<p>{{ $history->note }}</p>@endif</div>
                @empty
                    <p class="empty-state">{{ __('messages.no_history') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
