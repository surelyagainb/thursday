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

        try {
            $this->assertMailIsSetUp();
        } catch (ValidationException $exception) {
            app(AdminActionableNotifications::class)->recordEmailDeliveryFailure();
            throw $exception;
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
            $this->assertMailIsSetUp();
        } catch (ValidationException $exception) {
            app(AdminActionableNotifications::class)->recordEmailDeliveryFailure();
            throw $exception;
        }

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

    private function assertMailIsSetUp(): void
    {
        $default = config('mail.default');

        if (in_array($default, ['log', 'array'], true)) {
            $this->fail('Email sending is switched off (MAIL_MAILER is "'.$default.'", so nothing is really sent). '
                .'Set MAIL_MAILER=smtp and your Gmail details in .env, then run php artisan config:clear.');
        }

        $smtp = config('mail.mailers.smtp', []);
        $user = (string) ($smtp['username'] ?? '');
        $pass = (string) ($smtp['password'] ?? '');

        if ($default === 'smtp' && str_contains((string) ($smtp['host'] ?? ''), 'gmail')
            && ($user === '' || $pass === '' || str_contains($user, 'your-gmail') || str_contains($pass, 'your-16'))) {
            $this->fail('Gmail is not set up yet: MAIL_USERNAME and MAIL_PASSWORD in .env are empty or still show the example values. '
                .'Put your Gmail address and a Google App Password there, then run php artisan config:clear.');
        }
    }

    private function fail(string $debugMessage): never
    {
        throw ValidationException::withMessages([
            'otp' => config('app.debug') ? $debugMessage : 'We could not send the verification email right now. Please try again later or contact the Municipal Hall.',
        ]);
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
