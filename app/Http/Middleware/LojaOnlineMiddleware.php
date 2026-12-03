<?php

namespace App\Http\Middleware;

use App\Models\LojaOnline;
use App\Services\LojaOnline\LojaContexto;
use App\Services\LojaOnline\TemaCss;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Porta de entrada das rotas /loja/{loja}/... (14/11/2026): acha a loja pelo
 * slug, decide se o visitante pode vê-la e monta o LojaContexto do pedido.
 *
 * - Loja inexistente ou não liberada pela plataforma → 404.
 * - Liberada mas fora do ar → só quem está logado no ERP da MESMA empresa (ou o
 *   admin da plataforma) enxerga, como prévia; o público vê "em preparação".
 * - `?rascunho=1` (o editor visual) também só para essas pessoas.
 * - `?previa=…` (03/12/2026, PreviaLoja): link assinado que mostra a loja fora do ar a quem NÃO
 *   tem login — só para olhar: não fecha pedido, não grava contato, não conta visita.
 */
class LojaOnlineMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = (string) $request->route('loja');
        $loja = LojaOnline::where('slug', $slug)->where('ativo', true)->first();
        abort_unless($loja, 404);

        $user = $request->user();
        $daCasa = $user && ($user->is_admin || (int) $user->empresa_id === (int) $loja->empresa_id);

        $ctx = app(LojaContexto::class);
        $ctx->loja = $loja;
        $ctx->porHost = (bool) $request->attributes->get('loja_por_host', false);
        // Link de prévia (só importa com a loja fora do ar): libera quem não é da casa e pode trazer a versão do modelo a mostrar.
        $convite = $loja->noAr() ? null : \App\Services\LojaOnline\PreviaLoja::ler($loja, $request);
        $ctx->previa = ! $loja->noAr() && ($daCasa || $convite !== null);
        $ctx->convidado = ! $daCasa && $convite !== null;
        $ctx->rascunho = $daCasa && $request->boolean('rascunho');

        if (! $loja->noAr() && ! $daCasa && $convite === null) {
            return response()->view('loja.fechada', ['loja' => $loja], 503);
        }

        // Convidado da prévia só olha: carrinho e frete funcionam (ficam na sessão dele); o resto que grava, não.
        if ($ctx->convidado && ! $request->isMethodSafe() && ! preg_match('#/(carrinho|frete)(/|$)#', '/' . $request->path())) {
            $aviso = 'Esta é uma prévia: a loja ainda não está no ar e não recebe pedidos nem cadastros.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'erro' => $aviso, 'message' => $aviso], 403)
                : redirect('/loja/' . $loja->slug)->with('loja_erro', $aviso);
        }

        $tema = $ctx->rascunho ? $loja->rascunhoEfetivo()['tema'] : $loja->temaEfetivo();
        if ($convite && $convite['tema'] && ! $ctx->rascunho) {
            $tema = array_merge($tema, $convite['tema']);
            $ctx->conviteRotulo = \App\Services\LojaOnline\PreviaLoja::rotulo($loja, $convite['tema']);
        }
        $modeloLoja = $ctx->rascunho ? $loja->rascunhoEfetivo()['modelo'] : $loja->modelo;

        View::share([
            'ctx' => $ctx,
            'loja' => $loja,
            'tema' => $tema,
            'temaEstilo' => TemaCss::estilo($tema),
            'temaFontes' => TemaCss::fontesUrl($tema),
            'temaAtributos' => TemaCss::atributos($tema),
            // 17/11/2026: modelo em uso — o modelo exclusivo carrega o visual próprio (loja/modelos/{chave})
            'modeloLoja' => \App\Services\LojaOnline\ModelosLoja::ehExclusivo($modeloLoja) ? $modeloLoja : null,
            // 15/11/2026: conta do comprador logada nesta loja (ou null)
            'contaLoja' => $loja->opcao('conta_cliente') ? \App\Models\LojaConta::atual($loja) : null,
        ]);

        // Visita do dia (uma por sessão): só gente de fora, em página — não conta a equipe nem robô.
        if ($request->isMethod('GET') && ! $daCasa && ! $ctx->convidado && ! $request->expectsJson() && \App\Services\LojaOnline\MetricasLoja::humano($request)) {
            \App\Services\LojaOnline\MetricasLoja::contar($loja, 'visitas');
            \App\Services\LojaOnline\MetricasLoja::sessao($loja, $request);
        }

        $request->route()->forgetParameter('loja');

        return $next($request);
    }
}
