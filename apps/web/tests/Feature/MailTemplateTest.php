<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\UserNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Tests\TestCase;

/** Email pemberitahuan: bahasa Indonesia formal, judul tampil, tampilan merek situs, tanpa aset pihak ketiga. */
class MailTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_pemberitahuan_berbahasa_indonesia_dan_bermerek_situs(): void
    {
        $u = User::factory()->create(['name' => 'Ani Mahasiswa']);
        $mail = (new UserNotice('Bank soal e-Bisnis sudah tersedia', 'Bank soal yang Anda minta kini bisa dipakai.', '/mata-kuliah', true, 'soal.terbit'))->toMail($u);
        $html = (string) $mail->render();
        $text = (string) app(Markdown::class)->renderText($mail->markdown, $mail->data());

        foreach ([$html, $text] as $out) {
            foreach (['Regards', 'Hello', 'All rights reserved', 'having trouble', 'laravel.com'] as $en) {
                $this->assertStringNotContainsString($en, $out);
            }
            $this->assertStringContainsString('Tim UO Simulator', $out);
            $this->assertStringContainsString('Bank soal e-Bisnis sudah tersedia', $out);
        }
        $this->assertMatchesRegularExpression('#<h1[^>]*>Bank soal e-Bisnis sudah tersedia</h1>#', $html);
        $this->assertStringContainsString('Halo, Ani Mahasiswa.', $html);
        $this->assertStringContainsString('background-color: #163f94', $html);
        $this->assertMatchesRegularExpression('#<a href="[^"]*berhenti-langganan[^"]*"[^>]*>Berhenti berlangganan</a>#', $html);
        $this->assertStringContainsString('bukan layanan resmi Universitas Terbuka', $html);
    }
}
