<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use App\Models\User;

class NotificationService
{
    /**
     * Send Template Based Notification
     */
    public function sendTemplatedEmail($companyId, $type, $employee, $data = [])
    {
        $template = \DB::table('email_templates')
            ->where('company_id', $companyId)
            ->where('template_type', $type)
            ->first();

        if (!$template) return;

        $body = $template->body;
        
        // Dynamic placeholders replacement
        $placeholders = array_merge([
            'employee_name' => $employee->full_name,
            'staff_id' => $employee->staff_id
        ], $data);

        foreach ($placeholders as $key => $value) {
            $body = str_replace('{{' . $key . '}}', $value, $body);
        }

        // Logic to send email (Mail::to($employee->email)->send(...))
        return true;
    }
}
