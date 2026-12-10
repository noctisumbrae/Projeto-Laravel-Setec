<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presenca extends Model
{
    protected $table = 'presencas';

    protected $fillable = [
        'inscricao_id',
        'atividade_id',
        'user_id',
        'registrada_em',
        'tipo',
        'justificativa',
        'ip_address',
        'user_agent',
        'corrigida_por',
    ];

    protected function casts(): array
    {
        return [
            'registrada_em' => 'datetime',
        ];
    }

    public function inscricao(): BelongsTo
    {
        return $this->belongsTo(Inscricao::class);
    }

    public function atividade(): BelongsTo
    {
        return $this->belongsTo(Atividade::class);
    }

    public function participante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function corrigidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrigida_por');
    }
}
