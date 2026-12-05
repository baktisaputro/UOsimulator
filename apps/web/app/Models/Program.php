<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Program studi (PRD §4.4). */
class Program extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)->withPivot(['suggested_semester', 'is_general']);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(CourseRequest::class);
    }

    public function label(): string
    {
        return $this->name.($this->faculty ? " ({$this->faculty})" : '');
    }
}
