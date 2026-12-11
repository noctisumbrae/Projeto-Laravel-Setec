<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $adicionouVinculoLegado = ! Schema::hasColumn('presencas', 'inscricao_atividade_id');
        $adicionouPresente = ! Schema::hasColumn('presencas', 'presente');

        if ($adicionouVinculoLegado || $adicionouPresente) {
            Schema::table('presencas', function (Blueprint $table) use ($adicionouVinculoLegado, $adicionouPresente) {
                if ($adicionouVinculoLegado) {
                    $table->foreignId('inscricao_atividade_id')->nullable()->unique()
                        ->constrained('inscricao_atividade')->nullOnDelete();
                }
                if ($adicionouPresente) {
                    $table->boolean('presente')->default(false);
                }
            });
        }

        if ($adicionouPresente) {
            DB::table('presencas')
                ->whereNotNull('user_id')
                ->update(['presente' => true]);
        }

        if ($adicionouVinculoLegado) {
            $presencas = DB::table('presencas')
                ->whereNull('inscricao_atividade_id')
                ->whereNotNull('inscricao_id')
                ->whereNotNull('atividade_id')
                ->get(['id', 'inscricao_id', 'atividade_id']);

            foreach ($presencas as $presenca) {
                $vinculoId = DB::table('inscricao_atividade')
                    ->where('inscricao_id', $presenca->inscricao_id)
                    ->where('atividade_id', $presenca->atividade_id)
                    ->value('id');

                if ($vinculoId) {
                    DB::table('presencas')
                        ->where('id', $presenca->id)
                        ->update(['inscricao_atividade_id' => $vinculoId]);
                }
            }
        }
    }

    public function down(): void
    {
        // Keep the compatibility fields so rollback cannot erase certificate attendance data.
    }
};
