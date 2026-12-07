<?php

namespace App\Services\Pos;

use App\Enums\StatusNotaFiscal;
use App\Models\Caixa;
use App\Models\NotaFiscal;
use App\Models\Pedido;
use App\Models\Unidade;
use App\Models\User;
use App\Models\Venda;

/**
 * Cupom para a impressora térmica do POS (bobina 58 mm), em linhas JSON que o
 * app converte para o PRINTABLE_CONTENT do Deeplink da Stone:
 *
 *   {"t":"texto","v":"...","a":"esq|centro|dir","s":"p|m|g"} | {"t":"linha"} | {"t":"qrcode","v":"<url>"}
 *
 * O layout mora aqui (servidor), não no app: muda sem reenviar APK para a Stone.
 * `$colunas` é a largura em caracteres da fonte média (32 na maioria dos POS).
 */
class PosCupomService
{
    private const FORMAS = [
        'dinheiro' => 'Dinheiro',
        'pix' => 'PIX',
        'cartao_debito' => 'Cartão de débito',
        'cartao_credito' => 'Cartão de crédito',
        'boleto' => 'Boleto',
        'transferencia' => 'Transferência',
        'crediario' => 'Crediário',
        'vale' => 'Vale troca',
        'misto' => 'Misto',
    ];

    public function __construct(private int $colunas = 32)
    {
        $this->colunas = max(24, min(48, $colunas));
    }

