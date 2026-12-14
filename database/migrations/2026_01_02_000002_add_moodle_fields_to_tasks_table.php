<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('completed_at');
            $table->unsignedBigInteger('moodle_assignment_id')->nullable()->after('source');
            $table->unsignedBigInteger('moodle_course_id')->nullable()->after('moodle_assignment_id');

            $table->unique(['user_id', 'moodle_assignment_id'], 'tasks_user_moodle_assignment_unique');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropUnique('tasks_user_moodle_assignment_unique');
            $table->dropColumn([
                'source',
                'moodle_assignment_id',
                'moodle_course_id',
            ]);
        });
    }
};
