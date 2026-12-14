<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 100);
            $table->string('course_name', 100);
            $table->dateTime('deadline');
            $table->text('description')->nullable();
            $table->enum('status', ['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'])->default('Belum Dikerjakan');
            $table->enum('priority', ['High', 'Medium', 'Low'])->default('Medium');
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'deadline', 'status', 'priority'], 'tasks_user_deadline_status_priority_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
