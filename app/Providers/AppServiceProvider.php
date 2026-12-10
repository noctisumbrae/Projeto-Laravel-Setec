<?php

namespace App\Providers;

use App\Models\Inscricao;
use App\Policies\InscricaoPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Registra explicitamente a policy que garante que um participante
        // só acesse a própria inscrição.
        Gate::policy(Inscricao::class, InscricaoPolicy::class);
    }
}
