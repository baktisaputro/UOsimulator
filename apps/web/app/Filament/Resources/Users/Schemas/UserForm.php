<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Akun')->columns(2)->schema([
                TextInput::make('name')->label('Nama')->required()->maxLength(100),
                TextInput::make('email')->email()->required()->maxLength(190)->unique(ignoreRecord: true),
                Select::make('role')->label('Peran')->options(User::ROLES)->default('mahasiswa')->required()->live(),
                TextInput::make('password')->label('Password baru')->password()->revealable()->minLength(8)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Isi hanya untuk mereset password (mis. mahasiswa lupa password).' : null),
            ]),
            Section::make('MK yang boleh dikontribusikan')->visible(fn ($get) => $get('role') === 'penyusun')
                ->description('Kontributor hanya bisa menyusun & mengimpor soal untuk MK yang dicentang.')->schema([
                    CheckboxList::make('contributorCourses')->hiddenLabel()->relationship('contributorCourses', 'code')
                        ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->code} · {$record->name}")->columns(2),
                ]),
            Section::make('Mata kuliah yang diikuti')->schema([
                CheckboxList::make('courses')->hiddenLabel()->relationship('courses', 'code')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->code} · {$record->name}")->columns(2),
            ]),
        ]);
    }
}