    /**
     * Recibo da venda no MESMO modelo do recibo da plataforma (app/pdv/cupom-nao-fiscal.blade.php), na ordem dele:
     * cabeçalho → tipo → dados da venda → itens → totais → tributos (Lei 12.741) → pagamento → NFC-e → rodapé.
     * Sem NFC-e autorizada sai "RECIBO" (Dennis, 29/10/2026), nunca "cupom não fiscal".
     */
    public function venda(Venda $venda, ?NotaFiscal $nota = null): array
    {
        $venda->loadMissing(['itens', 'cliente', 'vendedor', 'empresa', 'unidade']);
        $nota ??= $venda->notasFiscais()->where('tipo', 'nfce')->latest()->first();
        $fiscal = $nota && in_array($nota->status, [StatusNotaFiscal::Autorizada, StatusNotaFiscal::Contingencia], true);
        $quando = $venda->created_at->timezone('America/Sao_Paulo');

        $l = $this->cabecalho($venda->empresa, $venda->unidade);

        // Tipo do documento
        if ($fiscal) {
            $l[] = $this->texto('DANFE NFC-e', 'centro', 'g');
            $l[] = $this->texto('Documento Auxiliar da Nota Fiscal de Consumidor Eletrônica', 'centro', 'p');
            $l[] = $this->texto('Não permite aproveitamento de crédito de ICMS', 'centro', 'p');
            if ($nota->ambiente && $nota->ambiente !== 'producao') {
                $l[] = $this->texto('EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO - SEM VALOR FISCAL', 'centro', 'p');
            }
        } else {
            if ($nota) {
                $l[] = $this->texto('NFC-e NÃO AUTORIZADA - RECIBO SEM VALOR FISCAL', 'centro', 'p');
            }
            $l[] = $this->texto('RECIBO', 'centro', 'g');
        }
        if ($venda->status->value === 'cancelada') {
            $l[] = $this->texto('*** VENDA CANCELADA ***', 'centro', 'g');
        }
        $l[] = $this->linha();

        // Dados da venda
        $l[] = $this->par('Venda: #' . str_pad((string) $venda->numero, 6, '0', STR_PAD_LEFT), $quando->format('d/m/Y H:i'), 'p');
        if (! $venda->cliente && $venda->cpf_cnpj_nota) {
            $l[] = $this->texto('CPF/CNPJ do consumidor: ' . $this->documento($venda->cpf_cnpj_nota), 'esq', 'p');
        }
        if ($venda->cliente) {
            $l[] = $this->texto('Cliente: ' . $venda->cliente->nome_razao_social, 'esq', 'p');
            if ($venda->cliente->cpf_cnpj) {
                $l[] = $this->texto('CPF/CNPJ: ' . $this->documento($venda->cliente->cpf_cnpj), 'esq', 'p');
            }
        }
        $l[] = $this->texto('Operador: ' . ($venda->vendedor->name ?? 'N/A'), 'esq', 'p');
        if ($venda->unidade?->nome) {
            $l[] = $this->texto('Loja: ' . $venda->unidade->nome, 'esq', 'p');
        }
        $l[] = $this->linha();

        // Itens
        array_push($l, ...$this->itens($venda->itens));
        $l[] = $this->linha();

        // Totais
        $l[] = $this->par('Qtd. Itens:', (string) $venda->itens->count());
        $l[] = $this->par('Subtotal:', 'R$ ' . $this->moeda((float) $venda->subtotal));
        if ((float) $venda->desconto_valor > 0) {
            $l[] = $this->par('Desconto:', '- R$ ' . $this->moeda((float) $venda->desconto_valor));
        }
        if ((float) $venda->outras_despesas > 0) {
            $pgs = collect($venda->pagamento_detalhes ?? []);
            $juros = $pgs->contains(fn ($pg) => (float) ($pg['juros_valor'] ?? 0) > 0);
            $acrescimo = $pgs->contains(fn ($pg) => (float) ($pg['acrescimo_forma_valor'] ?? 0) > 0);
            $rotulo = match (true) {
                $juros && $acrescimo => 'Acréscimo cartão + juros',
                $acrescimo => 'Acréscimo cartão',
                default => 'Juros parcelamento',
            };
            $l[] = $this->par($rotulo . ':', '+ R$ ' . $this->moeda((float) $venda->outras_despesas));
        }
        $l[] = $this->par('TOTAL:', 'R$ ' . $this->moeda((float) $venda->total), 'g');

        // Tributos aproximados (Lei 12.741/2012) — mesmo cálculo do recibo web: IBPT do item, 25% sem cadastro
        $tributos = 0.0;
        foreach ($venda->itens as $item) {
            $perc = (float) ($item->fiscal('percentual_tributos_ibpt', 25.0) ?: 25.0);
            $tributos += round((float) $item->total * ($perc / 100), 2);
        }
        if ($tributos > 0) {
            $l[] = $this->linha();
            $l[] = $this->texto('Tributos Totais Incidentes (Lei 12.741/2012): R$ ' . $this->moeda($tributos), 'esq', 'p');
            $l[] = $this->texto('Valor aproximado. Fonte: IBPT', 'esq', 'p');
        }
        $l[] = $this->linha();

        // Pagamento
        $l[] = $this->texto('FORMA DE PAGAMENTO', 'centro', 'p');
        foreach ($venda->pagamento_detalhes ?? [] as $pg) {
            $nome = self::FORMAS[$pg['forma'] ?? ''] ?? ucfirst((string) ($pg['forma'] ?? ''));
            if (! empty($pg['parcelas']) && (int) $pg['parcelas'] > 1) {
                $nome .= ' ' . (int) $pg['parcelas'] . 'x';
            }
            $l[] = $this->par($nome, 'R$ ' . $this->moeda((float) ($pg['valor'] ?? 0)));
            $detalhe = trim(implode('  ', array_filter([
                $pg['bandeira_nome'] ?? null,
                ! empty($pg['autorizacao']) ? 'Aut ' . $pg['autorizacao'] : null,
                ! empty($pg['stone_atk']) ? 'ATK ' . $pg['stone_atk'] : null,
            ])));
            if ($detalhe !== '') {
                $l[] = $this->texto($detalhe, 'esq', 'p');
            }
        }
        if ((float) $venda->troco > 0) {
            $l[] = $this->par('TROCO:', 'R$ ' . $this->moeda((float) $venda->troco));
        }
        $l[] = $this->linha();

        // NFC-e (Manual DANFE NFC-e)
        if ($fiscal) {
            $l[] = $this->texto('NFC-e nº ' . ($nota->numero ?? '-') . '  Série ' . ($nota->serie ?? '-') . '  '
                . ($nota->emitida_em ?? $venda->created_at)->timezone('America/Sao_Paulo')->format('d/m/Y H:i:s'), 'centro', 'p');
            $l[] = $this->texto('Via Consumidor', 'centro', 'p');
            if ($nota->url_consulta) {
                $l[] = $this->texto('Consulte pela chave de acesso em', 'centro', 'p');
                $l[] = $this->texto($nota->url_consulta, 'centro', 'p');
            }
            if ($nota->chave_acesso) {
                $l[] = $this->texto('CHAVE DE ACESSO', 'centro', 'p');
                $l[] = $this->texto(trim(chunk_split((string) preg_replace('/^NFe/', '', $nota->chave_acesso), 4, ' ')), 'centro', 'p');
            }
            $l[] = $this->linha();
            $l[] = $this->texto('CONSUMIDOR', 'centro', 'p');
            $doc = $venda->cliente?->cpf_cnpj ?: $venda->cpf_cnpj_nota;
            $l[] = $this->texto($doc
                ? ($venda->cliente->nome_razao_social ?? 'CONSUMIDOR') . ' - CPF/CNPJ: ' . $this->documento($doc)
                : 'CONSUMIDOR NÃO IDENTIFICADO', 'centro', 'p');
            if ($nota->qrcode_url) {
                $l[] = $this->texto('Consulta via leitor de QR Code', 'centro', 'p');
                $l[] = ['t' => 'qrcode', 'v' => $nota->qrcode_url];
            }
            $l[] = $this->texto('Protocolo de autorização: ' . ($nota->protocolo ?? '-'), 'centro', 'p');
            $l[] = $this->linha();
        } elseif ($nota && $nota->status === StatusNotaFiscal::Pendente) {
            $l[] = $this->texto('NFC-e em processamento. Reimprima em instantes.', 'centro', 'p');
            $l[] = $this->linha();
        }

        // Rodapé
        $l[] = $this->texto('Obrigado pela preferência!', 'centro', 'm');
        if (! $fiscal) {
            $l[] = $this->texto('ESTE RECIBO NÃO POSSUI VALOR FISCAL', 'centro', 'p');
        }
        $l[] = $this->texto('Documento gerado eletronicamente | ' . $quando->format('d/m/Y H:i:s'), 'centro', 'p');
        $l[] = $this->texto('TROCA: V' . $venda->id, 'centro', 'p');

        return $this->compactar($l);
    }

