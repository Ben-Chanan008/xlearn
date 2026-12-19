<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

// Laravel's reset email, queued and in the xlearn mail theme
class ResetPassword extends BaseResetPassword implements ShouldQueue
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        $expires = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Reset your xlearn password')
            ->greeting("Hi {$notifiable->first_name},")
            ->line('We got a request to reset the password for your xlearn account.')
            ->action('Reset password', $this->resetUrl($notifiable))
            ->line("This link expires in {$expires} minutes. If you didn't ask for it, ignore this email and your password stays the same.")
            ->markdown('notifications::email', [
                'eyebrow' => 'Account',
                'accent' => 'golden',
            ]);
    }
}
