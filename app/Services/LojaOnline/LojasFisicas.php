<?php

namespace App\Services\LojaOnline;

use App\Enums\CanalVenda;
use App\Enums\StatusPedido;
use App\Models\LojaOnline;
use App\Models\Unidade;
use App\Scopes\EmpresaScope;
use App\Services\SaldoEstoque;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Lojas físicas na loja online (02/12/2026): quais aparecem no site, com que nome,
 * em quais a cliente pode RETIRAR o pedido, o horário e o ponto no mapa.
 *
 * Onde cada coisa vive: endereço e telefone são os do cadastro da loja no ERP
 * (Minhas Lojas) — mudou lá, muda no site. O que é só do site mora em
 * `lojas_online.config['lojas_fisicas'][unidade_id]`: mostrar, nome, retirada,
 * horario, lat, lng. Nada gravado = como sempre foi: todas aparecem com o nome do
 * cadastro e só a loja de ORIGEM aceita retirada.
 *
 * Retirada em outra unidade: o pedido NASCE na unidade escolhida e é o estoque de
 * venda dela que conta (disponibilidade aqui, baixa no faturamento do ERP). Por
 * isso a unidade só é oferecida quando tem todas as peças do carrinho.
 */
class LojasFisicas
{
    public const CHAVE = 'lojas_fisicas';

    /**
     * Todas as lojas ATIVAS da empresa, já com o que o site sabe de cada uma.
     *
     * @return Collection<int, array<string, mixed>>  chave = id da unidade
     */
    public static function todas(LojaOnline $loja): Collection
    {
        $gravado = (array) (($loja->config ?? [])[self::CHAVE] ?? []);
        $titulo = fn (?string $t) => mb_convert_case(mb_strtolower(trim((string) $t)), MB_CASE_TITLE);

        return Unidade::withoutGlobalScope(EmpresaScope::class)->where('empresa_id', $loja->empresa_id)
            ->where('status', 'ativa')->orderBy('id')
            ->get(['id', 'nome', 'logradouro', 'numero', 'bairro', 'cidade', 'uf', 'cep', 'telefone'])
            ->mapWithKeys(function (Unidade $u) use ($gravado, $loja, $titulo) {
                $c = (array) ($gravado[$u->id] ?? []);
                $origem = (int) $u->id === (int) $loja->unidade_id;
                $fone = preg_replace('/\D/', '', (string) $u->telefone);
                $semNumero = blank($u->numero) || in_array(mb_strtoupper(trim((string) $u->numero)), ['SN', 'S/N'], true);
                $rua = trim($titulo($u->logradouro) . ($semNumero ? '' : ', ' . trim((string) $u->numero)));
                $cidade = trim($titulo($u->cidade) . ($u->uf ? ' · ' . mb_strtoupper($u->uf) : ''));
                $lat = is_numeric($c['lat'] ?? null) ? (float) $c['lat'] : null;
                $lng = is_numeric($c['lng'] ?? null) ? (float) $c['lng'] : null;
                $busca = collect([$rua, $titulo($u->bairro), $titulo($u->cidade), $u->uf])->filter()->implode(', ');

                return [(int) $u->id => [
                    'id' => (int) $u->id,
                    'nome' => filled($c['nome'] ?? null) ? (string) $c['nome'] : $titulo(preg_replace('/^loja\s+/i', '', (string) $u->nome)),
                    'nome_erp' => (string) $u->nome,
                    'origem' => $origem,
                    'mostrar' => array_key_exists('mostrar', $c) ? (bool) $c['mostrar'] : true,
                    'retirada' => array_key_exists('retirada', $c) ? (bool) $c['retirada'] : $origem,
                    'horario' => (string) ($c['horario'] ?? ''),
                    // 05/12/2026: foto da fachada (Loja online → Lojas físicas); caminho no disco público e o endereço para a tela
                    'foto' => filled($c['foto'] ?? null) ? (string) $c['foto'] : '',
                    'foto_url' => filled($c['foto'] ?? null) ? (string) LojaContexto::arquivo((string) $c['foto']) : '',
                    'lat' => $lat !== null && $lng !== null ? $lat : null,
                    'lng' => $lat !== null && $lng !== null ? $lng : null,
                    'rua' => $rua,
                    'bairro' => $titulo($u->bairro),
                    'cidade' => $cidade,
                    'endereco' => collect([$rua, $titulo($u->bairro), $cidade])->filter()->implode(' · '),
                    'fone' => in_array(strlen($fone), [10, 11], true) ? $fone : '',
                    'fone_tela' => strlen($fone) === 11 ? sprintf('(%s) %s-%s', substr($fone, 0, 2), substr($fone, 2, 5), substr($fone, 7))
                        : (strlen($fone) === 10 ? sprintf('(%s) %s-%s', substr($fone, 0, 2), substr($fone, 2, 4), substr($fone, 6)) : ''),
                    // "Como chegar": pelo ponto do mapa quando a loja marcou, senão pelo endereço
                    'mapa' => $lat !== null && $lng !== null
                        ? 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng
                        : ($busca !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($busca) : ''),
                    'busca' => $busca,
                ]];
            });
    }

