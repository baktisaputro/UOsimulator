<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnnouncementRead extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['read_at' => 'datetime', 'dismissed_at' => 'datetime'];
}
