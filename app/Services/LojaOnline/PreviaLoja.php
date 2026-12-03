<?php

namespace App\Services\LojaOnline;

use App\Models\LojaOnline;
use Illuminate\Http\Request;

/**
 * Link de PRÉVIA da loja online para quem não tem login no ERP (03/12/2026).
 *
 * Para que serve: a loja ainda está fora do ar e a lojista (ou a IA365) quer MOSTRAR
 * como ficou — por exemplo as duas versões do topo do modelo Stilo Vinte — a quem decide.
 * O link abre a loja como prévia, só para olhar: não fecha pedido, não grava contato,
 * não conta visita e não aparece em buscador.
 *
 * Onde vive: nada é gravado no banco. O link é assinado com a chave do sistema e leva
 * dentro dele a loja, a validade e (opcional) as opções de forma que o modelo exclusivo
 * oferece (ModelosLoja::rotulosTema — ex.: `topo`). Quem abre fica com a prévia liberada
 * na SESSÃO do navegador até a validade, para poder passear pelas páginas.
 * Loja no ar: o link não muda nada (o público já vê a loja publicada).
 */
class PreviaLoja
{
    public const DIAS = 30;

    /** Opções de forma que um link pode trocar: só as que o modelo exclusivo da loja declara. */
    private static function opcoesDoLink(LojaOnline $loja, array $tema): array
    {
        $permitidas = array_intersect_key(ModelosLoja::opcoesTema($loja->modelo), ModelosLoja::rotulosTema($loja->modelo));
        $out = [];
        foreach ($permitidas as $chave => $validos) {
            if (isset($tema[$chave]) && array_key_exists((string) $tema[$chave], $validos)) {
                $out[$chave] = (string) $tema[$chave];
            }
        }
        ksort($out);

        return $out;
    }

    private static function assinar(LojaOnline $loja, int $ate, string $opcoes): string
    {
        return substr(hash_hmac('sha256', "previa-loja|{$loja->id}|{$loja->slug}|{$ate}|{$opcoes}", (string) config('app.key')), 0, 40);
    }

    /** Endereço completo para enviar. `$tema` = opções de forma do modelo (ex.: ['topo' => 'vinho']). */
    public static function link(LojaOnline $loja, array $tema = [], ?int $dias = null): string
    {
        $ate = now()->addDays($dias ?? self::DIAS)->endOfDay()->getTimestamp();
        $opcoes = self::opcoesDoLink($loja, $tema);
        $texto = $opcoes ? rtrim(strtr(base64_encode(json_encode($opcoes)), '+/', '-_'), '=') : '0';

        return rtrim((string) config('app.url'), '/') . $loja->enderecoInterno() . '?previa=' . $ate . '.' . $texto . '.' . self::assinar($loja, $ate, $texto);
    }

    /**
     * O visitante tem prévia liberada nesta loja? Lê o link (e guarda na sessão) ou a sessão.
     *
     * @return array{ate: int, tema: array<string, string>}|null
     */
    public static function ler(LojaOnline $loja, Request $request): ?array
    {
        $chave = 'loja_previa.' . $loja->id;
        $token = $request->query('previa');

        if (is_string($token) && preg_match('/^(\d{10})\.([A-Za-z0-9_-]{1,200})\.([a-f0-9]{40})$/', $token, $m)) {
            [, $ate, $texto, $assinatura] = $m;
            if ((int) $ate >= now()->getTimestamp() && hash_equals(self::assinar($loja, (int) $ate, $texto), $assinatura)) {
                $tema = $texto === '0' ? [] : (array) json_decode((string) base64_decode(strtr($texto, '-_', '+/')), true);
                $convite = ['ate' => (int) $ate, 'tema' => self::opcoesDoLink($loja, $tema)];
                if ($request->hasSession()) {
                    $request->session()->put($chave, $convite);
                }

                return $convite;
            }

            return null; // link vencido ou adulterado não herda prévia antiga da sessão
        }

        $convite = $request->hasSession() ? $request->session()->get($chave) : null;

        return is_array($convite) && (int) ($convite['ate'] ?? 0) >= now()->getTimestamp()
            ? ['ate' => (int) $convite['ate'], 'tema' => self::opcoesDoLink($loja, (array) ($convite['tema'] ?? []))]
            : null;
    }

    /** "Versão 2: topo claro e capa vinho…" — o que o link está mostrando, para a faixa da prévia. */
    public static function rotulo(LojaOnline $loja, array $tema): string
    {
        $opcoes = ModelosLoja::opcoesTema($loja->modelo);

        return collect($tema)->map(fn ($v, $k) => $opcoes[$k][$v] ?? null)->filter()->implode(' · ');
    }

    /**
     * Links prontos para o editor: um por opção de forma do modelo exclusivo (ex.: as versões do topo).
     * Loja no ar não precisa de link de prévia.
     *
     * @return array<string, array<string, string>>  [chave => [valor => link]]
     */
    public static function linksDoModelo(LojaOnline $loja): array
    {
        if ($loja->noAr()) {
            return [];
        }
        $out = [];
        foreach (array_intersect_key(ModelosLoja::opcoesTema($loja->modelo), ModelosLoja::rotulosTema($loja->modelo)) as $chave => $validos) {
            foreach (array_keys($validos) as $valor) {
                $out[$chave][$valor] = self::link($loja, [$chave => $valor]);
            }
        }

        return $out;
    }
}
