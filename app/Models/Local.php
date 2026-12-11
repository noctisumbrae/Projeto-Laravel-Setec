<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** MODEL PROVISÓRIO - pertence à EQUIPE 1 (salas, laboratórios e auditórios). */
class Local extends Model
{
    protected $table = 'locais';

    protected $fillable = ['nome', 'tipo', 'capacidade'];

    public function atividades(): HasMany
    {
        return $this->hasMany(Atividade::class);
    }
}
