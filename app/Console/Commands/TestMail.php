<?php

namespace App\Console\Commands;

use App\Services\EmailOtpService;
use App\Services\GoogleScriptEmailSender;
use Illuminate\Console\Command;
use Throwable;

/** Command that checks the Apps Script email webhook and sends a test email. */
class TestMail extends Command
{
    protected $signature = 'mail:test {email? : Where to send the test email (defaults to MAIL_FROM_ADDRESS)}';

    protected $description = 'Check the Google Apps Script email webhook and send a test email';

    /** Show webhook settings without exposing the secret, then try to send. */
    public function handle(GoogleScriptEmailSender $emailSender): int
    {
        $url = (string) config('services.gmail_webhook.url', '');
        $secret = (string) config('services.gmail_webhook.secret', '');
        $to = $this->argument('email') ?: (string) config('mail.from.address');

        $settings = [
            ['GMAIL_WEBHOOK_URL', $url === '' ? '(missing)' : '(configured)'],
            ['GMAIL_WEBHOOK_SECRET', $secret === '' ? '(missing)' : '(configured; hidden)'],
            ['Recipient', $to ?: '(not set)'],
        ];

        $this->info('Settings Laravel is using right now:');
        $this->table(['Setting', 'Value'], $settings);

        if (app()->configurationIsCached()) {
            $this->warn('The configuration is cached, so changes in .env are ignored. Run: php artisan config:clear');
        }
        if ($url === '' || $secret === '') {
            $this->warn('Set GMAIL_WEBHOOK_URL and GMAIL_WEBHOOK_SECRET in .env before sending email.');
        }

        if (! $to) {
            $this->error('No address to send to. Run: php artisan mail:test someone@example.com');

            return self::FAILURE;
        }

        $this->line('');
        $this->info("Sending a test email to {$to} ...");

        try {
            $emailSender->send(
                $to,
                'Victoria mail test',
                '<p>This is a test email from the Victoria system. If you can read this, email delivery is working.</p>'
            );
        } catch (Throwable $e) {
            $this->error('FAILED: '.$e->getMessage());
            $this->line('');
            $this->warn('What it probably means:');
            $this->line(preg_replace('/^We could not send the verification email\. | \[Technical detail:.*$/s', '', $this->hintFor($e)));

            return self::FAILURE;
        }

        $this->info("Sent through the Google Apps Script webhook. Check the inbox (and the Spam folder) of {$to}.");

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
