<?php

namespace App\Console\Commands;

use App\Services\EmailOtpService;
use App\Services\GoogleScriptEmailSender;
use Illuminate\Console\Command;
use Throwable;

/** Command that checks the webhook settings and sends a test email, showing the exact error if it fails. */
class TestMail extends Command
{
    protected $signature = 'mail:test {email? : Where to send the test email (default: the Gmail account itself)}';

    protected $description = 'Check the email settings and send a test email';

    /** Show the settings that are really being used, warn about common mistakes, then try to send. */
    public function handle(): int
    {
        $url = trim((string) config('services.gmail_webhook.url'));
        $secret = trim((string) config('services.gmail_webhook.secret'));
        $to = $this->argument('email') ?: config('mail.from.address');

        $this->info('Settings Laravel is using right now:');
        $this->table(['Setting', 'Value'], [
            ['GMAIL_WEBHOOK_URL', GoogleScriptEmailSender::isValidWebhookUrl($url) ? 'valid HTTPS /exec URL' : '(missing or invalid)'],
            ['GMAIL_WEBHOOK_SECRET', $secret === '' ? '(empty)' : '(set)'],
            ['Timeout (seconds)', config('services.gmail_webhook.timeout', 20)],
            ['Test recipient', $to ?: '(not set)'],
        ]);

        if (app()->configurationIsCached()) {
            $this->warn('The configuration is cached, so changes in .env are ignored. Run: php artisan config:clear');
        }
        if (! GoogleScriptEmailSender::isValidWebhookUrl($url)) {
            $this->warn('Set GMAIL_WEBHOOK_URL to the deployed Google Apps Script HTTPS URL ending in /exec.');
        }
        if ($secret === '') {
            $this->warn('Set GMAIL_WEBHOOK_SECRET to the shared secret configured by the Apps Script.');
        }

        if (! $to) {
            $this->error('No address to send to. Run: php artisan mail:test someone@example.com');

            return self::FAILURE;
        }

        $this->line('');
        $this->info("Sending a test email to {$to} ...");

        try {
            app(GoogleScriptEmailSender::class)->send(
                $to,
                'Victoria mail test',
                '<p>This is a test email from the Victoria system. If you can read this, webhook email delivery works.</p>'
            );
        } catch (Throwable $e) {
            $this->error('FAILED: '.$e->getMessage());
            $this->line('');
            $this->warn('What it probably means:');
            $this->line(preg_replace('/^We could not send the verification email\. | \[Technical detail:.*$/s', '', $this->hintFor($e)));

            return self::FAILURE;
        }

        $this->info('The webhook confirmed the email was sent. Check the inbox (and Spam folder) of '.$to.'.');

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
