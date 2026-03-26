<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Step 1: Add 'name' column only if it does not exist
        Schema::table('office_shifts', function (Blueprint $table) {
            if (!Schema::hasColumn('office_shifts', 'name')) {
                $table->string('name')->nullable()->after('id');
            }
        });

        // Step 2: Copy data if old column exists
        if (Schema::hasColumn('office_shifts', 'shift_name')) {
            DB::statement('UPDATE office_shifts SET name = shift_name');
        }

        // Step 3: Drop old column if it exists
        Schema::table('office_shifts', function (Blueprint $table) {
            if (Schema::hasColumn('office_shifts', 'shift_name')) {
                $table->dropColumn('shift_name');
            }
        });

        // Step 4: Add 'is_default' only if not exists
        Schema::table('office_shifts', function (Blueprint $table) {
            if (!Schema::hasColumn('office_shifts', 'is_default')) {
                $table->boolean('is_default')->default(false);
            }
            // Drop user_id if exists
            if (Schema::hasColumn('office_shifts', 'user_id')) {
                $table->dropColumn('user_id');
            }
        });
    }

    public function down(): void
    {
        // rollback safely
        Schema::table('office_shifts', function (Blueprint $table) {
            if (!Schema::hasColumn('office_shifts', 'shift_name')) {
                $table->string('shift_name')->nullable();
            }

            if (Schema::hasColumn('office_shifts', 'name')) {
                DB::statement('UPDATE office_shifts SET shift_name = name');
                $table->dropColumn('name');
            }

            if (Schema::hasColumn('office_shifts', 'is_default')) {
                $table->dropColumn('is_default');
            }

            if (!Schema::hasColumn('office_shifts', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable();
            }
        });
    }
};