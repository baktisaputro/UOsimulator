<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** `role` tidak fillable di model, jadi diisi eksplisit di sini (hanya admin yang sampai ke halaman ini). */
    protected function handleRecordCreation(array $data): Model
    {
        return tap(new (static::getModel()), fn ($u) => $u->forceFill($data)->save());
    }
}
