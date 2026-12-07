<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\UserNotice;
use App\Support\Notifier;
use Illuminate\Http\Request;

/** Pusat notifikasi pengguna (PRD §4.10 komponen 3–4). */
class NotificationController extends Controller
{
    /** Notifikasi personal yang masih berlaku + pengumuman yang menyasar pengguna ini, terbaru dulu. */
    public static function feed(User $u, int $limit = 50): array
    {
        $personal = $u->notifications()->where('type', UserNotice::class)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest()->limit($limit)->get()
            ->map(fn ($n) => ['id' => $n->id, 'kind' => 'n', 'title' => $n->data['title'] ?? '', 'body' => $n->data['body'] ?? '', 'url' => $n->data['url'] ?? null,
                'priority' => $n->data['priority'] ?? 'penting', 'read' => (bool) $n->read_at, 'at' => $n->created_at]);
        $ann = Announcement::forUser($u)->reject(fn ($a) => $a->dismissed_at_user)
            ->map(fn ($a) => ['id' => 'a'.$a->id, 'kind' => 'a', 'title' => $a->title, 'body' => $a->body, 'url' => $a->url,
                'priority' => $a->priority, 'read' => (bool) $a->read_at_user, 'at' => $a->starts_at ?? $a->created_at]);

        return $personal->concat($ann)->sortByDesc('at')->values()->take($limit)->all();
    }

    public static function unread(User $u): int
    {
        return collect(self::feed($u, 100))->where('read', false)->count();
    }

    public function index(Request $request)
    {
        return view('pemberitahuan', ['items' => self::feed($request->user())]);
    }

    /** Untuk simulator: jumlah belum dibaca + daftar ringkas. */
    public function api(Request $request)
    {
        $items = self::feed($request->user(), 20);

        return response()->json(['unread' => collect($items)->where('read', false)->count(),
            'items' => array_map(fn ($i) => ['id' => $i['id'], 'title' => $i['title'], 'body' => $i['body'], 'url' => $i['url'], 'priority' => $i['priority'], 'read' => $i['read'], 'at' => $i['at']?->toIso8601String()], $items)]);
    }

    public function read(Request $request, string $id)
    {
        $this->mark($request->user(), $id, 'read_at');

        return $request->expectsJson() ? response()->noContent() : back();
    }

    /** Tutup (sembunyikan) satu item: notifikasi personal dihapus, pengumuman ditandai ditutup. */
    public function destroy(Request $request, string $id)
    {
        $u = $request->user();
        if (self::isAnnouncement($id)) {
            $this->mark($u, $id, 'dismissed_at');
        } else {
            $u->notifications()->whereKey($id)->delete();
        }

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Pemberitahuan dihapus.');
    }

    public function readAll(Request $request)
    {
        $u = $request->user();
        $u->unreadNotifications()->where('type', UserNotice::class)->update(['read_at' => now()]);
        foreach (Announcement::forUser($u) as $a) {
            if (! $a->read_at_user) {
                AnnouncementRead::updateOrCreate(['announcement_id' => $a->id, 'user_id' => $u->id], ['read_at' => now()]);
            }
        }

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Semua pemberitahuan ditandai dibaca.');
    }

    /** id pengumuman berbentuk a<angka>; uuid notifikasi personal bisa saja diawali huruf "a". */
    private static function isAnnouncement(string $id): bool
    {
        return (bool) preg_match('/^a\d+$/', $id);
    }

    private function mark(User $u, string $id, string $col): void
    {
        if (self::isAnnouncement($id)) {
            $a = Announcement::active()->find((int) substr($id, 1));
            abort_unless($a && $a->targets($u), 404);
            AnnouncementRead::updateOrCreate(['announcement_id' => $a->id, 'user_id' => $u->id], [$col => now()] + ($col === 'dismissed_at' ? ['read_at' => now()] : []));

            return;
        }
        $u->notifications()->whereKey($id)->first()?->markAsRead();
    }

    public function settings(Request $request)
    {
        $u = $request->user();
        $prefs = NotificationPreference::where('user_id', $u->id)->get()->keyBy('category');

        return view('pengaturan-notifikasi', ['cats' => Notifier::categoriesFor($u), 'prefs' => $prefs, 'mail' => (bool) config('kontributor.send_mail')]);
    }

    public function saveSettings(Request $request)
    {
        $u = $request->user();
        foreach (Notifier::categoriesFor($u) as $key => $c) {
            if ($c['mandatory']) {
                continue;
            }
            NotificationPreference::updateOrCreate(['user_id' => $u->id, 'category' => $key],
                ['in_app' => $request->boolean("in_app.$key"), 'email' => $request->boolean("email.$key")]);
        }

        return back()->with('status', 'Pengaturan pemberitahuan disimpan.');
    }

    /** Tautan berhenti berlangganan di email (bertanda tangan, tanpa perlu masuk). Hanya kategori opsional. */
    public function unsubscribe(Request $request, User $user, string $category)
    {
        abort_unless(isset(config('notifikasi.categories')[$category]) && ! Notifier::isMandatory($category), 404);
        NotificationPreference::updateOrCreate(['user_id' => $user->id, 'category' => $category], ['email' => false]);

        return view('dokumen', ['title' => 'Berhenti berlangganan', 'html' => new \Illuminate\Support\HtmlString('<p>Anda tidak akan lagi menerima email untuk kategori <b>'.e(config('notifikasi.categories')[$category]['label']).'</b>. Pemberitahuan tetap terlihat di aplikasi, dan pengaturan bisa diubah kapan saja di halaman Pengaturan pemberitahuan.</p>')]);
    }
}
