<?php

namespace Tests\Feature\Fiscal;

use App\Models\ConfiguracaoFiscal;
use App\Models\Unidade;
use App\Models\User;
use App\Services\FocusNFe\FocusNFeClient;
use App\Services\FocusNFe\NumeracaoFocus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Traits\CreatesTestData;

/**
 * Série e próximo número de NF-e/NFC-e valem pelo cadastro da empresa na Focus (por CNPJ).
 * Caso de origem: STILO VINTE, 07/12/2026 — série 12 gravada só no ERP, Focus na série 1,
 * NF-e rejeitada 539. A tela tem de mostrar o que vale na Focus e gravar lá o que mudar.
 */
class NumeracaoFocusTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private const FOCUS_ID = 555;

    private User $dono;
    private ConfiguracaoFiscal $config;
    private Unidade $irma;
    private ConfiguracaoFiscal $configIrma;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.focus_nfe.master_token' => 'master-token-fake-123']);

        [$this->empresa, $this->unidade] = $this->createTenant();
        $this->dono = $this->createUser($this->empresa, $this->unidade, 'dono');

        // Loja irmã: mesmo CNPJ → mesma empresa Focus → mesma série e mesma sequência.
        $this->irma = Unidade::withoutGlobalScopes()->create([
            'empresa_id' => $this->empresa->id,
            'nome'       => 'Filial Irmã',
            'cnpj'       => $this->unidade->cnpj,
            'ie'         => $this->unidade->ie,
            'cep'        => '01001000',
            'logradouro' => 'Rua Teste',
            'numero'     => '200',
            'bairro'     => 'Centro',
            'cidade'     => 'São Paulo',
            'uf'         => 'SP',
            'telefone'   => '11999999999',
            'status'     => 'ativa',
        ]);

        $this->config = $this->criarConfig($this->unidade->id, ['serie_nfe' => 12, 'serie_nfce' => 3]);
        $this->configIrma = $this->criarConfig($this->irma->id, ['serie_nfe' => 7, 'serie_nfce' => 3]);
    }

    private function criarConfig(int $unidadeId, array $extra = []): ConfiguracaoFiscal
    {
        return ConfiguracaoFiscal::withoutGlobalScopes()->create(array_merge([
            'empresa_id'              => $this->empresa->id,
            'unidade_id'              => $unidadeId,
            'ambiente'                => 'producao',
            'focus_empresa_id'        => self::FOCUS_ID,
            'focus_token_producao'    => 'token-prod-fake',
            'focus_token_homologacao' => 'token-homolog-fake',
            'emissao_fiscal_ativa'    => true,
            'emite_nfe'               => true,
            'emite_nfce'              => true,
            'csc_nfce'                => 'CSC-FAKE',
            'csc_id_nfce'             => '1',
            'tipo_cupom_pdv'          => 'fiscal',
        ], $extra));
    }

    /** A Focus como estava na STILO: série 1 de NF-e (próximo 9), série 3 de NFC-e (próximo 17). */
    private function focusResponde(array $extra = []): void
    {
        Http::fake([
            'api.focusnfe.com.br/v2/empresas/' . self::FOCUS_ID => Http::response(array_merge([
                'id' => self::FOCUS_ID,
                'serie_nfe_producao' => '1',
                'proximo_numero_nfe_producao' => 9,
                'serie_nfce_producao' => '3',
                'proximo_numero_nfce_producao' => 17,
                'serie_nfe_homologacao' => '1',
                'proximo_numero_nfe_homologacao' => 1,
                'serie_nfce_homologacao' => '1',
                'proximo_numero_nfce_homologacao' => 1,
            ], $extra), 200),
            '*' => Http::response([], 200),
        ]);
    }

    /** O que a tela manda quando a pessoa só abre e salva (nada mexido). */
    private function formulario(array $muda = []): array
    {
        return array_merge([
            'emissao_fiscal_ativa'     => 1,
            'ambiente'                 => 'producao',
            'emite_nfe'                => 1,
            'emite_nfce'               => 1,
            'csc_nfce'                 => 'CSC-FAKE',
            'csc_id_nfce'              => '1',
            'tipo_cupom_pdv'           => 'fiscal',
            'serie_nfe'                => 1,
            'serie_nfce'               => 3,
            'proximo_numero_nfe'       => 9,
            'proximo_numero_nfce'      => 17,
            'serie_nfe_lida'           => 1,
            'serie_nfce_lida'          => 3,
            'proximo_numero_nfe_lido'  => 9,
            'proximo_numero_nfce_lido' => 17,
            'numeracao_ambiente'       => 'producao',
        ], $muda);
    }

    private function salvar(array $muda = [])
    {
        return $this->actingAsUser($this->dono, $this->unidade)
            ->put(route('app.configuracao-fiscal.update'), $this->formulario($muda));
    }

    private function putsNaFocus(): array
    {
        return collect(Http::recorded())
            ->map(fn ($par) => $par[0])
            ->filter(fn ($req) => $req->method() === 'PUT' && str_ends_with($req->url(), '/v2/empresas/' . self::FOCUS_ID))
            ->map(fn ($req) => $req->data())
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------ */
    /*  Abrir a tela                                                       */
    /* ------------------------------------------------------------------ */

    public function test_tela_mostra_a_serie_e_o_proximo_numero_que_valem_na_focus(): void
    {
        $this->focusResponde();

        $response = $this->actingAsUser($this->dono, $this->unidade)
            ->get(route('app.configuracao-fiscal.edit'));

        $response->assertOk();
        $response->assertViewHas('numeracaoFocus', fn ($n) => $n['nfe'] === ['serie' => 1, 'proximo' => 9]
            && $n['nfce'] === ['serie' => 3, 'proximo' => 17]
            && $n['ambiente'] === 'producao');

        // O campo da série abre com o que VALE (1), não com o 12 que estava só no cadastro.
        $response->assertSee('name="serie_nfe_lida" value="1"', false);
        $response->assertSee('name="proximo_numero_nfe_lido" value="9"', false);
        $response->assertSee('Valendo na SEFAZ agora (produção)');
        $response->assertSee('Neste cadastro estava gravada a série 12');
        $response->assertSee('Filial Irmã');
        $this->assertMatchesRegularExpression('/id="campo-serie_nfe"[^>]*value="1"/s', $response->getContent());
    }

    public function test_tela_abre_mesmo_com_a_focus_fora_do_ar(): void
    {
        Http::fake(['*' => Http::response('erro', 500)]);

        $response = $this->actingAsUser($this->dono, $this->unidade)
            ->get(route('app.configuracao-fiscal.edit'));

        $response->assertOk();
        $response->assertViewHas('numeracaoFocus', null);
        $response->assertDontSee('name="serie_nfe_lida"', false);
        $response->assertSee('Não foi possível ler agora a série');
        $this->assertMatchesRegularExpression('/id="campo-serie_nfe"[^>]*value="12"/s', $response->getContent());
    }

    /* ------------------------------------------------------------------ */
    /*  Salvar                                                             */
    /* ------------------------------------------------------------------ */

    public function test_trocar_a_serie_grava_na_focus_e_nas_lojas_do_mesmo_cnpj(): void
    {
        $this->focusResponde();

        // Como o Pedro: troca a série da NF-e para 12; o número a tela pôs em 1.
        $response = $this->salvar(['serie_nfe' => 12, 'proximo_numero_nfe' => 1]);

        $response->assertRedirect(route('app.configuracao-fiscal.edit'));
        $response->assertSessionHas('success', fn ($m) => str_contains($m, 'Gravado na Focus: NF-e série 12, próxima nota nº 1')
            && str_contains($m, 'Filial Irmã'));
        $response->assertSessionMissing('warning');

        $this->assertSame([['serie_nfe_producao' => 12, 'proximo_numero_nfe_producao' => 1]], $this->putsNaFocus());

        $this->assertEquals(12, $this->config->fresh()->serie_nfe);
        $this->assertEquals(12, $this->configIrma->fresh()->serie_nfe, 'a loja do mesmo CNPJ tem de ficar com a mesma série');
        $this->assertEquals(3, $this->configIrma->fresh()->serie_nfce);
    }

    public function test_serie_trocada_sem_mexer_no_numero_comeca_no_1(): void
    {
        $this->focusResponde();

        // Sem JavaScript: o número ficou o 9 da série antiga.
        $this->salvar(['serie_nfe' => 12]);

        $this->assertSame([['serie_nfe_producao' => 12, 'proximo_numero_nfe_producao' => 1]], $this->putsNaFocus());
    }

    public function test_serie_ja_usada_em_outro_sistema_aceita_o_numero_digitado(): void
    {
        $this->focusResponde();

        $this->salvar(['serie_nfce' => 2, 'proximo_numero_nfce' => 4949]);

        $this->assertSame([['serie_nfce_producao' => 2, 'proximo_numero_nfce_producao' => 4949]], $this->putsNaFocus());
        $this->assertEquals(2, $this->configIrma->fresh()->serie_nfce);
    }

    public function test_salvar_sem_mexer_em_serie_nem_numero_nao_toca_na_focus(): void
    {
        $this->focusResponde();

        $response = $this->salvar();

        $response->assertSessionHas('success');
        $this->assertSame([], $this->putsNaFocus(), 'número parado na tela pode estar velho: não pode ser regravado');
        // A cópia local passa a dizer o que vale na Focus (estava 12, vale 1).
        $this->assertEquals(1, $this->config->fresh()->serie_nfe);
    }

    public function test_mexer_so_no_numero_grava_so_o_numero(): void
    {
        $this->focusResponde();

        $this->salvar(['proximo_numero_nfce' => 30]);

        $this->assertSame([['proximo_numero_nfce_producao' => 30]], $this->putsNaFocus());
    }

    public function test_sem_leitura_da_focus_o_salvar_nao_muda_a_serie_la(): void
    {
        $this->focusResponde();

        // Tela aberta com a Focus fora do ar: não vieram os campos "lida/lido".
        $form = $this->formulario(['serie_nfe' => 12]);
        unset($form['serie_nfe_lida'], $form['serie_nfce_lida'], $form['proximo_numero_nfe_lido'],
            $form['proximo_numero_nfce_lido'], $form['numeracao_ambiente'], $form['proximo_numero_nfe'], $form['proximo_numero_nfce']);

        $this->actingAsUser($this->dono, $this->unidade)->put(route('app.configuracao-fiscal.update'), $form)
            ->assertSessionHas('success');

        $this->assertSame([], $this->putsNaFocus());
    }

    public function test_trocar_o_ambiente_nao_leva_a_serie_do_ambiente_antigo(): void
    {
        $this->focusResponde();

        $response = $this->salvar(['ambiente' => 'homologacao', 'serie_nfe' => 12, 'proximo_numero_nfe' => 1]);

        $response->assertSessionHas('success', fn ($m) => str_contains($m, 'O ambiente mudou'));
        foreach ($this->putsNaFocus() as $put) {
            $this->assertArrayNotHasKey('serie_nfe_producao', $put);
            $this->assertArrayNotHasKey('serie_nfe_homologacao', $put);
        }
    }

    public function test_focus_recusando_a_gravacao_avisa_que_a_serie_nao_mudou(): void
    {
        Http::fake(function ($request) {
            if ($request->method() === 'PUT') {
                return Http::response(['codigo' => 'requisicao_invalida', 'mensagem' => 'Série inválida'], 422);
            }

            return Http::response([], 200);
        });

        $response = $this->salvar(['serie_nfe' => 12, 'proximo_numero_nfe' => 1]);

        $response->assertSessionHas('success');
        $response->assertSessionHas('warning', fn ($m) => str_contains($m, 'NÃO foi gravada na Focus')
            && str_contains($m, 'Série inválida'));
        $this->assertEquals(7, $this->configIrma->fresh()->serie_nfe, 'sem gravar na Focus, a loja irmã não muda');
    }

    public function test_numero_invalido_nao_passa(): void
    {
        $this->focusResponde();

        $this->salvar(['proximo_numero_nfe' => 0])->assertSessionHasErrors('proximo_numero_nfe');
        $this->salvar(['proximo_numero_nfe' => 'abc'])->assertSessionHasErrors('proximo_numero_nfe');
        $this->assertSame([], $this->putsNaFocus());
    }

    /* ------------------------------------------------------------------ */
    /*  Regra e leitura                                                    */
    /* ------------------------------------------------------------------ */

    public function test_regra_das_mudancas(): void
    {
        $lido = ['serie_lida' => 1, 'proximo_lido' => 9];

        $this->assertSame([], NumeracaoFocus::mudancas(['nfe' => ['serie' => 1, 'proximo' => 9] + $lido]));
        $this->assertSame([], NumeracaoFocus::mudancas(['nfe' => ['serie' => '1', 'proximo' => '9'] + $lido]), 'texto do formulário conta como número');
        $this->assertSame([], NumeracaoFocus::mudancas(['nfe' => ['serie' => 12, 'proximo' => 1]]), 'sem leitura não muda nada');
        $this->assertSame(['nfe' => ['serie' => 12, 'proximo' => 1]], NumeracaoFocus::mudancas(['nfe' => ['serie' => 12, 'proximo' => 9] + $lido]));
        $this->assertSame(['nfe' => ['serie' => 12, 'proximo' => 300]], NumeracaoFocus::mudancas(['nfe' => ['serie' => 12, 'proximo' => 300] + $lido]));
        $this->assertSame(['nfce' => ['proximo' => 10]], NumeracaoFocus::mudancas(['nfce' => ['serie' => 1, 'proximo' => 10] + $lido]));
        $this->assertSame([], NumeracaoFocus::mudancas(['nfe' => ['serie' => 1, 'proximo' => null] + $lido]), 'número em branco não zera nada');
    }

    public function test_leitura_respeita_o_ambiente_da_loja(): void
    {
        $this->focusResponde(['serie_nfe_homologacao' => '4', 'proximo_numero_nfe_homologacao' => 22]);

        $this->config->update(['ambiente' => 'homologacao']);
        $lido = (new NumeracaoFocus(FocusNFeClient::master()))->ler($this->config->fresh());

        $this->assertSame('homologacao', $lido['ambiente']);
        $this->assertSame(['serie' => 4, 'proximo' => 22], $lido['nfe']);
    }

    public function test_loja_irma_em_outro_ambiente_nao_recebe_a_serie(): void
    {
        $this->focusResponde();
        $this->configIrma->update(['ambiente' => 'homologacao']);

        $this->salvar(['serie_nfe' => 12, 'proximo_numero_nfe' => 1]);

        $this->assertEquals(7, $this->configIrma->fresh()->serie_nfe);
    }

    public function test_gerente_nao_altera_serie(): void
    {
        $this->focusResponde();
        $gerente = $this->createUser($this->empresa, $this->unidade, 'gerente');

        $this->actingAsUser($gerente, $this->unidade)
            ->put(route('app.configuracao-fiscal.update'), $this->formulario(['serie_nfe' => 12]))
            ->assertStatus(403);

        $this->assertSame([], $this->putsNaFocus());
    }
}
