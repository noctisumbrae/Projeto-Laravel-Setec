<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atividades', function (Blueprint $table) {
            if (! Schema::hasColumn('atividades', 'qr_token')) {
                $table->string('qr_token', 64)->nullable()->unique();
            }
            if (! Schema::hasColumn('atividades', 'presenca_inicio')) {
                $table->timestamp('presenca_inicio')->nullable();
            }
            if (! Schema::hasColumn('atividades', 'presenca_fim')) {
                $table->timestamp('presenca_fim')->nullable();
            }
        });

        Schema::table('presencas', function (Blueprint $table) {
            if (! Schema::hasColumn('presencas', 'inscricao_id')) {
                $table->foreignId('inscricao_id')->nullable()
                    ->constrained('inscricoes')->nullOnDelete();
            }
            if (! Schema::hasColumn('presencas', 'atividade_id')) {
                $table->foreignId('atividade_id')->nullable()
                    ->constrained('atividades')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('presencas', 'user_id')) {
                $table->foreignId('user_id')->nullable()
                    ->constrained('users')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('presencas', 'tipo')) {
                $table->string('tipo', 20)->default('qr');
            }
            if (! Schema::hasColumn('presencas', 'justificativa')) {
                $table->text('justificativa')->nullable();
            }
            if (! Schema::hasColumn('presencas', 'ip_address')) {
                $table->string('ip_address', 45)->nullable();
            }
            if (! Schema::hasColumn('presencas', 'user_agent')) {
                $table->text('user_agent')->nullable();
            }
            if (! Schema::hasColumn('presencas', 'corrigida_por')) {
                $table->foreignId('corrigida_por')->nullable()
                    ->constrained('users')->nullOnDelete();
            }

            $table->unique(['atividade_id', 'user_id']);
            $table->index(['atividade_id', 'registrada_em']);
        });

        $presencasLegadas = DB::table('presencas')
            ->where('presente', true)
            ->whereNull('atividade_id')
            ->get();

        foreach ($presencasLegadas as $presenca) {
            $vinculo = DB::table('inscricao_atividade')
                ->where('id', $presenca->inscricao_atividade_id)
                ->first();

            $inscricao = $vinculo
                ? DB::table('inscricoes')->where('id', $vinculo->inscricao_id)->first()
                : null;

            if (! $vinculo || ! $inscricao) {
                continue;
            }

            DB::table('presencas')->where('id', $presenca->id)->update([
                'inscricao_id' => $inscricao->id,
                'atividade_id' => $vinculo->atividade_id,
                'user_id' => $inscricao->user_id,
                'tipo' => 'qr',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('presencas', function (Blueprint $table) {
            $table->dropUnique('presencas_atividade_id_user_id_unique');
            $table->dropIndex('presencas_atividade_id_registrada_em_index');
            $table->dropConstrainedForeignId('inscricao_id');
            $table->dropConstrainedForeignId('atividade_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('corrigida_por');
            $table->dropColumn(['tipo', 'justificativa', 'ip_address', 'user_agent']);
        });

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
