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
        Schema::create('surat_pihaks', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('surat_id')->constrained('surats')->restrictOnDelete();
            $table->string('peran');
            $table->tinyInteger('urutan')->default(1);
            $table->foreignId('penduduk_id')->nullable()->constrained('penduduks')->nullOnDelete();
            $table->string('nik')->nullable();
            $table->string('nik_jenis')->nullable();
            $table->string('nama');
            $table->string('jenis_kelamin');
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->string('agama');
            $table->string('pendidikan');
            $table->string('pekerjaan');
            $table->string('status_kawin');
            $table->string('no_kk');
            $table->string('warga_negara');
            $table->string('negara_nama');
            $table->string('no_passport');
            $table->string('kitas_kitap');
            $table->text('alamat')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->index(['surat_id', 'peran']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_pihaks');
    }
};
