<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atividades', function (Blueprint $table) {
            if (! Schema::hasColumn('atividades', 'qr_token')) {
                $table->string('qr_token', 64)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('atividades', 'presenca_inicio')) {
                $table->timestamp('presenca_inicio')->nullable();
            }
            if (! Schema::hasColumn('atividades', 'presenca_fim')) {
                $table->timestamp('presenca_fim')->nullable();
            }
        });

        Schema::create('presencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscricao_id')->constrained('inscricoes')->cascadeOnDelete();
            $table->foreignId('atividade_id')->constrained('atividades')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('registrada_em');
            $table->string('tipo', 20)->default('qr');
            $table->text('justificativa')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->foreignId('corrigida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['atividade_id', 'user_id']);
            $table->index(['atividade_id', 'registrada_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presencas');

        Schema::table('atividades', function (Blueprint $table) {
            if (Schema::hasColumn('atividades', 'qr_token')) {
                $table->dropUnique(['qr_token']);
                $table->dropColumn('qr_token');
            }
            if (Schema::hasColumn('atividades', 'presenca_inicio')) {
                $table->dropColumn('presenca_inicio');
            }
            if (Schema::hasColumn('atividades', 'presenca_fim')) {
                $table->dropColumn('presenca_fim');
            }
        });
    }
};
