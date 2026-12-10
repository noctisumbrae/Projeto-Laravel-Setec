<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Atividade da Semana de Tecnologia (palestra ou minicurso).
 *
 * Também concentra as regras de vagas e conflito de horário usadas pelo
 * módulo de inscrições (Equipe 2) e o token de presença usado pela Equipe 4.
 */
class Atividade extends Model
{
    public const TIPO_PALESTRA  = 'palestra';
    public const TIPO_MINICURSO = 'minicurso';

    /** EQUIPE 4 - janela de check-in: abre 1h antes e fecha 2h após o término. */
    public const CHECKIN_ANTECEDENCIA_MINUTOS = 60;
    public const CHECKIN_TOLERANCIA_MINUTOS   = 120;

    protected $table = 'atividades';

    protected $fillable = [
        'edicao_id', 'local_id', 'titulo', 'descricao', 'tipo',
        'responsavel', 'inicio', 'duracao_minutos', 'capacidade', 'qr_token',
    ];

    protected $casts = [
        'inicio' => 'datetime',
    ];

    // ---------- Relacionamentos ----------

    public function edicao(): BelongsTo
    {
        return $this->belongsTo(Edicao::class);
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }

    public function inscricoes(): BelongsToMany
    {
        return $this->belongsToMany(Inscricao::class, 'inscricao_atividade')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function inscricaoAtividades(): HasMany
    {
        return $this->hasMany(InscricaoAtividade::class);
    }

    /** Presenças de todas as escolhas confirmadas desta atividade (Equipe 4). */
    public function presencas(): HasManyThrough
    {
        return $this->hasManyThrough(
            Presenca::class,
            InscricaoAtividade::class,
            'atividade_id',
            'inscricao_atividade_id',
        );
    }

    public function hasToken(): bool
    {
        return ! empty($this->qr_token);
    }

    // ---------- Escopos ----------

    /** Carrega a quantidade de vagas já CONFIRMADAS em uma única consulta (evita N+1). */
    public function scopeComOcupacao(Builder $query): Builder
    {
        return $query->withCount([
            'inscricoes as ocupadas' => fn ($q) => $q->where('inscricao_atividade.status', Inscricao::ATIVIDADE_CONFIRMADA),
        ]);
    }

    // ---------- Acessores ----------

    public function getFimAttribute(): Carbon
    {
        return $this->inicio->copy()->addMinutes($this->duracao_minutos);
    }

    /** Vagas = capacidade - inscrições confirmadas (selecionar não ocupa vaga). */
    public function getVagasDisponiveisAttribute(): int
    {
        $ocupadas = $this->ocupadas
            ?? $this->inscricoes()->wherePivot('status', Inscricao::ATIVIDADE_CONFIRMADA)->count();

        return max(0, $this->capacidade - $ocupadas);
    }

    public function getRotuloTipoAttribute(): string
    {
        return $this->tipo === self::TIPO_MINICURSO ? 'Minicurso' : 'Palestra';
    }

    // ---------- Check-in por QR Code (Equipe 4) ----------

    /** Início e fim da janela em que o participante pode confirmar presença. */
    public function janelaCheckin(): array
    {
        return [
            $this->inicio->copy()->subMinutes(self::CHECKIN_ANTECEDENCIA_MINUTOS),
            $this->fim->copy()->addMinutes(self::CHECKIN_TOLERANCIA_MINUTOS),
        ];
    }

    public function checkinAberto(): bool
    {
        if ((bool) config('app.presenca_sem_janela', false)) {
            return true;
        }

        [$abre, $fecha] = $this->janelaCheckin();

        return now()->between($abre, $fecha);
    }

    // ---------- Regras de horário ----------

    /** Duas atividades conflitam quando os intervalos se sobrepõem. */
    public function conflitaCom(Atividade $outra): bool
    {
        return $this->inicio->lt($outra->fim) && $this->fim->gt($outra->inicio);
    }

    /**
     * Procura pares de atividades com horários sobrepostos.
     *
     * @param  Collection<int, Atividade>  $atividades
     * @return array<int, array{0: Atividade, 1: Atividade}>
     */
    public static function encontrarConflitos(Collection $atividades): array
    {
        $lista = $atividades->sortBy('inicio')->values();
        $conflitos = [];

        for ($i = 0; $i < $lista->count(); $i++) {
            for ($j = $i + 1; $j < $lista->count(); $j++) {
                if ($lista[$i]->conflitaCom($lista[$j])) {
                    $conflitos[] = [$lista[$i], $lista[$j]];
                }
            }
        }

        return $conflitos;
    }
}
