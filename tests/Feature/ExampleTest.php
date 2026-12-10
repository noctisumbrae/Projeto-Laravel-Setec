<?php

namespace Tests\Feature;

use Database\Seeders\Equipe2DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();
        $this->seed(Equipe2DemoSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('Semana de Tecnologia');
    }

    public function test_programacao_e_publica(): void
    {
        $this->withoutVite();
        $this->seed(Equipe2DemoSeeder::class);

        $this->get('/programacao')
            ->assertOk();
    }

    public function test_area_administrativa_exige_autenticacao(): void
    {
        $this->withHeader('Accept', 'application/json')
            ->get('/admin/presencas')
            ->assertUnauthorized();
    }
}
