<?php

namespace App\Console\Commands;

use App\Models\ExtensionRelease;
use App\Support\Contributor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Daftarkan zip ekstensi sebagai rilis "Terbaru" (PRD §4.5). Dipanggil otomatis saat deploy dengan zip yang
 * dibangun dari apps/ut-modul-loader. Idempoten: versi yang sudah terdaftar dilewati, jadi rilis hanya bertambah
 * ketika versi di manifest.json dinaikkan. Pemeriksaan sama dengan unggah manual (versi manifest + pola kredensial).
 */
class PublishExtension extends Command
{
    protected $signature = 'uo:rilis-ekstensi {zip : Path zip ekstensi}';

    protected $description = 'Daftarkan zip ekstensi sebagai rilis terbaru bila versinya belum ada';

    public function handle(): int
    {
        $zipPath = $this->argument('zip');
        if (! is_file($zipPath)) {
            $this->warn("zip tidak ada: $zipPath");

            return self::SUCCESS;
        }
        $z = new ZipArchive;
        if ($z->open($zipPath) !== true) {
            $this->error('zip tidak valid');

            return self::FAILURE;
        }
        $version = json_decode((string) $z->getFromName('manifest.json'), true)['version'] ?? null;
        $changelog = (string) $z->getFromName('CHANGELOG.md');
        $z->close();
        if (! $version) {
            $this->error('manifest.json/version tidak ditemukan');

            return self::FAILURE;
        }
        if (ExtensionRelease::where('version', $version)->exists()) {
            $this->info("ekstensi $version sudah terdaftar");

            return self::SUCCESS;
        }
        if ($issues = Contributor::inspectZip($zipPath, $version)) {
            $this->error('DITOLAK: '.implode('; ', $issues));

            return self::FAILURE;
        }
        $path = config('kontributor.extension_dir')."/ut-modul-loader-$version.zip";
        Storage::disk('local')->put($path, file_get_contents($zipPath));
        ExtensionRelease::create([
            'version' => $version, 'file_path' => $path, 'sha256' => hash_file('sha256', $zipPath), 'size' => filesize($zipPath),
            'changelog' => self::section($changelog, $version), 'status' => 'latest', 'released_at' => now(),
        ]);
        $this->info("ekstensi $version diterbitkan sebagai rilis terbaru");

        return self::SUCCESS;
    }

    /** Ambil bagian "## <versi>" dari CHANGELOG.md. */
    public static function section(string $md, string $version): ?string
    {
        if (! preg_match('/^##\s*'.preg_quote($version, '/').'\s*$(.*?)(?=^##\s|\z)/ms', $md, $m)) {
            return null;
        }

        return trim($m[1]) ?: null;
    }
}
