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
        Schema::create('surat_trackings', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('surat_id')->constrained('surats')->restrictOnDelete();
            $table->string('status');
            $table->string('keterangan');
            $table->text('catatan')->nullable();
            $table->foreignId('aktor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aktor_nama');
            $table->string('aktor_jabatan');
            $table->foreignId('ke_pegawai_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('ke_nama')->nullable();
            $table->dateTime('waktu');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['surat_id', 'waktu']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_trackings');
    }
};
