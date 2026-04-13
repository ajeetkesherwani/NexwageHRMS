<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop old if exists to ensure clean slate for enterprise requirement
        Schema::dropIfExists('backup_logs');

        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->string('file_path')->nullable();
            $table->string('status'); // success/failed
            $table->unsignedBigInteger('size')->default(0); // in bytes
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
    }
};
