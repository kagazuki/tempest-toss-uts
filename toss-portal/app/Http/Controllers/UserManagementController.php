<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('student.studyProgram');

        if ($request->filled('role') && in_array($request->role, User::ROLES, true)) {
            $query->where('role', $request->role);
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('full_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('staff_number', 'like', $term)
                    ->orWhereHas('student', fn ($student) => $student->where('student_number', 'like', $term));
            });
        }

        return view('admin.users.index', [
            'users' => $query->orderBy('full_name')->paginate(15)->withQueryString(),
            'roles' => User::ROLES,
        ]);
    }

    public function create(Request $request): View
    {
        $role = in_array($request->query('role'), User::ROLES, true) ? $request->query('role') : User::ROLE_STUDENT;

        return view('admin.users.form', [
            'user' => new User(['role' => $role, 'is_active' => true]),
            'programs' => StudyProgram::orderBy('program_name')->get(),
            'roles' => User::ROLES,
            'editing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'] ?? null,
                'staff_number' => $validated['role'] === User::ROLE_STUDENT ? null : ($validated['staff_number'] ?? null),
                'password' => $validated['password'],
                'role' => $validated['role'],
                'is_active' => isset($validated['is_active']),
            ]);
            if ($user->isStudent()) {
                $this->syncStudentProfile($user, $validated);
            }
        });

        return redirect()->route('admin.users.index')->with('success', __('messages.user_created'));
    }

    public function edit(User $user): View
    {
        $user->load('student');

        return view('admin.users.form', [
            'user' => $user,
            'programs' => StudyProgram::orderBy('program_name')->get(),
            'roles' => User::ROLES,
            'editing' => true,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate($this->rules($user));
        if ($user->is($request->user()) && ! isset($validated['is_active'])) {
            return back()->withInput()->withErrors(['is_active' => __('messages.cannot_deactivate_self')]);
        }
        if ($user->is($request->user()) && $validated['role'] !== User::ROLE_ADMIN) {
            return back()->withInput()->withErrors(['role' => __('messages.cannot_demote_self')]);
        }
        $losesAdminAccess = $user->isAdmin() && $user->is_active
            && ($validated['role'] !== User::ROLE_ADMIN || ! isset($validated['is_active']));
        if ($losesAdminAccess && $this->activeAdminCount() <= 1) {
            return back()->withInput()->withErrors(['role' => __('messages.last_admin')]);
        }
        if ($validated['role'] !== User::ROLE_STUDENT && $user->student?->applications()->exists()) {
            return back()->withInput()->withErrors(['role' => __('messages.role_locked_has_applications')]);
        }

        DB::transaction(function () use ($user, $validated) {
            $attributes = [
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'] ?? null,
                'staff_number' => $validated['role'] === User::ROLE_STUDENT ? null : ($validated['staff_number'] ?? null),
                'role' => $validated['role'],
                'is_active' => isset($validated['is_active']),
            ];
            if (! empty($validated['password'])) {
                $attributes['password'] = $validated['password'];
            }
            $user->update($attributes);

            if ($validated['role'] === 'student') {
                $this->syncStudentProfile($user, $validated);
            } elseif ($user->student) {
                $user->student->delete();
            }
        });

        return redirect()->route('admin.users.index')->with('success', __('messages.user_updated'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $blocked = match (true) {
            $user->is($request->user()) => 'cannot_delete_self',
            $user->isAdmin() && $user->is_active && $this->activeAdminCount() <= 1 => 'last_admin',
            (bool) $user->student?->applications()->exists() => 'user_has_applications',
            $user->approvals()->exists() => 'user_has_approvals',
            default => null,
        };
        if ($blocked) {
            return back()->withErrors(['message' => __('messages.'.$blocked)]);
        }

        DB::transaction(function () use ($user) {
            $user->student?->delete();
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('success', __('messages.user_deleted'));
    }

    private function activeAdminCount(): int
    {
        return User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count();
    }

    private function syncStudentProfile(User $user, array $data): void
    {
        Student::updateOrCreate(
            ['user_id' => $user->id],
            [
                'study_program_id' => $data['study_program_id'],
                'student_number' => $data['student_number'],
                'academic_status' => $data['academic_status'],
                'enrollment_year' => ($data['enrollment_year'] ?? null) ?: null,
            ]
        );
    }

    private function rules(?User $user = null): array
    {
        $rules = [
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(User::ROLES)],
            'is_active' => ['nullable', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'staff_number' => ['nullable', 'string', 'max:30', Rule::unique('users', 'staff_number')->ignore($user?->id), Rule::unique('students', 'student_number')],
            'student_number' => ['required_if:role,student', 'nullable', 'string', 'max:30', Rule::unique('users', 'staff_number'), Rule::unique('students', 'student_number')->ignore($user?->student?->id)],
            'study_program_id' => ['required_if:role,student', 'nullable', 'exists:study_programs,id'],
            'academic_status' => ['required_if:role,student', 'nullable', Rule::in(['active', 'inactive', 'alumni', 'leave'])],
            'enrollment_year' => ['nullable', 'integer', 'between:2000,2100'],
        ];

        return $rules;
    }
}
