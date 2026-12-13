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

    public function __construct(private GoogleScriptEmailSender $emailSender) {}

    /** Generate and email a new six-digit code. */
    public function send(string $email, string $purpose): void
    {
        if (! in_array($purpose, [
            'citizen_registration',
            'citizen_activation',
            'masterlist_activation',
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
            $this->assertWebhookIsSetUp();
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
            $subject = $purpose === 'password_reset'
                ? 'Your Victoria password reset code'
                : 'Your Victoria account verification code';

            $this->emailSender->send($email, $subject, view('emails.otp', [
                'code' => $code,
                'minutes' => self::CODE_MINUTES,
                'purpose' => $purpose,
            ])->render());
        } catch (Throwable $exception) {
            $otp->delete();
            report($exception);
            app(AdminActionableNotifications::class)->recordEmailDeliveryFailure();

            throw ValidationException::withMessages(['otp' => self::explain($exception)]);
        }

        app(AdminActionableNotifications::class)->clearEmailDeliveryFailure();
    }

    /** Send a newly provisioned account's temporary password by email. */
    public function sendTemporaryPassword(string $email, string $name, string $temporaryPassword): void
    {
        try {
            $this->assertWebhookIsSetUp();
        } catch (ValidationException $exception) {
            app(AdminActionableNotifications::class)->recordEmailDeliveryFailure();
            throw $exception;
        }

        try {
            $this->emailSender->send(
                $email,
                'Your Victoria Citizen Account Temporary Sign-In Code',
                view('emails.temporary-password', [
                    'name' => $name,
                    'email' => $email,
                    'temporaryPassword' => $temporaryPassword,
                ])->render()
            );
        } catch (Throwable $exception) {
            report($exception);
            app(AdminActionableNotifications::class)->recordEmailDeliveryFailure();

            throw ValidationException::withMessages(['email' => self::explain($exception)]);
        }

        app(AdminActionableNotifications::class)->clearEmailDeliveryFailure();
    }

    private function assertWebhookIsSetUp(): void
    {
        $url = trim((string) config('services.gmail_webhook.url'));
        $secret = trim((string) config('services.gmail_webhook.secret'));

        if (! GoogleScriptEmailSender::isValidWebhookUrl($url) || $secret === '') {
            $this->fail('The email webhook is not configured. Set GMAIL_WEBHOOK_URL to a valid HTTPS Apps Script URL ending in /exec and set GMAIL_WEBHOOK_SECRET in Railway or .env, then reload the application configuration.');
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

        $text = mb_strtolower($exception->getMessage());

        $hint = match (true) {
            str_contains($text, 'not configured')
                => 'Set GMAIL_WEBHOOK_URL in Railway or .env to a valid HTTPS Apps Script URL ending in /exec, and set the matching GMAIL_WEBHOOK_SECRET.',
            str_contains($text, 'connection could not be established'), str_contains($text, 'timed out'),
            str_contains($text, 'unable to connect'), str_contains($text, 'getaddrinfo'),
            str_contains($text, 'php_network'), str_contains($text, 'could not resolve')
                => 'The app could not reach the webhook. Check Railway network access, the Apps Script deployment URL, and that the web app allows access to anyone.',
            str_contains($text, 'webhook failed'), str_contains($text, 'http request returned status code')
                => 'The webhook rejected the request or Gmail could not send it. Check the shared secret, Apps Script execution log, and Gmail sending quota.',
            default
                => 'Check the Railway webhook variables and Apps Script deployment, then run php artisan mail:test someone@example.com.',
        };

        return 'We could not send the verification email. '.$hint.' [Technical detail: '.Str::limit($exception->getMessage(), 300).']';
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
