<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    protected $table = 'integrations';

    protected $guarded = ['id'];

    protected $casts = ['settings' => 'array', 'events' => 'array', 'last_triggered_at' => 'datetime'];
    protected $hidden = ['api_key'];

}
