<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['in_app' => 'boolean', 'email' => 'boolean'];
}
