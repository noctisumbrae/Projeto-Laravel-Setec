<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('atividades', 'turno')) {
            Schema::table('atividades', function (Blueprint $table) {
                $table->string('turno', 10)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('atividades', 'turno')) {
            Schema::table('atividades', function (Blueprint $table) {
                $table->dropColumn('turno');
            });
        }
    }
};
