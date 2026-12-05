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
        Schema::create('surat_lampirans', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('surat_id')->constrained('surats')->restrictOnDelete();
            $table->foreignId('pihak_id')->nullable()->constrained('surat_pihaks')->nullOnDelete();
            $table->string('jenis');
            $table->string('disk')->default('private');
            $table->string('path');
            $table->string('nama_asli');
            $table->string('mime');
            $table->unsignedInteger('ukuran');
            $table->char('hash', 64)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_lampirans');
    }
};