    /**
     * Erro da NFC-e em linguagem de balcão: falha de rede vira "sem conexão com o emissor"; rejeição da SEFAZ fica,
     * sem URL, sem "cURL error" e curta (vai num aviso na tela da maquininha). O texto técnico continua no log.
     */
    public static function mensagemNfce(?string $erro): ?string
    {
        if ($erro === null || trim($erro) === '') {
            return null;
        }
        if (preg_match('/cURL error (6|7|28|35)\b|Could not (connect|resolve)|Failed to connect|timed out|Connection refused/i', $erro)) {
            return 'Sem conexão com o emissor de notas agora.';
        }
        $txt = preg_replace(['~https?://\S+~', '/cURL error \d+:?/i', '/\(see\s*\)/i', '/^\s*NFC-e rejeitada:\s*/i', '/\s+/'], ['', '', '', '', ' '], $erro);
        $txt = rtrim(trim($txt), ' .;:') ?: 'Erro na emissão';

        return mb_strimwidth($txt, 0, 160, '…') . '.';
    }

    /** 1ª linha da observação externa do pedido feito no POS sem cliente ("Para: Ana · mesa 4"). */
    public const PREFIXO_PARA = 'Para: ';

    public static function identificacao(Pedido $pedido): ?string
    {
        $primeira = strtok((string) $pedido->observacoes_externas, "\n");

        return $primeira !== false && str_starts_with($primeira, self::PREFIXO_PARA)
            ? trim(substr($primeira, strlen(self::PREFIXO_PARA))) ?: null
            : null;
    }

