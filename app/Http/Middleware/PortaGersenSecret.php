<?php

namespace App\Http\Middleware;

use App\Support\PortaGersen;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Porta Gersen (login único, 11/12/2026) — rotas servidor-a-servidor.
 *
 * Sem PORTA_GERSEN_SECRET no .env a porta não existe: 404. Com ele, só passa
 * quem manda o mesmo segredo no cabeçalho X-Porta-Secret; o resto leva 401.
 *
 * Registrado POR CLASSE na rota (sem alias) de propósito: alias novo mora no
 * bootstrap/app.php, e bootstrap/ só chega em produção com rebuild da imagem
 * (armadilha 46).
 */
class PortaGersenSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! PortaGersen::ativa()) {
            return response()->json(['erro' => 'Não encontrado.'], 404);
        }

        $recebido = $request->header('X-Porta-Secret');

        if (! is_string($recebido) || $recebido === '' || ! hash_equals(PortaGersen::segredo(), $recebido)) {
            return response()->json(['erro' => 'Não autorizado.'], 401);
        }

        return $next($request);
    }
}
