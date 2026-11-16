<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetAssignment extends Model
{
    protected $table = 'asset_assignments';

    protected $guarded = ['id'];


    public function asset() { return $this->belongsTo(Asset::class, "asset_id"); }
    public function employee() { return $this->belongsTo(Employee::class, "employee_id"); }
}