    public function pedido(Pedido $pedido): array
    {
        $pedido->loadMissing(['itens', 'cliente', 'vendedor', 'empresa', 'unidade']);

        $l = $this->cabecalho($pedido->empresa, $pedido->unidade);
        $l[] = $this->texto('PEDIDO Nº ' . $pedido->numero, 'centro', 'g');
        $l[] = $this->texto($pedido->created_at->timezone('America/Sao_Paulo')->format('d/m/Y H:i') . '  ' . $pedido->status->label(), 'centro', 'p');
        $l[] = $this->texto('Não é documento fiscal', 'centro', 'p');
        $l[] = $this->linha();

        $ident = self::identificacao($pedido);
        if ($ident !== null) {
            // Balcão/cafeteria: o nome (ou a mesa) em letra grande, para chamar na entrega.
            $l[] = $this->texto('PARA: ' . mb_strtoupper($ident), 'centro', 'g');
            $l[] = $this->linha();
        }
        if ($pedido->cliente) {
            $l[] = $this->texto('Cliente: ' . $pedido->cliente->nome_razao_social, 'esq', 'm');
            if ($pedido->cliente->cpf_cnpj) {
                $l[] = $this->texto('CPF/CNPJ: ' . $this->documento($pedido->cliente->cpf_cnpj), 'esq', 'p');
            }
            if ($pedido->cliente->telefone) {
                $l[] = $this->texto('Telefone: ' . $pedido->cliente->telefone, 'esq', 'p');
            }
            $l[] = $this->linha();
        }

        array_push($l, ...$this->itens($pedido->itens));
        $l[] = $this->linha();
        if ((float) $pedido->desconto_valor > 0) {
            $l[] = $this->par('Subtotal', $this->moeda((float) $pedido->subtotal));
            $l[] = $this->par('Desconto', '-' . $this->moeda((float) $pedido->desconto_valor));
        }
        $l[] = $this->par('TOTAL R$', $this->moeda((float) $pedido->total), 'g');
        if ($pedido->condicao_pagamento) {
            $l[] = $this->texto('Condição: ' . $pedido->condicao_pagamento, 'esq', 'p');
        }
        $obs = $ident !== null ? trim((string) strstr((string) $pedido->observacoes_externas, "\n")) : trim((string) $pedido->observacoes_externas);
        if ($obs !== '') {
            $l[] = $this->linha();
            $l[] = $this->texto($obs, 'esq', 'p');
        }
        $l[] = $this->linha();
        if ($pedido->vendedor) {
            $l[] = $this->texto('Vendedor: ' . $pedido->vendedor->name, 'esq', 'p');
        }
        if ($pedido->cliente) { // canhoto de assinatura só faz sentido com cliente identificado
            $l[] = $this->texto(' ', 'esq', 'p');
            $l[] = $this->texto(str_repeat('_', $this->colunas - 4), 'centro', 'p');
            $l[] = $this->texto('Assinatura do cliente', 'centro', 'p');
        }

        return $this->compactar($l);
    }

    public function fechamentoCaixa(Caixa $caixa, array $resumo, ?User $operador): array
    {
        $unidade = Unidade::withoutGlobalScopes()->find($caixa->unidade_id);
        $empresa = $unidade?->empresa()->withoutGlobalScopes()->first();

        $l = $this->cabecalho($empresa, $unidade);
        $aberto = $caixa->status->value === 'aberto';
        $l[] = $this->texto($aberto ? 'RESUMO DO CAIXA' : 'FECHAMENTO DE CAIXA', 'centro', 'g');
        $l[] = $this->texto('Caixa ' . $caixa->numero_caixa . ($operador ? ' - ' . $operador->name : ''), 'centro', 'p');
        $l[] = $this->texto('Aberto ' . $caixa->aberto_em->timezone('America/Sao_Paulo')->format('d/m H:i')
            . ($caixa->fechado_em ? '  Fechado ' . $caixa->fechado_em->timezone('America/Sao_Paulo')->format('d/m H:i') : ''), 'centro', 'p');
        $l[] = $this->linha();

        $l[] = $this->par('Vendas', (string) $resumo['qtd_vendas']);
        foreach ($resumo['vendas_por_forma'] as $forma => $valor) {
            $l[] = $this->par(self::FORMAS[$forma] ?? $forma, $this->moeda((float) $valor));
        }
        $l[] = $this->par('Total vendido', $this->moeda((float) $resumo['vendas']), 'm');
        if ($resumo['estornos'] > 0) {
            $l[] = $this->par('Estornos', '-' . $this->moeda((float) $resumo['estornos']));
        }
        $l[] = $this->linha();
        $l[] = $this->texto('GAVETA (DINHEIRO)', 'esq', 'p');
        $l[] = $this->par('Abertura', $this->moeda((float) $resumo['abertura']));
        $l[] = $this->par('Vendas em dinheiro', $this->moeda((float) $resumo['vendas_dinheiro']));
        $l[] = $this->par('Suprimentos', $this->moeda((float) $resumo['suprimentos']));
        $l[] = $this->par('Sangrias', '-' . $this->moeda((float) $resumo['sangrias']));
        if ($resumo['devolucoes'] > 0) {
            $l[] = $this->par('Devoluções', '-' . $this->moeda((float) $resumo['devolucoes']));
        }
        $l[] = $this->par('Esperado', $this->moeda((float) $resumo['esperado_dinheiro']), 'm');

        foreach ((array) $caixa->conferencia as $forma => $c) {
            if ($forma === 'dinheiro') {
                $l[] = $this->par('Contado', $this->moeda((float) $c['contado']), 'm');
                $l[] = $this->par('Diferença', $this->moeda((float) $c['diferenca']), 'm');
            }
        }
        $l[] = $this->linha();
        $l[] = $this->texto(' ', 'esq', 'p');
        $l[] = $this->texto(str_repeat('_', $this->colunas - 4), 'centro', 'p');
        $l[] = $this->texto('Assinatura do operador', 'centro', 'p');

        return $this->compactar($l);
    }

