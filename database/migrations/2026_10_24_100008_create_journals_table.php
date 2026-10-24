<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel jurnal kegiatan harian siswa.
     */
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('title');
            $table->text('description');
            $table->decimal('duration_hours', 4, 1);
            $table->string('evidence_path')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('mentor_feedback')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            // Waktu pengiriman, dipakai untuk mengukur disiplin pengisian jurnal.
            $table->dateTime('submitted_at');
            $table->timestamps();

            // Anti-Rapel: satu jurnal per hari per penempatan.
            $table->unique(['internship_id', 'date']);
            $table->index(['internship_id', 'status']);
            $table->index(['status', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
