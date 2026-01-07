<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->timestamp('clock_in_time');
            $table->timestamp('clock_out_time')->nullable();
            $table->integer('total_work_seconds')->default(0);
            $table->integer('total_break_seconds')->default(0);
            $table->enum('state', ['NOT_STARTED', 'WORKING', 'ON_BREAK', 'CLOCKED_OUT'])->default('NOT_STARTED');
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['user_id', 'date']);
            $table->index(['user_id', 'state']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_logs');
    }
};
