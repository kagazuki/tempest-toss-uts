@extends('layouts.app')

@section('title', __('messages.edit_application'))

@section('content')
<section class="page-heading"><div><span class="eyebrow">{{ __('messages.edit') }}</span><h1>{{ __('messages.service_'.$application->letterType->code) }}</h1><p class="text-secondary">{{ __('messages.request_number') }} {{ $application->application_number }}</p></div></section>
<section class="content-card form-card">
    <form method="POST" action="{{ route('applications.update', $application) }}" class="row g-3" data-json-form data-json-method="PUT">
        @csrf @method('PUT')
        @include('applications._fields', ['type' => $application->letterType->code, 'application' => $application])
        <div class="col-12 d-flex gap-2 mt-4"><button class="btn btn-primary">{{ __('messages.save_changes') }}</button><a class="btn btn-light" href="{{ route('applications.show', $application) }}">{{ __('messages.cancel') }}</a></div>
    </form>
</section>
@endsection
