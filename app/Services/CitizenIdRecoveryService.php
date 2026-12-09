<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Throwable;

class CitizenIdRecoveryService
{
    public function __construct(private GoogleScriptEmailSender $emailSender) {}

    public function sendEmailVerificationLink(User $user, string $email): void
    {
        $notifications = app(AdminActionableNotifications::class);

        $verificationUrl = URL::temporarySignedRoute(
            'citizen-id.recovery.verify',
            now()->addMinutes(30),
            ['user' => $user->getKey(), 'email' => $email]
        );

        try {
            $this->emailSender->send($email, 'Verify your email for Citizen ID recovery', view('emails.citizen-id-email-verification', [
                'name' => $user->name,
                'verificationUrl' => $verificationUrl,
            ])->render());
        } catch (Throwable $exception) {
            report($exception);
            $notifications->recordEmailDeliveryFailure();

            throw ValidationException::withMessages([
                'delivery' => 'We could not send the verification email right now. Please try again later or contact the Municipal Hall.',
            ]);
        }

        $notifications->clearEmailDeliveryFailure();
    }

    public function send(User $user): void
    {
        $notifications = app(AdminActionableNotifications::class);
        $user->loadMissing('barangay');
        if (! $user->id_number || ! $user->email || ! $user->barangay) {
            $notifications->recordEmailDeliveryFailure();
            throw ValidationException::withMessages([
                'delivery' => 'The citizen record is missing information required for email delivery.',
            ]);
        }

        try {
            $this->emailSender->send($user->email, 'Your Victoria Citizen ID', view('emails.citizen-id-recovery', [
                'name' => $user->name,
                'citizenId' => $user->id_number,
                'barangay' => $user->barangay->name,
                'loginUrl' => route('login'),
            ])->render());
        } catch (Throwable $exception) {
            report($exception);
            $notifications->recordEmailDeliveryFailure();

            throw ValidationException::withMessages([
                'delivery' => 'We could not send the email right now. Please try again later or contact the Municipal Hall.',
            ]);
        }

        $notifications->clearEmailDeliveryFailure();
    }
}
