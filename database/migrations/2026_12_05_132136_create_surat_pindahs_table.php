<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('surat_pindahs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('surat_id')->unique()->constrained('surats')->restrictOnDelete();
            $table->string('ke_provinsi');
            $table->string('ke_kab_kota');
            $table->string('ke_kecamatan');
            $table->string('ke_desa_kel');
            $table->string('ke_rt');
            $table->string('ke_rw');
            $table->text('ke_alamat_lengkap');
            $table->text('alasan_pindah');
            $table->tinyInteger('jml_pengikut');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_pindahs');
    }
};
