<?php

namespace App\Support;

use App\Models\QuestionAudit;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** PRD §4.8: kode undangan & atribusi satu tingkat. Tidak memberi manfaat apa pun. */
class Referrals
{
    public static function normalize(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string) $code));
    }

    /** Kode personal pengguna; dibuat saat pertama dibutuhkan. */
    public static function personalCode(User $u): ReferralCode
    {
        if ($c = ReferralCode::where('type', 'personal')->where('user_id', $u->id)->first()) {
            return $c;
        }
        $abc = config('afiliasi.alphabet');
        do {
            $code = 'UO-';
            for ($i = 0; $i < config('afiliasi.length'); $i++) {
                $code .= $abc[random_int(0, strlen($abc) - 1)];
            }
        } while (ReferralCode::where('code', $code)->exists());

        return ReferralCode::create(['code' => $code, 'type' => 'personal', 'user_id' => $u->id, 'active' => true]);
    }

    public static function campaignCode(): string
    {
        $abc = config('afiliasi.alphabet');
        do {
            $code = 'K-';
            for ($i = 0; $i < 8; $i++) {
                $code .= $abc[random_int(0, strlen($abc) - 1)];
            }
        } while (ReferralCode::where('code', $code)->exists());

        return $code;
    }

    /**
     * Lekatkan pengundang ke $invitee lewat kode. Mengembalikan null bila berhasil, atau pesan generik bila tidak.
     * Ditolak: kode tak dikenal/tak bisa dipakai, kode sendiri, siklus (pemilik kode diundang oleh $invitee), sudah punya pengundang.
     */
    public static function attach(User $invitee, string $raw, string $via): ?string
    {
        $code = ReferralCode::where('code', self::normalize($raw))->first();
        if (! $code || $code->unusableReason()) {
            return 'Kode undangan tidak berlaku.';
        }
        if ($code->user_id === $invitee->id) {
            return 'Kode undangan milik Anda sendiri tidak bisa dipakai.';
        }
        if ($code->user_id && Referral::where('invitee_id', $code->user_id)->where('inviter_id', $invitee->id)->where('status', 'active')->exists()) {
            return 'Kode undangan tidak berlaku.';
        }

        return DB::transaction(function () use ($invitee, $code, $via) {
            User::whereKey($invitee->id)->lockForUpdate()->first();
            if (Referral::where('invitee_id', $invitee->id)->exists()) {
                return 'Akun Anda sudah tercatat bergabung lewat undangan.';
            }
            Referral::create(['invitee_id' => $invitee->id, 'inviter_id' => $code->user_id, 'code_id' => $code->id,
                'attributed_via' => $via, 'attributed_at' => now()]);
            if ($code->owner) {
                Notifier::send($code->owner, 'afiliasi.teman_daftar', dedupe: 'inv'.$invitee->id);
            }

            return null;
        });
    }

    /** Koreksi admin: lekatkan atau pindahkan pengundang. Alasan wajib, tercatat di audit log. */
    public static function adminAssign(User $invitee, ReferralCode $code, string $reason, User $by): void
    {
        abort_if(trim($reason) === '', 422);
        abort_if($code->user_id === $invitee->id, 422, 'Tidak bisa mengundang diri sendiri.');
        abort_if($code->user_id && Referral::where('invitee_id', $code->user_id)->where('inviter_id', $invitee->id)->where('status', 'active')->exists(), 422, 'Hubungan melingkar ditolak.');
        DB::transaction(function () use ($invitee, $code, $reason, $by) {
            $old = Referral::where('invitee_id', $invitee->id)->with('code')->first();
            Referral::updateOrCreate(['invitee_id' => $invitee->id], ['inviter_id' => $code->user_id, 'code_id' => $code->id, 'attributed_via' => 'admin',
                'attributed_at' => now(), 'status' => 'active', 'voided_by' => null, 'voided_at' => null, 'void_reason' => null]);
            self::audit($by, "Atribusi {$invitee->email}: ".($old?->code?->code ?? '-')." → {$code->code}. Alasan: $reason");
        });
    }

    public static function void(Referral $r, string $reason, User $by): void
    {
        abort_if(trim($reason) === '', 422);
        $r->update(['status' => 'void', 'voided_by' => $by->id, 'voided_at' => now(), 'void_reason' => mb_strimwidth($reason, 0, 255)]);
        self::audit($by, "Atribusi dibatalkan: {$r->invitee?->email} (kode {$r->code?->code}). Alasan: $reason");
    }

    public static function audit(User $by, string $note): void
    {
        QuestionAudit::create(['user_id' => $by->id, 'user_name' => $by->name, 'action' => 'afiliasi', 'note' => mb_strimwidth($note, 0, 255)]);
    }

    /** Angka agregat untuk pengundang: tanpa identitas. */
    public static function invitedCount(User $u): int
    {
        return Referral::where('inviter_id', $u->id)->where('status', 'active')->count();
    }

    /** Kode yang pendaftarannya dalam satu jam melewati ambang (24 jam terakhir). */
    public static function suspiciousCodeIds(): array
    {
        $since = now()->subDay();
        $rows = Referral::where('attributed_at', '>=', $since)->whereNotNull('code_id')->get(['code_id', 'attributed_at']);
        $max = config('afiliasi.suspicious_per_hour');

        return $rows->groupBy(fn ($r) => $r->code_id.'|'.$r->attributed_at->format('YmdH'))
            ->filter(fn ($g) => $g->count() > $max)->keys()->map(fn ($k) => (int) explode('|', $k)[0])->unique()->values()->all();
    }

    public static function profileWindowOpen(User $u): bool
    {
        return $u->created_at && $u->created_at->gt(now()->subDays(config('afiliasi.profile_window_days')))
            && ! Referral::where('invitee_id', $u->id)->exists();
    }
}
