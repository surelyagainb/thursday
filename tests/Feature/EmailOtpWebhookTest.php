<?php

namespace Tests\Feature;

use App\Services\EmailOtpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EmailOtpWebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.debug' => true,
            'services.gmail_webhook.url' => 'https://script.google.com/macros/s/test-deployment/exec',
            'services.gmail_webhook.secret' => 'test-secret',
        ]);

        Schema::create('email_otps', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190);
            $table->string('purpose', 30);
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('last_sent_at');
            $table->timestamps();
            $table->unique(['email', 'purpose']);
        });
    }

    public function test_email_otp_is_sent_through_the_configured_webhook(): void
    {
        Http::fake(fn () => Http::response(['success' => true], 200));

        app(EmailOtpService::class)->send('citizen@example.com', 'citizen_registration');

        Http::assertSent(function (Request $request): bool {
            $payload = $request->data();

            return $request->url() === 'https://script.google.com/macros/s/test-deployment/exec'
                && $payload['secret'] === 'test-secret'
                && $payload['to'] === 'citizen@example.com'
                && $payload['subject'] === 'Your Victoria account verification code'
                && str_contains($payload['html'], 'verification code')
                && preg_match('/\b\d{6}\b/', $payload['html']) === 1;
        });

        $this->assertDatabaseHas('email_otps', [
            'email' => 'citizen@example.com',
            'purpose' => 'citizen_registration',
        ]);
    }

    public function test_failed_webhook_delivery_does_not_leave_an_active_otp(): void
    {
        Http::fake(fn () => Http::response(['success' => false, 'error' => 'Rejected'], 200));

        try {
            app(EmailOtpService::class)->send('citizen@example.com', 'citizen_registration');
            $this->fail('A rejected webhook must fail the OTP request.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Rejected', $exception->errors()['otp'][0]);
        }

        $this->assertDatabaseMissing('email_otps', [
            'email' => 'citizen@example.com',
            'purpose' => 'citizen_registration',
        ]);
    }
}
