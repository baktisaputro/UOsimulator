<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelMobileTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_panel_bertumpuk_di_hp(): void
    {
        $this->assertTrue(Table::make($this->createStub(\Filament\Tables\Contracts\HasTable::class))->isStackedOnMobile());
    }

    public function test_lencana_merek_sesuai_peran(): void
    {
        $panel = Filament::getPanel('admin');
        foreach (['admin' => 'Admin', 'penyusun' => 'Kontributor'] as $role => $tag) {
            $u = User::factory()->create();
            $u->forceFill(['role' => $role])->save();
            $this->actingAs($u);
            $this->assertStringContainsString('<span class="tag">'.$tag.'</span>', (string) $panel->getBrandLogo());
        }
    }
}
