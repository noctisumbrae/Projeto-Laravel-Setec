<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Policies\InscricaoPolicy;
use App\Models\Inscricao;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Inscricao::class, InscricaoPolicy::class);
        Gate::define('manage-events', fn (User $user): bool => $user->ehAdmin());
    }
}