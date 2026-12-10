<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela única de edições da Semana de Tecnologia.
 *
 * Reúne o contrato usado por todas as equipes:
 *  - Equipe 1 (administração): status planejada/ativa/encerrada;
 *  - Equipe 2 (inscrições): valor, períodos e limites por tipo de participante.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edicoes', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->unsignedSmallInteger('ano')->unique();
            $table->text('descricao')->nullable();
            $table->date('data_inicio');
            $table->date('data_fim');

            // planejada | ativa | encerrada
            $table->string('status', 20)->default('planejada')->index();

            $table->decimal('valor_inscricao', 8, 2)->default(0);
            $table->date('inscricao_inicio_fatec')->nullable();
            $table->date('inscricao_fim_fatec')->nullable();
            $table->boolean('inscricoes_externas_habilitadas')->default(false);
            $table->date('inscricao_inicio_externo')->nullable();
            $table->date('inscricao_fim_externo')->nullable();
            $table->unsignedSmallInteger('limite_palestras')->nullable();  // null = sem limite
            $table->unsignedSmallInteger('limite_minicursos')->nullable(); // null = sem limite

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edicoes');
    }
};
