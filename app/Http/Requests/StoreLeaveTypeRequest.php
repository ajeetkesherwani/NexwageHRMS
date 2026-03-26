<?php

namespace App\Http\Requests;

class StoreLeaveTypeRequest extends BaseLeaveTypeRequest
{
    public function leaveTypeId(): ?int
    {
        return null;
    }

    protected function usesEditFields(): bool
    {
        return false;
    }
}
