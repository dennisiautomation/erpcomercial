<?php

namespace App\Services\EntradaNFe;

use App\Enums\StatusNotaFiscal;
use App\Enums\TipoNotaFiscal;
use App\Jobs\ConsultarNotaFiscalJob;
use App\Models\ConfiguracaoFiscal;
use App\Models\NFeEntrada;
use App\Models\NFeEntradaDevolucao;
use App\Models\NFeEntradaDevolucaoItem;
use App\Models\NFeEntradaItem;
use App\Models\NotaFiscal;
use App\Services\FocusNFe\FiscalPayloadBuilder;
use App\Services\FocusNFe\FocusNFeClient;
use App\Services\FocusNFe\ReformaTributariaCalculator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * NF-e de DEVOLUÇÃO DE COMPRA ao fornecedor (30/11/2026, pedido do Dennis — revoga a
 * decisão de 24/11 de devolver só no estoque).
 *
 * Onde a regra vive: a devolução continua sendo feita pelo DevolucaoCompraService (estoque +
 * contas a pagar); ESTA classe só emite a nota de uma devolução já registrada, lendo a nota
 * de compra pelo XML guardado na entrada (`nfe_entradas.xml_path`).
 *
 * A nota repete a nota de compra na proporção da quantidade devolvida:
 *  - NF-e de saída (tipo 1), finalidade 4 (devolução), referenciando a chave da compra;
 *  - destinatário = o fornecedor (emitente da compra);
 *  - CFOP pelo da compra (cfopDevolucao): x101..x108 → 5202/6202, ST x401..x405 → 5411/6411,
 *    bonificação x910 → 5949/6949, o resto → 5949/6949 para conferir. A tela deixa trocar;
 *  - mesmo preço, frete/seguro/outras/desconto proporcionais;
 *  - ICMS: Simples Nacional → CSOSN 900 com o ICMS destacado na compra (proporcional);
 *    regime normal → o mesmo CST da compra com os mesmos valores (proporcionais);
 *    ST e FCP-ST da compra voltam no grupo de ST;
 *  - IPI da compra → valor_ipi_devolvido + percentual_devolvido (NT 2016.002);
 *  - pagamento 90 (sem pagamento), frete 9;
 *  - devolução em várias notas: a que FECHA o item leva o resto (frete, desconto, ICMS, IPI…),
 *    para a soma das notas dar a nota de compra;
 *  - envio sem resposta da Focus (tempo esgotado, erro 5xx, "ainda em processamento") NÃO é
 *    recusa: a nota fica aguardando e é conferida pela referência (SEM_RESPOSTA).
 */
class NotaDevolucaoCompra
{
    public const NATUREZA = 'Devolução de compra para comercialização';
    public const NATUREZA_BONIFICACAO = 'Devolução de bonificação';

    /**
     * `focus_status` da nota cujo envio ficou sem confirmação (tempo esgotado, erro 5xx ou a Focus
     * dizendo que a mesma referência já está em processamento). A nota pode ter chegado: fica
     * pendente e a consulta pela referência decide (NFeService::consultar — 404 = não chegou).
     */
    public const SEM_RESPOSTA = 'envio_sem_resposta';

    /** Folga de 1 centavo que a SEFAZ dá nas contas por item (com margem para o ponto flutuante). */
    private const FOLGA_SEFAZ = 0.0105;

    /** Segundos que a consulta espera antes de concluir, com 404, que o envio não chegou à Focus. */
    public const ESPERA_SEM_RESPOSTA = 90;

    /**
     * Finais de CFOP que a SEFAZ aceita em NF-e de finalidade 4 (devolução/retorno).
     * Com outro CFOP (ex.: 5949/6949 da bonificação) a finalidade 4 é rejeitada (327 —
     * visto na homologação da DK em 30/11/2026), então a nota sai como normal (1),
     * ainda referenciando a compra. As duas coisas não cabem na mesma nota.
     */
    private const FINS_DEVOLUCAO = [
        '201', '202', '208', '209', '210', '410', '411', '412', '413', '503',
        '553', '555', '556', '660', '661', '662', '918', '919', '921',
    ];

    /** Final do CFOP da compra (visto pelo fornecedor) → final do CFOP de devolução. */
    private const MAPA_CFOP = [
        '101' => '202', '102' => '202', '103' => '202', '104' => '202', '105' => '202',
        '106' => '202', '107' => '202', '108' => '202', '120' => '202', '122' => '202',
        '401' => '411', '402' => '411', '403' => '411', '404' => '411', '405' => '411',
        '910' => '949',
    ];

