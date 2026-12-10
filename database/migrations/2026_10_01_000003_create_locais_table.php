<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela única de locais (salas, laboratórios e auditórios).
 * O campo "tipo" é validado no LocalRequest.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locais', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('tipo', 20)->default('sala'); // sala | laboratorio | auditorio
            $table->unsignedInteger('capacidade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locais');
    }
};
