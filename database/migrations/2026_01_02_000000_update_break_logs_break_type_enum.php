<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('break_logs', function (Blueprint $table) {
            $table->enum('break_type', ['LUNCH', 'COFFEE', 'TEA', 'PRAYER', 'MEETING', 'RESTROOM', 'PERSONAL', 'OTHER'])->default('OTHER')->change();
        });
    }

    public function down(): void
    {
        Schema::table('break_logs', function (Blueprint $table) {
            $table->enum('break_type', ['LUNCH', 'COFFEE', 'RESTROOM', 'OTHER'])->default('OTHER')->change();
        });
    }
};