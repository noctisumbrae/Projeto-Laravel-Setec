
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('atividades')) {
            Schema::create('atividades', function (Blueprint $table) {
                $table->id();
                $table->string('titulo');
                $table->text('descricao');
                $table->enum('tipo', ['palestra', 'minicurso']);
                $table->string('responsavel');
                $table->date('data');
                $table->time('horario');
                $table->unsignedInteger('duracao');
                $table->unsignedInteger('capacidade');
                $table->foreignId('local_id')->constrained('locals')->restrictOnDelete();
                $table->timestamps();
            });

            return;
        }

        Schema::table('atividades', function (Blueprint $table) {
            if (! Schema::hasColumn('atividades', 'data')) {
                $table->date('data')->nullable();
            }
            if (! Schema::hasColumn('atividades', 'horario')) {
                $table->time('horario')->nullable();
            }
            if (! Schema::hasColumn('atividades', 'duracao')) {
                $table->unsignedInteger('duracao')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('atividades', 'edicao_id')) {
            Schema::dropIfExists('atividades');
            return;
        }

        Schema::table('atividades', function (Blueprint $table) {
            $columns = collect(['data', 'horario', 'duracao'])
                ->filter(fn (string $column) => Schema::hasColumn('atividades', $column))
                ->all();

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
