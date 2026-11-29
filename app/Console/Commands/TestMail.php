<?php

namespace App\Console\Commands;

use App\Services\EmailOtpService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Command that checks the active mailer and sends a test email, showing the exact error if it fails. */
class TestMail extends Command
{
    protected $signature = 'mail:test {email? : Where to send the test email (defaults to the configured sender)}';

    protected $description = 'Check the active mail settings and send a test email';

    /** Show active mail settings without exposing secrets, then try to send. */
    public function handle(): int
    {
        $default = config('mail.default');
        $smtp = config('mail.mailers.smtp', []);
        $user = (string) ($smtp['username'] ?? '');
        $pass = (string) ($smtp['password'] ?? '');
        $resendKey = (string) config('services.resend.key', '');
        $to = $this->argument('email') ?: ($default === 'smtp' ? $user : (string) config('mail.from.address'));

        $settings = [
            ['MAIL_MAILER', $default],
            ['From address', config('mail.from.address')],
            ['Recipient', $to ?: '(not set)'],
        ];

        if ($default === 'smtp') {
            $settings[] = ['MAIL_HOST', $smtp['host'] ?? ''];
            $settings[] = ['MAIL_PORT', $smtp['port'] ?? ''];
            $settings[] = ['MAIL_USERNAME', $user ?: '(empty)'];
            $settings[] = ['MAIL_PASSWORD', $pass === '' ? '(empty)' : '(configured; hidden)'];
        } elseif ($default === 'resend') {
            $settings[] = ['RESEND_API_KEY', $resendKey === '' ? '(missing)' : '(configured; hidden)'];
        }

        $this->info('Settings Laravel is using right now:');
        $this->table(['Setting', 'Value'], $settings);

        if (app()->configurationIsCached()) {
            $this->warn('The configuration is cached, so changes in .env are ignored. Run: php artisan config:clear');
        }
        if (in_array($default, ['log', 'array'], true)) {
            $this->warn("MAIL_MAILER is \"{$default}\": nothing is really sent. Set it to smtp or resend.");
        }
        if ($default === 'smtp' && ! extension_loaded('openssl')) {
            $this->warn('The PHP openssl extension is not enabled. Enable extension=openssl in php.ini.');
        }
        if ($default === 'smtp' && (str_contains($user, 'your-gmail') || str_contains($pass, 'your-16'))) {
            $this->warn('MAIL_USERNAME or MAIL_PASSWORD still shows the example value from .env.example.');
        }
        if ($default === 'smtp' && $pass !== '' && strlen($pass) !== 16) {
            $this->warn('A Google App Password has exactly 16 characters (without spaces). Yours has '.strlen($pass).'.');
        }
        if ($default === 'smtp' && $user !== '' && ! str_ends_with(mb_strtolower($user), '@gmail.com') && str_contains((string) ($smtp['host'] ?? ''), 'gmail')) {
            $this->warn('MAIL_USERNAME is not a @gmail.com address. For Google Workspace accounts this is fine; for normal Gmail it must end with @gmail.com.');
        }
        if ($default === 'resend' && $resendKey === '') {
            $this->warn('RESEND_API_KEY is missing from the environment.');
        }

        if (! $to) {
            $this->error('No address to send to. Run: php artisan mail:test someone@example.com');

            return self::FAILURE;
        }

        $this->line('');
        $this->info("Sending a test email to {$to} ...");

        try {
            Mail::raw('This is a test email from the Victoria system. If you can read this, email delivery is working.', function ($message) use ($to) {
                $message->to($to)->subject('Victoria mail test');
            });
        } catch (Throwable $e) {
            $this->error('FAILED: '.$e->getMessage());
            $this->line('');
            $this->warn('What it probably means:');
            $this->line(preg_replace('/^We could not send the verification email\. | \[Technical detail:.*$/s', '', $this->hintFor($e)));

            return self::FAILURE;
        }

        $this->info("Sent using the {$default} mailer. Check the inbox (and the Spam folder) of {$to}.");

        return self::SUCCESS;
    }

    /** The same plain-language hint used on the login page (always in debug wording here). */
    private function hintFor(Throwable $e): string
    {
        $previous = config('app.debug');
        config(['app.debug' => true]);
        $hint = EmailOtpService::explain($e);
        config(['app.debug' => $previous]);

        return $hint;
    }
}
