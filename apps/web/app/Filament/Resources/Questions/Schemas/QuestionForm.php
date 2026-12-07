<?php

namespace App\Filament\Resources\Questions\Schemas;

use App\Models\Module;
use App\Models\Question;
use App\Support\QuestionFormData;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class QuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        $is = fn (string ...$types) => fn (Get $get) => in_array($get('type'), $types, true);
        $letters = fn (array $items) => collect(array_values($items))->mapWithKeys(fn ($t, $i) => [$i => chr(65 + $i).'. '.(is_array($t) ? ($t['text'] ?? '') : $t)])->all();

        return $schema->components([
            Section::make('Identitas soal')->columnSpanFull()->columns(3)->schema([
                Select::make('course_id')->label('Mata kuliah')
                    ->relationship('course', 'code', modifyQueryUsing: fn ($query) => ($ids = auth()->user()?->contributableCourseIds()) === null ? $query : $query->whereIn('id', $ids))
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->code} · {$record->name}")
                    ->required()->live()->columnSpan(2),
                Select::make('type')->label('Jenis soal')->options(Question::TYPES)->required()->live()->default('single'),
                Select::make('mod')->label('Modul')->required()
                    ->options(fn (Get $get) => Module::where('course_id', $get('course_id'))->orderBy('number')->get()
                        ->mapWithKeys(fn ($m) => [$m->number => "M{$m->number} · {$m->title}"])),
                TextInput::make('kb')->label('Kegiatan belajar (KB)')->numeric()->minValue(1)->maxValue(9)->default(1)->required(),
                Select::make('diff')->label('Kesulitan')->options([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit'])->default(2)->required(),
                TextInput::make('topic')->label('Topik')->maxLength(255)->columnSpan(2),
                TextInput::make('ext_id')->label('ID soal')->maxLength(30)
                    ->helperText('Kosongkan untuk dibuat otomatis. Jangan ubah ID soal yang sudah terbit: riwayat mahasiswa merujuk ke ID ini.'),
                TextInput::make('src')->label('Rujukan BMP')->placeholder('Modul 1 KB 1, Rangkuman (hlm. 1.24)')->required()->maxLength(255)->columnSpanFull(),
            ]),

            Section::make('Isi soal')->columnSpanFull()->schema([
                Textarea::make('q')->label('Pertanyaan')->rows(3)->required(fn (Get $get) => $get('type') !== 'analysis')->visible($is('single', 'multiple', 'combo', 'analysis', 'essay')),
                Textarea::make('stmt')->label('Pernyataan')->rows(2)->required()->visible($is('cause')),
                Textarea::make('reason')->label('Alasan')->rows(2)->required()->visible($is('cause')),

                Repeater::make('choices')->label('Pilihan jawaban')->visible($is('single', 'multiple'))
                    ->schema([
                        Grid::make(6)->schema([
                            TextInput::make('text')->hiddenLabel()->required()->columnSpan(5),
                            Toggle::make('correct')->label('Benar')->inline(false),
                        ]),
                    ])->defaultItems(4)->minItems(2)->maxItems(8)->reorderable()->addActionLabel('Tambah pilihan')
                    ->helperText(fn (Get $get) => $get('type') === 'single' ? 'Tandai tepat satu jawaban benar.' : 'Tandai semua jawaban yang benar.'),

                Repeater::make('stmts')->label('Pernyataan bernomor')->visible($is('combo'))
                    ->simple(TextInput::make('text')->required())->defaultItems(4)->minItems(2)->reorderable()->addActionLabel('Tambah pernyataan'),
                Repeater::make('combo_opts')->label('Pilihan kombinasi')->visible($is('combo'))
                    ->simple(TextInput::make('text')->required()->placeholder('1 dan 2'))->defaultItems(4)->minItems(2)->live()->addActionLabel('Tambah kombinasi'),
                Select::make('ans_combo')->label('Kombinasi yang benar')->visible($is('combo'))
                    ->options(fn (Get $get) => $letters((array) $get('combo_opts'))),

                Select::make('ans_cause')->label('Jawaban sebab-akibat')->visible($is('cause'))
                    ->options($letters(QuestionFormData::CAUSE)),

                Repeater::make('tf_items')->label('Pernyataan benar / salah')->visible($is('analysis'))
                    ->schema([
                        Grid::make(6)->schema([
                            TextInput::make('text')->hiddenLabel()->required()->columnSpan(5),
                            Toggle::make('true')->label('Benar')->inline(false),
                        ]),
                    ])->defaultItems(3)->minItems(2)->reorderable()->addActionLabel('Tambah pernyataan'),

                Textarea::make('model')->label('Jawaban model')->rows(4)->visible($is('essay')),
                Repeater::make('rubric')->label('Rubrik penilaian')->visible($is('essay'))
                    ->simple(TextInput::make('text')->required())->defaultItems(3)->addActionLabel('Tambah poin rubrik'),

                Textarea::make('exp')->label('Pembahasan')->rows(3)->required(fn (Get $get) => $get('type') !== 'essay')->visible(fn (Get $get) => $get('type') !== 'essay')
                    ->helperText('Jelaskan mengapa kunci benar, dengan kata-kata sendiri. Jangan menyalin paragraf BMP.'),
            ]),

            Section::make('Status')->columnSpanFull()->visibleOn('edit')->columns(2)->schema([
                Placeholder::make('status_label')->label('Status')->content(fn ($record) => Question::STATUSES[$record?->status] ?? '-'),
                Placeholder::make('review_note_view')->label('Catatan peninjau')->content(fn ($record) => $record?->review_note ?: '-'),
            ]),
        ]);
    }
}