    /** CFOPs que a tela sugere ao trocar (sem o dígito de origem). */
    public const SUGESTOES = [
        '202' => 'Devolução de compra para comercialização',
        '201' => 'Devolução de compra para industrialização',
        '411' => 'Devolução de compra com substituição tributária',
        '556' => 'Devolução de compra de material de uso ou consumo',
        '553' => 'Devolução de compra de bem para o ativo imobilizado',
        '949' => 'Outra saída (ex.: devolução de bonificação)',
    ];

    public static function cfopDevolucao(?string $cfopCompra, bool $interna): string
    {
        $digitos = preg_replace('/\D/', '', (string) $cfopCompra);
        $fim = strlen($digitos) === 4 ? substr($digitos, 1) : '';

        return ($interna ? '5' : '6') . (self::MAPA_CFOP[$fim] ?? '949');
    }

    public static function ehCfopDevolucao(string $cfop): bool
    {
        return in_array(substr(preg_replace('/\D/', '', $cfop), 1), self::FINS_DEVOLUCAO, true);
    }

    /** Natureza sugerida: bonificação quando nenhum CFOP é de devolução. */
    public static function naturezaPara(array $cfops): string
    {
        return collect($cfops)->contains(fn ($c) => self::ehCfopDevolucao($c)) ? self::NATUREZA : self::NATUREZA_BONIFICACAO;
    }

    /** CFOP que a regra não sabe com certeza: a tela pede para conferir. */
    public static function cfopConferir(?string $cfopCompra): bool
    {
        $digitos = preg_replace('/\D/', '', (string) $cfopCompra);

        return ! isset(self::MAPA_CFOP[substr($digitos, 1)]) || substr($digitos, 1) === '910';
    }

    /** Configuração fiscal da loja que recebeu a nota, se emite NF-e. */
    public function configDaEntrada(NFeEntrada $entrada): ?ConfiguracaoFiscal
    {
        return ConfiguracaoFiscal::withoutGlobalScopes()
            ->where('empresa_id', $entrada->empresa_id)
            ->where('unidade_id', $entrada->unidade_id)
            ->first();
    }

    public function podeEmitir(NFeEntrada $entrada): bool
    {
        $c = $this->configDaEntrada($entrada);

        return (bool) ($c?->emissao_fiscal_ativa && $c?->emite_nfe && $entrada->xml_path);
    }

    /**
     * O que a tela mostra antes de emitir: fornecedor, cada item com o CFOP sugerido.
     *
     * @throws \InvalidArgumentException
     */
    public function previa(NFeEntradaDevolucao $devolucao): array
    {
        [$entrada, $xml, $linhas, $interna] = $this->carregar($devolucao);

        $sugeridos = array_map(fn ($l) => self::cfopDevolucao($l['xml']['cfop'], $interna), $linhas);

        return [
            'fornecedor' => $xml['fornecedor'],
            'interna'    => $interna,
            'natureza'   => self::naturezaPara($sugeridos),
            'misturado'  => count(array_unique(array_map(fn ($c) => self::ehCfopDevolucao($c), $sugeridos))) > 1,
            'itens'      => array_map(fn ($l) => [
                'id'          => $l['dev_item']->id,
                'numero_item' => $l['item']->numero_item,
                'descricao'   => $l['xml']['descricao'],
                'quantidade'  => (float) $l['dev_item']->quantidade_nota,
                'unidade'     => $l['xml']['unidade'],
                'cfop_compra' => $l['xml']['cfop'],
                'cfop'        => self::cfopDevolucao($l['xml']['cfop'], $interna),
                'conferir'    => self::cfopConferir($l['xml']['cfop']),
            ], $linhas),
        ];
    }

