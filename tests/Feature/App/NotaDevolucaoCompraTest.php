<?php

namespace Tests\Feature\App;

use App\Enums\StatusNotaFiscal;
use App\Models\ConfiguracaoFiscal;
use App\Models\NFeEntrada;
use App\Models\NFeEntradaDevolucao;
use App\Models\NotaFiscal;
use App\Services\EntradaNFe\EntradaNFeService;
use App\Services\EntradaNFe\NotaDevolucaoCompra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Traits\CreatesTestData;

/**
 * NF-e de devolução de compra (30/11/2026, pedido do Dennis: "incluir a função de emitir a
 * nota de devolução… ver a api da focus e parâmetros de CFOP").
 *
 * Loja em SP (Simples), fornecedor no PR (regime normal). Nota de compra com 2 itens:
 *  1) 2 CX de luva, CFOP 6102, R$ 300 cada, frete 20, desconto 10, ICMS 12% (BC 610 / 73,20), IPI 30;
 *  2) 20 UN de gaze em bonificação, CFOP 6910, R$ 20 cada, ICMS 40.
 */
class NotaDevolucaoCompraTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private const CHAVE = '41261111222333000181550010000045121000045120';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        [$this->empresa, $this->unidade] = $this->createTenant();
        $this->dono = $this->createUser($this->empresa, $this->unidade, 'dono');
        $this->estoqueId = $this->estoquePrincipal($this->unidade);
        $this->luva = $this->createProduto($this->empresa, ['descricao' => 'LUVA']);
        $this->gaze = $this->createProduto($this->empresa, ['descricao' => 'GAZE']);
        $this->config = ConfiguracaoFiscal::withoutGlobalScopes()->create([
            'empresa_id'              => $this->empresa->id,
            'unidade_id'              => $this->unidade->id,
            'emissao_fiscal_ativa'    => true,
            'emite_nfe'               => true,
            'serie_nfe'               => '1',
            'ambiente'                => 'homologacao',
            'focus_token_homologacao' => 'token-homolog',
        ]);
    }

    private function xml(): string
    {
        $c = self::CHAVE;

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<nfeProc xmlns="http://www.portalfiscal.inf.br/nfe"><NFe><infNFe Id="NFe{$c}" versao="4.00">
<ide><mod>55</mod><serie>1</serie><nNF>4512</nNF><dhEmi>2026-11-20T10:00:00-03:00</dhEmi></ide>
<emit><CNPJ>11222333000181</CNPJ><xNome>FORNECEDOR HOSPITALAR LTDA</xNome><enderEmit><xLgr>Rua das Industrias</xLgr><nro>500</nro><xBairro>Distrito</xBairro><cMun>4106902</cMun><xMun>Curitiba</xMun><UF>PR</UF><CEP>81000000</CEP><fone>4133334444</fone></enderEmit><IE>9012345678</IE><CRT>3</CRT></emit>
<dest><CNPJ>12345678000001</CNPJ></dest>
<det nItem="1"><prod><cProd>LV-10</cProd><cEAN>7891234567895</cEAN><xProd>LUVA CX 10</xProd><NCM>40151900</NCM><CFOP>6102</CFOP><uCom>CX</uCom><qCom>2.0000</qCom><vUnCom>300.0000000000</vUnCom><vProd>600.00</vProd><cEANTrib>7891234567895</cEANTrib><uTrib>CX</uTrib><qTrib>2.0000</qTrib><vUnTrib>300.0000000000</vUnTrib><vFrete>20.00</vFrete><vDesc>10.00</vDesc></prod>
<imposto><ICMS><ICMS00><orig>0</orig><CST>00</CST><modBC>3</modBC><vBC>610.00</vBC><pICMS>12.00</pICMS><vICMS>73.20</vICMS></ICMS00></ICMS><IPI><cEnq>999</cEnq><IPITrib><CST>50</CST><vBC>600.00</vBC><pIPI>5.00</pIPI><vIPI>30.00</vIPI></IPITrib></IPI></imposto></det>
<det nItem="2"><prod><cProd>GZ-1</cProd><cEAN>SEM GTIN</cEAN><xProd>GAZE UN</xProd><NCM>30051090</NCM><CFOP>6910</CFOP><uCom>UN</uCom><qCom>20.0000</qCom><vUnCom>20.00</vUnCom><vProd>400.00</vProd><cEANTrib>SEM GTIN</cEANTrib><uTrib>UN</uTrib><qTrib>20.0000</qTrib><vUnTrib>20.00</vUnTrib></prod>
<imposto><ICMS><ICMS40><orig>0</orig><CST>40</CST></ICMS40></ICMS></imposto></det>
<total><ICMSTot><vProd>1000.00</vProd><vNF>1040.00</vNF></ICMSTot></total>
</infNFe></NFe><protNFe><infProt><chNFe>{$c}</chNFe></infProt></protNFe></nfeProc>
XML;
    }

    private function entradaConcluida(): NFeEntrada
    {
        $this->actingAs($this->dono);
        Storage::disk('local')->put('nfe-entradas/teste.xml', $this->xml());
        $this->createFornecedor($this->empresa, ['cpf_cnpj' => '11.222.333/0001-81', 'razao_social' => 'FORNECEDOR HOSPITALAR LTDA']);
        $entrada = NFeEntrada::withoutGlobalScopes()->create([
            'empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id, 'estoque_id' => $this->estoqueId,
            'chave_acesso' => self::CHAVE, 'numero' => '4512', 'serie' => '1',
            'cnpj_emitente' => '11222333000181', 'nome_emitente' => 'FORNECEDOR HOSPITALAR LTDA',
            'valor_produtos' => 1000, 'valor_total' => 1040, 'duplicatas' => [], 'status' => 'rascunho',
            'xml_path' => 'nfe-entradas/teste.xml',
        ]);
        $entrada->itens()->create(['numero_item' => 1, 'descricao' => 'LUVA CX 10', 'cfop' => '6102', 'unidade_comercial' => 'CX', 'quantidade' => 2,
            'valor_unitario' => 300, 'valor_total' => 600, 'custo_total' => 640, 'acao' => 'vincular', 'produto_id' => $this->luva->id, 'fator_conversao' => 10]);
        $entrada->itens()->create(['numero_item' => 2, 'descricao' => 'GAZE UN', 'cfop' => '6910', 'unidade_comercial' => 'UN', 'quantidade' => 20,
            'valor_unitario' => 20, 'valor_total' => 400, 'custo_total' => 400, 'acao' => 'vincular', 'produto_id' => $this->gaze->id, 'fator_conversao' => 1]);

        return app(EntradaNFeService::class)->concluir($entrada, ['estoque_id' => $this->estoqueId, 'gerar_conta_pagar' => false, 'itens' => []], $this->dono->id);
    }

    private function devolver(NFeEntrada $e, array $qtds, bool $emitirNota = false)
    {
        return $this->actingAsUser($this->dono, $this->unidade)
            ->from(route('app.entradas-nfe.show', $e))
            ->post(route('app.entradas-nfe.devolver', $e), array_filter([
                'motivo' => 'Mercadoria com defeito', 'documento' => '', 'quantidades' => $qtds, 'emitir_nota' => $emitirNota ? '1' : null,
            ]));
    }

    private function dev(NFeEntrada $e): NFeEntradaDevolucao
    {
        return NFeEntradaDevolucao::withoutGlobalScopes()->where('nfe_entrada_id', $e->id)->latest('id')->firstOrFail();
    }

    private function itemPor(array $payload, string $codigo): array
    {
        return collect($payload['items'])->firstWhere('codigo_produto', $codigo);
    }

    public function test_cfop_da_devolucao_sai_do_cfop_da_compra(): void
    {
        $this->assertSame('6202', NotaDevolucaoCompra::cfopDevolucao('6102', false));
        $this->assertSame('5202', NotaDevolucaoCompra::cfopDevolucao('5102', true));
        $this->assertSame('6202', NotaDevolucaoCompra::cfopDevolucao('6101', false));
        $this->assertSame('6202', NotaDevolucaoCompra::cfopDevolucao('6107', false));
        $this->assertSame('5411', NotaDevolucaoCompra::cfopDevolucao('5405', true));
        $this->assertSame('6411', NotaDevolucaoCompra::cfopDevolucao('6403', false));
        $this->assertSame('6949', NotaDevolucaoCompra::cfopDevolucao('6910', false));
        $this->assertSame('5949', NotaDevolucaoCompra::cfopDevolucao('5915', true));
        $this->assertFalse(NotaDevolucaoCompra::cfopConferir('6102'));
        $this->assertTrue(NotaDevolucaoCompra::cfopConferir('6910'), 'bonificação: a tela pede para conferir');
        $this->assertTrue(NotaDevolucaoCompra::cfopConferir('6915'));
    }

    public function test_devolucao_total_repete_a_nota_de_compra(): void
    {
        $e = $this->entradaConcluida();
        [$luva, $gaze] = $e->itens()->get()->all();
        $this->devolver($e, [$luva->id => '2', $gaze->id => '20'])->assertSessionHas('success');
        $dev = $this->dev($e);
        // a gaze veio em bonificação (6910 → 6949), mas o lojista escolheu devolvê-la como compra
        $idGaze = $dev->itens()->where('nfe_entrada_item_id', $gaze->id)->value('id');

        $p = app(NotaDevolucaoCompra::class)->montarPayload($dev, $this->config, [$idGaze => '6202']);

        $this->assertSame('4', $p['finalidade_emissao']);
        $this->assertSame(NotaDevolucaoCompra::NATUREZA, $p['natureza_operacao']);
        $this->assertSame('1', $p['tipo_documento']);
        $this->assertSame([['chave_nfe' => self::CHAVE]], $p['notas_referenciadas']);
        $this->assertSame('11222333000181', $p['cnpj_destinatario']);
        $this->assertSame('9012345678', $p['inscricao_estadual_destinatario']);
        $this->assertSame('1', $p['indicador_inscricao_estadual_destinatario']);
        $this->assertSame('PR', $p['uf_destinatario']);
        $this->assertSame('2', $p['local_destino'], 'SP → PR é interestadual');
        $this->assertSame('0', $p['consumidor_final']);
        $this->assertSame([['forma_pagamento' => '90', 'valor_pagamento' => '0.00']], $p['formas_pagamento']);

        $l = $this->itemPor($p, 'LV-10');
        $this->assertSame('6202', $l['cfop']);
        $this->assertSame('900', $l['icms_situacao_tributaria'], 'loja do Simples devolve com CSOSN 900');
        $this->assertSame('610.00', $l['icms_base_calculo']);
        $this->assertSame('12.00', $l['icms_aliquota']);
        $this->assertSame('73.20', $l['icms_valor']);
        $this->assertSame('100.00', $l['percentual_devolvido']);
        $this->assertSame('30.00', $l['valor_ipi_devolvido']);
        $this->assertArrayNotHasKey('ipi_valor', $l, 'IPI da compra volta como IPI devolvido, não como IPI da nota');
        $this->assertSame('20.00', $l['valor_frete']);
        $this->assertSame('10.00', $l['valor_desconto']);
        $this->assertSame('600.00', $l['valor_bruto']);

        $g = $this->itemPor($p, 'GZ-1');
        $this->assertSame('6202', $g['cfop']);
        $this->assertSame('SEM GTIN', $g['codigo_barras_comercial']);

        $this->assertSame('1000.00', $p['valor_produtos']);
        $this->assertSame('30.00', $p['valor_ipi_devolvido']);
        $this->assertSame('73.20', $p['icms_valor_total']);
        $this->assertSame('1040.00', $p['valor_total'], '1000 + frete 20 − desconto 10 + IPI 30');
        $this->assertStringContainsString('Devolução total referente à NF-e nº 4512 série 1 de 20/11/2026, chave ' . self::CHAVE, $p['informacoes_adicionais_contribuinte']);
    }

    /** Homologação da DK (30/11): CFOP 6949 com finalidade 4 → rejeição 327. Bonificação sai como nota normal. */
    public function test_bonificacao_sai_como_nota_normal_ligada_a_compra(): void
    {
        $e = $this->entradaConcluida();
        [, $gaze] = $e->itens()->get()->all();
        $this->devolver($e, [$gaze->id => '20'])->assertSessionHas('success');

        $p = app(NotaDevolucaoCompra::class)->montarPayload($this->dev($e), $this->config);

        $this->assertSame('1', $p['finalidade_emissao']);
        $this->assertSame('Devolução de bonificação', $p['natureza_operacao']);
        $this->assertSame('6949', $p['items'][0]['cfop']);
        $this->assertSame([['chave_nfe' => self::CHAVE]], $p['notas_referenciadas']);
        $this->assertArrayNotHasKey('valor_ipi_devolvido', $p['items'][0]);
    }

    public function test_bonificacao_junto_com_compra_na_mesma_nota_e_recusada(): void
    {
        $e = $this->entradaConcluida();
        [$luva, $gaze] = $e->itens()->get()->all();
        $this->devolver($e, [$luva->id => '1', $gaze->id => '5'])->assertSessionHas('success');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('não podem ir na mesma nota');
        app(NotaDevolucaoCompra::class)->montarPayload($this->dev($e), $this->config);
    }

    public function test_devolucao_parcial_e_proporcional(): void
    {
        $e = $this->entradaConcluida();
        [$luva] = $e->itens()->get()->all();
        $this->devolver($e, [$luva->id => '1'])->assertSessionHas('success');

        $p = app(NotaDevolucaoCompra::class)->montarPayload($this->dev($e), $this->config);

        $this->assertCount(1, $p['items']);
        $l = $p['items'][0];
        $this->assertSame('1.0000', $l['quantidade_comercial']);
        $this->assertSame('300.00', $l['valor_bruto']);
        $this->assertSame('305.00', $l['icms_base_calculo']);
        $this->assertSame('36.60', $l['icms_valor']);
        $this->assertSame('50.00', $l['percentual_devolvido']);
        $this->assertSame('15.00', $l['valor_ipi_devolvido']);
        $this->assertSame('10.00', $l['valor_frete']);
        $this->assertSame('5.00', $l['valor_desconto']);
        $this->assertSame('320.00', $p['valor_total'], '300 + 10 − 5 + 15');
        $this->assertStringContainsString('Devolução parcial', $p['informacoes_adicionais_contribuinte']);
    }

    public function test_emitir_pela_tela_manda_para_a_focus_e_trava_o_estorno(): void
    {
        Queue::fake();
        Http::fake(['homologacao.focusnfe.com.br/v2/nfe*' => Http::response(['status' => 'processando_autorizacao'], 202)]);
        $e = $this->entradaConcluida();
        [$luva, $gaze] = $e->itens()->get()->all();
        $this->devolver($e, [$luva->id => '2', $gaze->id => '20']);
        $dev = $this->dev($e);
        $idGaze = $dev->itens()->where('nfe_entrada_item_id', $gaze->id)->value('id');

        $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.entradas-nfe.devolucoes.nota', [$e, $dev->id]), ['cfops' => [$idGaze => '6202'], 'natureza' => 'Devolucao de compra'])
            ->assertSessionHas('success');

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/v2/nfe?ref=nfedev-' . $dev->id . '-')
            && $r['finalidade_emissao'] === '4' && $r['notas_referenciadas'][0]['chave_nfe'] === self::CHAVE);
        $nota = NotaFiscal::withoutGlobalScopes()->findOrFail($dev->fresh()->nota_fiscal_id);
        $this->assertSame(StatusNotaFiscal::Pendente, $nota->status);
        $this->assertSame('1040.00', (string) $nota->valor_total);
        Queue::assertPushed(\App\Jobs\ConsultarNotaFiscalJob::class);

        // Na SEFAZ: não estorna, não emite de novo
        $estornar = fn () => $this->actingAsUser($this->dono, $this->unidade)->from(route('app.entradas-nfe.show', $e))
            ->post(route('app.entradas-nfe.devolucoes.estornar', [$e, $dev->id]), ['estorno_motivo' => 'Fornecedor recusou']);
        $estornar()->assertSessionHas('error', fn ($m) => str_contains($m, 'ainda está na SEFAZ'));
        $this->actingAsUser($this->dono, $this->unidade)->from(route('app.entradas-nfe.show', $e))
            ->post(route('app.entradas-nfe.devolucoes.nota', [$e, $dev->id]))->assertSessionHas('error');
        Http::assertSentCount(1);

        // Autorizada: estorno pede cancelar antes; tela mostra a nota
        $nota->update(['status' => StatusNotaFiscal::Autorizada, 'numero' => '77', 'chave_acesso' => str_repeat('9', 44)]);
        $estornar()->assertSessionHas('error', fn ($m) => str_contains($m, 'Cancele a nota antes'));
        $this->assertFalse($dev->fresh()->estornada());
        $this->actingAsUser($this->dono, $this->unidade)->get(route('app.entradas-nfe.show', $e))
            ->assertOk()->assertSee('NF-e de devolução nº 77')->assertSee('cancele antes a NF-e de devolução');
        $this->actingAsUser($this->dono, $this->unidade)->get(route('app.notas-fiscais.show', $nota))
            ->assertOk()->assertSee('Devolução nº 1 da NF-e 4512');

        // Cancelada: estorna
        $nota->update(['status' => StatusNotaFiscal::Cancelada]);
        $estornar()->assertSessionHas('success');
        $this->assertTrue($dev->fresh()->estornada());
    }

    public function test_nota_recusada_mostra_o_motivo_e_deixa_emitir_de_novo(): void
    {
        Queue::fake();
        $recusa = ['codigo' => 'erro_validacao_schema', 'mensagem' => 'Erro de validação', 'erros' => [['campo' => 'cfop', 'mensagem' => 'inválido']]];
        // o FocusNFeClient tenta 2 vezes quando a resposta é erro → a recusa vem 2×
        Http::fakeSequence('homologacao.focusnfe.com.br/*')
            ->push($recusa, 422)->push($recusa, 422)
            ->push(['status' => 'autorizado', 'numero' => '78', 'chave_nfe' => str_repeat('8', 44)], 201);
        $e = $this->entradaConcluida();
        [$luva] = $e->itens()->get()->all();
        $this->devolver($e, [$luva->id => '1']);
        $dev = $this->dev($e);

        $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.entradas-nfe.devolucoes.nota', [$e, $dev->id]))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'recusada') && str_contains($m, 'cfop inválido'));
        $this->actingAsUser($this->dono, $this->unidade)->get(route('app.entradas-nfe.show', $e))
            ->assertOk()->assertSee('NF-e de devolução recusada')->assertSee('Emitir a nota de novo');

        $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.entradas-nfe.devolucoes.nota', [$e, $dev->id]))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'nº 78'));
        $this->assertEquals('78', NotaFiscal::withoutGlobalScopes()->find($dev->fresh()->nota_fiscal_id)->numero);
        $this->assertSame(2, NotaFiscal::withoutGlobalScopes()->count(), 'a recusada fica no histórico de notas');
    }

    public function test_cfop_de_dentro_do_estado_para_fornecedor_de_fora_e_recusado_antes_de_enviar(): void
    {
        Http::fake();
        $e = $this->entradaConcluida();
        [$luva] = $e->itens()->get()->all();
        $this->devolver($e, [$luva->id => '1']);
        $dev = $this->dev($e);
        $idLuva = $dev->itens()->value('id');

        $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.entradas-nfe.devolucoes.nota', [$e, $dev->id]), ['cfops' => [$idLuva => '5202']])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'CFOP começa com 6'));
        Http::assertNothingSent();
        $this->assertNull($dev->fresh()->nota_fiscal_id);
    }

    public function test_tela_monta_a_nota_para_conferir_depois_de_registrar(): void
    {
        $e = $this->entradaConcluida();
        [$luva, $gaze] = $e->itens()->get()->all();
        $this->actingAsUser($this->dono, $this->unidade)->get(route('app.entradas-nfe.show', $e))
            ->assertOk()->assertSee('Em seguida, montar a NF-e de devolução');

        $r = $this->devolver($e, [$luva->id => '2', $gaze->id => '20'], emitirNota: true);
        $dev = $this->dev($e);
        $r->assertRedirect(route('app.entradas-nfe.show', $e) . '#nota-dev-' . $dev->id);

        $this->actingAsUser($this->dono, $this->unidade)->withSession(['abrir_nota_devolucao' => $dev->id])
            ->get(route('app.entradas-nfe.show', $e))
            ->assertOk()
            ->assertSee('Emitir NF-e de devolução')
            ->assertSee('value="6202"', false)
            ->assertSee('value="6949"', false)
            ->assertSee('confira')
            ->assertSee('a SEFAZ não aceita os dois')
            ->assertSee('FORNECEDOR HOSPITALAR LTDA');
    }

    public function test_loja_que_nao_emite_nfe_nao_ve_a_nota(): void
    {
        $this->config->update(['emite_nfe' => false]);
        $e = $this->entradaConcluida();
        [$luva] = $e->itens()->get()->all();
        $this->devolver($e, [$luva->id => '1']);

        $this->actingAsUser($this->dono, $this->unidade)->get(route('app.entradas-nfe.show', $e))
            ->assertOk()->assertSee('não está emitindo NF-e')->assertDontSee('Emitir nota de devolução');
    }
}
