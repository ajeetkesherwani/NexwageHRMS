<?php

namespace App\Http\Requests;

class UpdateLeaveTypeRequest extends BaseLeaveTypeRequest
{
    public function leaveTypeId(): ?int
    {
        return $this->integer('hidden_leave_id') ?: null;
    }

    protected function usesEditFields(): bool
    {
        return true;
    }
}
