<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class CitizenIdRecoveryService
{
    public function sendEmailVerificationLink(User $user, string $email): void
    {
        $notifications = app(AdminActionableNotifications::class);
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $notifications->recordEmailDeliveryFailure();
            throw ValidationException::withMessages([
                'delivery' => 'Email delivery is unavailable right now. Please contact the Municipal Hall.',
            ]);
        }

        $verificationUrl = URL::temporarySignedRoute(
            'citizen-id.recovery.verify',
            now()->addMinutes(30),
            ['user' => $user->getKey(), 'email' => $email]
        );

        try {
            Mail::send('emails.citizen-id-email-verification', [
                'name' => $user->name,
                'verificationUrl' => $verificationUrl,
            ], function ($message) use ($email) {
                $message->to($email)->subject('Verify your email for Citizen ID recovery');
            });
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
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $notifications->recordEmailDeliveryFailure();
            throw ValidationException::withMessages([
                'delivery' => 'Email delivery is unavailable right now. Please contact the Municipal Hall.',
            ]);
        }

        $user->loadMissing('barangay');
        if (! $user->id_number || ! $user->email || ! $user->barangay) {
            $notifications->recordEmailDeliveryFailure();
            throw ValidationException::withMessages([
                'delivery' => 'The citizen record is missing information required for email delivery.',
            ]);
        }

        try {
            Mail::send('emails.citizen-id-recovery', [
                'name' => $user->name,
                'citizenId' => $user->id_number,
                'barangay' => $user->barangay->name,
                'loginUrl' => route('login'),
            ], function ($message) use ($user) {
                $message->to($user->email)->subject('Your Victoria Citizen ID');
            });
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $notifications->recordEmailDeliveryFailure();

            throw ValidationException::withMessages([
                'delivery' => 'We could not send the email right now. Please try again later or contact the Municipal Hall.',
            ]);
        }

        $notifications->clearEmailDeliveryFailure();
    }
}
