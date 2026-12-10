<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EQUIPE 4 - Token usado no QR Code de presença de cada atividade.
 *
 * O token é gerado sob demanda pelo QrCodeService e pode ser regenerado
 * pelo administrador, invalidando QR Codes impressos anteriormente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atividades', function (Blueprint $table) {
            $table->string('qr_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('atividades', function (Blueprint $table) {
            $table->dropUnique(['qr_token']);
            $table->dropColumn('qr_token');
        });
    }
};
