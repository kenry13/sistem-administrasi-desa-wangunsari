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
        Schema::create('surat_nikahs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('surat_id')->unique()->constrained('surats')->restrictOnDelete();
            $table->date('tanggal');
            $table->time('waktu');
            $table->text('tempat');
            $table->string('dengan_seorang')->nullable();
            $table->string('calon_a');
            $table->string('calon_b');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_nikahs');
    }
};
