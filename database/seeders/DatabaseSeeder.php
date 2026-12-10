<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Dados de demonstração do evento (edição, locais, atividades e usuários).
        $this->call(Equipe2DemoSeeder::class);

        // Os dados fictícios de certificados são opcionais e usados pelos testes:
        // php artisan db:seed --class=CertificadosTesteSeeder
    }
}