    /**
     * Payload Focus da NF-e de devolução.
     *
     * @param  array<int,string>  $cfops  [devolucao_item_id => CFOP] escolhido na tela
     *
     * @throws \InvalidArgumentException com mensagem para o lojista
     */
    public function montarPayload(NFeEntradaDevolucao $devolucao, ConfiguracaoFiscal $config, array $cfops = [], ?string $natureza = null, ?string $observacao = null): array
    {
        [$entrada, $xml, $linhas, $interna] = $this->carregar($devolucao);
        $unidade = $entrada->unidade()->withoutGlobalScopes()->first();
        $empresa = $unidade->empresa()->withoutGlobalScopes()->first();
        $builder = new FiscalPayloadBuilder($empresa, $unidade, $config);
        $simples = $empresa->regime_tributario?->value === 'simples_nacional';
        $reforma = ReformaTributariaCalculator::paraEmissao($config, $empresa);
        $forn = $xml['fornecedor'];

        $escolhidos = [];
        foreach ($linhas as $i => $l) {
            $cfop = trim((string) ($cfops[$l['dev_item']->id] ?? ''));
            if ($cfop === '') {
                $cfop = self::cfopDevolucao($l['xml']['cfop'], $interna);
            }
            $prefixo = $interna ? '5' : '6';
            if (! preg_match('/^[56]\d{3}$/', $cfop) || $cfop[0] !== $prefixo) {
                throw new \InvalidArgumentException(
                    "Item {$l['item']->numero_item}: o CFOP {$cfop} não serve. O fornecedor é "
                    . ($interna ? 'do mesmo estado (CFOP começa com 5).' : 'de outro estado (CFOP começa com 6).')
                );
            }
            $escolhidos[$i] = $cfop;
        }

        // Finalidade 4 só com CFOP de devolução; bonificação (5949/6949) sai como nota normal
        $tipos = array_unique(array_map(fn ($c) => self::ehCfopDevolucao($c), $escolhidos));
        if (count($tipos) > 1) {
            $outros = implode(', ', array_unique(array_filter($escolhidos, fn ($c) => ! self::ehCfopDevolucao($c))));
            throw new \InvalidArgumentException(
                "Os itens com CFOP {$outros} (bonificação ou outra saída) não podem ir na mesma nota que a devolução de compra: "
                . 'a SEFAZ recusa. Estorne esta devolução e registre duas — uma só com os itens de bonificação — ou troque o CFOP.'
            );
        }
        $finalidade = in_array(true, $tipos, true) ? '4' : '1';

        $itens = [];
        foreach ($linhas as $i => $l) {
            $itens[] = $this->item($l, $i + 1, $escolhidos[$i], $simples, $reforma, $finalidade === '4');
        }

        $soma = fn (string $k) => round(array_sum(array_map(fn ($it) => (float) ($it[$k] ?? 0), $itens)), 2);
        $fmt = fn (float $v) => number_format($v, 2, '.', '');
        $produtos = $soma('valor_bruto');
        $frete = $soma('valor_frete');
        $seguro = $soma('valor_seguro');
        $outras = $soma('valor_outras_despesas');
        $desconto = $soma('valor_desconto');
        $st = $soma('icms_valor_st');
        $fcpSt = $soma('fcp_valor_st');
        $ipiDevolvido = $soma('valor_ipi_devolvido');
        $total = round($produtos + $frete + $seguro + $outras - $desconto + $st + $fcpSt + $ipiDevolvido, 2);

        $data = $xml['data_emissao'] ? \Carbon\Carbon::parse($xml['data_emissao'])->format('d/m/Y') : '';
        // Total = esta devolução leva todos os itens da compra, inteiros
        $parcial = count($linhas) < count($xml['itens']) || collect($linhas)->contains(
            fn ($l) => (float) $l['dev_item']->quantidade_nota + 0.00005 < $l['xml']['quantidade']
        );
        $infos = array_filter([
            'Devolução ' . ($parcial ? 'parcial' : 'total') . " referente à NF-e nº {$xml['numero']} série {$xml['serie']}"
                . ($data ? " de {$data}" : '') . ", chave {$xml['chave']}. Motivo: " . $devolucao->motivo,
            trim((string) $observacao) ?: null,
            $config->informacoes_complementares ?: null,
        ]);

        $payload = array_merge(
            [
                'natureza_operacao'       => mb_substr(trim((string) $natureza) ?: self::naturezaPara($escolhidos), 0, 60),
                'data_emissao'            => now()->format('Y-m-d\TH:i:sP'),
                'tipo_documento'          => '1',
                'finalidade_emissao'      => $finalidade,
                'local_destino'           => $builder->localDestino($forn['uf']),
                'consumidor_final'        => $this->ieFornecedor($forn)[0] === '1' ? '0' : '1',
                'presenca_comprador'      => '9',
                'indicador_intermediario' => '0',
                'modelo'                  => '55',
                'notas_referenciadas'     => [['chave_nfe' => $xml['chave']]],
            ],
            $builder->emitentePayload(),
            $this->destinatario($forn),
            ['items' => $itens],
            $builder->responsavelTecnicoPayload(),
        );

        $payload += [
            'valor_produtos'        => $fmt($produtos),
            'valor_frete'           => $fmt($frete),
            'valor_seguro'          => $fmt($seguro),
            'valor_outras_despesas' => $fmt($outras),
            'valor_desconto'        => $fmt($desconto),
            'icms_base_calculo'     => $fmt($soma('icms_base_calculo')),
            'icms_valor_total'      => $fmt($soma('icms_valor')),
            'icms_base_calculo_st'  => $fmt($soma('icms_base_calculo_st')),
            'icms_valor_total_st'   => $fmt($st),
            'fcp_valor_total'       => $fmt($soma('fcp_valor')),
            'fcp_valor_total_st'    => $fmt($fcpSt),
            'valor_ipi'             => '0.00',
            'valor_ipi_devolvido'   => $fmt($ipiDevolvido),
            'valor_pis'             => '0.00',
            'valor_cofins'          => '0.00',
            'valor_total'           => $fmt($total),
            'modalidade_frete'      => '9',
            'formas_pagamento'      => [['forma_pagamento' => '90', 'valor_pagamento' => '0.00']],
            'informacoes_adicionais_contribuinte' => mb_substr(implode(' | ', $infos), 0, 5000),
        ];

        return $payload;
    }

