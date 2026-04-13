<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /**
     * Log a sensitive action
     */
    public static function log($module, $action, $targetId = null, $oldData = null, $newData = null)
    {
        $user = Auth::user();
        
        return AuditLog::create([
            'company_id' => $user->company_id ?? 0,
            'user_id' => $user->id ?? 0,
            'module' => $module,
            'action' => $action,
            'target_id' => $targetId,
            'old_data' => $oldData,
            'new_data' => $newData,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }
}
