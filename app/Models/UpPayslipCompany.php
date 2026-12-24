<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpPayslipCompany extends Model
{
    protected $table = 'up_payslip_companies';

    protected $fillable = [
        'user_id', 'name', 'address', 'logo_path', 'pf_code', 'esi_code',
        'state', 'form_type', 'pf_on_actual_wages',
    ];

    protected $casts = [
        'pf_on_actual_wages' => 'boolean',
    ];
}