    /**
     * Envia a nota à Focus e liga a nota à devolução. Rejeitada: a devolução fica sem
     * nota viva e a tela deixa corrigir e mandar de novo.
     *
     * @throws \InvalidArgumentException com mensagem para o lojista
     */
    public function emitir(NFeEntradaDevolucao $devolucao, array $cfops = [], ?string $natureza = null, ?string $observacao = null, ?FocusNFeClient $client = null): NotaFiscal
    {
        // Uma emissão por vez para a mesma devolução (duas abas ou dois usuários): o envio à Focus
        // leva até ~1 min com as repetições do cliente HTTP; a trava cobre esse tempo.
        $trava = Cache::lock('nota-devolucao-compra-' . $devolucao->id, 150);
        if (! $trava->get()) {
            throw new \InvalidArgumentException("A nota da devolução nº {$devolucao->numero} já está sendo enviada (outra aba ou outra pessoa). Espere um instante e recarregue a tela.");
        }

        try {
            return $this->enviar($devolucao, $cfops, $natureza, $observacao, $client);
        } finally {
            $trava->release();
        }
    }

    private function enviar(NFeEntradaDevolucao $devolucao, array $cfops, ?string $natureza, ?string $observacao, ?FocusNFeClient $client): NotaFiscal
    {
        $devolucao = NFeEntradaDevolucao::withoutGlobalScopes()->findOrFail($devolucao->id);
        if ($viva = $devolucao->notaViva()) {
            throw new \InvalidArgumentException("A devolução nº {$devolucao->numero} já tem nota "
                . ($viva->status->value === 'autorizada' ? "autorizada (nº {$viva->numero})." : 'enviada, aguardando a SEFAZ.'));
        }
        $entrada = NFeEntrada::withoutGlobalScopes()->findOrFail($devolucao->nfe_entrada_id);
        $config = $this->configDaEntrada($entrada);
        if (! $config?->emissao_fiscal_ativa || ! $config?->emite_nfe) {
            throw new \InvalidArgumentException('Esta loja não está emitindo NF-e. Ligue em Configuração Fiscal para emitir a nota de devolução.');
        }

        $payload = $this->montarPayload($devolucao, $config, $cfops, $natureza, $observacao);
        $client ??= FocusNFeClient::fromConfig($config);
        $ref = 'nfedev-' . $devolucao->id . '-' . time();

        $semResposta = false;
        try {
            $response = $client->post("/v2/nfe?ref={$ref}", $payload);
            $data = (array) $response->json();
            $status = $response->status();
        } catch (\Throwable $e) {
            Log::error('NFe devolução: erro ao enviar', ['devolucao_id' => $devolucao->id, 'ref' => $ref, 'error' => $e->getMessage()]);
            $data = ['mensagem' => $e->getMessage()];
            $status = 0;
            $semResposta = true;
        }
        // Sem confirmação NÃO é recusa: a Focus pode ter recebido. Vale para tempo esgotado/queda,
        // erro 5xx e para a resposta à repetição automática do cliente HTTP com a mesma referência
        // (422 pending_operation / already_processed — visto na homologação em 30/11/2026).
        $incerto = $semResposta || $status >= 500
            || in_array($data['codigo'] ?? null, ['pending_operation', 'already_processed'], true);

        $nota = DB::transaction(function () use ($devolucao, $entrada, $config, $payload, $ref, $data, $status, $incerto) {
            $nota = new NotaFiscal();
            $nota->empresa_id = $entrada->empresa_id;
            $nota->unidade_id = $entrada->unidade_id;
            $nota->tipo = TipoNotaFiscal::NFe;
            $nota->focus_ref = $ref;
            $nota->serie = $config->serie_nfe;
            $nota->natureza_operacao = $payload['natureza_operacao'];
            $nota->valor_total = $payload['valor_total'];
            $nota->ambiente = $config->ambiente ?? 'homologacao';

            $focusStatus = $data['status'] ?? null;
            if ($status === 202 || $focusStatus === 'processando_autorizacao') {
                $nota->status = StatusNotaFiscal::Pendente;
                $nota->focus_status = $focusStatus ?? 'processando_autorizacao';
            } elseif ($status >= 200 && $status < 300 && $focusStatus === 'autorizado') {
                $nota->status = StatusNotaFiscal::Autorizada;
                $nota->focus_status = 'autorizado';
                $nota->chave_acesso = $data['chave_nfe'] ?? null;
                $nota->numero = $data['numero'] ?? null;
                $nota->xml_url = $data['caminho_xml_nota_fiscal'] ?? null;
                $nota->danfe_url = $data['caminho_danfe'] ?? null;
                $nota->emitida_em = now();
            } elseif ($incerto) {
                $nota->status = StatusNotaFiscal::Pendente;
                $nota->focus_status = self::SEM_RESPOSTA;
                $nota->focus_mensagem = mb_substr('O envio ficou sem confirmação da Focus ('
                    . trim((string) ($data['mensagem'] ?? '') ?: "HTTP {$status}") . '). Conferindo se a nota chegou.', 0, 1000);
            } else {
                $nota->status = StatusNotaFiscal::Rejeitada;
                $nota->focus_status = $focusStatus ?? 'erro';
                $erros = collect($data['erros'] ?? [])->map(fn ($e) => trim(($e['campo'] ?? '') . ' ' . ($e['mensagem'] ?? '')))->filter()->implode('; ');
                $nota->focus_mensagem = mb_substr(trim(($data['mensagem'] ?? $data['status_sefaz'] ?? 'Erro ao emitir a NF-e de devolução') . ($erros ? " ({$erros})" : '')), 0, 1000);
            }
            $nota->save();

            NFeEntradaDevolucao::withoutGlobalScopes()->whereKey($devolucao->id)->update(['nota_fiscal_id' => $nota->id]);

            return $nota;
        });

        if ($nota->status === StatusNotaFiscal::Pendente) {
            ConsultarNotaFiscalJob::dispatch($nota)->delay(now()->addSeconds(10));
        }
        Log::info('NFe devolução: enviada', ['devolucao_id' => $devolucao->id, 'ref' => $ref, 'status' => $nota->status->value]);

        return $nota;
    }

