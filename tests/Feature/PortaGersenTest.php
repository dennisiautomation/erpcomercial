<?php

namespace Tests\Feature;

use App\Models\Unidade;
use App\Models\User;
use App\Support\PortaGersen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use Tests\Traits\CreatesTestData;

/**
 * Porta Gersen — login único (11/12/2026).
 *
 * O Gersen confere e-mail+senha no ERP (verificar), troca o vínculo por um bilhete
 * de 60 s (bilhete) e manda o navegador para /entrar-gersen. Sem o segredo no .env
 * nada disso existe (404) e nenhuma tela muda.
 */
class PortaGersenTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private const SEGREDO = 'segredo-de-teste-da-porta';
    private const GERSEN = 'https://gersen.teste';
    private const IP = '203.0.113.9';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['porta_gersen.secret' => self::SEGREDO, 'porta_gersen.url' => self::GERSEN]);

        [$this->empresa, $this->unidade] = $this->createTenant();
        $this->user = $this->createUser($this->empresa, $this->unidade, 'dono', [
            'email' => 'dono.porta@teste.com',
            'password' => bcrypt('senha-certa'),
        ]);
        $this->user->unidades()->attach($this->unidade->id);
    }

    /* ------------------------------------------------------------------ */
    /*  Ajudas                                                             */
    /* ------------------------------------------------------------------ */

    private function chamar(string $rota, array $corpo, ?string $segredo = self::SEGREDO)
    {
        $cabecalhos = $segredo === null ? [] : ['X-Porta-Secret' => $segredo];

        return $this->postJson('/api/porta-gersen/' . $rota, $corpo, $cabecalhos);
    }

    private function verificar(string $email, string $senha, ?string $ip = self::IP)
    {
        return $this->chamar('verificar', ['email' => $email, 'senha' => $senha, 'ip' => $ip]);
    }

    private function vinculoDe(User $user, string $senha = 'senha-certa'): string
    {
        $r = $this->verificar($user->email, $senha)->assertOk()->assertJson(['ok' => true]);

        return $r->json('vinculo');
    }

    private function bilheteDe(User $user): string
    {
        $r = $this->chamar('bilhete', ['vinculo' => $this->vinculoDe($user)])->assertOk()->assertJson(['ok' => true]);

        return $r->json('bilhete');
    }

    private function segundaLoja(): Unidade
    {
        return Unidade::withoutGlobalScopes()->create([
            'empresa_id' => $this->empresa->id,
            'nome'       => 'Filial Porta',
            'cnpj'       => $this->empresa->cnpj,
            'cep'        => '01001000',
            'logradouro' => 'Rua Teste',
            'numero'     => '200',
            'bairro'     => 'Centro',
            'cidade'     => 'São Paulo',
            'uf'         => 'SP',
            'telefone'   => '11999999998',
            'status'     => 'ativa',
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Desligada / segredo                                                */
    /* ------------------------------------------------------------------ */

    public function test_sem_o_segredo_as_tres_rotas_respondem_404(): void
    {
        // bilhete válido emitido com a porta ligada — nem ele entra depois de desligar
        $bilhete = $this->bilheteDe($this->user);

        config(['porta_gersen.secret' => '']);

        $this->verificar($this->user->email, 'senha-certa')->assertStatus(404);
        $this->chamar('bilhete', ['vinculo' => 'qualquer'])->assertStatus(404);
        $this->chamar('verificar', ['email' => 'a@b.com', 'senha' => 'x'], '')->assertStatus(404);
        $this->get('/entrar-gersen?b=' . $bilhete)->assertStatus(404);
        $this->assertGuest();
    }

    public function test_segredo_errado_ou_ausente_leva_401(): void
    {
        $corpo = ['email' => $this->user->email, 'senha' => 'senha-certa', 'ip' => self::IP];

        $this->chamar('verificar', $corpo, 'segredo-errado')->assertStatus(401);
        $this->chamar('verificar', $corpo, null)->assertStatus(401);
        $this->chamar('bilhete', ['vinculo' => 'x'], 'segredo-errado')->assertStatus(401);
        $this->chamar('bilhete', ['vinculo' => 'x'], null)->assertStatus(401);

        // tentativa sem o segredo não chega na conferência: nada foi contado
        $this->assertEquals(0, RateLimiter::attempts('login:email:' . $this->user->email));
    }

    /* ------------------------------------------------------------------ */
    /*  verificar                                                          */
    /* ------------------------------------------------------------------ */

    public function test_verificar_com_senha_certa_devolve_vinculo_e_dados_da_pessoa(): void
    {
        $r = $this->verificar($this->user->email, 'senha-certa');

        $r->assertOk()->assertJson([
            'ok' => true,
            'usuario' => [
                'nome' => $this->user->name,
                'email' => 'dono.porta@teste.com',
                'perfil' => 'dono',
                'empresa' => 'Teste 1',
            ],
        ]);
        $this->assertIsString($r->json('vinculo'));
        $this->assertNotSame('', $r->json('vinculo'));
        // o vínculo não carrega a senha nem o hash dela em texto aberto
        $this->assertStringNotContainsString($this->user->password, base64_decode(strtr(explode('.', $r->json('vinculo'))[0], '-_', '+/')));
    }

    public function test_verificar_com_senha_errada_recusa_e_conta_na_trava(): void
    {
        $this->verificar($this->user->email, 'senha-errada')
            ->assertOk()->assertExactJson(['ok' => false, 'motivo' => 'credenciais']);

        $this->assertEquals(1, RateLimiter::attempts('login:email:dono.porta@teste.com'));
        $this->assertEquals(1, RateLimiter::attempts('login:ip:' . self::IP));

        // senha certa zera o contador do e-mail, como no login do ERP
        $this->verificar($this->user->email, 'senha-certa')->assertJson(['ok' => true]);
        $this->assertEquals(0, RateLimiter::attempts('login:email:dono.porta@teste.com'));
    }

    public function test_senha_com_espaco_no_fim_e_conferida_inteira(): void
    {
        $this->user->forceFill(['password' => bcrypt('com espaco ')])->save();

        $this->verificar($this->user->email, 'com espaco ')->assertJson(['ok' => true]);
        $this->verificar($this->user->email, 'com espaco')->assertJson(['ok' => false, 'motivo' => 'credenciais']);
    }

    public function test_email_que_o_erp_nao_conhece_nao_conta_na_trava_do_ip(): void
    {
        // mais tentativas do que o limite por IP (30), todas com e-mail sem cadastro no ERP
        for ($i = 1; $i <= 31; $i++) {
            $this->verificar("ninguem{$i}@gersen.teste", 'qualquer-senha')
                ->assertOk()->assertExactJson(['ok' => false, 'motivo' => 'credenciais']);
        }

        $this->assertEquals(0, RateLimiter::attempts('login:ip:' . self::IP));
        $this->assertEquals(0, RateLimiter::attempts('login:email:ninguem1@gersen.teste'));

        // a loja (mesmo IP) continua entrando
        $this->verificar($this->user->email, 'senha-certa')->assertJson(['ok' => true]);
    }

    public function test_admin_da_plataforma_nunca_passa_e_nao_revela_a_senha(): void
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Plataforma',
            'email' => 'admin.porta@teste.com',
            'password' => bcrypt('senha-do-admin'),
            'perfil' => 'admin',
            'status' => 'ativo',
            'is_admin' => true,
        ]);

        // mesma resposta com a senha certa e com a errada
        $this->verificar($admin->email, 'senha-do-admin')->assertOk()->assertExactJson(['ok' => false, 'motivo' => 'admin']);
        $this->verificar($admin->email, 'senha-errada')->assertOk()->assertExactJson(['ok' => false, 'motivo' => 'admin']);

        $this->assertEquals(0, RateLimiter::attempts('login:email:admin.porta@teste.com'));
        $this->assertEquals(0, RateLimiter::attempts('login:ip:' . self::IP));
    }

    public function test_usuario_desativado_e_recusado(): void
    {
        $this->user->forceFill(['status' => 'inativo'])->save();

        $this->verificar($this->user->email, 'senha-certa')
            ->assertOk()->assertExactJson(['ok' => false, 'motivo' => 'inativo']);
    }

    public function test_trava_depois_de_8_senhas_erradas_e_soma_com_o_login_do_erp(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $this->verificar($this->user->email, "errada-{$i}")
                ->assertExactJson(['ok' => false, 'motivo' => 'credenciais']);
        }

        // 9ª: nem com a senha certa
        $this->verificar($this->user->email, 'senha-certa')
            ->assertOk()->assertExactJson(['ok' => false, 'motivo' => 'bloqueado']);

        // é o MESMO contador da tela de login do ERP (§343)
        $this->assertTrue(RateLimiter::tooManyAttempts('login:email:dono.porta@teste.com', 8));
        $this->assertEquals(8, RateLimiter::attempts('login:ip:' . self::IP));
        $this->post('/login', ['email' => $this->user->email, 'password' => 'senha-certa'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_erros_na_tela_do_erp_tambem_travam_a_porta(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $this->post('/login', ['email' => $this->user->email, 'password' => "errada-{$i}"]);
        }

        $this->verificar($this->user->email, 'senha-certa')
            ->assertExactJson(['ok' => false, 'motivo' => 'bloqueado']);
    }

    public function test_sem_ip_no_corpo_nao_usa_o_ip_do_servidor_do_gersen(): void
    {
        $this->verificar($this->user->email, 'senha-errada', null)
            ->assertExactJson(['ok' => false, 'motivo' => 'credenciais']);

        $this->assertEquals(1, RateLimiter::attempts('login:email:dono.porta@teste.com'));
        $this->assertEquals(0, RateLimiter::attempts('login:ip:127.0.0.1'));
    }

    /* ------------------------------------------------------------------ */
    /*  bilhete                                                            */
    /* ------------------------------------------------------------------ */

    public function test_vinculo_vira_bilhete_de_60_segundos(): void
    {
        $vinculo = $this->vinculoDe($this->user);

        $r = $this->chamar('bilhete', ['vinculo' => $vinculo]);

        $r->assertOk()->assertJson(['ok' => true, 'expira_em' => 60]);
        $this->assertIsString($r->json('bilhete'));
        $this->assertNotSame($vinculo, $r->json('bilhete'));

        // dois pedidos, dois bilhetes diferentes
        $this->assertNotSame($r->json('bilhete'), $this->chamar('bilhete', ['vinculo' => $vinculo])->json('bilhete'));
    }

    public function test_vinculo_morre_quando_a_senha_muda(): void
    {
        $vinculo = $this->vinculoDe($this->user);

        $this->user->forceFill(['password' => bcrypt('senha-nova')])->save();

        $this->chamar('bilhete', ['vinculo' => $vinculo])
            ->assertOk()->assertExactJson(['ok' => false, 'motivo' => 'vinculo_invalido']);
    }

    public function test_vinculo_adulterado_vencido_ou_de_outro_tipo_e_recusado(): void
    {
        $vinculo = $this->vinculoDe($this->user);
        $bilhete = $this->chamar('bilhete', ['vinculo' => $vinculo])->json('bilhete');
        $invalido = ['ok' => false, 'motivo' => 'vinculo_invalido'];

        [$corpo, $assinatura] = explode('.', $vinculo);

        $this->chamar('bilhete', ['vinculo' => $corpo . '.' . strrev($assinatura)])->assertExactJson($invalido);
        $this->chamar('bilhete', ['vinculo' => 'lixo'])->assertExactJson($invalido);
        $this->chamar('bilhete', [])->assertExactJson($invalido);
        // bilhete não serve de vínculo
        $this->chamar('bilhete', ['vinculo' => $bilhete])->assertExactJson($invalido);

        // assinado com outro segredo
        config(['porta_gersen.secret' => 'outro-segredo']);
        $deOutroSegredo = PortaGersen::emitirVinculo($this->user);
        config(['porta_gersen.secret' => self::SEGREDO]);
        $this->chamar('bilhete', ['vinculo' => $deOutroSegredo])->assertExactJson($invalido);

        // 7 dias depois já não vale
        $this->travel(7)->days();
        $this->travel(1)->minutes();
        $this->chamar('bilhete', ['vinculo' => $vinculo])->assertExactJson($invalido);
    }

    public function test_bilhete_recusa_quem_foi_desativado_ou_virou_admin(): void
    {
        $vinculo = $this->vinculoDe($this->user);

        $this->user->forceFill(['status' => 'inativo'])->save();
        $this->chamar('bilhete', ['vinculo' => $vinculo])->assertExactJson(['ok' => false, 'motivo' => 'inativo']);

        $this->user->forceFill(['status' => 'ativo', 'is_admin' => true])->save();
        $this->chamar('bilhete', ['vinculo' => $vinculo])->assertExactJson(['ok' => false, 'motivo' => 'vinculo_invalido']);
    }

    /* ------------------------------------------------------------------ */
    /*  entrar-gersen                                                      */
    /* ------------------------------------------------------------------ */

    public function test_entrar_gersen_abre_a_sessao_da_pessoa_certa_e_o_bilhete_vale_uma_vez(): void
    {
        $outro = $this->createUser($this->empresa, $this->unidade, 'vendedor');
        $bilhete = $this->bilheteDe($this->user);

        $this->get('/entrar-gersen?b=' . $bilhete)
            ->assertRedirect(route('app.dashboard')); // uma loja só: entra direto, como no login do ERP

        $this->assertAuthenticatedAs($this->user);
        $this->assertNotSame($outro->id, auth()->id());
        $this->assertTrue(session('porta_gersen'));
        $this->assertEquals($this->unidade->id, session('unidade_id'));
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'porta_gersen',
            'description' => 'entrada_pelo_gersen',
            'causer_id' => $this->user->id,
        ]);

        // segundo uso do mesmo bilhete: volta para o Gersen com erro
        $this->get('/entrar-gersen?b=' . $bilhete)
            ->assertRedirect(self::GERSEN . '/sistemas?erro=bilhete');
    }

    public function test_bilhete_usado_nao_abre_sessao_em_outro_navegador(): void
    {
        $bilhete = $this->bilheteDe($this->user);
        $this->get('/entrar-gersen?b=' . $bilhete)->assertRedirect(route('app.dashboard'));

        // "outro navegador": ninguém logado, sessão vazia
        auth()->logout();
        session()->flush();

        $this->get('/entrar-gersen?b=' . $bilhete)->assertRedirect(self::GERSEN . '/sistemas?erro=bilhete');
        $this->assertGuest();
    }

    public function test_entrar_gersen_com_varias_lojas_vai_para_a_escolha_da_loja(): void
    {
        $this->user->unidades()->attach($this->segundaLoja()->id);

        $this->get('/entrar-gersen?b=' . $this->bilheteDe($this->user))
            ->assertRedirect(route('selecionar-unidade'));

        $this->assertAuthenticatedAs($this->user);
        $this->assertTrue(session('porta_gersen'));
        $this->assertFalse(session()->has('unidade_id'));
    }

    public function test_entrar_gersen_troca_a_sessao_de_quem_ja_estava_logado(): void
    {
        $outro = $this->createUser($this->empresa, $this->unidade, 'gerente');
        $bilhete = $this->bilheteDe($this->user);

        $this->actingAs($outro)
            ->withSession(['unidade_id' => 987654, 'empresa_id' => 987654, 'acesso_como_admin_id' => 1])
            ->get('/entrar-gersen?b=' . $bilhete)
            ->assertRedirect(route('app.dashboard'));

        $this->assertAuthenticatedAs($this->user);
        $this->assertTrue(session('porta_gersen'));
        $this->assertEquals($this->unidade->id, session('unidade_id'));
        $this->assertFalse(session()->has('acesso_como_admin_id'));
    }

    public function test_entrar_gersen_recusa_bilhete_ruim_vencido_vinculo_e_usuario_desativado(): void
    {
        $erro = self::GERSEN . '/sistemas?erro=bilhete';

        $this->get('/entrar-gersen')->assertRedirect($erro);
        $this->get('/entrar-gersen?b=lixo')->assertRedirect($erro);
        // vínculo não serve de bilhete
        $this->get('/entrar-gersen?b=' . $this->vinculoDe($this->user))->assertRedirect($erro);

        // desativado depois de o bilhete sair
        $bilhete = $this->bilheteDe($this->user);
        $this->user->forceFill(['status' => 'inativo'])->save();
        $this->get('/entrar-gersen?b=' . $bilhete)->assertRedirect($erro);
        $this->user->forceFill(['status' => 'ativo'])->save();

        // passou de 60 segundos
        $bilhete = $this->bilheteDe($this->user);
        $this->travel(61)->seconds();
        $this->get('/entrar-gersen?b=' . $bilhete)->assertRedirect($erro);

        $this->assertGuest();
    }

    public function test_sem_o_endereco_do_gersen_a_falha_volta_para_o_login_do_erp(): void
    {
        config(['porta_gersen.url' => '']);

        $this->get('/entrar-gersen?b=lixo')->assertRedirect(route('login'));
    }

    /* ------------------------------------------------------------------ */
    /*  Marca nas telas e saída                                            */
    /* ------------------------------------------------------------------ */

    public function test_layout_mantem_a_marca_do_erp_e_mostra_sistemas_so_na_sessao_que_entrou_pela_porta(): void
    {
        // sessão comum: tudo como sempre
        $html = $this->actingAsUser($this->user, $this->unidade)->get(route('app.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('<span>ERP Comercial</span>', $html);
        $this->assertStringNotContainsString('gersen-dark.png', $html);
        $this->assertStringNotContainsString('data-porta-gersen', $html);

        // sessão que entrou pelo Gersen
        $html = $this->actingAsUser($this->user, $this->unidade)->withSession(['porta_gersen' => true])
            ->get(route('app.dashboard'))->assertOk()->getContent();
        // a marca do ERP continua (Dennis, 11/12: "no ERP não precisa trocar o logo"); só entra o botão Sistemas
        $this->assertStringContainsString('<span>ERP Comercial</span>', $html);
        $this->assertStringNotContainsString('gersen-dark.png', $html);
        $this->assertStringNotContainsString('alt="Gersen"', $html);
        $this->assertStringContainsString('href="' . self::GERSEN . '/sistemas" data-porta-gersen="sistemas"', $html);
    }

    public function test_botao_sistemas_nao_aparece_sem_o_endereco_configurado(): void
    {
        config(['porta_gersen.url' => '']);

        $html = $this->actingAsUser($this->user, $this->unidade)->withSession(['porta_gersen' => true])
            ->get(route('app.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('<span>ERP Comercial</span>', $html);
        $this->assertStringNotContainsString('data-porta-gersen', $html);
    }

    public function test_escolha_de_loja_mantem_a_marca_do_erp_e_mostra_sistemas_so_na_sessao_gersen(): void
    {
        $this->user->unidades()->attach($this->segundaLoja()->id);

        $html = $this->actingAs($this->user)->get(route('selecionar-unidade'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Selecionar Unidade - ERP Comercial</title>', $html);
        $this->assertStringContainsString('class="header-icon"', $html);
        $this->assertStringNotContainsString('data-porta-gersen', $html);

        $html = $this->actingAs($this->user)->withSession(['porta_gersen' => true])
            ->get(route('selecionar-unidade'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Selecionar Unidade - ERP Comercial</title>', $html);
        $this->assertStringContainsString('class="header-icon"', $html);
        $this->assertStringNotContainsString('gersen-dark.png', $html);
        $this->assertStringContainsString(self::GERSEN . '/sistemas', $html);
    }

    public function test_pdv_mantem_a_marca_do_erp_e_mostra_sistemas_so_na_sessao_gersen(): void
    {
        $caixaUser = $this->createUser($this->empresa, $this->unidade, 'caixa');
        $caixa = $this->openCaixa($this->empresa, $this->unidade, $caixaUser);

        $html = $this->actingAsUser($caixaUser, $this->unidade)->withSession(['caixa_id' => $caixa->id])
            ->get(route('app.pdv.index'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>PDV - ERP Comercial</title>', $html);
        $this->assertStringNotContainsString('data-porta-gersen', $html);

        $html = $this->actingAsUser($caixaUser, $this->unidade)->withSession(['caixa_id' => $caixa->id, 'porta_gersen' => true])
            ->get(route('app.pdv.index'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>PDV - ERP Comercial</title>', $html);
        $this->assertStringNotContainsString('gersen-dark.png', $html);
        $this->assertStringContainsString(self::GERSEN . '/sistemas', $html);
    }

    public function test_sair_de_uma_sessao_gersen_volta_para_o_gersen(): void
    {
        $this->actingAsUser($this->user, $this->unidade)->withSession(['porta_gersen' => true])
            ->post(route('logout'))
            ->assertRedirect(self::GERSEN . '/api/porta/sair');

        $this->assertGuest();
        $this->assertFalse(session()->has('porta_gersen'));
    }

    public function test_sair_de_uma_sessao_comum_continua_indo_para_o_login_do_erp(): void
    {
        $this->actingAsUser($this->user, $this->unidade)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
