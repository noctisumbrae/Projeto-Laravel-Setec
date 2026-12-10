<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_de_login_oferece_cadastro_e_recuperacao_de_senha(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('administrador ou aluno/participante')
            ->assertSee(route('password.request'))
            ->assertSee(route('participantes.create'));
    }

    public function test_erros_de_cadastro_sao_exibidos_em_portugues_sem_repeticao_no_resumo(): void
    {
        $response = $this->from(route('participantes.create'))
            ->post(route('participantes.store'), [
                'name' => 'Participante Teste',
                'email' => 'participante@example.com',
                'telefone' => '18999990000',
                'tipo_participante' => User::TIPO_EXTERNO,
                'cpf' => '12345678900',
                'password' => 'senha-segura-123',
                'password_confirmation' => 'senha-diferente',
            ]);

        $response->assertRedirect(route('participantes.create'))
            ->assertSessionHasErrors([
                'cpf' => 'O CPF informado é inválido.',
                'password' => 'A senha e a confirmação não conferem.',
            ]);

        $pagina = $this->get(route('participantes.create'))->assertOk();
        $conteudo = $pagina->getContent();

        $pagina->assertSee('Não foi possível criar sua conta. Confira os campos destacados abaixo.')
            ->assertDontSee('validation.confirmed');
        $this->assertSame(1, substr_count($conteudo, 'O CPF informado é inválido.'));
        $this->assertSame(1, substr_count($conteudo, 'A senha e a confirmação não conferem.'));
    }

    public function test_admin_consegue_entrar_e_e_direcionado_ao_painel(): void
    {
        $admin = User::factory()->create([
            'perfil' => User::PERFIL_ADMIN,
            'password' => 'senha-segura-123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'senha-segura-123',
        ]);

        $response->assertRedirect(route('presencas.index'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_aluno_consegue_entrar_e_e_direcionado_as_inscricoes(): void
    {
        $aluno = User::factory()->create([
            'perfil' => User::PERFIL_PARTICIPANTE,
            'tipo_participante' => User::TIPO_ALUNO,
            'password' => 'senha-segura-123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $aluno->email,
            'password' => 'senha-segura-123',
        ]);

        $response->assertRedirect(route('inscricoes.index'));
        $this->assertAuthenticatedAs($aluno);
    }

    public function test_senha_incorreta_nao_autentica(): void
    {
        $aluno = User::factory()->create([
            'password' => 'senha-segura-123',
        ]);

        $response = $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $aluno->email,
                'password' => 'senha-incorreta',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_pagina_de_recuperacao_envia_link_de_redefinicao(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->get(route('password.request'))->assertOk();

        $response = $this->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('sucesso');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_link_valido_permite_redefinir_a_senha(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->get(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))->assertOk();

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'nova-senha-segura',
            'password_confirmation' => 'nova-senha-segura',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('sucesso');
        $this->assertTrue(Hash::check('nova-senha-segura', $user->fresh()->password));
    }

    public function test_usuario_autenticado_pode_sair(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