    // ─── internos ───────────────────────────────────────────────────────

    /** @return array{0:NFeEntrada,1:array,2:array<int,array>,3:bool} */
    private function carregar(NFeEntradaDevolucao $devolucao): array
    {
        if ($devolucao->estornada()) {
            throw new \InvalidArgumentException("A devolução nº {$devolucao->numero} foi estornada: não há o que devolver na nota.");
        }
        $entrada = NFeEntrada::withoutGlobalScopes()->findOrFail($devolucao->nfe_entrada_id);
        if (! $entrada->xml_path || ! Storage::disk('local')->exists($entrada->xml_path)) {
            throw new \InvalidArgumentException('O XML da nota de compra não está guardado: sem ele não dá para montar a nota de devolução.');
        }
        $xml = (new LeitorXmlNFe)->paraDevolucao(Storage::disk('local')->get($entrada->xml_path));

        $itensEntrada = NFeEntradaItem::where('nfe_entrada_id', $entrada->id)->get()->keyBy('id');
        $anteriores = $this->quantidadesAnteriores($devolucao);
        $linhas = [];
        foreach ($devolucao->itens as $di) { // relação (carregada ou não)
            $item = $itensEntrada->get($di->nfe_entrada_item_id);
            $x = $item ? ($xml['itens'][$item->numero_item] ?? null) : null;
            if (! $x) {
                throw new \InvalidArgumentException('Um item da devolução não foi achado no XML da nota de compra.');
            }
            if ((float) $di->quantidade_nota <= 0) {
                continue;
            }
            $linhas[] = ['dev_item' => $di, 'item' => $item, 'xml' => $x, 'anteriores' => $anteriores[$item->id] ?? []];
        }
        if ($linhas === []) {
            throw new \InvalidArgumentException('A devolução não tem itens com quantidade.');
        }

        $f = $xml['fornecedor'];
        if (! $f['cnpj'] && ! $f['cpf']) {
            throw new \InvalidArgumentException('O XML da compra não traz o CNPJ do fornecedor.');
        }
        $ufLoja = strtoupper((string) ($entrada->unidade()->withoutGlobalScopes()->value('uf')
            ?: \App\Models\Empresa::withoutGlobalScopes()->whereKey($entrada->empresa_id)->value('uf')));
        $interna = strtoupper((string) $f['uf']) === $ufLoja;

        return [$entrada, $xml, $linhas, $interna];
    }

