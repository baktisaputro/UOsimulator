<?php

namespace App\Filament\Resources\ExtensionReleases\Pages;

use App\Filament\Resources\ExtensionReleases\ExtensionReleaseResource;
use App\Support\Contributor;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Storage;

class CreateExtensionRelease extends CreateRecord
{
    protected static string $resource = ExtensionReleaseResource::class;

    /** Server menghitung checksum & ukuran, dan menolak zip yang versinya beda atau mengandung pola kredensial. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $disk = Storage::disk('local');
        $abs = $disk->path($data['file_path']);
        $issues = Contributor::inspectZip($abs, $data['version']);
        if ($issues) {
            $disk->delete($data['file_path']);
            Notification::make()->title('Paket ditolak')->body(implode("\n", $issues))->danger()->persistent()->send();
            throw new Halt;
        }

        return $data + ['sha256' => hash_file('sha256', $abs), 'size' => filesize($abs), 'released_at' => now()];
    }
}
