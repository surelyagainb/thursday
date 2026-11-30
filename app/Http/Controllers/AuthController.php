<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Support\PasswordPolicy;
use Illuminate\Validation\Rule;

/** Sign in and sign out for every role. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'identity' => ['required', 'string', 'max:190'],
            'password' => ['required'],
        ], [
            'identity.required' => 'Citizens should enter their registered email. Municipal staff may use their username, email, or mobile number.',
            'password.required' => 'Please enter your password.',
        ]);

        $identity = trim($credentials['identity']);
        $user = User::where(function ($query) use ($identity) {
            $query->where(function ($citizenQuery) use ($identity) {
                $citizenQuery->where('role', 'citizen')
                    ->whereRaw('LOWER(email) = ?', [strtolower($identity)]);
            })->orWhere(function ($staffQuery) use ($identity) {
                $staffQuery->whereIn('role', ['sb_member', 'admin'])
                    ->where(function ($identityQuery) use ($identity) {
                        $identityQuery->where('username', $identity)
                            ->orWhereRaw('LOWER(email) = ?', [strtolower($identity)])
                            ->orWhere('mobile', $identity);
                    });
            });
        })
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('identity', 'remember'))
                ->withErrors([
                    'identity' => 'The account or password is incorrect.',
                ]);
        }

        if (! in_array($user->role, ['citizen', 'sb_member', 'admin'], true)) {
            return back()
                ->withInput($request->only('identity', 'remember'))
                ->withErrors([
                    'identity' => 'The account or password is incorrect.',
                ]);
        }

        if ($user->role === 'citizen' && ! $user->is_victoria_masterlist) {
            return back()
                ->withInput($request->only('identity', 'remember'))
                ->withErrors([
                    'identity' => 'The account or password is incorrect.',
                ]);
        }

        if ($user->status !== 'active' || ! $user->is_active) {
            return back()
                ->withInput($request->only('identity', 'remember'))
                ->withErrors([
                    'identity' => 'Your account is not active. Please contact the Municipal Hall.',
                ]);
        }

        $request->session()->forget(['staff_verification_user_id', 'password_reset']);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditLogger::activity('Signed in', 'Password', $user);

        if ($user->must_change_password) {
            return redirect()->route('password.force');
        }

        return $this->redirectToOwnArea($request, $user);
    }

    public function loginWithCitizenOtp(Request $request, EmailOtpService $emailOtpService)
    {
        $request->merge([
            'otp' => preg_replace('/\D+/', '', (string) $request->input('otp', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $data = $request->validate([
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::exists('users', 'email')->where(fn ($query) => $query
                    ->where('role', 'citizen')
                    ->whereNull('deleted_at')),
            ],
            'otp' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Please enter the email address linked to your citizen account.',
            'email.email' => 'Please enter a valid email address.',
            'email.exists' => 'That email is not registered to a citizen account.',
            'otp.required' => 'Please enter the 6-digit activation code.',
            'otp.digits' => 'The activation code must be 6 digits.',
        ]);

        $email = $data['email'];
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'citizen')
            ->where('is_victoria_masterlist', true)
            ->where('is_active', false)
            ->where('status', 'pending')
            ->first();

        if (! $user || ! $emailOtpService->verify($user->email, 'citizen_activation', $data['otp'])) {
            return back()
                ->withInput(['email' => $email])
                ->withErrors([
                    'otp' => 'The activation code is incorrect or expired. Please request a new code.',
                ]);
        }

        $user->forceFill([
            'is_active' => true,
            'status' => 'active',
            'verified_at' => now(),
            'email_verified_at' => now(),
            'last_login_at' => now(),
            'must_change_password' => true,
        ])->save();

        $request->session()->forget(['staff_verification_user_id', 'password_reset', 'citizen_otp_identity']);
        $request->session()->regenerate();
        Auth::login($user);
        $request->session()->regenerate();

        AuditLogger::security('Citizen account activated', 'Email OTP verification', $user);
        AuditLogger::activity('Signed in', 'Email OTP (account activation)', $user);

        if ($user->must_change_password) {
            return redirect()->route('password.force');
        }

        return $this->redirectToOwnArea($request, $user);
    }

    /** Citizen · 02 Required password change screen. */
    public function showForcePasswordChange(Request $request)
    {
        $user = $request->user();
        if (! $user->must_change_password) {
            return redirect()->route($user->homeRoute());
        }

        return view('auth.force-password', ['user' => $user]);
    }

    /** Citizen · 02 Save new permanent password. */
    public function updateForcePasswordChange(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
        ], [
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Choose a new password different from your current one.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        AuditLogger::security('Password changed', 'Required first-sign-in password setup', $user);

        return redirect()
            ->route($user->homeRoute())
            ->with('status', 'Your new password has been saved.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditLogger::activity('Signed out', 'Account security');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('logged_out', true);
    }

    private function redirectToOwnArea(Request $request, User $user)
    {
        $intended = $request->session()->pull('url.intended');

        if ($intended) {
            $path = (string) parse_url($intended, PHP_URL_PATH);
            $inAdmin = str_starts_with($path, '/admin');
            $inStaff = str_starts_with($path, '/staff');

            $ownArea = match (true) {
                $user->isAdmin() => $inAdmin,
                $user->isSbMember() => $inStaff,
                default => ! $inAdmin && ! $inStaff,
            };

            if ($ownArea) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route($user->homeRoute());
    }
}