    // ─── Blocos ───

    private function cabecalho($empresa, ?Unidade $unidade): array
    {
        $l = [];
        // Razão social do CNPJ da loja (07/12/2026): lojas de outro titular dentro da empresa.
        $razao = $unidade ? $unidade->razaoSocialFiscal($empresa) : (string) ($empresa?->razao_social ?? '');
        $nome = $empresa?->nome_fantasia ?: $razao ?: ($unidade?->nome ?? '');
        $l[] = $this->texto($nome, 'centro', 'g');
        if ($razao !== '' && $razao !== $nome) {
            $l[] = $this->texto($razao, 'centro', 'p');
        }
        $cnpj = $unidade?->cnpj ?: $empresa?->cnpj;
        if ($cnpj) {
            $l[] = $this->texto('CNPJ ' . $this->documento($cnpj) . ($unidade?->ie ? '  IE ' . $unidade->ie : ''), 'centro', 'p');
        }
        if ($unidade) {
            $end = trim(implode(', ', array_filter([$unidade->logradouro, $unidade->numero, $unidade->bairro])));
            if ($end !== '') {
                $l[] = $this->texto($end, 'centro', 'p');
            }
            if ($unidade->cidade) {
                $l[] = $this->texto($unidade->cidade . ($unidade->uf ? '/' . $unidade->uf : ''), 'centro', 'p');
            }
        }
        if ($empresa?->telefone) { // como no recibo da plataforma
            $l[] = $this->texto('Fone: ' . $empresa->telefone, 'centro', 'p');
        }
        $l[] = $this->linha();

        return $l;
    }

    private function itens($itens): array
    {
        $l = [];
        foreach ($itens as $n => $item) {
            $l[] = $this->texto(str_pad((string) ($n + 1), 3, '0', STR_PAD_LEFT) . ' ' . $item->descricao, 'esq', 'p');
            $qtd = rtrim(rtrim(number_format((float) $item->quantidade, 3, ',', ''), '0'), ',');
            $l[] = $this->par('    ' . $qtd . ' x ' . $this->moeda((float) $item->preco_unitario), $this->moeda((float) $item->total));
            if ((float) $item->desconto_valor > 0) {
                $l[] = $this->par('    desconto', '-' . $this->moeda((float) $item->desconto_valor), 'p');
            }
        }

        return $l;
    }

    /**
     * Junta linhas seguidas do mesmo alinhamento/tamanho num item só ("\n") — 20/11/2026.
     * Na Sunmi P2-B (maquininha comercial do piloto) o app da Stone põe um espaço grande em volta de CADA item:
     * o recibo de 1 produto saía com ~meio metro. Feito aqui (servidor) para valer já no app 1.0.1 aprovado, sem
     * reenviar APK. Também: fonte pequena vira média (sumia na D400/P2-B) e o divisor vira texto médio, para entrar
     * no bloco vizinho (o tipo "line" da Stone é um item à parte).
     */
    private function compactar(array $linhas): array
    {
        $out = [];
        foreach ($linhas as $l) {
            $ultimo = array_key_last($out);
            $anterior = $ultimo !== null && ($out[$ultimo]['t'] ?? '') === 'texto' ? $out[$ultimo] : null;
            if (($l['t'] ?? '') === 'linha') {
                // o divisor tem a largura toda: entra no bloco médio anterior, qualquer que seja o alinhamento
                $l = $this->texto(str_repeat('-', $this->colunas), $anterior && $anterior['s'] === 'm' ? $anterior['a'] : 'esq', 'm');
            }
            if (($l['t'] ?? '') !== 'texto') {
                $out[] = $l; // QR Code: sempre sozinho

                continue;
            }
            if ($l['s'] === 'p') {
                $l['s'] = 'm';
            }
            if ($l['v'] === '') {
                $l['v'] = ' ';
            }
            if ($l['s'] === 'm') {
                // quebra por palavra (a P2-B cortava "Ergonômi" / "ca")
                $l['v'] = implode("\n", array_map(
                    fn ($x) => $this->quebrar($x),
                    explode("\n", $l['v'])
                ));
                // título centralizado no meio de um bloco à esquerda: centraliza com espaços e fica no bloco
                if ($l['a'] === 'centro' && $anterior && $anterior['a'] === 'esq' && $anterior['s'] === 'm') {
                    $l['v'] = implode("\n", array_map(
                        fn ($x) => str_repeat(' ', max(0, intdiv($this->colunas - mb_strlen($x), 2))) . $x,
                        explode("\n", $l['v'])
                    ));
                    $l['a'] = 'esq';
                }
            }
            if ($ultimo !== null && ($out[$ultimo]['t'] ?? '') === 'texto'
                && $out[$ultimo]['a'] === $l['a'] && $out[$ultimo]['s'] === $l['s']) {
                $out[$ultimo]['v'] .= "\n" . $l['v'];
            } else {
                $out[] = $l;
            }
        }

        return $out;
    }