    /** As que aparecem no site (bloco "Nossas lojas", mapa). */
    public static function visiveis(LojaOnline $loja): Collection
    {
        return self::todas($loja)->filter(fn (array $u) => $u['mostrar']);
    }

    /** Onde a cliente pode retirar. Loja sem retirada ligada = nenhuma. */
    public static function deRetirada(LojaOnline $loja): Collection
    {
        if (! $loja->opcao('retirada')) {
            return collect();
        }

        return self::todas($loja)->filter(fn (array $u) => $u['retirada']);
    }

    /**
     * A cliente precisa ESCOLHER a loja da retirada? Só quando há mais de uma, ou
     * quando a única não é a loja de origem. Fora disso o fechamento é o de sempre.
     */
    public static function temEscolha(LojaOnline $loja): bool
    {
        $r = self::deRetirada($loja);

        return $r->count() > 1 || ($r->count() === 1 && (int) $r->keys()->first() !== (int) $loja->unidade_id);
    }

    /** Estoque de onde a unidade vende pelo site: o escolhido na loja de origem; nas outras, o de venda. */
    public static function estoqueId(LojaOnline $loja, int $unidadeId): ?int
    {
        return $unidadeId === (int) $loja->unidade_id && $loja->estoque_id
            ? (int) $loja->estoque_id
            : SaldoEstoque::estoqueDeVendaId($unidadeId);
    }

    /**
     * Saldo de cada produto numa unidade, já sem o que os pedidos online prometeram NELA.
     *
     * @return array<int, float> produto_id => saldo
     */
    public static function saldos(LojaOnline $loja, int $unidadeId, array $produtoIds): array
    {
        $produtoIds = array_values(array_unique(array_map('intval', $produtoIds)));
        $estoque = self::estoqueId($loja, $unidadeId);
        if (! $estoque || $produtoIds === []) {
            return array_fill_keys($produtoIds, 0.0);
        }
        $porEstoque = SaldoEstoque::porProdutoEEstoqueDaUnidade($unidadeId, $produtoIds);
        $reservado = ReservaLoja::porProduto($loja, $produtoIds, $unidadeId);
        $out = [];
        foreach ($produtoIds as $id) {
            $out[$id] = max(0.0, (float) ($porEstoque[$id][$estoque] ?? 0) - (float) ($reservado[$id] ?? 0));
        }

        return $out;
    }

    /**
     * Cada loja de retirada tem as peças deste carrinho?
     *
     * @param  Collection<int, array<string, mixed>>  $itens  itens do CarrinhoLoja
     * @return array<int, array{ok: bool, faltam: array<int, string>}>  chave = id da unidade
     */
    public static function disponibilidade(LojaOnline $loja, Collection $itens): array
    {
        $semEstoque = (bool) $loja->opcao('vender_sem_estoque');
        $out = [];
        foreach (self::deRetirada($loja) as $id => $u) {
            $faltam = [];
            if (! $semEstoque) {
                $saldos = self::saldos($loja, $id, $itens->pluck('id')->all());
                foreach ($itens as $item) {
                    if (($saldos[(int) $item['id']] ?? 0) < (float) $item['quantidade']) {
                        $faltam[] = (string) $item['nome'];
                    }
                }
            }
            $out[$id] = ['ok' => $faltam === [], 'faltam' => $faltam];
        }

        return $out;
    }

    /**
     * Em quais lojas de retirada UM produto tem saldo (página do produto).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function ondeTem(LojaOnline $loja, int $produtoId): Collection
    {
        $semEstoque = (bool) $loja->opcao('vender_sem_estoque');

        return self::deRetirada($loja)->filter(fn (array $u) => $semEstoque || (self::saldos($loja, $u['id'], [$produtoId])[$produtoId] ?? 0) >= 1);
    }

    /** A loja da retirada de um pedido, como objeto (telas e e-mails leem ->nome, ->logradouro...). */
    public static function doPedido(LojaOnline $loja, ?int $unidadeId): ?object
    {
        $u = $unidadeId ? Unidade::withoutGlobalScope(EmpresaScope::class)->where('empresa_id', $loja->empresa_id)->whereKey($unidadeId)->first() : null;
        if (! $u) {
            return $loja->unidade;
        }
        $site = self::todas($loja)[(int) $u->id] ?? null;

        return (object) [
            'id' => (int) $u->id,
            // nome do site só quando a loja montou as dela; senão o do cadastro, como sempre foi
            'nome' => self::temEscolha($loja) && $site ? $site['nome'] : $u->nome,
            'logradouro' => $u->logradouro, 'numero' => $u->numero, 'bairro' => $u->bairro, 'cidade' => $u->cidade, 'uf' => $u->uf,
            'telefone' => $u->telefone, 'horario' => $site['horario'] ?? '', 'mapa' => $site['mapa'] ?? '',
        ];
    }

