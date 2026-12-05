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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->char('nik', 16)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);
            $table->foreignId('penduduk_id')->nullable()->constrained('penduduks')->nullOnDelete();
            $table->timestamp('last_login_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['penduduk_id']);
            $table->dropUnique(['nik']);
            $table->dropColumn([
                'nik',
                'is_active',
                'must_change_password',
                'penduduk_id',
                'last_login_at',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
