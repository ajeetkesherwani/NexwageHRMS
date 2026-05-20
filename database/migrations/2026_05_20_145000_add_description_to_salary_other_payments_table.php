<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('salary_other_payments', 'other_payment_description')) {
            Schema::table('salary_other_payments', function (Blueprint $table) {
                $table->string('other_payment_description', 255)->nullable()->after('other_payment_title');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('salary_other_payments', 'other_payment_description')) {
            Schema::table('salary_other_payments', function (Blueprint $table) {
                $table->dropColumn('other_payment_description');
            });
        }
    }
};
