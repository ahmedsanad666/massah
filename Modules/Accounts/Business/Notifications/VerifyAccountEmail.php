<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Modules\Accounts\Data\Models\Account;

final class VerifyAccountEmail extends Notification
{
    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تأكيد البريد الإلكتروني — مساحة')
            ->line('اضغط الزر لتأكيد بريدك الإلكتروني على منصة مساحة.')
            ->action('تأكيد البريد الإلكتروني', $this->verificationUrl($notifiable))
            ->line('إذا لم تنشئ هذا الحساب، تجاهل هذه الرسالة.');
    }

    /**
     * WHY: The signed URL carries public_id. The internal id stays out of the link.
     */
    private function verificationUrl(object $notifiable): string
    {
        if (! $notifiable instanceof Account) {
            return url('/');
        }

        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'public_id' => $notifiable->public_id,
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }
}
