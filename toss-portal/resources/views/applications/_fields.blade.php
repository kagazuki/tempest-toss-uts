@php
    $values = $application?->letter_details ?? [];
    $fields = [
        'course' => [['course_code', 'course_code', 'text'], ['course_name', 'course_name', 'text'], ['class_name', 'class_name', 'text'], ['semester', 'semester', 'text'], ['purpose_description', 'purpose_description', 'textarea']],
        'active' => [['purpose', 'purpose', 'text'], ['purpose_description', 'purpose_description', 'textarea']],
        'research' => [['research_type', 'research_type', 'text'], ['research_title', 'research_title', 'text'], ['institution_name', 'institution_name', 'text'], ['purpose_description', 'purpose_description', 'textarea']],
        'internship' => [['company_name', 'company_name', 'text'], ['position_name', 'position_name', 'text'], ['start_date', 'start_date', 'date'], ['end_date', 'end_date', 'date'], ['purpose_description', 'purpose_description', 'textarea']],
        'dispensation' => [['purpose', 'purpose', 'text'], ['event_name', 'event_name', 'text'], ['start_date', 'start_date', 'date'], ['end_date', 'end_date', 'date'], ['purpose_description', 'purpose_description', 'textarea']],
        'scholarship' => [['scholarship_name', 'scholarship_name', 'text'], ['provider_name', 'provider_name', 'text'], ['scholarship_period', 'scholarship_period', 'text'], ['purpose_description', 'purpose_description', 'textarea']],
        'good_conduct' => [['purpose', 'purpose', 'text'], ['purpose_description', 'purpose_description', 'textarea']],
        'competition' => [['competition_name', 'competition_name', 'text'], ['organizer_name', 'organizer_name', 'text'], ['competition_level', 'competition_level', 'text'], ['start_date', 'start_date', 'date'], ['end_date', 'end_date', 'date'], ['purpose_description', 'purpose_description', 'textarea']],
    ];
@endphp
<div class="col-md-6"><label class="form-label" for="document_language">{{ __('messages.letter_language') }}</label><select class="form-select @error('document_language') is-invalid @enderror" name="document_language" id="document_language" required><option value="id" @selected(old('document_language', $application?->document_language ?? 'id') === 'id')>{{ __('messages.language_id') }}</option><option value="en" @selected(old('document_language', $application?->document_language) === 'en')>{{ __('messages.language_en') }}</option></select>@error('document_language')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
@foreach($fields[$type] as [$name, $labelKey, $kind])
    <div class="{{ $kind === 'textarea' ? 'col-12' : 'col-md-6' }}">
        <label class="form-label" for="{{ $name }}">{{ __('messages.'.$labelKey) }}</label>
        @if($kind === 'textarea')
            <textarea class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" rows="3">{{ old($name, data_get($values, $name)) }}</textarea>
        @else
            <input class="form-control @error($name) is-invalid @enderror" type="{{ $kind }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, data_get($values, $name)) }}" @if(in_array($name, ['course_code','course_name','research_type','research_title','company_name','purpose','scholarship_name','competition_name'], true)) required @endif>
        @endif
        @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endforeach
