<?php

namespace App\Filament\Resources\Courses\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mata kuliah')->columnSpanFull()->columns(3)->schema([
                TextInput::make('code')->label('Kode MK')->required()->maxLength(20)->unique(ignoreRecord: true)->placeholder('EKMA4483'),
                TextInput::make('lib_code')->label('Kode BMP')->maxLength(30)->placeholder('EKMA448301'),
                TextInput::make('sks')->label('SKS')->numeric()->minValue(1)->maxValue(6),
                TextInput::make('name')->label('Nama')->required()->maxLength(255)->columnSpan(2),
                TextInput::make('authors')->label('Penulis BMP')->maxLength(255),
            ]),
            Section::make('Format simulasi ujian')->columnSpanFull()->columns(4)->schema([
                TextInput::make('exam_n')->label('Jumlah soal')->numeric()->minValue(5)->maxValue(100)->default(50)->required(),
                TextInput::make('exam_minutes')->label('Durasi (menit)')->numeric()->minValue(5)->maxValue(240)->default(60)->required(),
                TextInput::make('min_score')->label('Ambang nilai minimum (%)')->numeric()->integer()->minValue(0)->maxValue(100)->default(30)->required()
                    ->helperText('Batas minimal UAS untuk MK ini. Bawaan UT: 30%.'),
                Toggle::make('exam_calc')->label('MK hitungan')->inline(false),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false)->helperText('MK nonaktif tidak bisa dipilih mahasiswa.'),
            ]),
        ]);
    }
}
