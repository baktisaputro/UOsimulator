<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Ubah peran akun yang sudah terdaftar (mis. menjadikan admin pertama). Tidak menyentuh password. */
class SetUserRole extends Command
{
    protected $signature = 'uo:role {email} {role : mahasiswa|penyusun|admin} {--new-email= : Sekaligus perbaiki email akun (mis. salah ketik saat daftar)}';

    protected $description = 'Atur peran akun: mahasiswa, penyusun, atau admin';

    public function handle(): int
    {
        $role = $this->argument('role');
        if (! array_key_exists($role, User::ROLES)) {
            $this->error('Peran harus salah satu dari: '.implode(', ', array_keys(User::ROLES)));

            return self::FAILURE;
        }
        $email = strtolower(trim($this->argument('email')));
        $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
        if (! $user) {
            $this->error('Akun tidak ditemukan. Minta pemiliknya mendaftar dulu lewat /daftar.');
            $this->line('Akun terbaru: '.User::latest()->limit(5)->get()->map(fn ($u) => "{$u->email} ({$u->created_at})")->implode(', '));

            return self::FAILURE;
        }
        $attrs = ['role' => $role];
        if ($new = $this->option('new-email')) {
            $new = strtolower(trim($new));
            if (! filter_var($new, FILTER_VALIDATE_EMAIL) || User::where('email', $new)->where('id', '!=', $user->id)->exists()) {
                $this->error("Email baru tidak valid atau sudah dipakai: $new");

                return self::FAILURE;
            }
            $this->line("Email {$user->email} -> $new");
            $attrs['email'] = $new;
        }
        $user->forceFill($attrs)->save();
        $this->info("{$user->email} sekarang: ".User::ROLES[$role]);

        return self::SUCCESS;
    }
}
