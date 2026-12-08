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
        Schema::create('penduduks', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('rt_id')->nullable()->constrained('rts')->nullOnDelete();
            $table->char('nik', 16)->unique();
            $table->char('no_kk', 16)->nullable()->index();
            $table->string('nama')->index();
            $table->string('jenis_kelamin');
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->string('agama')->nullable();
            $table->string('pendidikan')->nullable();
            $table->string('pekerjaan')->nullable();
            $table->string('status_kawin')->nullable();
            $table->string('hub_dgn_kk')->nullable();
            $table->tinyInteger('hub_dgn_kk_urutan')->nullable();
            $table->string('warga_negara')->default('WNI');
            $table->string('negara_nama')->nullable();
            $table->string('no_passport')->nullable();
            $table->string('kitas_kitap')->nullable();
            $table->text('alamat');
            $table->string('status')->default('aktif');
            $table->date('tanggal_meninggal')->nullable();
            $table->string('foto_ktp_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penduduks');
    }
};
