<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel perusahaan/industri mitra beserta parameter geofencing.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('industry_sector', 100);
            $table->string('address');
            $table->string('city', 100)->index();
            // Presisi 7 digit desimal ~ akurasi 1 cm, cukup untuk geofencing.
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedSmallInteger('radius_meters')->default(100);
            $table->time('work_start_time')->default('08:00:00');
            $table->time('work_end_time')->default('16:00:00');
            $table->unsignedTinyInteger('late_tolerance_minutes')->default(15);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
