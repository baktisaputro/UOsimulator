<?php

namespace App\Notifications;

use App\Support\Notifier;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Pemberitahuan untuk pengguna, dikirim lewat App\Support\Notifier. Tampil di lonceng dan /pemberitahuan;
 * email hanya bila SMTP produksi aktif (config kontributor.send_mail) dan preferensi mengizinkan.
 * Email tanpa piksel pelacak; kategori opsional menyertakan tautan berhenti berlangganan.
 */
class UserNotice extends Notification
{
    use Queueable;

    public function __construct(
        public string $title, public string $body, public ?string $url = null, public bool $mail = true,
        public ?string $typeCode = null, public string $priority = 'info', public $expiresAt = null, public ?string $dedupeKey = null,
    ) {}

    public function via(object $notifiable): array
    {
        return $this->mail && config('kontributor.send_mail') ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'type_code' => $this->typeCode,
            'priority' => $this->priority, 'expires_at' => $this->expiresAt?->toIso8601String(), 'dedupe_key' => $this->dedupeKey];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Judul pemberitahuan jadi judul email (sama dengan lonceng & /pemberitahuan), lalu sapaan dan isi.
        $m = (new MailMessage)->subject($this->title.' · UO Simulator')->greeting($this->title)->line('Halo, '.$notifiable->name.'.')->line($this->body);
        if ($this->url) {
            $m->action('Buka UO Simulator', url($this->url));
        }
        $cat = $this->typeCode ? (config('notifikasi.types')[$this->typeCode]['category'] ?? null) : null;
        if ($cat && ! Notifier::isMandatory($cat)) {
            $m->line('Tidak ingin menerima email jenis ini? ['.'Berhenti berlangganan'.']('.URL::signedRoute('notifikasi.berhenti', ['user' => $notifiable->id, 'category' => $cat]).')');
        }

        return $m;
    }
}
