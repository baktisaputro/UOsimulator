<?php

namespace App\Support;

use App\Filament\Resources\ContributorApplications\ContributorApplicationResource;
use App\Models\ContributorApplication;
use App\Models\ContributorScopeRequest;
use App\Models\Course;
use App\Models\QuestionAudit;
use App\Models\User;
use App\Notifications\NewContributorApplication;
use Filament\Actions\Action as FilamentAction;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * PRD §4.5: S&K & Perjanjian Kontributor, permohonan (setujui / tolak / daftar tunggu / cabut), cakupan MK,
 * notifikasi, retensi kontak, dan pemeriksaan paket ekstensi.
 */
class Contributor
{
    public static function tosVersion(): string
    {
        return config('kontributor.tos_version');
    }

    public static function agreementVersion(): string
    {
        return config('kontributor.agreement_version');
    }

    /** Isi berkas markdown docs/<file>: salinan rilis (resources/kontributor) atau sumber di repo. */
    public static function doc(string $file): string
    {
        $candidates = str_starts_with($file, '/') ? [$file] : [resource_path("kontributor/$file"), base_path("../../docs/$file"), "/docs/$file"];
        foreach ($candidates as $p) {
            if (is_file($p)) {
                return file_get_contents($p);
            }
        }

        return '';
    }

    public static function render(string $file): HtmlString
    {
        $html = Str::markdown(self::doc($file), ['html_input' => 'escape', 'allow_unsafe_links' => false]);
        // Daftar periksa "- [ ]" jadi penanda teks, bukan kotak centang nonaktif tanpa label (R-39, axe "label").
        $html = preg_replace_callback('#<li><input( checked="")? disabled="" type="checkbox">\s*#', fn ($m) => ! empty($m[1] ?? '')
            ? '<li class="task"><span class="st" aria-hidden="true">☑</span><span class="sr-only">Sudah: </span>'
            : '<li class="task"><span class="st" aria-hidden="true">☐</span><span class="sr-only">Perlu dicek: </span>', $html);
        // Blok kode yang bisa digulir harus bisa dijangkau keyboard (axe "scrollable-region-focusable").
        $html = str_replace('<pre>', '<pre tabindex="0">', $html);

        return new HtmlString($html);
    }

    /** Dokumen yang disisipkan di halaman lain: judul "#" turun jadi h2 agar halaman tetap punya satu h1. */
    public static function embedded(HtmlString $html): HtmlString
    {
        return new HtmlString(preg_replace(['#<h1>#', '#</h1>#'], ['<h2 class="doc-title">', '</h2>'], (string) $html));
    }

    public static function tos(): HtmlString
    {
        return self::render(config('kontributor.tos_file'));
    }

    public static function agreement(): HtmlString
    {
        return self::render(config('kontributor.agreement_file'));
    }

    /**
     * Panduan dengan id pada setiap judul ## (mis. #mulai-cepat, #pemecahan-masalah) dan daftar isi di atasnya,
     * agar tombol Bantuan di ekstensi bisa membuka bagian yang relevan (PRD §4.7).
     */
    public static function guide(): HtmlString
    {
        // Judul bagian sudah bernomor sendiri ("1. Prasyarat"): daftar isi pakai <ul> tanpa nomor agar tidak dobel.
        $toc = [];
        $html = preg_replace_callback('#<h2>(.*?)</h2>#s', function ($m) use (&$toc) {
            $text = trim(strip_tags($m[1]));
            $id = Str::slug(preg_replace('/^\d+\.\s*/', '', html_entity_decode($text)));
            $toc[] = [$id, $text];

            return '<h2 id="'.e($id).'">'.$m[1].'</h2>';
        }, (string) self::embedded(self::render(config('kontributor.guide_file'))));
        $nav = $toc ? '<nav class="toc" aria-label="Daftar isi panduan"><b>Daftar isi</b><ul>'.implode('', array_map(fn ($t) => '<li><a href="#'.e($t[0]).'">'.$t[1].'</a></li>', $toc)).'</ul></nav>' : '';

        return new HtmlString($nav.$html);
    }

