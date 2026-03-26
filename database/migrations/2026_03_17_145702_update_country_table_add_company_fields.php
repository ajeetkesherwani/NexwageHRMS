<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateCountryTableAddCompanyFields extends Migration
{
    public function up()
    {
        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'company_type')) {
                $table->string('company_type', 191)->nullable();
            }
            if (!Schema::hasColumn('companies', 'trading_name')) {
                $table->string('trading_name', 191)->nullable();
            }
            if (!Schema::hasColumn('companies', 'registration_no')) {
                $table->string('registration_no', 191)->nullable();
            }
            if (!Schema::hasColumn('companies', 'contact_no')) {
                $table->string('contact_no', 191)->nullable();
            }
            if (!Schema::hasColumn('companies', 'pan_number')) {
                $table->string('pan_number', 191)->nullable();
            }
            if (!Schema::hasColumn('companies', 'email')) {
                $table->string('email', 191)->nullable();
            }
            if (!Schema::hasColumn('companies', 'website')) {
                $table->string('website', 191)->nullable();
            }
            if (!Schema::hasColumn('companies', 'location_id')) {
                $table->bigInteger('location_id')->unsigned()->nullable();
            }
            if (!Schema::hasColumn('companies', 'company_logo')) {
                $table->string('company_logo', 191)->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('companies', function (Blueprint $table) {
            $columns = [
                'company_type', 'trading_name', 'registration_no', 'contact_no', 'pan_number',
                'email', 'website', 'location_id', 'company_logo'
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('companies', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
}