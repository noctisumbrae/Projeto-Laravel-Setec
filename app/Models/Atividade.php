<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
class Atividade extends Model
{
    public const TIPO_PALESTRA  = 'palestra';
    public const TIPO_MINICURSO = 'minicurso';
    public const TURNOS = ['manha', 'tarde', 'noite'];

    protected $table = 'atividades';

    protected $fillable = [
        'edicao_id', 'local_id', 'titulo', 'descricao', 'tipo', 'turno',
        'responsavel', 'inicio', 'duracao_minutos', 'data', 'horario',
        'duracao', 'capacidade',
        'qr_token', 'presenca_inicio', 'presenca_fim',
    ];

    protected $casts = [
        'inicio' => 'datetime',
        'data' => 'date',
        'presenca_inicio' => 'datetime',
        'presenca_fim' => 'datetime',
        'duracao' => 'integer',
    ];

    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class);
    }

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

    // ---------- Acesso conveniente ----------

    public function getTipoLabelAttribute(): string
    {
        return match ($this->tipo) {
            self::TIPO_PALESTRA => 'Palestra',
            self::TIPO_MINICURSO => 'Minicurso',
            default => ucfirst($this->tipo),
        };
    }

    public function getTurnoLabelAttribute(): string
    {
        return match ($this->turno) {
            'manha' => 'Manhã',
            'tarde' => 'Tarde',
            'noite' => 'Noite',
            default => 'Não informado',
        };
    }

    public function participanteConfirmado(User $user): bool
    {
        return $user->inscricoes()
            ->where('edicao_id', $this->edicao_id)
            ->where('status', Inscricao::CONFIRMADA)
            ->whereHas('atividades', function ($query) {
                $query->where('atividades.id', $this->id)
                    ->where('inscricao_atividade.status', Inscricao::ATIVIDADE_CONFIRMADA);
            })
            ->exists();
    }

    public function getCapacidadeDisponivelAttribute(): int
    {
        $totalInscritos = $this->inscricoes()
            ->wherePivot('status', 'confirmada')
            ->count();

        return max(0, $this->capacidade - $totalInscritos);
    }
}