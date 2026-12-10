<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\User;
use Database\Seeders\Equipe2DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EQUIPE 2 - inscrição e escolha de atividades pelo participante.
 */
class InscricaoParticipanteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(Equipe2DemoSeeder::class);
    }

    private function aluno(): User
    {
        return User::where('email', 'aluno@fatec.test')->firstOrFail();
    }

    private function edicao(): Edicao
    {
        return Edicao::firstOrFail();
    }

    private function novaInscricao(User $user, string $status = Inscricao::PENDENTE): Inscricao
    {
        return Inscricao::create([
            'user_id' => $user->id,
            'edicao_id' => $this->edicao()->id,
            'status' => $status,
        ]);
    }

    public function test_participante_cria_inscricao_e_e_levado_a_escolher_atividades(): void
    {
        $aluno = $this->aluno();

        $resposta = $this->actingAs($aluno)
            ->post(route('inscricoes.store'));

        $inscricao = Inscricao::where('user_id', $aluno->id)->firstOrFail();

        $resposta
            ->assertRedirect(route('inscricoes.atividades.edit', $inscricao))
            ->assertSessionHas('sucesso');

        $this->assertSame(Inscricao::PENDENTE, $inscricao->status);
    }

    public function test_participante_nao_cria_inscricao_duplicada(): void
    {
        $aluno = $this->aluno();
        $inscricao = $this->novaInscricao($aluno);

        $this->actingAs($aluno)
            ->post(route('inscricoes.store'))
            ->assertRedirect(route('inscricoes.show', $inscricao));

        $this->assertSame(1, Inscricao::where('user_id', $aluno->id)->count());
    }

    public function test_participante_escolhe_atividades(): void
    {
        $aluno = $this->aluno();
        $inscricao = $this->novaInscricao($aluno);

        $atividade = Atividade::where('tipo', Atividade::TIPO_PALESTRA)->firstOrFail();

        $this->actingAs($aluno)
            ->put(route('inscricoes.atividades.update', $inscricao), [
                'atividades' => [$atividade->id],
            ])
            ->assertRedirect(route('inscricoes.show', $inscricao))
            ->assertSessionHas('sucesso');

        $this->assertDatabaseHas('inscricao_atividade', [
            'inscricao_id' => $inscricao->id,
            'atividade_id' => $atividade->id,
            'status' => Inscricao::ATIVIDADE_SELECIONADA,
        ]);
    }

    public function test_participante_nao_pode_escolher_atividades_com_conflito_de_horario(): void
    {
        $aluno = $this->aluno();
        $inscricao = $this->novaInscricao($aluno);

        // Os dois minicursos de demonstração se sobrepõem.
        $conflitantes = Atividade::where('tipo', Atividade::TIPO_MINICURSO)->get();

        $this->assertCount(2, $conflitantes);

        $this->actingAs($aluno)
            ->put(route('inscricoes.atividades.update', $inscricao), [
                'atividades' => $conflitantes->pluck('id')->all(),
            ])
            ->assertSessionHasErrors('atividades');

        $this->assertSame(0, $inscricao->inscricaoAtividades()->count());
    }

    public function test_participante_nao_pode_ultrapassar_o_limite_de_palestras(): void
    {
        $aluno = $this->aluno();
        $inscricao = $this->novaInscricao($aluno);

        // O limite da edição de demonstração é 3 palestras.
        $palestras = Atividade::where('tipo', Atividade::TIPO_PALESTRA)
            ->take(4)
            ->pluck('id')
            ->all();

        $this->actingAs($aluno)
            ->put(route('inscricoes.atividades.update', $inscricao), [
                'atividades' => $palestras,
            ])
            ->assertSessionHasErrors('atividades');
    }

    public function test_inscricao_confirmada_nao_pode_ser_editada(): void
    {
        $aluno = $this->aluno();
        $inscricao = $this->novaInscricao($aluno, Inscricao::CONFIRMADA);

        $atividade = Atividade::firstOrFail();

        $this->actingAs($aluno)
            ->get(route('inscricoes.atividades.edit', $inscricao))
            ->assertForbidden();

        $this->actingAs($aluno)
            ->put(route('inscricoes.atividades.update', $inscricao), [
                'atividades' => [$atividade->id],
            ])
            ->assertForbidden();
    }

    public function test_participante_cancela_inscricao_pendente(): void
    {
        $aluno = $this->aluno();
        $inscricao = $this->novaInscricao($aluno);

        $this->actingAs($aluno)
            ->delete(route('inscricoes.cancelar', $inscricao))
            ->assertRedirect(route('inscricoes.index'));

        $this->assertSame(Inscricao::CANCELADA, $inscricao->fresh()->status);
    }

    public function test_participante_nao_acessa_inscricao_de_outra_pessoa(): void
    {
        $outro = User::where('email', 'externo@teste.test')->firstOrFail();
        $inscricao = $this->novaInscricao($outro);

        $this->actingAs($this->aluno())
            ->get(route('inscricoes.show', $inscricao))
            ->assertForbidden();
    }
}
