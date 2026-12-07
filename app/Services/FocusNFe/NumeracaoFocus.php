<?php

namespace App\Services\FocusNFe;

use App\Models\ConfiguracaoFiscal;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Série e próximo número de NF-e e NFC-e.
 *
 * ONDE VIVE: no cadastro da empresa na Focus (`serie_{tipo}_{ambiente}` e
 * `proximo_numero_{tipo}_{ambiente}`), por CNPJ — lojas do mesmo CNPJ dividem a mesma
 * empresa Focus e, portanto, a mesma série e a mesma sequência. O envio da nota não leva
 * série nem número. `configuracoes_fiscais.serie_nfe/serie_nfce` é só a cópia local.
 *
 * Até 07/12/2026 a tela de Configuração Fiscal gravava a série só no banco: a STILO VINTE
 * pôs série 12 no ERP, a Focus seguiu na série 1 e a NF-e voltou 539 (duplicidade).
 */
class NumeracaoFocus
{
    public const TIPOS = ['nfe', 'nfce'];

    public function __construct(private FocusNFeClient $master)
    {
    }

    public static function make(): static
    {
        return new static(FocusNFeClient::master());
    }

    public static function ambiente(ConfiguracaoFiscal $config): string
    {
        return ($config->ambiente ?? 'homologacao') === 'producao' ? 'producao' : 'homologacao';
    }

    /**
     * O que está valendo na Focus para o ambiente da loja.
     *
     * @return array{ambiente: string, nfe: array{serie: ?int, proximo: ?int}, nfce: array{serie: ?int, proximo: ?int}}|null
     *         null = loja sem empresa na Focus ou Focus não respondeu
     */
    public function ler(ConfiguracaoFiscal $config): ?array
    {
        if (empty($config->focus_empresa_id)) {
            return null;
        }

        $response = $this->master->get("/v2/empresas/{$config->focus_empresa_id}");
        $dados = $response->json();

        if ($response->failed() || ! is_array($dados)) {
            return null;
        }

        $amb = self::ambiente($config);
        $saida = ['ambiente' => $amb];

        foreach (self::TIPOS as $tipo) {
            $saida[$tipo] = [
                'serie' => self::inteiro($dados["serie_{$tipo}_{$amb}"] ?? null),
                'proximo' => self::inteiro($dados["proximo_numero_{$tipo}_{$amb}"] ?? null),
            ];
        }

        return $saida;
    }

    /**
     * Decide, a partir do que a tela mandou, o que muda na Focus. Não chama a Focus.
     *
     * Por tipo, a tela manda: `serie` e `proximo` (o que a pessoa deixou nos campos) e
     * `serie_lida` e `proximo_lido` (o que a Focus tinha quando a tela abriu).
     *  - sem `serie_lida` a tela não sabia o que vale na Focus → não muda nada;
     *  - série diferente da lida → grava a série e o próximo número (o digitado; se a
     *    pessoa não mexeu no número, série nova começa no 1);
     *  - série igual → só grava o número se a pessoa MEXEU nele. O número parado na tela
     *    pode estar velho (o PDV emite enquanto a tela está aberta): regravar o valor lido
     *    faria a próxima nota repetir número.
     *
     * @param  array<string, array{serie?: mixed, proximo?: mixed, serie_lida?: mixed, proximo_lido?: mixed}>  $tela
     * @return array<string, array{serie?: int, proximo?: int}>
     */
    public static function mudancas(array $tela): array
    {
        $mudancas = [];

        foreach (self::TIPOS as $tipo) {
            $serie = self::inteiro($tela[$tipo]['serie'] ?? null);
            $serieLida = self::inteiro($tela[$tipo]['serie_lida'] ?? null);

            if ($serie === null || $serieLida === null) {
                continue;
            }

            $proximo = self::inteiro($tela[$tipo]['proximo'] ?? null);
            $proximoLido = self::inteiro($tela[$tipo]['proximo_lido'] ?? null);
            $mexeuNoNumero = $proximo !== null && $proximo !== $proximoLido;

            if ($serie !== $serieLida) {
                $mudancas[$tipo] = ['serie' => $serie, 'proximo' => $mexeuNoNumero ? $proximo : 1];
            } elseif ($mexeuNoNumero) {
                $mudancas[$tipo] = ['proximo' => $proximo];
            }
        }

        return $mudancas;
    }

    /**
     * Grava série e/ou próximo número na Focus (PUT parcial: só os campos enviados mudam).
     *
     * @param  array<string, array{serie?: int, proximo?: int}>  $mudancas  saída de mudancas()
     * @return array<string, int>  os campos enviados
     */
    public function gravar(ConfiguracaoFiscal $config, array $mudancas): array
    {
        if (empty($config->focus_empresa_id)) {
            throw new RuntimeException('Esta loja ainda não foi criada na Focus.');
        }

        $amb = self::ambiente($config);
        $payload = [];

        foreach (self::TIPOS as $tipo) {
            if (isset($mudancas[$tipo]['serie'])) {
                $payload["serie_{$tipo}_{$amb}"] = (int) $mudancas[$tipo]['serie'];
            }
            if (isset($mudancas[$tipo]['proximo'])) {
                $payload["proximo_numero_{$tipo}_{$amb}"] = (int) $mudancas[$tipo]['proximo'];
            }
        }

        if ($payload === []) {
            return [];
        }

        $response = $this->master->put("/v2/empresas/{$config->focus_empresa_id}", $payload);

        if ($response->failed()) {
            $corpo = $response->json() ?? [];
            throw new RuntimeException(
                ($corpo['mensagem'] ?? 'A Focus recusou a gravação da série') . FocusNFeClient::detalheErros($corpo)
            );
        }

        Log::info('[NumeracaoFocus] série/próximo número gravados na Focus', [
            'config_id' => $config->id,
            'unidade_id' => $config->unidade_id,
            'focus_empresa_id' => $config->focus_empresa_id,
            'campos' => $payload,
        ]);

        return $payload;
    }

    /**
     * Copia a série desta loja para as lojas da mesma empresa que usam a MESMA empresa
     * Focus (mesmo CNPJ): a série é uma só para todas, a cópia local tem de dizer o mesmo.
     *
     * @return array<int, string>  nomes das lojas que mudaram
     */
    public function replicarNasIrmas(ConfiguracaoFiscal $config): array
    {
        if (empty($config->focus_empresa_id)) {
            return [];
        }

        $nomes = [];

        $irmas = ConfiguracaoFiscal::withoutGlobalScopes()
            ->where('empresa_id', $config->empresa_id)
            ->where('focus_empresa_id', $config->focus_empresa_id)
            ->where('id', '!=', $config->id)
            ->with(['unidade' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'nome')])
            ->get();

        foreach ($irmas as $irma) {
            // A série é por ambiente na Focus: loja irmã em outro ambiente não muda.
            if (self::ambiente($irma) !== self::ambiente($config)) {
                continue;
            }

            $novo = [];
            foreach (['serie_nfe', 'serie_nfce'] as $campo) {
                if ((string) $config->{$campo} !== '' && (string) $irma->{$campo} !== (string) $config->{$campo}) {
                    $novo[$campo] = $config->{$campo};
                }
            }

            if ($novo !== []) {
                $irma->update($novo);
                $nomes[] = $irma->unidade?->nome ?? ('loja ' . $irma->unidade_id);
            }
        }

        return $nomes;
    }

    private static function inteiro(mixed $valor): ?int
    {
        if ($valor === null || $valor === '' || ! is_numeric($valor)) {
            return null;
        }

        return (int) $valor;
    }
}
