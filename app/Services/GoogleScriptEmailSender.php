<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleScriptEmailSender
{
    public function send(string $to, string $subject, string $html): void
    {
        $url = trim((string) config('services.gmail_webhook.url'));
        $secret = (string) config('services.gmail_webhook.secret');

        if ($url === '' || $secret === '') {
            throw new RuntimeException('Google Apps Script email webhook is not configured. Set GMAIL_WEBHOOK_URL and GMAIL_WEBHOOK_SECRET.');
        }

        $response = Http::timeout((int) config('services.gmail_webhook.timeout', 20))
            ->post($url, [
                'secret' => $secret,
                'to' => $to,
                'subject' => $subject,
                'html' => $html,
                'fromName' => config('services.gmail_webhook.from_name'),
            ])
            ->throw();

        if ($response->json('success') !== true) {
            $error = $response->json('error');
            $detail = is_string($error) && $error !== ''
                ? ' '.$error
                : ' The endpoint did not return a success confirmation.';

            throw new RuntimeException('Google Apps Script email webhook failed.'.$detail);
        }
    }
}
