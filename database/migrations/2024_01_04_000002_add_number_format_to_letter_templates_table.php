<?php

declare(strict_types=1);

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
        Schema::table('letter_templates', function (Blueprint $table): void {
            $table->string('number_format', 120)
                ->nullable()
                ->after('code')
                ->comment('Format kustom nomor surat, jika null menggunakan config default');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('letter_templates', function (Blueprint $table): void {
            $table->dropColumn('number_format');
        });
    }
};
