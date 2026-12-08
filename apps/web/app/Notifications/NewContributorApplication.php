<?php

namespace App\Notifications;

use App\Models\ContributorApplication;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email opsional ke admin saat permohonan kontributor masuk (config kontributor.admin_mail, bawaan mati). */
class NewContributorApplication extends Notification
{
    public function __construct(public ContributorApplication $application) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Permohonan kontributor baru · UO Simulator')
            ->greeting('Permohonan kontributor baru')
            ->line("{$this->application->full_name} ({$this->application->programLabel()}, semester {$this->application->semester}) mengajukan diri jadi kontributor.")
            ->action('Tinjau permohonan', url('/admin/permohonan-kontributor/'.$this->application->id));
    }
}
