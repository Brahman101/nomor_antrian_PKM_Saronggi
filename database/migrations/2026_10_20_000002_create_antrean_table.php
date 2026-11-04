<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('antrean', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loket_id')->nullable()->constrained('loket')->nullOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('nomor_urut');
            $table->string('status')->default('menunggu');
            $table->unsignedTinyInteger('jumlah_panggil')->default(0);
            $table->timestamp('waktu_antri')->nullable();
            $table->timestamp('waktu_diambil')->nullable();
            $table->timestamp('waktu_dipanggil')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
            $table->timestamps();

            $table->unique(['tanggal', 'nomor_urut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antrean');
    }
};
