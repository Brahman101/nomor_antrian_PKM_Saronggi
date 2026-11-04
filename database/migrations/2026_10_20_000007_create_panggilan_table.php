<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panggilan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('antrean_id')->constrained('antrean')->cascadeOnDelete();
            $table->foreignId('loket_id')->nullable()->constrained('loket')->nullOnDelete();
            $table->unsignedInteger('nomor_urut');
            $table->unsignedTinyInteger('jumlah_panggil');
            $table->string('jenis', 20);
            $table->timestamp('waktu');
            $table->index('waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panggilan');
    }
};