    public static function extensionPrivacy(): HtmlString
    {
        return self::render('privasi-ekstensi.md');
    }

    /** Formulir kontributor dibuka hanya bila Perjanjian sudah lengkap (tidak ada penanda [[PERLU DIISI ...]]). */
    public static function open(): bool
    {
        $t = self::doc(config('kontributor.agreement_file'));

        return $t !== '' && ! str_contains($t, config('kontributor.unfilled_marker'));
    }

    public static function needsEmailVerification(User $u): bool
    {
        return config('kontributor.verify_email') && ! $u->hasVerifiedEmail();
    }

    public static function hasAcceptedAgreement(User $u): bool
    {
        return DB::table('terms_acceptances')->where('user_id', $u->id)->where('version', self::agreementVersion())->exists();
    }

    public static function acceptAgreement(User $u): void
    {
        DB::table('terms_acceptances')->insertOrIgnore(['user_id' => $u->id, 'version' => self::agreementVersion(), 'created_at' => now()]);
    }

    /** Normalisasi nomor WhatsApp Indonesia ke +62…; null bila formatnya tidak valid. */
    public static function normalizeWhatsapp(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if (str_starts_with($d, '0')) {
            $d = '62'.substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62'.$d;
        }

        return preg_match('/^628\d{7,11}$/', $d) ? '+'.$d : null;
    }

    public static function pendingApplication(User $u): ?ContributorApplication
    {
        return $u->contributorApplications()->where('status', 'pending')->first();
    }

    /** Simpan permohonan + persetujuan Perjanjian, lalu beri tahu admin. */
    public static function submit(User $u, array $d): ContributorApplication
    {
        $a = DB::transaction(function () use ($u, $d) {
            $a = ContributorApplication::create([
                'user_id' => $u->id, 'status' => 'pending',
                'full_name' => $d['full_name'], 'program_id' => $d['program_id'] ?: null,
                'program_other' => $d['program_id'] ? null : ($d['program_other'] ?? null), 'semester' => $d['semester'],
                'contact_email' => $u->email, 'whatsapp' => $d['whatsapp'] ?? null,
                'allow_recontact' => (bool) ($d['allow_recontact'] ?? false),
                'recontact_consented_at' => ! empty($d['allow_recontact']) ? now() : null,
                'terms_version' => self::tosVersion(), 'agreement_version' => self::agreementVersion(), 'accepted_at' => now(),
            ]);
            $a->courses()->sync($d['course_ids'] ?? []);
            self::acceptAgreement($u);
            if ($u->terms_accepted_version !== self::tosVersion()) {
                $u->forceFill(['terms_accepted_version' => self::tosVersion(), 'terms_accepted_at' => now()])->save();
            }

            return $a;
        });
        self::notifyAdmins($a);

        return $a;
    }

    public static function admins()
    {
        return User::where('role', 'admin')->get();
    }

    /** Lonceng Filament ke semua admin, plus email bila diaktifkan. */
    public static function notifyAdmins(ContributorApplication $a): void
    {
        $admins = self::admins();
        FilamentNotification::make()->title('Permohonan kontributor baru')
            ->body("{$a->full_name} · {$a->programLabel()} · semester {$a->semester}")->icon('heroicon-o-user-plus')
            ->actions([FilamentAction::make('view')->label('Tinjau')->url(ContributorApplicationResource::getUrl('view', ['record' => $a], panel: 'admin'))])
            ->sendToDatabase($admins);
        if (config('kontributor.admin_mail') && config('kontributor.send_mail')) {
            Notification::send($admins, new NewContributorApplication($a));
        }
    }

    public static function audit(User $by, string $note, array $changes = []): void
    {
        QuestionAudit::create(['user_id' => $by->id, 'user_name' => $by->name, 'action' => 'kontributor', 'changes' => $changes ?: null, 'note' => mb_strimwidth($note, 0, 255)]);
    }

