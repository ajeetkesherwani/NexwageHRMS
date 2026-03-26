<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_joining_leave_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->tinyInteger('joining_day_from');
            $table->tinyInteger('joining_day_to');
            $table->decimal('allowed_leaves', 5, 2);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');

            // Shorter index name
            $table->index(['company_id', 'joining_day_from', 'joining_day_to'], 'branch_joining_leave_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_joining_leave_rules');
    }
};