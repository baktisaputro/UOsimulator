<?php

namespace App\Support;

use App\Models\ActiveSession;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * PRD §4.9 B2: sinyal akun dipakai bersama, hanya angka dari device_id (string acak cookie first-party).
 * Tidak ada IP, user agent, atau sidik jari. Tidak ada penegakan: hasilnya hanya pesan ramah lewat Notifier.
 */
class AccountSignals
{
    /** Catat bahwa perangkat ini aktif hari ini (paling sering sekali per 10 menit per perangkat). */
    public static function touch(User $u, ?string $device): void
    {
        if (! $device || str_starts_with($device, ActiveSession::LEGACY)) {
            return;
        }
        if (! Cache::add("devact:{$u->id}:$device", 1, 600)) {
            return;
        }
        DB::table('device_activity')->upsert([['user_id' => $u->id, 'device_id' => $device, 'day' => now()->toDateString(), 'last_at' => now()]],
            ['user_id', 'device_id', 'day'], ['last_at']);
    }

    private static function bump(User $u, string $device, string $col): void
    {
        DB::table('device_activity')->upsert([['user_id' => $u->id, 'device_id' => $device, 'day' => now()->toDateString(), 'last_at' => now(), $col => 1]],
            ['user_id', 'device_id', 'day'], [$col => DB::raw("$col + 1"), 'last_at' => now()]);
    }

    /** Simpan sesi berjalan: bila perangkat lain akun ini juga menyimpan sesi dalam beberapa menit terakhir → latihan bersamaan. */
    public static function onSessionSaved(User $u, string $device): void
    {
        $since = now()->subMinutes(config('simulator.sharing.overlap_minutes'));
        $other = ActiveSession::where('user_id', $u->id)->where('device_id', '!=', $device)->where('device_id', 'not like', ActiveSession::LEGACY.'%')
            ->where('updated_at', '>=', $since)->exists();
        if ($other && Cache::add("overlap:{$u->id}:$device", 1, 60 * config('simulator.sharing.overlap_minutes'))) {
            self::bump($u, $device, 'overlaps');
        }
    }

    public static function onTakeover(User $u, string $device): void
    {
        self::bump($u, $device, 'takeovers');
    }

    /** Angka 7 hari terakhir untuk satu akun. */
    public static function counts(int $userId): array
    {
        $q = DB::table('device_activity')->where('user_id', $userId)->where('day', '>=', now()->subDays(6)->toDateString());

        return ['devices_7d' => (clone $q)->distinct()->count('device_id'), 'overlaps_7d' => (int) (clone $q)->sum('overlaps'), 'takeovers_7d' => (int) (clone $q)->sum('takeovers')];
    }

    public static function flagged(array $c): bool
    {
        $t = config('simulator.sharing');

        return $c['devices_7d'] >= $t['devices_7d'] || $c['overlaps_7d'] >= $t['overlaps_7d'] || $c['takeovers_7d'] >= $t['takeovers_7d'];
    }

    /** Evaluasi harian. Mengembalikan [ditandai baru, pesan dikirim, dihapus]. */
    public static function evaluate(): array
    {
        $cfg = config('simulator.sharing');
        $stats = [0, 0, 0];
        $ids = DB::table('device_activity')->where('day', '>=', now()->subDays(6)->toDateString())->distinct()->pluck('user_id')
            ->merge(DB::table('account_signals')->whereNull('cleared_at')->pluck('user_id'))->unique();
        foreach ($ids as $id) {
            $u = User::find($id);
            if (! $u) {
                continue;
            }
            $c = self::counts($id);
            $row = DB::table('account_signals')->where('user_id', $id)->where('type', 'shared_use')->first();
            $open = $row && ! $row->cleared_at;
            if (self::flagged($c)) {
                if (! $open) {
                    DB::table('account_signals')->updateOrInsert(['user_id' => $id, 'type' => 'shared_use'],
                        ['counts' => json_encode($c), 'first_flagged_at' => now(), 'last_evaluated_at' => now(), 'below_since' => null, 'cleared_at' => null, 'message_shown_at' => null]);
                    $stats[0]++;
                    $row = DB::table('account_signals')->where('user_id', $id)->where('type', 'shared_use')->first();
                } else {
                    DB::table('account_signals')->where('id', $row->id)->update(['counts' => json_encode($c), 'last_evaluated_at' => now(), 'below_since' => null]);
                }
                if (! $row->message_shown_at || now()->diffInDays($row->message_shown_at, true) >= $cfg['message_every_days']) {
                    self::message($u);
                    DB::table('account_signals')->where('id', $row->id)->update(['message_shown_at' => now()]);
                    $stats[1]++;
                }
            } elseif ($open) {
                $below = $row->below_since ? \Illuminate\Support\Carbon::parse($row->below_since) : now();
                $clear = now()->diffInDays($below, true) >= $cfg['clear_days'];
                DB::table('account_signals')->where('id', $row->id)->update(['counts' => json_encode($c), 'last_evaluated_at' => now(),
                    'below_since' => $below, 'cleared_at' => $clear ? now() : null]);
                $stats[2] += $clear ? 1 : 0;
            }
        }
        DB::table('device_activity')->where('day', '<', now()->subDays($cfg['keep_days'])->toDateString())->delete();

        return $stats;
    }

    /** Pesan ramah untuk mahasiswa; pesan tegas + notifikasi admin untuk peran khusus (tidak ditoleransi). */
    private static function message(User $u): void
    {
        if ($u->isAuthor()) {
            $role = $u->isAdmin() ? 'admin' : 'kontributor';
            Notifier::send($u, 'berbagi.peran_khusus', ['role' => $role, 'message' => 'Akun ini terlihat dipakai di beberapa perangkat sekaligus. Akun '.$role.' memegang hak menerbitkan soal dan poin, jadi hanya boleh dipakai Anda sendiri. Bila ada yang memakai akun Anda, ganti kata sandi sekarang.'], url: '/pengaturan/kata-sandi', dedupe: now()->toDateString());
            Notifier::admins('Akun peran khusus ditandai berbagi', "{$u->name} ({$role}) terlihat dipakai di beberapa perangkat. Tinjau dan hubungi pemilik akun.", null, 'heroicon-o-shield-exclamation');

            return;
        }
        Notifier::send($u, 'berbagi.pesan', ['message' => 'Akun ini tampaknya dipakai di beberapa perangkat atau oleh beberapa orang, dan itu tidak masalah untuk saat ini. Supaya progres, riwayat, dan remedial masing-masing tidak tercampur, ajak teman membuat akun sendiri lewat tautan undangan Anda. '.config('simulator.invite.benefit_copy')], url: '/undang', dedupe: now()->toDateString());
    }

    public static function flaggedCount(): int
    {
        return DB::table('account_signals')->whereNull('cleared_at')->whereNotNull('first_flagged_at')->count();
    }
}