    /**
     * O que a tela "Lojas físicas" mandou, pronto para gravar em `config.lojas_fisicas`.
     * Só unidades ativas da própria empresa; coordenada fora do Brasil é descartada.
     *
     * @param  array<int|string, mixed>  $entrada  [unidade_id => [mostrar, nome, retirada, horario, lat, lng, tirar_foto]]
     * @return array<int, array<string, mixed>>
     */
    public static function limpar(LojaOnline $loja, array $entrada): array
    {
        $out = [];
        $gravado = (array) (($loja->config ?? [])[self::CHAVE] ?? []);
        foreach (self::todas($loja)->keys() as $id) {
            $l = (array) ($entrada[$id] ?? []);
            // a foto não vem no formulário (é arquivo): fica a que já está, a não ser que a lojista mande tirar
            $foto = empty($l['tirar_foto']) ? (string) ($gravado[$id]['foto'] ?? '') : '';
            $lat = is_numeric($l['lat'] ?? null) ? round((float) $l['lat'], 6) : null;
            $lng = is_numeric($l['lng'] ?? null) ? round((float) $l['lng'], 6) : null;
            $noBrasil = $lat !== null && $lng !== null && $lat > -34.0 && $lat < 5.5 && $lng > -74.0 && $lng < -34.0;
            $out[$id] = [
                'mostrar' => ! empty($l['mostrar']),
                'nome' => mb_substr(trim(strip_tags((string) ($l['nome'] ?? ''))), 0, 60),
                'retirada' => ! empty($l['retirada']),
                'horario' => mb_substr(trim(strip_tags((string) ($l['horario'] ?? ''))), 0, 120),
                'lat' => $noBrasil ? $lat : null,
                'lng' => $noBrasil ? $lng : null,
                'foto' => str_starts_with($foto, 'loja-online/' . (int) $loja->empresa_id . '/') ? $foto : '',
            ];
        }

        return $out;
    }

    /**
     * Acha o ponto do endereço da loja (OpenStreetMap). A lojista confere e arrasta
     * o pino na tela — endereço de quadra/casa quase nunca cai no lugar exato.
     *
     * @return array{lat: float, lng: float}|null
     */
    public static function localizar(LojaOnline $loja, int $unidadeId): ?array
    {
        $u = self::todas($loja)[$unidadeId] ?? null;
        if (! $u || $u['busca'] === '') {
            return null;
        }
        $tentativas = array_values(array_unique(array_filter([
            $u['busca'] . ', Brasil',
            collect([$u['bairro'], strtok($u['cidade'], '·')])->map(fn ($p) => trim((string) $p))->filter()->implode(', ') . ', Brasil',
        ])));
        foreach ($tentativas as $q) {
            try {
                $r = Http::timeout(6)->withHeaders(['User-Agent' => 'loja-online/1.0', 'Accept-Language' => 'pt-BR'])
                    ->get('https://nominatim.openstreetmap.org/search', ['q' => $q, 'format' => 'jsonv2', 'limit' => 1, 'countrycodes' => 'br']);
                $p = $r->successful() ? ($r->json()[0] ?? null) : null;
                if ($p && is_numeric($p['lat'] ?? null) && is_numeric($p['lon'] ?? null)) {
                    return ['lat' => round((float) $p['lat'], 6), 'lng' => round((float) $p['lon'], 6)];
                }
            } catch (\Throwable) {
                // sem resposta: a tela pede para marcar o ponto à mão
            }
        }

        return null;
    }

    /** Pedidos online ainda não faturados nesta unidade (para a tela avisar antes de tirar a retirada dela). */
    public static function pedidosAbertos(LojaOnline $loja, int $unidadeId): int
    {
        return (int) DB::table('pedidos')->where('empresa_id', $loja->empresa_id)->where('unidade_id', $unidadeId)
            ->where('canal', CanalVenda::Online->value)->whereNotNull('loja_token')->whereNull('deleted_at')
            ->whereIn('status', [StatusPedido::Rascunho->value, StatusPedido::Confirmado->value])->count();
    }
}
