<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('antrean', function (Blueprint $table) {
            $table->foreignId('diterbitkan_oleh_loket_id')
                ->nullable()
                ->after('loket_id')
                ->constrained('loket')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('antrean', function (Blueprint $table) {
            $table->dropForeign(['diterbitkan_oleh_loket_id']);
            $table->dropColumn('diterbitkan_oleh_loket_id');
        });
    }
};