    private static function decide(ContributorApplication $a, string $status, User $by, ?string $note): void
    {
        $a->update(['status' => $status, 'reviewed_by' => $by->id, 'review_note' => $note, 'reviewed_at' => now()]);
        self::audit($by, ContributorApplication::STATUSES[$status].": {$a->full_name} <{$a->user->email}>".($note ? " — $note" : ''), ['status' => [null, $status], 'permohonan' => [null, $a->id]]);
    }

    /** Setujui: peran penyusun (label UI: Kontributor) + cakupan MK. */
    public static function approve(ContributorApplication $a, array $courseIds, User $by, ?string $note = null): void
    {
        DB::transaction(function () use ($a, $courseIds, $by, $note) {
            $u = $a->user;
            if ($u->role === 'mahasiswa') {
                $u->forceFill(['role' => 'penyusun'])->save();
            }
            $u->contributorCourses()->syncWithoutDetaching(Course::whereIn('id', $courseIds)->pluck('id'));
            self::decide($a, 'approved', $by, $note);
        });
        Notifier::send($a->user, 'kontributor.disetujui', dedupe: 'app'.$a->id);
    }

    public static function reject(ContributorApplication $a, User $by, string $note): void
    {
        self::decide($a, 'rejected', $by, $note);
        Notifier::send($a->user, 'kontributor.ditolak', ['note' => $note], dedupe: 'app'.$a->id);
    }

    public static function waitlist(ContributorApplication $a, User $by, ?string $note = null): void
    {
        self::decide($a, 'waitlisted', $by, $note);
        Notifier::send($a->user, 'kontributor.daftar_tunggu', ['message' => 'Permohonan Anda layak, tetapi belum dibutuhkan saat ini. Kami menyimpannya untuk dipertimbangkan nanti.'], dedupe: 'app'.$a->id);
    }

    /** Undang pemohon daftar tunggu: lewat kontak (email) hanya bila mengizinkan; selain itu hanya di aplikasi. */
    public static function invite(ContributorApplication $a, User $by, string $message): void
    {
        abort_unless($a->status === 'waitlisted', 422);
        Notifier::send($a->user, 'kontributor.undangan', ['message' => $message], allowMail: $a->canBeInvited());
        self::audit($by, "Undangan ke {$a->full_name}".($a->canBeInvited() ? ' (lewat kontak)' : ' (di aplikasi)')." — $message", ['permohonan' => [null, $a->id]]);
    }

    /** Cabut peran kontributor: akses halaman & unduhan langsung tertutup; soal terbit & atribusinya tetap. */
    public static function revoke(User $u, ?User $by = null): void
    {
        if ($u->role !== 'penyusun') {
            return;
        }
        DB::transaction(function () use ($u, $by) {
            $u->forceFill(['role' => 'mahasiswa'])->save(); // hook di User mengosongkan cakupan MK
            $u->contributorApplications()->where('status', 'approved')->update(['status' => 'revoked', 'reviewed_by' => $by?->id, 'reviewed_at' => now()]);
            if ($by) {
                self::audit($by, "Peran kontributor dicabut: {$u->name} <{$u->email}>");
            }
        });
    }

    /** Pemohon mencabut izin dihubungi lagi: kontak di semua permohonannya langsung dihapus. */
    public static function withdrawConsent(User $u): int
    {
        return $u->contributorApplications()->whereNull('contact_purged_at')
            ->update(['allow_recontact' => false, 'contact_email' => null, 'whatsapp' => null, 'contact_purged_at' => now()]);
    }

