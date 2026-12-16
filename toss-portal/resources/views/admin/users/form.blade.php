@extends('layouts.app')

@section('title', $editing ? __('messages.edit_user') : __('messages.add_user'))

@section('content')
<section class="page-heading"><div><span class="eyebrow">{{ __('messages.management') }}</span><h1>{{ $editing ? __('messages.edit_user') : __('messages.add_user') }}</h1><p class="text-secondary">{{ __('messages.user_management_description') }}</p></div></section>
<section class="content-card form-card">
    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="row g-3" data-user-form>
        @csrf
        @if($editing) @method('PUT') @endif
        <div class="col-md-6"><label class="form-label" for="full_name">{{ __('messages.full_name') }}</label><input class="form-control" id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}" maxlength="150" required>@error('full_name')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="email">{{ __('messages.email') }}</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>@error('email')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="phone_number">{{ __('messages.phone_number') }}</label><input class="form-control" id="phone_number" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" placeholder="081234567890">@error('phone_number')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="role">{{ __('messages.role') }}</label><select class="form-select" id="role" name="role" required>@foreach($roles as $role)<option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ \App\Models\User::roleLabelFor($role) }}</option>@endforeach</select><small class="text-secondary d-block mt-1">{{ __('messages.role_hint') }}</small>@error('role')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="password">{{ __('messages.password') }} {{ $editing ? __('messages.password_keep_hint') : '' }}</label><input class="form-control" id="password" name="password" type="password" {{ $editing ? '' : 'required' }} minlength="8" autocomplete="new-password">@error('password')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        <div class="col-md-6 staff-fields" @if(old('role', $user->role ?? 'student') === 'student') hidden @endif><label class="form-label" for="staff_number">{{ __('messages.nip') }}</label><input class="form-control" id="staff_number" name="staff_number" value="{{ old('staff_number', $user->staff_number) }}" maxlength="30"><small class="text-secondary">{{ __('messages.nip_hint') }}</small>@error('staff_number')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        <div class="col-12 student-fields" @if(old('role', $user->role) !== 'student') hidden @endif>
            <div class="row g-3 mt-0">
                <div class="col-md-6"><label class="form-label" for="student_number">{{ __('messages.nim') }}</label><input class="form-control" id="student_number" name="student_number" value="{{ old('student_number', $user->student?->student_number) }}" data-student-required></div>
                <div class="col-md-6"><label class="form-label" for="study_program_id">{{ __('messages.study_program') }}</label><select class="form-select" id="study_program_id" name="study_program_id" data-student-required><option value="">—</option>@foreach($programs as $program)<option value="{{ $program->id }}" @selected((string) old('study_program_id', $user->student?->study_program_id) === (string) $program->id)>{{ $program->program_name }} · {{ $program->campus_name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="academic_status">{{ __('messages.academic_status') }}</label><select class="form-select" id="academic_status" name="academic_status" data-student-required><option value="active" @selected(old('academic_status', $user->student?->academic_status) === 'active')>{{ __('messages.active') }}</option><option value="inactive" @selected(old('academic_status', $user->student?->academic_status) === 'inactive')>{{ __('messages.inactive') }}</option><option value="alumni" @selected(old('academic_status', $user->student?->academic_status) === 'alumni')>{{ __('messages.academic_alumni') }}</option><option value="leave" @selected(old('academic_status', $user->student?->academic_status) === 'leave')>{{ __('messages.academic_leave') }}</option></select></div>
                <div class="col-md-6"><label class="form-label" for="enrollment_year">{{ __('messages.enrollment_year') }}</label><input class="form-control" id="enrollment_year" name="enrollment_year" type="number" min="2000" max="2100" value="{{ old('enrollment_year', $user->student?->enrollment_year) }}"></div>
            </div>
        </div>
        <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->exists ? $user->is_active : true))><span class="form-check-label">{{ __('messages.account_active') }}</span></label>@error('is_active')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        @if($errors->any())<div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->first() }}</div></div>@endif
        <div class="col-12 d-flex gap-2 mt-4"><button class="btn btn-primary">{{ $editing ? __('messages.save_changes') : __('messages.create_user') }}</button><a class="btn btn-light" href="{{ route('admin.users.index') }}">{{ __('messages.cancel') }}</a></div>
    </form>
</section>
@endsection
