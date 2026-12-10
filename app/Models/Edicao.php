<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Edição da Semana de Tecnologia.
 *
 * A coluna "status" define o ciclo de vida (planejada → ativa → encerrada).
 * Os métodos de período de inscrição pertencem às regras da própria edição e
 * são usados pelo módulo de inscrições (Equipe 2).
 */
class Edicao extends Model
{
    public const PLANEJADA = 'planejada';
    public const ATIVA     = 'ativa';
    public const ENCERRADA = 'encerrada';

    public const STATUS = [
        self::PLANEJADA,
        self::ATIVA,
        self::ENCERRADA,
    ];

    protected $table = 'edicoes';

    protected $fillable = [
        'nome', 'ano', 'descricao', 'data_inicio', 'data_fim', 'status',
        'valor_inscricao',
        'inscricao_inicio_fatec', 'inscricao_fim_fatec',
        'inscricoes_externas_habilitadas',
        'inscricao_inicio_externo', 'inscricao_fim_externo',
        'limite_palestras', 'limite_minicursos',
    ];

    protected $casts = [
        'data_inicio' => 'date',
        'data_fim' => 'date',
        'valor_inscricao' => 'decimal:2',
        'inscricao_inicio_fatec' => 'date',
        'inscricao_fim_fatec' => 'date',
        'inscricoes_externas_habilitadas' => 'boolean',
        'inscricao_inicio_externo' => 'date',
        'inscricao_fim_externo' => 'date',
    ];

    // ---------- Relacionamentos ----------

    public function atividades(): HasMany
    {
        return $this->hasMany(Atividade::class);
    }

    public function inscricoes(): HasMany
    {
        return $this->hasMany(Inscricao::class);
    }

    // ---------- Estado ----------

    public function estaAtiva(): bool
    {
        return $this->status === self::ATIVA;
    }

    public function estaEncerrada(): bool
    {
        return $this->status === self::ENCERRADA;
    }

    public function scopeAtiva(Builder $query): Builder
    {
        return $query->where('status', self::ATIVA);
    }

    /** Edição vigente = a edição ativa mais recente. */
    public static function vigente(): ?self
    {
        return static::ativa()->orderByDesc('ano')->first();
    }

    // ---------- Regras de período de inscrição ----------

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    public function periodoPara(string $tipoParticipante): array
    {
        if ($tipoParticipante === User::TIPO_ALUNO) {
            return [$this->inscricao_inicio_fatec, $this->inscricao_fim_fatec];
        }

        if (! $this->inscricoes_externas_habilitadas) {
            return [null, null];
        }

        return [$this->inscricao_inicio_externo, $this->inscricao_fim_externo];
    }

    public function inscricoesAbertasPara(string $tipoParticipante): bool
    {
        [$inicio, $fim] = $this->periodoPara($tipoParticipante);

        if (! $inicio || ! $fim) {
            return false;
        }

        return today()->between($inicio, $fim);
    }

    /** Explica por que as inscrições estão fechadas (null se estiverem abertas). */
    public function motivoInscricaoFechada(string $tipoParticipante): ?string
    {
        if ($this->inscricoesAbertasPara($tipoParticipante)) {
            return null;
        }

        [$inicio, $fim] = $this->periodoPara($tipoParticipante);

        if ($tipoParticipante === User::TIPO_EXTERNO && ! $this->inscricoes_externas_habilitadas) {
            return 'As inscrições para o público externo não estão habilitadas nesta edição.';
        }

        if (! $inicio || ! $fim) {
            return 'O período de inscrição ainda não foi definido.';
        }

        return today()->lt($inicio)
            ? 'As inscrições abrem em ' . $inicio->format('d/m/Y') . '.'
            : 'O período de inscrição terminou em ' . $fim->format('d/m/Y') . '.';
    }

    /** Texto do período para exibição (ex.: "01/11/2026 a 20/11/2026"). */
    public function descricaoPeriodo(string $tipoParticipante): string
    {
        [$inicio, $fim] = $this->periodoPara($tipoParticipante);

        if (! $inicio || ! $fim) {
            return $tipoParticipante === User::TIPO_EXTERNO && ! $this->inscricoes_externas_habilitadas
                ? 'Não habilitadas'
                : 'A definir';
        }

        return $inicio->format('d/m/Y') . ' a ' . $fim->format('d/m/Y');
    }
}
