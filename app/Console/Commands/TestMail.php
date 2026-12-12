<?php

namespace App\Console\Commands;

use App\Services\GoogleScriptEmailSender;
use Illuminate\Console\Command;
use Throwable;

/** Command that checks the email webhook and sends a test email. */
class TestMail extends Command
{
    protected $signature = 'mail:test {email? : Where to send the test email}';

    protected $description = 'Check the email webhook settings and send a test email';

    /** Show whether the webhook is configured, then send a test message to the requested address. */
    public function handle(GoogleScriptEmailSender $emailSender): int
    {
        $url = trim((string) config('services.gmail_webhook.url'));
        $secret = (string) config('services.gmail_webhook.secret');
        $isValidUrl = GoogleScriptEmailSender::isValidWebhookUrl($url);
        $to = $this->argument('email');

        $this->info('Webhook settings Laravel is using right now:');
        $this->table(['Setting', 'Value'], [
            ['GMAIL_WEBHOOK_URL', $isValidUrl ? 'valid HTTPS /exec URL' : '(invalid; HTTPS URL ending in /exec required)'],
            ['GMAIL_WEBHOOK_SECRET', $secret === '' ? '(empty)' : 'configured'],
            ['Timeout (seconds)', config('services.gmail_webhook.timeout', 20)],
        ]);

        if (app()->configurationIsCached()) {
            $this->warn('Configuration is cached. After changing environment variables, run: php artisan config:clear');
        }

        if (! $isValidUrl || trim($secret) === '') {
            $this->error('GMAIL_WEBHOOK_URL must be a valid HTTPS web app URL ending in /exec, and GMAIL_WEBHOOK_SECRET must be set.');

            return self::FAILURE;
        }

        if (! $to) {
            $this->error('Provide a recipient address. Run: php artisan mail:test someone@example.com');

            return self::FAILURE;
        }

        $this->line('');
        $this->info("Sending a test email to {$to} through the webhook ...");

        try {
            $emailSender->send(
                $to,
                'Victoria webhook email test',
                '<p>This is a test email from the Victoria system. If you can read this, the email webhook works.</p>'
            );
        } catch (Throwable $exception) {
            report($exception);
            $this->error('FAILED: '.$exception->getMessage());
            $this->warn('Check GMAIL_WEBHOOK_URL, the shared secret, Apps Script deployment access, and the Apps Script execution log.');

            return self::FAILURE;
        }

        $this->info('The webhook confirmed the send. Check the inbox and Spam folder of '.$to.'.');

        return self::SUCCESS;
    }
}
