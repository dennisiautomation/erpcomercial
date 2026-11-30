<?php
// Teste da NF-e de devolução na HOMOLOGAÇÃO da Focus com os XMLs reais da DK (30/11/2026).
// Uso (dentro do erp-com-app, com os 2 arquivos da branch em /tmp/devtest):
//   CASOS='[{"entrada":1,"itens":2,"qtd":1,"com_ipi":true}]' php artisan tinker --execute="require '/tmp/devtest/teste.php';"
//   REF_CHAVE=<chave da homologação> troca a referência (a SEFAZ de homologação não conhece a chave real).
// Só leitura no banco: a devolução é montada em memória; nada é gravado. Autorizada → cancelada na homologação.
require '/tmp/devtest/LeitorXmlNFe.php';
require '/tmp/devtest/NotaDevolucaoCompra.php';
use App\Models\{NFeEntrada, NFeEntradaDevolucao, NFeEntradaDevolucaoItem, ConfiguracaoFiscal};
use App\Services\EntradaNFe\{NotaDevolucaoCompra, LeitorXmlNFe};
use App\Services\FocusNFe\FocusNFeClient;
use Illuminate\Support\Facades\Storage;

$casos = json_decode(getenv('CASOS') ?: '[]', true);
$svc = new NotaDevolucaoCompra;
foreach ($casos as $caso) {
    $e = NFeEntrada::withoutGlobalScopes()->findOrFail($caso['entrada']);
    $xml = (new LeitorXmlNFe)->paraDevolucao(Storage::disk('local')->get($e->xml_path));
    $itens = $e->itens()->orderBy('numero_item')->get();
    if (! empty($caso['com_ipi'])) {
        $itens = $itens->filter(fn ($i) => ($xml['itens'][$i->numero_item]['ipi_valor'] ?? 0) > 0)->values();
    }
    $dev = new NFeEntradaDevolucao(['nfe_entrada_id' => $e->id, 'numero' => 1, 'motivo' => 'Teste de homologacao IA365 sem valor fiscal']);
    $dev->id = 0;
    $lista = collect();
    foreach ($itens->take($caso['itens']) as $k => $it) {
        $q = $caso['qtd'] === 'tudo' ? (float) $it->quantidade : min((float) $caso['qtd'], (float) $it->quantidade);
        $di = new NFeEntradaDevolucaoItem(['nfe_entrada_item_id' => $it->id, 'quantidade_nota' => $q]);
        $di->id = 9000 + $k;
        $lista->push($di);
    }
    $dev->setRelation('itens', $lista);
    $config = ConfiguracaoFiscal::withoutGlobalScopes()->where('empresa_id', $e->empresa_id)->where('unidade_id', $e->unidade_id)->first();
    $p = $svc->montarPayload($dev, $config);
    if ($troca = getenv("REF_CHAVE")) { $p["notas_referenciadas"] = [["chave_nfe" => $troca]]; echo "   (referência trocada para chave da homologação)" . PHP_EOL; }
    $resumo = collect($p['items'])->map(fn ($i) => $i['cfop'] . '/' . $i['icms_situacao_tributaria'] . ' q=' . $i['quantidade_comercial'] . ' icms=' . ($i['icms_valor'] ?? '-') . ' ipidev=' . ($i['valor_ipi_devolvido'] ?? '-'))->implode(' | ');
    echo "== entrada {$e->id} ({$e->nome_emitente}, {$xml['fornecedor']['uf']}) total={$p['valor_total']} :: {$resumo}" . PHP_EOL;

    $cli = new FocusNFeClient($config->focus_token_homologacao, 'homologacao');
    $ref = 'teste-dev-ia365-' . $e->id . '-' . time();
    $r = $cli->post("/v2/nfe?ref={$ref}", $p);
    echo "   POST {$r->status()} " . mb_substr(json_encode($r->json(), JSON_UNESCAPED_UNICODE), 0, 600) . PHP_EOL;
    if ($r->status() >= 300) { continue; }
    $d = [];
    for ($t = 0; $t < 20; $t++) {
        sleep(4);
        $d = (array) $cli->get("/v2/nfe/{$ref}")->json();
        if (($d['status'] ?? '') !== 'processando_autorizacao') break;
    }
    echo "   RESULTADO status=" . ($d['status'] ?? '?') . " sefaz=" . ($d['status_sefaz'] ?? '') . ' ' . ($d['mensagem_sefaz'] ?? '') . ' numero=' . ($d['numero'] ?? '') . PHP_EOL;
    if (($d['status'] ?? '') === 'autorizado') {
        // guarda o XML autorizado para conferir as tags, depois cancela na homologação
        $x = $cli->get($d['caminho_xml_nota_fiscal'] ?? '');
        file_put_contents("/tmp/devtest/{$ref}.xml", $x->body());
        $c = $cli->delete("/v2/nfe/{$ref}", ['justificativa' => 'Teste de homologacao da IA365 sem valor fiscal']);
        echo "   CANCELADA NA HOMOLOGACAO: " . ($c->json()['status'] ?? $c->status()) . PHP_EOL;
    }
}
