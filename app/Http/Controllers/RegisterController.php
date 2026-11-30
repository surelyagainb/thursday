<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use App\Support\PasswordPolicy;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Provides citizen masterlist guidance and handles municipal staff registration. */
class RegisterController extends Controller
{
    /** Citizen accounts are provisioned by Municipal Hall from the Victoria masterlist. */
    public function show()
    {
        return $this->redirectToCitizenMasterlist();
    }

    public function store()
    {
        return $this->redirectToCitizenMasterlist();
    }

    public function showCitizenActivation()
    {
        return view('auth.citizen-activate');
    }

    public function sendCitizenActivationCode(Request $request, EmailOtpService $emailOtpService)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);

        $data = $request->validate([
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::exists('users', 'email')->where(fn ($query) => $query
                    ->where('role', 'citizen')
                    ->whereNull('deleted_at')),
            ],
        ], [
            'email.required' => 'Please enter the email address linked to your citizen account.',
            'email.email' => 'Please enter a valid email address.',
            'email.exists' => 'That email is not registered to a citizen account.',
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'citizen')
            ->where('is_victoria_masterlist', true)
            ->where('is_active', false)
            ->where('status', 'pending')
            ->first();

        if ($user) {
            try {
                $emailOtpService->send($user->email, 'citizen_activation');
            } catch (ValidationException $exception) {
                $message = $exception->errors()['otp'][0] ?? 'The activation email could not be sent.';

                return back()->withInput()->withErrors(['email' => $message]);
            }
        }

        $redirect = redirect()->route('login')->with(
            'status',
            'If that email belongs to a citizen account awaiting activation, a sign-in code has been sent.'
        );

        $redirect->with('citizen_otp_identity', $email);

        return $redirect;
    }

    /** Staff · 01 Register */
    public function showStaff()
    {
        return view('auth.staff-register');
    }

    /** Staff · 01 Submit registration and send an email verification code */
    public function storeStaff(Request $request, EmailOtpService $emailOtpService)
    {
        $data = $request->validate([
            'first_name'  => ['required', 'string', 'max:80'],
            'last_name'   => ['required', 'string', 'max:80'],
            'email'       => ['required', 'email', 'max:190', 'unique:users,email'],
            'employee_id' => ['required', 'string', 'max:60', 'unique:users,employee_id'],
            'password'    => ['required', PasswordPolicy::rule()],
            'terms'       => ['accepted'],
        ], [
            'password.min'   => 'Use at least 8 characters.',
            'terms.accepted' => 'You must agree to the Terms of use and Privacy policy.',
            'employee_id.unique' => 'Invalid Government ID.',
        ]);

        $email = strtolower(trim($data['email']));
        $fullName = trim($data['first_name']) . ' ' . trim($data['last_name']);
        $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '.', trim($data['first_name']) . '.' . trim($data['last_name'])));
        $username = $baseUsername;
        $suffix = 1;
        while (User::withTrashed()->where('username', $username)->exists()) {
            $username = $baseUsername . $suffix++;
        }

        $user = new User([
            'name'        => $fullName,
            'first_name'  => trim($data['first_name']),
            'last_name'   => trim($data['last_name']),
            'username'    => $username,
            'employee_id' => trim($data['employee_id']),
            'email'       => $email,
            'password'    => $data['password'],
        ]);
        $user->forceFill([
            'role'                => 'sb_member',
            'is_active'           => false,
            'status'              => 'pending',
            'terms_accepted_at'   => now(),
            'password_changed_at' => now(),
        ])->save();

        $request->session()->regenerate();
        $request->session()->put('staff_verification_user_id', $user->id);

        try {
            $emailOtpService->send($user->email, 'staff_registration');
        } catch (ValidationException $exception) {
            $user->delete();
            $request->session()->forget('staff_verification_user_id');

            return back()
                ->withInput($request->except('password'))
                ->withErrors([
                    'email' => $exception->errors()['otp'][0] ?? 'The verification email could not be sent.',
                ]);
        }

        return redirect()->route('staff.register.verify');
    }

    /** Staff · 02 Verify email */
    public function verifyStaffPage(Request $request)
    {
        $userId = $request->session()->get('staff_verification_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || $user->role !== 'sb_member' || $user->status !== 'pending') {
            $request->session()->forget('staff_verification_user_id');

            return redirect()->route('staff.register')->withErrors([
                'email' => 'Please complete your Staff account setup first.',
            ]);
        }

        return view('auth.staff-verify', [
            'user'        => $user,
            'maskedEmail' => $this->maskEmail($user->email),
        ]);
    }

    /** Staff · 02 Verify 6-digit OTP -> Staff · 03 Account under review */
    public function verifyStaff(Request $request, EmailOtpService $emailOtpService)
    {
        $request->merge([
            'otp' => preg_replace('/\D+/', '', (string) $request->input('otp', '')),
        ]);

        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Please enter the 6-digit verification code.',
            'otp.digits'   => 'The verification code must be 6 digits.',
        ]);

        $userId = $request->session()->get('staff_verification_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || $user->role !== 'sb_member' || $user->status !== 'pending') {
            $request->session()->forget('staff_verification_user_id');

            return redirect()->route('staff.register')->withErrors([
                'email' => 'Your verification session expired. Please start again.',
            ]);
        }

        if (! $emailOtpService->verify($user->email, 'staff_registration', $data['otp'])) {
            return back()->withInput()->withErrors([
                'otp' => 'The code is incorrect or expired. Please try again or resend a new code.',
            ]);
        }

        $user->forceFill([
            'verified_at'       => now(),
            'email_verified_at' => now(),
            'is_active'         => false,
            'status'            => 'pending',
        ])->save();

        $request->session()->forget('staff_verification_user_id');
        $request->session()->put('staff_pending_notice', true);

        AuditLogger::activity('Staff email verified', 'Awaiting municipal administrator approval', $user);

        return redirect()->route('staff.register.pending');
    }

    /** Staff · 02 Resend verification code */
    public function resendStaffVerification(Request $request, EmailOtpService $emailOtpService)
    {
        $userId = $request->session()->get('staff_verification_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || $user->role !== 'sb_member' || $user->status !== 'pending') {
            $request->session()->forget('staff_verification_user_id');

            return redirect()->route('staff.register');
        }

        try {
            $emailOtpService->send($user->email, 'staff_registration');
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', 'A new 6-digit verification code has been sent.');
    }

    private function redirectToCitizenMasterlist()
    {
        return redirect()->route('login')->with(
            'status',
            'Citizen accounts are provided by Municipal Hall from the Victoria masterlist. If you have an account, activate it to receive a one-time sign-in code.'
        );
    }

    /** Staff · 03 Access pending */
    public function staffPending()
    {
        return view('auth.staff-pending');
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $first = mb_substr($local, 0, 1);
        return $first . '••••@' . $domain;
    }
}
