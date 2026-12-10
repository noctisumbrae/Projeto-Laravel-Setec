<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Local onde as atividades acontecem (sala, laboratório ou auditório).
 */
class Local extends Model
{
    public const TIPOS = ['sala', 'laboratorio', 'auditorio'];

    protected $table = 'locais';

    protected $fillable = ['nome', 'tipo', 'capacidade'];

    public function atividades(): HasMany
    {
        return $this->hasMany(Atividade::class);
    }

    public function getRotuloTipoAttribute(): string
    {
        return match ($this->tipo) {
            'laboratorio' => 'Laboratório',
            'auditorio' => 'Auditório',
            default => 'Sala',
        };
    }
}
