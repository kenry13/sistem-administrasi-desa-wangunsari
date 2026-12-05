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
        Schema::create('surats', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('jenis')->index();
            $table->string('status')->index();
            $table->foreignId('pemohon_id')->constrained('penduduks')->restrictOnDelete();
            $table->foreignId('untuk_penduduk_id')->nullable()->constrained('penduduks')->nullOnDelete();
            $table->foreignId('rt_id')->nullable()->constrained('rts')->nullOnDelete();
            $table->foreignId('rw_id')->nullable()->constrained('rws')->nullOnDelete();
            $table->string('pemohon_nama');
            $table->string('pemohon_nik');
            $table->string('untuk_nama')->nullable();
            $table->string('untuk_nik')->nullable();
            $table->string('no_resi')->unique();
            $table->string('reg_no')->nullable()->unique();
            $table->string('no_surat')->nullable()->unique();
            $table->date('tanggal_surat')->nullable();
            $table->string('rt_ketua_nama')->nullable();
            $table->string('rt_ketua_nik')->nullable();
            $table->string('rw_ketua_nama')->nullable();
            $table->string('rw_ketua_nik')->nullable();
            $table->foreignId('penandatangan_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('penandatangan_nama')->nullable();
            $table->string('penandatangan_nip')->nullable();
            $table->string('penandatangan_jabatan')->nullable();
            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'rt_id']);
            $table->index(['status', 'rw_id']);
            $table->index(['pemohon_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surats');
    }
};