    /**
     * Retensi kontak (dijalankan harian): hapus email kontak & WhatsApp bila (a) tidak ada izin dan keputusan sudah
     * lewat masa simpan, atau (b) izin dihubungi lagi sudah kedaluwarsa. Permohonan yang masih menunggu tidak disentuh.
     */
    public static function purgeContacts(): int
    {
        $days = (int) config('kontributor.contact_retention_days');
        $months = (int) config('kontributor.recontact_valid_months');
        $ids = ContributorApplication::whereNull('contact_purged_at')->where('status', '!=', 'pending')
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('allow_recontact', false)->where('reviewed_at', '<', now()->subDays($days)))
                ->orWhere(fn ($q) => $q->where('allow_recontact', true)->where('recontact_consented_at', '<', now()->subMonths($months))))
            ->pluck('id');
        if ($ids->isNotEmpty()) {
            ContributorApplication::whereIn('id', $ids)->update(['allow_recontact' => false, 'contact_email' => null, 'whatsapp' => null, 'contact_purged_at' => now()]);
            QuestionAudit::create(['user_name' => 'sistem', 'action' => 'kontributor', 'note' => "Retensi: kontak {$ids->count()} permohonan dihapus",
                'changes' => ['permohonan' => [null, $ids->implode(',')]]]);
        }

        return $ids->count();
    }

    /** Kontributor meminta tambahan cakupan MK (satu permintaan menunggu per MK). */
    public static function requestScope(User $u, Course $c): ContributorScopeRequest
    {
        $r = ContributorScopeRequest::firstOrCreate(['user_id' => $u->id, 'course_id' => $c->id, 'status' => 'pending']);
        if ($r->wasRecentlyCreated) {
            Notifier::admins('Permintaan Tambah MK', "{$u->name} ingin menyusun soal {$c->code}", null, 'heroicon-o-plus-circle');
        }

        return $r;
    }

    public static function decideScope(ContributorScopeRequest $r, bool $approve, User $by, ?string $note = null): void
    {
        DB::transaction(function () use ($r, $approve, $by, $note) {
            $r->update(['status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $by->id, 'review_note' => $note]);
            if ($approve) {
                $r->user->contributorCourses()->syncWithoutDetaching([$r->course_id]);
            }
            self::audit($by, ($approve ? 'Permintaan Tambah MK disetujui' : 'Permintaan Tambah MK ditolak').": {$r->user->name} → {$r->course->code}".($note ? " — $note" : ''));
        });
        Notifier::send($r->user, $approve ? 'mk_tambah.disetujui' : 'mk_tambah.ditolak', ['code' => $r->course->code, 'note' => $note ?: '-'], dedupe: 'scope'.$r->id);
    }

    /** Pola yang tidak boleh ada di paket ekstensi (§5.3). Dipakai juga oleh scripts/rilis-ekstensi.py. */
    public const SECRET_PATTERNS = [
        '/accesskey/i', '/api[_-]?key/i', '/secret/i', '/bearer\s+[a-z0-9._-]{10,}/i',
        // Nilai Authorization literal = kredensial tertanam; header yang dirakit dari token pengguna saat berjalan boleh (ekstensi 0.4.0).
        '/authorization\s*[:=]\s*["\'][^"\']*[a-z0-9._-]{16,}/i', '/uoe_[A-Za-z0-9]{20,}/',
        '/password\s*[:=]\s*["\'][^"\']+/i', '/document\.cookie/i', '/chrome\.cookies/i', '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
    ];

    /**
     * Periksa zip rilis: manifest.json ada dan versinya sama, tidak ada pola kredensial di berkas teks.
     *
     * @return string[] daftar masalah (kosong = lolos)
     */
    public static function inspectZip(string $path, string $version): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return ['Berkas bukan zip yang valid.'];
        }
        $issues = [];
        $manifest = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_contains($name, '..')) {
                $issues[] = "Nama berkas tidak aman: $name";
            }
            if (basename($name) === 'manifest.json' && substr_count(trim($name, '/'), '/') <= 1) {
                $manifest ??= json_decode($zip->getFromIndex($i), true);
            }
            if (preg_match('/\.(js|json|html|css|md|txt)$/i', $name)) {
                $text = (string) $zip->getFromIndex($i);
                foreach (self::SECRET_PATTERNS as $re) {
                    if (preg_match($re, $text)) {
                        $issues[] = "Pola terlarang $re di $name";
                    }
                }
            }
        }
        $zip->close();
        if (! is_array($manifest)) {
            $issues[] = 'manifest.json tidak ditemukan.';
        } elseif (($manifest['version'] ?? null) !== $version) {
            $issues[] = 'Versi di manifest.json ('.($manifest['version'] ?? '?').") tidak sama dengan $version.";
        }

        return $issues;
    }
}
