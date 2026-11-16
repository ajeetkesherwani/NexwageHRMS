<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalWorkflow extends Model
{
    protected $table = 'approval_workflows';

    protected $guarded = ['id'];


    public function steps() { return $this->hasMany(ApprovalWorkflowStep::class, "workflow_id")->orderBy("step_order"); }
}
