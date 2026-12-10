<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Vínculo entre uma inscrição e uma atividade (tabela pivô com status próprio).
 *
 * status: selecionada (não reserva vaga) | confirmada (vaga garantida) | lotada
 * A presença (Equipe 4) e o certificado (Equipe 5) usam apenas linhas confirmadas.
 */
class InscricaoAtividade extends Model
{
    public const SELECIONADA = 'selecionada';
    public const CONFIRMADA  = 'confirmada';
    public const LOTADA      = 'lotada';

    protected $table = 'inscricao_atividade';

    protected $fillable = ['inscricao_id', 'atividade_id', 'status'];

    public function inscricao(): BelongsTo
    {
        return $this->belongsTo(Inscricao::class);
    }

    public function atividade(): BelongsTo
    {
        return $this->belongsTo(Atividade::class);
    }

    public function presenca(): HasOne
    {
        return $this->hasOne(Presenca::class, 'inscricao_atividade_id');
    }

    public function estaConfirmada(): bool
    {
        return $this->status === self::CONFIRMADA;
    }
}
