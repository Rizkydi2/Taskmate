<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('moodle_user_id')->nullable()->unique()->after('role');
            $table->string('moodle_username', 100)->nullable()->unique()->after('moodle_user_id');
            $table->text('moodle_token')->nullable()->after('moodle_username');
            $table->timestamp('moodle_synced_at')->nullable()->after('moodle_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['moodle_user_id']);
            $table->dropUnique(['moodle_username']);
            $table->dropColumn([
                'moodle_user_id',
                'moodle_username',
                'moodle_token',
                'moodle_synced_at',
            ]);
        });
    }
};
