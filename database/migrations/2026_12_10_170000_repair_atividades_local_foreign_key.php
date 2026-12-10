<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        $foreignKeys = DB::select("PRAGMA foreign_key_list('atividades')");
        $localForeignKey = collect($foreignKeys)->firstWhere('from', 'local_id');

        if (! $localForeignKey || $localForeignKey->table === 'locals') {
            return;
        }

        $columns = Schema::getColumnListing('atividades');
        $requiredColumns = [
            'id', 'edicao_id', 'local_id', 'titulo', 'descricao', 'tipo',
            'responsavel', 'inicio', 'duracao_minutos', 'capacidade',
            'created_at', 'updated_at', 'data', 'horario', 'duracao',
            'qr_token', 'presenca_inicio', 'presenca_fim',
        ];

        if (array_diff($requiredColumns, $columns) !== []) {
            throw new RuntimeException('A tabela atividades tem uma estrutura inesperada e não pode ser reparada automaticamente.');
        }

        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            Schema::create('atividades_repaired', function (Blueprint $table) {
                $table->id();
                $table->foreignId('edicao_id')->constrained('edicoes')->cascadeOnDelete();
                $table->foreignId('local_id')->constrained('locals');
                $table->string('titulo');
                $table->text('descricao')->nullable();
                $table->string('tipo', 20);
                $table->string('responsavel');
                $table->dateTime('inicio');
                $table->unsignedSmallInteger('duracao_minutos');
                $table->unsignedInteger('capacidade');
                $table->timestamps();
                $table->date('data')->nullable();
                $table->time('horario')->nullable();
                $table->unsignedInteger('duracao')->nullable();
                $table->string('qr_token', 64)->nullable()->unique();
                $table->timestamp('presenca_inicio')->nullable();
                $table->timestamp('presenca_fim')->nullable();
                $table->index(['edicao_id', 'inicio']);
            });

            DB::statement(
                'INSERT INTO atividades_repaired ('.implode(', ', $requiredColumns).') '.
                'SELECT '.implode(', ', $requiredColumns).' FROM atividades'
            );

            Schema::drop('atividades');
            Schema::rename('atividades_repaired', 'atividades');
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }

        $violations = DB::select('PRAGMA foreign_key_check');

        if ($violations !== []) {
            throw new RuntimeException('A validação das chaves estrangeiras falhou após reparar atividades.');
        }
    }

    public function down(): void
    {
        // A migração corrige referências inválidas sem alterar dados da aplicação.
    }
};
