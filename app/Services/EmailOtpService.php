<?php

namespace App\Services;

use App\Models\EmailOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Creates, sends, and checks one-time email codes for account verification and password reset. */
class EmailOtpService
{
    private const CODE_MINUTES = 10;
    private const RESEND_SECONDS = 60;
    private const MAX_ATTEMPTS = 5;

    public function __construct(private readonly GoogleScriptEmailSender $emailSender) {}

    /** Generate and email a new six-digit code. */
    public function send(string $email, string $purpose): void
    {
        if (! in_array($purpose, [
            'citizen_registration',
            'citizen_activation',
            'staff_registration',
            'password_reset',
            'account_email',
            'account_mobile',
        ], true)) {
            throw ValidationException::withMessages([
                'otp' => 'The verification request is invalid. Please try again.',
            ]);
        }

        $otp = EmailOtp::firstOrNew([
            'email' => $email,
            'purpose' => $purpose,
        ]);

        if ($otp->exists && $otp->last_sent_at && $otp->last_sent_at->gt(now()->subSeconds(self::RESEND_SECONDS))) {
            throw ValidationException::withMessages([
                'otp' => 'Please wait 60 seconds before requesting another code.',
            ]);
        }

        $code = (string) random_int(100000, 999999);

        $otp->fill([
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_MINUTES),
            'attempts' => 0,
            'last_sent_at' => now(),
        ])->save();

        try {
            $html = view('emails.otp', [
                'code' => $code,
                'minutes' => self::CODE_MINUTES,
                'purpose' => $purpose,
            ])->render();
            $subject = $purpose === 'password_reset'
                ? 'Your Victoria password reset code'
                : 'Your Victoria account verification code';
            $this->emailSender->send($email, $subject, $html);
        } catch (Throwable $exception) {
            $otp->delete();
            report($exception);
            app(AdminActionableNotifications::class)->recordEmailDeliveryFailure();

            throw ValidationException::withMessages(['otp' => self::explain($exception)]);
        }

        app(AdminActionableNotifications::class)->clearEmailDeliveryFailure();
    }

    /** Send a newly created citizen temporary password by email. */
    public function sendTemporaryPassword(string $email, string $name, string $temporaryPassword): void
    {
        try {
            $html = view('emails.temporary-password', [
                'name' => $name,
                'email' => $email,
                'temporaryPassword' => $temporaryPassword,
            ])->render();
            $this->emailSender->send(
                $email,
                'Your Victoria Citizen Account Temporary Sign-In Code',
                $html
            );
        } catch (Throwable $exception) {
            report($exception);
            app(AdminActionableNotifications::class)->recordEmailDeliveryFailure();

            throw ValidationException::withMessages(['email' => self::explain($exception)]);
        }

        app(AdminActionableNotifications::class)->clearEmailDeliveryFailure();
    }

    public static function explain(Throwable $exception): string
    {
        if (! config('app.debug')) {
            return 'We could not send the verification email right now. Please try again later or contact the Municipal Hall.';
        }

        return 'We could not send the verification email. Check GMAIL_WEBHOOK_URL and GMAIL_WEBHOOK_SECRET, and confirm the Apps Script web app accepts POST requests. [Technical detail: '
            .Str::limit($exception->getMessage(), 300).']';
    }

    public function verify(string $email, string $purpose, string $code): bool
    {
        $otp = EmailOtp::where('email', $email)
            ->where('purpose', $purpose)
            ->first();

        if (! $otp) {
            return false;
        }

        if ($otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->delete();

        return true;
    }
}
