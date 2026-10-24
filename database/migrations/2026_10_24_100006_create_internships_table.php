<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel penempatan PKL yang menghubungkan siswa, perusahaan, guru, dan mentor.
     */
    public function up(): void
    {
        Schema::create('internships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('mentor_id')->constrained('users')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('active');
            // Penilaian akhir oleh Mentor Industri.
            $table->unsignedTinyInteger('attitude_score')->nullable();
            $table->text('final_notes')->nullable();
            $table->timestamp('assessed_at')->nullable();
            // Kode unik untuk verifikasi sertifikat via QR code.
            $table->ulid('certificate_code')->nullable()->unique();
            $table->timestamps();

            // Index komposit mengikuti pola query dashboard setiap role.
            $table->index(['student_id', 'status']);
            $table->index(['teacher_id', 'status']);
            $table->index(['mentor_id', 'status']);
            $table->index(['company_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internships');
    }
};
