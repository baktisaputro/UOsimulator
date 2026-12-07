<?php

namespace App\Models;

use App\Observers\QuestionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(QuestionObserver::class)]
class Question extends Model
{
    public const DRAFT = 'draft';
    public const REVIEW = 'review';
    public const PUBLISHED = 'published';

    /** Ditarik dari simulator karena salah/melanggar (PRD §4.6). Tidak bisa diubah kontributor; admin bisa memulihkannya ke draf. */
    public const WITHDRAWN = 'withdrawn';

    public const STATUSES = [self::DRAFT => 'Draf', self::REVIEW => 'Perlu ditinjau', self::PUBLISHED => 'Terbit', self::WITHDRAWN => 'Ditarik'];

    public const STATUS_COLORS = [self::DRAFT => 'gray', self::REVIEW => 'warning', self::PUBLISHED => 'success', self::WITHDRAWN => 'danger'];

    public const TYPES = [
        'single' => 'Pilihan ganda',
        'multiple' => 'Jawaban ganda',
        'combo' => 'Kombinasi pernyataan',
        'cause' => 'Sebab-akibat',
        'analysis' => 'Benar / Salah',
        'essay' => 'Esai',
    ];

    /** Kolom di body JSON, sesuai format bank soal simulator. */
    public const BODY_KEYS = ['q', 'stmt', 'reason', 'stmts', 'opts', 'comboOpts', 'ans', 'exp', 'model', 'rubric'];

    protected $guarded = ['id'];

    protected $casts = ['body' => 'array', 'issues' => 'array'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(QuestionAudit::class)->latest('created_at')->latest('id');
    }

    public function isValid(): bool
    {
        return empty($this->issues);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /** Bentuk soal untuk simulator (sama dengan format file data/*.json). */
    public function toSimulator(): array
    {
        return array_merge([
            'id' => $this->ext_id,
            'type' => $this->type,
            'mod' => $this->mod,
            'kb' => $this->kb,
            'topic' => $this->topic,
            'diff' => $this->diff,
        ], array_filter($this->body ?? [], fn ($v) => $v !== null), ['src' => $this->src]);
    }

    /** Atribut model dari satu soal format simulator. */
    public static function attributesFromSimulator(array $q): array
    {
        return [
            'ext_id' => $q['id'],
            'type' => $q['type'],
            'mod' => (int) $q['mod'],
            'kb' => (int) ($q['kb'] ?? 1),
            'diff' => (int) ($q['diff'] ?? 2),
            'topic' => $q['topic'] ?? null,
            'src' => $q['src'] ?? null,
            'body' => array_intersect_key($q, array_flip(self::BODY_KEYS)),
        ];
    }
}
