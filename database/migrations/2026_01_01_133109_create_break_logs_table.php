<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('break_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('time_log_id')->constrained('time_logs')->onDelete('cascade');
            $table->timestamp('break_start_time');
            $table->timestamp('break_end_time')->nullable();
            $table->integer('duration_seconds')->default(0);
            $table->enum('break_type', ['LUNCH', 'COFFEE', 'RESTROOM', 'OTHER'])->default('OTHER');
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['user_id', 'break_start_time']);
            $table->index(['time_log_id', 'break_start_time']);
            $table->index(['user_id', 'break_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('break_logs');
    }
};
