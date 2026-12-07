<?php

namespace App\Providers;

use App\Support\Settings;
use Carbon\CarbonInterval;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Members are invited through the password reset flow, so word the email for both cases.
        ResetPassword::toMailUsing(function (object $user, string $token) {
            $estate = Settings::estateName();
            $url = route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]);

            return (new MailMessage)
                ->subject("Set your password for {$estate} bookings")
                ->line("Use the button below to choose a password for booking at {$estate}. If you already have one, this replaces it.")
                ->action('Choose a password', $url)
                ->line('The link works for '.CarbonInterval::minutes(config('auth.passwords.users.expire'))->cascade()->forHumans().'. If you did not expect this email, you can ignore it.')
                ->salutation($estate);
        });
    }
}
