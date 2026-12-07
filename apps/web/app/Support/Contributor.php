<?php

namespace App\Support;

use App\Models\ContributorApplication;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use ZipArchive;

/** PRD §4.5: syarat & panduan kontributor, persetujuan, pencabutan, dan pemeriksaan paket ekstensi. */
class Contributor
{
    public static function termsVersion(): string
    {
        return config('kontributor.terms_version');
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
        return new HtmlString(Str::markdown(self::doc($file), ['html_input' => 'escape', 'allow_unsafe_links' => false]));
    }

    public static function terms(): HtmlString
    {
        return self::render(config('kontributor.terms_file'));
    }

    public static function guide(): HtmlString
    {
        return self::render(config('kontributor.guide_file'));
    }

    /** Pendaftaran dibuka hanya bila teks syarat sudah lengkap (tidak ada penanda [[PERLU DIISI ...]]). */
    public static function open(): bool
    {
        $t = self::doc(config('kontributor.terms_file'));

        return $t !== '' && ! str_contains($t, config('kontributor.unfilled_marker'));
    }

    public static function hasAcceptedTerms(User $u): bool
    {
        return DB::table('terms_acceptances')->where('user_id', $u->id)->where('version', self::termsVersion())->exists();
    }

    public static function acceptTerms(User $u): void
    {
        DB::table('terms_acceptances')->insertOrIgnore(['user_id' => $u->id, 'version' => self::termsVersion(), 'created_at' => now()]);
    }

    /** Setujui permohonan: peran penyusun (label UI: Kontributor) + MK yang boleh dikontribusikan. */
    public static function approve(ContributorApplication $a, array $courseIds, User $by, ?string $note = null): void
    {
        DB::transaction(function () use ($a, $courseIds, $by, $note) {
            $u = $a->user;
            if ($u->role === 'mahasiswa') {
                $u->forceFill(['role' => 'penyusun'])->save();
            }
            $u->contributorCourses()->syncWithoutDetaching(Course::whereIn('id', $courseIds)->pluck('id'));
            $a->update(['status' => 'approved', 'reviewed_by' => $by->id, 'review_note' => $note, 'reviewed_at' => now()]);
        });
    }

    public static function reject(ContributorApplication $a, User $by, string $note): void
    {
        $a->update(['status' => 'rejected', 'reviewed_by' => $by->id, 'review_note' => $note, 'reviewed_at' => now()]);
    }

    /** Cabut peran kontributor: akses halaman & unduhan langsung tertutup; soal terbit & atribusinya tetap. */
    public static function revoke(User $u): void
    {
        if ($u->role !== 'penyusun') {
            return;
        }
        DB::transaction(function () use ($u) {
            $u->forceFill(['role' => 'mahasiswa'])->save();
            $u->contributorCourses()->detach();
        });
    }

    /** Pola yang tidak boleh ada di paket ekstensi (§5.3). Dipakai juga oleh scripts/rilis-ekstensi.py. */
    public const SECRET_PATTERNS = [
        '/accesskey/i', '/api[_-]?key/i', '/secret/i', '/bearer\s+[a-z0-9._-]{10,}/i', '/authorization\s*[:=]/i',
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
