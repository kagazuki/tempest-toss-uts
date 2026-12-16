<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('messages.login_failed')])->onlyInput('email');
        }

        if (! $request->user()->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => __('messages.account_disabled')])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function ssoCreate(): View
    {
        // Akun SSO tersimpan = akun aktif yang bisa langsung dipilih (mode demo, tanpa kata sandi).
        $savedAccounts = User::with('student')->where('is_active', true)
            ->orderByRaw("FIELD(role, 'student', 'coordinator', 'admin')")->orderBy('full_name')->get();

        return view('auth.sso', compact('savedAccounts'));
    }

    public function ssoStore(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('sso', [
            'sso_id' => ['required', 'string', 'max:30'],
            'sso_password' => ['required', 'string'],
        ]);
        $id = trim($validated['sso_id']);

        $user = User::query()
            ->where('staff_number', $id)
            ->orWhereHas('student', fn ($student) => $student->where('student_number', $id))
            ->first();

        if (! $user || ! Hash::check($validated['sso_password'], $user->password)) {
            return back()->withErrors(['sso_id' => __('messages.sso_id_failed')], 'sso')->onlyInput('sso_id');
        }
        if (! $user->is_active) {
            return back()->withErrors(['sso_id' => __('messages.account_disabled')], 'sso')->onlyInput('sso_id');
        }

        return $this->loginAndRedirect($request, $user);
    }

    public function ssoSaved(Request $request, User $user): RedirectResponse
    {
        if (! $user->is_active) {
            return redirect()->route('login.sso')->withErrors(['sso_id' => __('messages.account_disabled')], 'sso');
        }

        return $this->loginAndRedirect($request, $user);
    }

    private function loginAndRedirect(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
