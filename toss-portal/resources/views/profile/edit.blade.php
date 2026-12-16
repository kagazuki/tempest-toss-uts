@extends('layouts.app')

@section('title', __('messages.edit_profile'))

@section('content')
<section class="page-heading">
    <div>
        <span class="eyebrow">{{ __('messages.eyebrow') }}</span>
        <h1>{{ __('messages.edit_profile') }}</h1>
        <p class="text-secondary">{{ __('messages.profile_description') }}</p>
    </div>
</section>

<div class="row g-4">
    <div class="col-lg-4">
        <section class="content-card text-center mb-4">
            <div class="profile-avatar-circle mx-auto mb-3">
                {{ strtoupper(substr($user->full_name, 0, 1)) }}{{ strtoupper(substr(strrchr($user->full_name, ' ') ?: $user->full_name, 1, 1)) }}
            </div>
            <h2 class="h5 fw-bold mb-1" style="color: var(--navy);">{{ $user->full_name }}</h2>
            <p class="text-secondary small mb-2">{{ $user->email }}</p>
            <div>
                <span class="role-badge">
                    {{ $user->roleLabel() }}
                </span>
            </div>
            <hr class="my-3" style="border-color: var(--line);">
            <div class="text-start small">
                @if($user->staff_number)
                    <div class="detail-line py-2">
                        <span>{{ __('messages.nip') }}</span>
                        <strong>{{ $user->staff_number }}</strong>
                    </div>
                @endif
                <div class="detail-line py-2">
                    <span>{{ __('messages.phone_number') }}</span>
                    <strong>{{ $user->phone_number ?: '-' }}</strong>
                </div>
                <div class="detail-line py-2">
                    <span>{{ __('messages.status') }}</span>
                    <strong class="text-success">{{ __('messages.active') }}</strong>
                </div>
                <div class="detail-line py-2 border-0">
                    <span>{{ __('messages.joined') }}</span>
                    <strong>{{ $user->created_at->format('d M Y') }}</strong>
                </div>
            </div>
        </section>

        @if($user->student)
            <section class="content-card">
                <div class="section-heading mb-3">
                    <div>
                        <h2>{{ __('messages.student_academic_card') }}</h2>
                        <p class="small">{{ __('messages.student_academic_hint') }}</p>
                    </div>
                </div>
                <div class="detail-line py-2">
                    <span>{{ __('messages.nim') }}</span>
                    <strong>{{ $user->student->student_number }}</strong>
                </div>
                <div class="detail-line py-2">
                    <span>{{ __('messages.study_program') }}</span>
                    <strong>{{ $user->student->studyProgram?->program_name }}</strong>
                </div>
                <div class="detail-line py-2">
                    <span>{{ __('messages.faculty') }}</span>
                    <strong>{{ $user->student->studyProgram?->faculty_name }}</strong>
                </div>
                <div class="detail-line py-2">
                    <span>{{ __('messages.academic_status') }}</span>
                    <strong>{{ __(['active' => 'messages.active', 'inactive' => 'messages.inactive', 'alumni' => 'messages.academic_alumni', 'leave' => 'messages.academic_leave'][$user->student->academic_status] ?? $user->student->academic_status) }}</strong>
                </div>
                <div class="detail-line py-2 border-0">
                    <span>{{ __('messages.enrollment_year') }}</span>
                    <strong>{{ $user->student->enrollment_year ?: '-' }}</strong>
                </div>
            </section>
        @endif
    </div>
    <div class="col-lg-8">
        <section class="content-card">
            @if(session('success'))
                <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if(isset($errors) && $errors->any())
                <div class="alert alert-danger mb-4" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="vstack gap-4">
                @csrf
                @method('PUT')
                <div>
                    <div class="section-heading mb-3">
                        <div>
                            <h2>{{ __('messages.personal_info') }}</h2>
                            <p class="small">{{ __('messages.personal_info_hint') }}</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label" for="full_name">{{ __('messages.full_name') }} <span class="text-danger">*</span></label>
                            <input class="form-control @error('full_name') is-invalid @enderror" id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}" maxlength="150" required>
                            @error('full_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">{{ __('messages.email') }} <span class="text-danger">*</span></label>
                            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="254" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if($user->isStudent())<small class="text-secondary">{{ __('messages.email_hint') }}</small>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone_number">{{ __('messages.phone_number') }}</label>
                            <input class="form-control @error('phone_number') is-invalid @enderror" id="phone_number" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" placeholder="08xxxxxxxxxx" maxlength="25">
                            @error('phone_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if($user->isStudent())<small class="text-secondary">{{ __('messages.phone_hint') }}</small>@endif
                        </div>
                    </div>
                </div>

                <hr class="my-2" style="border-color: var(--line);">
                <div>
                    <div class="section-heading mb-3">
                        <div>
                            <h2>{{ __('messages.security_info') }}</h2>
                            <p class="small">{{ __('messages.leave_password_blank') }}</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label" for="current_password">{{ __('messages.current_password') }}</label>
                            <input class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" type="password" autocomplete="current-password" placeholder="{{ __('messages.current_password_hint') }}">
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">{{ __('messages.new_password') }}</label>
                            <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="{{ __('messages.password_min_hint') }}">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirmation">{{ __('messages.confirm_password') }}</label>
                            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="{{ __('messages.password_repeat_hint') }}">
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 pt-2">
                    <button type="submit" class="btn btn-primary px-4">
                        {{ __('messages.save_changes') }}
                    </button>
                    <a class="btn btn-light" href="{{ route('dashboard') }}">
                        {{ __('messages.cancel') }}
                    </a>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