    /** Quebra uma linha longa em palavras na largura da bobina (palavra maior que a linha é cortada). */
    private function quebrar(string $linha): string
    {
        if (mb_strlen($linha) <= $this->colunas) {
            return $linha;
        }
        $saida = [];
        $atual = '';
        foreach (preg_split('/ +/', trim($linha)) as $palavra) {
            while (mb_strlen($palavra) > $this->colunas) {
                if ($atual !== '') {
                    $saida[] = $atual;
                    $atual = '';
                }
                $saida[] = mb_substr($palavra, 0, $this->colunas);
                $palavra = mb_substr($palavra, $this->colunas);
            }
            if ($atual === '') {
                $atual = $palavra;
            } elseif (mb_strlen($atual) + 1 + mb_strlen($palavra) <= $this->colunas) {
                $atual .= ' ' . $palavra;
            } else {
                $saida[] = $atual;
                $atual = $palavra;
            }
        }
        if ($atual !== '') {
            $saida[] = $atual;
        }

        return implode("\n", $saida);
    }

    // ─── Primitivas ───

    private function texto(string $v, string $a = 'esq', string $s = 'm'): array
    {
        return ['t' => 'texto', 'v' => $v, 'a' => $a, 's' => $s];
    }

    private function linha(): array
    {
        return ['t' => 'linha'];
    }

    /**
     * Rótulo à esquerda e valor à direita na mesma linha (fonte média).
     * Fonte grande: ~15 caracteres em 32 colunas (GPOS730 15, D400 17, P2-B 16; medido em 20/11/2026 — antes contava
     * 21 e o TOTAL quebrava em "R$ 7" / ",90"). Se não couber, sai inteiro na fonte média.
     */
    private function par(string $rotulo, string $valor, string $s = 'm'): array
    {
        if ($s === 'g' && mb_strlen($rotulo) + 1 + mb_strlen($valor) > intdiv($this->colunas, 2) - 1) {
            $s = 'm';
        }
        $cols = $s === 'g' ? intdiv($this->colunas, 2) - 1 : $this->colunas;
        $espaco = $cols - mb_strlen($rotulo) - mb_strlen($valor);
        if ($espaco < 1) {
            $rotulo = mb_substr($rotulo, 0, max(1, $cols - mb_strlen($valor) - 1));
            $espaco = 1;
        }

        return $this->texto($rotulo . str_repeat(' ', $espaco) . $valor, 'esq', $s === 'g' ? 'g' : 'm');
    }

    private function moeda(float $v): string
    {
        return number_format($v, 2, ',', '.');
    }

    private function documento(string $doc): string
    {
        $d = preg_replace('/[^0-9A-Za-z]/', '', $doc);
        if (strlen($d) === 11) {
            return substr($d, 0, 3) . '.' . substr($d, 3, 3) . '.' . substr($d, 6, 3) . '-' . substr($d, 9);
        }
        if (strlen($d) === 14) {
            return substr($d, 0, 2) . '.' . substr($d, 2, 3) . '.' . substr($d, 5, 3) . '/' . substr($d, 8, 4) . '-' . substr($d, 12);
        }

        return $doc;
    }
}
