<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EQUIPE 4 - Presença de um participante em uma atividade confirmada.
 *
 * Cada registro de "presencas" aponta para uma linha de "inscricao_atividade"
 * (a escolha confirmada do participante), garantindo uma presença única por
 * participante/atividade.
 */
class Presenca extends Model
{
    protected $table = 'presencas';

    protected $fillable = [
        'inscricao_atividade_id',
        'presente',
        'registrada_em',
    ];

    protected $casts = [
        'presente' => 'boolean',
        'registrada_em' => 'datetime',
    ];

    public function inscricaoAtividade(): BelongsTo
    {
        return $this->belongsTo(InscricaoAtividade::class, 'inscricao_atividade_id');
    }
}
