<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('feature', ['tagging', 'priority', 'summary']);
            $table->enum('status', ['sukses', 'gagal', 'timeout', 'tidak_valid']);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->boolean('used_fallback')->default(false);
            $table->string('error_code', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['created_at', 'feature', 'status'], 'ai_logs_created_feature_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_logs');
    }
};
