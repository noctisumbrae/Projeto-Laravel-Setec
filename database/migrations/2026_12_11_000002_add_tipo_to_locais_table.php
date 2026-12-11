<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('locais') && ! Schema::hasColumn('locais', 'tipo')) {
            Schema::table('locais', function (Blueprint $table) {
                $table->string('tipo', 20)->default('sala');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('locais') && Schema::hasColumn('locais', 'tipo')) {
            Schema::table('locais', function (Blueprint $table) {
                $table->dropColumn('tipo');
            });
        }
    }
};
