<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_reports', function (Blueprint $table) {
            $table->time('exam_start_time')->nullable()->after('exam_room');
            $table->time('exam_end_time')->nullable()->after('exam_start_time');
        });
    }

    public function down(): void
    {
        Schema::table('session_reports', function (Blueprint $table) {
            $table->dropColumn(['exam_start_time', 'exam_end_time']);
        });
    }
};