    /**
     * Quanto de cada item da compra já voltou nas devoluções ANTERIORES a esta (não estornadas),
     * uma quantidade por devolução: [nfe_entrada_item_id => [qtd, qtd…]]. Serve para a nota que
     * fecha o item levar o resto dos centavos.
     *
     * @return array<int,array<int,float>>
     */
    protected function quantidadesAnteriores(NFeEntradaDevolucao $devolucao): array
    {
        if (! $devolucao->exists) {
            return [];
        }
        $ids = NFeEntradaDevolucao::withoutGlobalScopes()
            ->where('nfe_entrada_id', $devolucao->nfe_entrada_id)
            ->whereNull('estornada_em')
            ->where('id', '<', $devolucao->id)
            ->pluck('id');
        $r = [];
        if ($ids->isNotEmpty()) {
            foreach (NFeEntradaDevolucaoItem::whereIn('devolucao_id', $ids)->where('quantidade_nota', '>', 0)->orderBy('devolucao_id')->get() as $a) {
                $r[(int) $a->nfe_entrada_item_id][] = (float) $a->quantidade_nota;
            }
        }

        return $r;
    }

    /**
     * Um item da nota: a linha da compra na proporção do que voltou. Quando esta devolução fecha
     * o item depois de parciais, os valores rateados (frete, seguro, outras, desconto, ICMS, ST,
     * FCP, IPI) são o que sobrou das parciais — a soma das notas dá a nota de compra.
     */
    private function item(array $l, int $numero, string $cfop, bool $simples, ?ReformaTributariaCalculator $reforma, bool $devolucao = true): array
    {
        $x = $l['xml'];
        $qtd = (float) $l['dev_item']->quantidade_nota;
        $prop = $x['quantidade'] > 0 ? min(1.0, $qtd / $x['quantidade']) : 1.0;
        $inteiro = abs($prop - 1.0) < 0.000001;
        $ant = array_values(array_filter((array) ($l['anteriores'] ?? []), fn ($q) => $q > 0));
        $fecha = ! $inteiro && $ant !== [] && $x['quantidade'] > 0
            && abs(array_sum($ant) + $qtd - $x['quantidade']) < 0.00005;
        // o que as parciais anteriores levaram (cada uma arredondada na sua nota)
        $jaLevou = fn (float $v) => array_sum(array_map(fn ($q) => round($v * min(1.0, $q / $x['quantidade']), 2), $ant));
        $p = fn (float $v) => $inteiro ? round($v, 2) : ($fecha ? max(0.0, round($v - $jaLevou($v), 2)) : round($v * $prop, 2));
        $f2 = fn (float $v) => number_format($v, 2, '.', '');
        $f4 = fn (float $v) => number_format($v, 4, '.', '');

        $unit = (float) $x['valor_unitario'];
        $bruto = $inteiro ? $x['valor_bruto'] : round($qtd * $unit, 2);
        // Nota que fecha o item: o valor dos produtos é o que sobrou das parciais, desde que fique
        // a no máximo 1 centavo de quantidade × preço (a SEFAZ confere essa conta com essa folga)
        if ($fecha) {
            $resto = round($x['valor_bruto'] - array_sum(array_map(fn ($q) => round($q * $unit, 2), $ant)), 2);
            if (abs($resto - $bruto) < self::FOLGA_SEFAZ) {
                $bruto = $resto;
            }
        }
        $qtdTrib = $x['quantidade_trib'] > 0 ? ($inteiro ? $x['quantidade_trib'] : round($x['quantidade_trib'] * $prop, 4)) : $qtd;
        $gtin = fn (?string $c) => ($c && ctype_digit($c)) ? $c : 'SEM GTIN';

        $it = [
            'numero_item'               => $numero,
            'codigo_produto'            => mb_substr((string) ($x['codigo'] ?: $l['item']->id), 0, 60),
            'descricao'                 => mb_substr((string) $x['descricao'], 0, 120),
            'codigo_ncm'                => $x['ncm'] ?: '00000000',
            'cfop'                      => $cfop,
            'unidade_comercial'         => $x['unidade'] ?: 'UN',
            'quantidade_comercial'      => $f4($qtd),
            'valor_unitario_comercial'  => $x['valor_unitario'],
            'valor_bruto'               => $f2($bruto),
            'unidade_tributavel'        => $x['unidade_trib'] ?: ($x['unidade'] ?: 'UN'),
            'quantidade_tributavel'     => $f4($qtdTrib),
            'valor_unitario_tributavel' => $x['valor_unitario_trib'] ?: $x['valor_unitario'],
            'codigo_barras_comercial'   => $gtin($x['ean']),
            'codigo_barras_tributavel'  => $gtin($x['ean_trib']),
            'origem'                    => (string) $x['origem'],
            'icms_origem'               => (string) $x['origem'],
            'inclui_no_total'           => '1',
        ];
        if ($x['cest']) {
            $it['cest'] = $x['cest'];
        }
        foreach (['frete' => 'valor_frete', 'seguro' => 'valor_seguro', 'outras' => 'valor_outras_despesas', 'desconto' => 'valor_desconto'] as $de => $para) {
            if ($x[$de] > 0) {
                $it[$para] = $f2($p($x[$de]));
            }
        }

        // ─── ICMS ───
        $cstCompra = (string) $x['cst'];
        $compraSimples = strlen($cstCompra) === 3;
        if ($x['icms_valor'] > 0) {
            $icms = ['mod' => $x['icms_mod_bc'] ?: '3', 'bc' => $p($x['icms_bc']), 'aliq' => $x['icms_aliq'], 'valor' => $p($x['icms_valor'])];
        } elseif ($x['cred_sn_valor'] > 0) {
            // compra de fornecedor do Simples com crédito (CSOSN 101/201/900): devolve o crédito
            $icms = ['mod' => '3', 'bc' => $bruto, 'aliq' => $x['cred_sn_aliq'], 'valor' => $p($x['cred_sn_valor'])];
        } else {
            $icms = null;
        }
        // Nota que fecha o item: o resto do ICMS não pode fugir de BC × alíquota (a SEFAZ confere)
        // (folga de 1 centavo; só quando a própria compra respeita a conta)
        if ($fecha && $icms && $x['icms_valor'] > 0
            && abs($x['icms_valor'] - round($x['icms_bc'] * $x['icms_aliq'] / 100, 2)) < self::FOLGA_SEFAZ
            && abs($icms['valor'] - round($icms['bc'] * $icms['aliq'] / 100, 2)) >= self::FOLGA_SEFAZ) {
            $icms['valor'] = round($icms['bc'] * $icms['aliq'] / 100, 2);
        }

        if ($simples || $compraSimples || in_array($cstCompra, ['90'], true)) {
            $it['icms_situacao_tributaria'] = $simples ? '900' : '90';
            $icms ??= ['mod' => '3', 'bc' => 0.0, 'aliq' => 0.0, 'valor' => 0.0]; // 90/900 exigem um grupo
        } else {
            $it['icms_situacao_tributaria'] = $cstCompra ?: '90';
        }
        if ($icms) {
            $it['icms_modalidade_base_calculo'] = (string) $icms['mod'];
            $it['icms_base_calculo'] = $f2($icms['bc']);
            $it['icms_aliquota'] = $f2($icms['aliq']);
            $it['icms_valor'] = $f2($icms['valor']);
            if ($x['icms_red_bc'] > 0) {
                $it['icms_reducao_base_calculo'] = $f2($x['icms_red_bc']);
            }
        }
        if ($x['st_valor'] > 0) {
            $it['icms_modalidade_base_calculo_st'] = (string) ($x['st_mod_bc'] ?? '4');
            if ($x['st_mva'] > 0) {
                $it['icms_margem_valor_adicionado_st'] = $f2($x['st_mva']);
            }
            if ($x['st_red_bc'] > 0) {
                $it['icms_reducao_base_calculo_st'] = $f2($x['st_red_bc']);
            }
            $it['icms_base_calculo_st'] = $f2($p($x['st_bc']));
            $it['icms_aliquota_st'] = $f2($x['st_aliq']);
            $it['icms_valor_st'] = $f2($p($x['st_valor']));
        }
        if ($x['fcp_st_valor'] > 0) {
            $it['fcp_base_calculo_st'] = $f2($p($x['fcp_st_bc']));
            $it['fcp_percentual_st'] = $f2($x['fcp_st_aliq']);
            $it['fcp_valor_st'] = $f2($p($x['fcp_st_valor']));
        }
        if (! $simples && $x['fcp_valor'] > 0) {
            $it['fcp_base_calculo'] = $f2($p($x['fcp_bc']));
            $it['fcp_percentual'] = $f2($x['fcp_aliq']);
            $it['fcp_valor'] = $f2($p($x['fcp_valor']));
        }

        // ─── IPI da compra volta como IPI devolvido (não como IPI da nota) ───
        // Só existe em nota de finalidade 4; na nota normal (bonificação) vai em outras despesas.
        if ($x['ipi_valor'] > 0 && $devolucao) {
            $it['percentual_devolvido'] = $f2($fecha
                ? max(0.0, round(100 - array_sum(array_map(fn ($q) => round(min(1.0, $q / $x['quantidade']) * 100, 2), $ant)), 2))
                : round($prop * 100, 2));
            $it['valor_ipi_devolvido'] = $f2($p($x['ipi_valor']));
        } elseif ($x['ipi_valor'] > 0) {
            $it['valor_outras_despesas'] = $f2((float) ($it['valor_outras_despesas'] ?? 0) + $p($x['ipi_valor']));
        }

        // ─── PIS/COFINS: outras operações de saída, sem valor ───
        foreach (['pis', 'cofins'] as $t) {
            $it["{$t}_situacao_tributaria"] = '49';
            $it["{$t}_base_calculo"] = '0.00';
            $it["{$t}_aliquota_porcentual"] = '0.00';
            $it["{$t}_valor"] = '0.00';
        }

        // ─── Reforma (IBS/CBS) quando obrigatória/ligada, como na venda ───
        if ($reforma) {
            $produto = $l['item']->produto_id ? \App\Models\Produto::withoutGlobalScopes()->find($l['item']->produto_id) : null;
            foreach ($reforma->blocoPayload(max(0.0, $bruto - (float) ($it['valor_desconto'] ?? 0)), [
                'ibs_aliquota'      => $produto?->ibs_aliquota,
                'cbs_aliquota'      => $produto?->cbs_aliquota,
                'is_aliquota'       => $produto?->is_aliquota,
                'cst_ibs_cbs'       => $produto?->cst_ibs_cbs,
                'classificacao_ibs' => $produto?->classificacao_ibs,
            ]) as $k => $v) {
                $it[$k] = $v;
            }
        }

        return $it;
    }

