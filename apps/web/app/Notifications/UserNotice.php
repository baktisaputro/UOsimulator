<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Pemberitahuan untuk pengguna (bukan admin): tampil sebagai banner di aplikasi, dan dikirim lewat
 * email bila SMTP produksi sudah aktif (config kontributor.send_mail).
 */
class UserNotice extends Notification
{
    use Queueable;

    public function __construct(public string $title, public string $body, public ?string $url = null, public bool $mail = true) {}

    public function via(object $notifiable): array
    {
        return $this->mail && config('kontributor.send_mail') ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = (new MailMessage)->subject($this->title.' · UO Simulator')->greeting('Halo, '.$notifiable->name)->line($this->body);

        return $this->url ? $m->action('Buka UO Simulator', url($this->url)) : $m;
    }
}
