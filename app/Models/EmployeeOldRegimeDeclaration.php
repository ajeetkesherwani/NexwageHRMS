<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeOldRegimeDeclaration extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'section',
        'description',
        'document_number',
        'pran_number',
        'user_type',
        'disease_name',
        'amount',
        'approved_amount',
        'attachment',
        'status',
        'hr_remark',
        'premium_self_amount',
        'premium_parent_amount',
        'checkup_self_amount',
        'checkup_parent_amount',
        'medical_exp_self_amount',
        'medical_exp_parent_amount',
        'is_senior_citizen',
        'is_family_senior_citizen',
        'nature_of_disability',
        'type_of_disability',
        'dependent_type',
        'dependent_pan',
        'dependent_aadhar',
        'form_10ia_date',
        'form_10ia_ack_no',
        'udid_number',
        'loan_from',
        'loan_account_no',
        'loan_date',
        'total_loan_amount',
        'loan_outstanding_amount',
        'donee_name',
        'donee_address',
        'donee_city',
        'donee_pin',
        'donee_state',
        'donation_other_mode',
        'donation_cash',
        'pan_of_donee',
        'transaction_reference_number',
        'ifsc_code',
        'lta_excess_fair_amount',
        'lta_excess_frequency_amount',
        'lta_recovered_amount',
        'lta_exempt_amount',
    ];

    protected $casts = [
        'is_senior_citizen' => 'boolean',
        'is_family_senior_citizen' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
