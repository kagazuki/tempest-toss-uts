@extends('layouts.app')

@section('title', __('messages.new_request'))

@section('content')
<section class="page-heading"><div><span class="eyebrow">{{ __('messages.new_request') }}</span><h1>{{ __('messages.service_'.$letterType->code) }}</h1><p class="text-secondary">{{ __('messages.request_guidance') }}</p></div></section>
<section class="content-card form-card">
    <form method="POST" action="{{ route('applications.store', $letterType) }}" class="row g-3" data-json-form data-json-method="POST">
        @csrf
        @include('applications._fields', ['type' => $letterType->code, 'application' => null])
        <div class="col-12 d-flex gap-2 mt-4">
            <button class="btn btn-primary">{{ __('messages.submit_request') }}</button>
            <a class="btn btn-light" href="{{ route('applications.index') }}">{{ __('messages.cancel') }}</a>
        </div>
    </form>
</section>
@endsection
