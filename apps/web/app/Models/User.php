<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, \Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication, \Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['mahasiswa' => 'Mahasiswa', 'penyusun' => 'Kontributor', 'admin' => 'Admin'];

    /** `role` sengaja tidak fillable: peran hanya diubah admin, bukan lewat form pendaftaran. */
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'profiled_at' => 'datetime',
            'semester' => 'integer',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    // PRD §4.9 E: 2FA aplikasi autentikator untuk panel (admin & penyusun), dengan kode pemulihan.
    public function getAppAuthenticationSecret(): ?string { return $this->app_authentication_secret; }

    public function saveAppAuthenticationSecret(#[\SensitiveParameter] ?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
        \App\Models\QuestionAudit::create(['user_id' => $this->id, 'user_name' => $this->name, 'action' => 'keamanan', 'note' => $secret ? '2FA diaktifkan' : '2FA dimatikan']);
    }

    public function getAppAuthenticationHolderName(): string { return $this->email; }

    public function getAppAuthenticationRecoveryCodes(): ?array { return $this->app_authentication_recovery_codes; }

    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }

    protected static function booted(): void
    {
        // Peran kontributor dicabut lewat form mana pun: daftar MK kontribusinya ikut dikosongkan.
        static::updated(function (self $u) {
            // PRD §4.9 E: penggantian kata sandi (halaman pengaturan maupun profil panel) tercatat di audit log.
            if ($u->wasChanged('password')) {
                \App\Models\QuestionAudit::create(['user_id' => $u->id, 'user_name' => $u->name, 'action' => 'keamanan', 'note' => 'Kata sandi diganti; sesi lain dicabut']);
            }
            if ($u->wasChanged('role') && $u->getOriginal('role') === 'penyusun' && $u->role === 'mahasiswa') {
                $u->contributorCourses()->detach();
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAuthor(): bool
    {
        return in_array($this->role, ['penyusun', 'admin'], true);
    }

    /** Panel /admin hanya untuk penyusun soal dan admin. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAuthor();
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'enrolments')->withPivot('favorite_at')->withTimestamps();
    }

    /** MK yang boleh dikontribusikan (PRD §4.5). Admin tidak dibatasi. */
    public function contributorCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'contributor_courses')->withTimestamps();
    }

    public function canContributeTo(?int $courseId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->isAuthor() && $courseId && $this->contributorCourses()->whereKey($courseId)->exists();
    }

    /** ID MK yang boleh disentuh; null = semua (admin). */
    public function contributableCourseIds(): ?array
    {
        return $this->isAdmin() ? null : $this->contributorCourses()->pluck('courses.id')->all();
    }

    public function contributorApplications(): HasMany
    {
        return $this->hasMany(ContributorApplication::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }
}
