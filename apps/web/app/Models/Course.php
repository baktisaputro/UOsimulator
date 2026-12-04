<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['exam_calc' => 'boolean', 'is_active' => 'boolean'];

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('number');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class)->withPivot(['suggested_semester', 'is_general']);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrolments')->withTimestamps();
    }

    /** Bank soal dalam format JSON yang dibaca simulator: hanya soal berstatus published. */
    public function toBank(): array
    {
        return [
            'code' => $this->code,
            'libCode' => $this->lib_code,
            'name' => $this->name,
            'sks' => $this->sks,
            'authors' => $this->authors,
            'exam' => ['n' => $this->exam_n, 'minutes' => $this->exam_minutes, 'calc' => $this->exam_calc],
            'minScore' => (int) $this->min_score,
            'modules' => $this->modules->mapWithKeys(fn ($m) => [(string) $m->number => $m->title])->all(),
            'questions' => $this->questions()->where('status', Question::PUBLISHED)->whereNull('issues')->orderBy('id')->get()
                ->map->toSimulator()->values()->all(),
        ];
    }
}
