<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel pivot jurnal <-> CP beserta alokasi jam per CP.
     */
    public function up(): void
    {
        Schema::create('journal_competency', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('competency_id')->constrained()->cascadeOnDelete();
            // Porsi jam dari durasi jurnal yang dialokasikan ke CP ini.
            $table->decimal('hours', 4, 1);

            $table->unique(['journal_id', 'competency_id']);
            $table->index('competency_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_competency');
    }
};