    /** [indicador, IE] do fornecedor: dígitos → 1; "ISENTO" → 2; sem IE → 9. */
    private function ieFornecedor(array $f): array
    {
        $bruto = trim((string) ($f['ie'] ?? ''));
        $dig = preg_replace('/\D/', '', $bruto);
        if ($dig !== '') {
            return ['1', $dig];
        }

        return preg_match('/^isent[oa]$/i', $bruto) ? ['2', null] : ['9', null];
    }

    private function destinatario(array $f): array
    {
        [$ind, $ie] = $this->ieFornecedor($f);
        $p = array_filter([
            'nome_destinatario'        => mb_substr((string) $f['nome'], 0, 60),
            'cnpj_destinatario'        => $f['cnpj'] ? preg_replace('/\D/', '', $f['cnpj']) : null,
            'cpf_destinatario'         => ! $f['cnpj'] && $f['cpf'] ? preg_replace('/\D/', '', $f['cpf']) : null,
            'indicador_inscricao_estadual_destinatario' => $ind,
            'inscricao_estadual_destinatario' => $ie,
            'logradouro_destinatario'  => $f['logradouro'],
            'numero_destinatario'      => $f['numero'] ?: 'S/N',
            'complemento_destinatario' => $f['complemento'],
            'bairro_destinatario'      => $f['bairro'],
            'municipio_destinatario'   => $f['cidade'],
            'codigo_municipio_destinatario' => $f['codigo_municipio'],
            'uf_destinatario'          => $f['uf'],
            'cep_destinatario'         => $f['cep'] ? preg_replace('/\D/', '', $f['cep']) : null,
            'telefone_destinatario'    => $f['telefone'] ? preg_replace('/\D/', '', $f['telefone']) : null,
        ], fn ($v) => $v !== null && $v !== '');

        return $p;
    }
}
