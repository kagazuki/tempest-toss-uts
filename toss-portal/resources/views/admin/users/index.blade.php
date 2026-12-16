@extends('layouts.app')

@section('title', __('messages.users'))

@section('content')
<section class="page-heading d-flex justify-content-between align-items-center">
    <div><span class="eyebrow">{{ __('messages.management') }}</span><h1>{{ __('messages.user_management') }}</h1><p class="text-secondary">{{ __('messages.user_management_description') }}</p></div>
    <a class="btn btn-primary" href="{{ route('admin.users.create') }}">{{ __('messages.add_user') }} +</a>
</section>
<section class="content-card">
    <form class="filter-row mb-3" method="GET" action="{{ route('admin.users.index') }}">
        <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('messages.search_user') }}">
        <select class="form-select" name="role" aria-label="{{ __('messages.role') }}">
            <option value="">{{ __('messages.all_roles') }}</option>
            @foreach($roles as $role)
                <option value="{{ $role }}" @selected(request('role') === $role)>{{ \App\Models\User::roleLabelFor($role) }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">{{ __('messages.apply_filter') }}</button>
    </form>
    <div class="table-responsive"><table class="table app-table align-middle">
        <thead><tr><th>{{ __('messages.full_name') }}</th><th>{{ __('messages.email') }}</th><th>{{ __('messages.role') }}</th><th>{{ __('messages.student_data') }}</th><th>{{ __('messages.access') }}</th><th>{{ __('messages.action') }}</th></tr></thead>
        <tbody>
        @forelse($users as $user)
            <tr>
                <td class="fw-semibold">{{ $user->full_name }}</td><td>{{ $user->email }}</td>
                <td><span class="role-badge">{{ $user->roleLabel() }}</span></td>
                <td>{{ $user->student?->student_number ?? ($user->staff_number ? __('messages.nip').' '.$user->staff_number : '—') }}<small class="d-block text-secondary">{{ $user->student?->studyProgram?->program_name }}</small></td>
                <td>{{ $user->is_active ? __('messages.active') : __('messages.inactive') }}</td>
                <td><div class="d-flex gap-2"><a class="text-link" href="{{ route('admin.users.edit', $user) }}">{{ __('messages.edit') }}</a>
                    @if(!$user->is(auth()->user()))
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="{{ __('messages.confirm_delete_user', ['name' => $user->full_name]) }}">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0">{{ __('messages.delete') }}</button></form>
                    @endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty-state">{{ __('messages.no_users') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $users->links() }}
</section>
@endsection
