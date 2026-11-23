<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom feedback dosen & penanda sesi ujian (UTP/UAP) pada session_reports
        Schema::table('session_reports', function (Blueprint $table) {
            $table->text('dosen_feedback')->nullable()->after('issues');
            $table->boolean('is_exam_session')->default(false)->after('status');
        });

        // 2. Tabel pengawas khusus sesi UTP/UAP (menggantikan asprak reguler pada sesi tersebut)
        Schema::create('report_proctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('session_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_proctors');

        Schema::table('session_reports', function (Blueprint $table) {
            $table->dropColumn(['dosen_feedback', 'is_exam_session']);
        });
    }
};