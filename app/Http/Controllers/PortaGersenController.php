<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PortaGersen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Porta Gersen — login único (11/12/2026).
 *
 * O Gersen (app.gersen.com.br) é a tela de entrada. O SERVIDOR dele chama
 * `verificar` (e-mail + senha conferem no ERP?) e `bilhete` (troca o vínculo por
 * um bilhete de 60 s); depois manda o navegador para `entrar` com o bilhete, e o
 * ERP abre a sessão da própria pessoa com a marca Gersen.
 *
 * Admin da plataforma NUNCA entra por aqui. Sem PORTA_GERSEN_SECRET tudo responde 404.
 * Contrato completo no docs.md, seção "Porta Gersen (login único)".
 */
class PortaGersenController extends Controller
{
    /**
     * Hash bcrypt de um texto qualquer: quando o e-mail não existe (ou é de admin) a
     * conta da senha é feita assim mesmo, para a resposta demorar o mesmo que a de um
     * e-mail que existe — o tempo não entrega quem tem cadastro no ERP.
     */
    private const HASH_DE_ENFEITE = '$2y$12$MHyNXcd8wIlD5PfEg2Cum.Qf.Wj/TgoKNpPSBmuIrFURH.NdM9dlq';

    /**
     * POST /api/porta-gersen/verificar  {email, senha, ip}
     *
     * Mesma conferência do login do ERP (AuthController) e a MESMA trava de força
     * bruta (§343): 8 senhas erradas por e-mail e 30 por IP em 15 min — as tentativas
     * pelo Gersen e pela tela do ERP somam no mesmo contador. O IP contado é o do
     * visitante, que o Gersen manda no corpo (a chamada em si vem do servidor dele).
     * Só conta erro quando o e-mail EXISTE no ERP: todo login do Gersen passa por
     * aqui e a maioria é de gente sem cadastro no ERP — isso não pode travar a loja.
     */
    public function verificar(Request $request): JsonResponse
    {
        $email = trim((string) $request->input('email'));
        $senha = $this->senhaComoVeio($request);
        $ip = filter_var((string) $request->input('ip'), FILTER_VALIDATE_IP) ?: null;

        if ($email === '' || $senha === '') {
            return $this->recusa('credenciais');
        }

        $chaveEmail = 'login:email:' . Str::lower($email);
        $chaveIp = $ip ? 'login:ip:' . $ip : null;

        if (RateLimiter::tooManyAttempts($chaveEmail, 8) || ($chaveIp && RateLimiter::tooManyAttempts($chaveIp, 30))) {
            return $this->recusa('bloqueado');
        }

        $user = User::withoutGlobalScopes()->where('email', $email)->first();

        if (! $user) {
            Hash::check($senha, self::HASH_DE_ENFEITE);

            return $this->recusa('credenciais'); // e-mail que o ERP não conhece: não conta na trava
        }

        // Admin da plataforma: recusado ANTES de olhar a senha (não diz se ela estava certa).
        if ($user->is_admin) {
            Hash::check($senha, self::HASH_DE_ENFEITE);

            return $this->recusa('admin');
        }

        if (! Hash::check($senha, (string) $user->password)) {
            RateLimiter::hit($chaveEmail, 15 * 60);
            if ($chaveIp) {
                RateLimiter::hit($chaveIp, 15 * 60);
            }

            return $this->recusa('credenciais');
        }
        RateLimiter::clear($chaveEmail);

        if (! $user->estaAtivo()) {
            return $this->recusa('inativo');
        }

        $empresa = $user->empresa_id ? $user->empresa()->withoutGlobalScopes()->first() : null;

        return response()->json([
            'ok' => true,
            'vinculo' => PortaGersen::emitirVinculo($user),
            'usuario' => [
                'nome' => (string) $user->name,
                'email' => (string) $user->email,
                'perfil' => $user->perfil?->value,
                'empresa' => $empresa ? (string) ($empresa->nome_fantasia ?: $empresa->razao_social) : null,
            ],
        ]);
    }

    /**
     * POST /api/porta-gersen/bilhete  {vinculo}
     *
     * Troca o vínculo (7 dias) por um bilhete de uso único (60 s). Confere tudo de
     * novo: assinatura, validade, a pessoa existe, está ativa, não é admin e a
     * senha é a mesma de quando o vínculo saiu.
     */
    public function bilhete(Request $request): JsonResponse
    {
        $dados = PortaGersen::ler($request->input('vinculo'), PortaGersen::TIPO_VINCULO);
        $user = $dados ? PortaGersen::usuarioDoPasse($dados) : null;

        if (! $user) {
            return $this->recusa('vinculo_invalido');
        }
        if (! $user->estaAtivo()) {
            return $this->recusa('inativo');
        }

        return response()->json([
            'ok' => true,
            'bilhete' => PortaGersen::emitirBilhete($user),
            'expira_em' => PortaGersen::BILHETE_SEGUNDOS,
        ]);
    }

    /**
     * GET /entrar-gersen?b=<bilhete>  (navegador)
     *
     * Abre a sessão da pessoa do bilhete. Cada bilhete vale uma vez só. Se já havia
     * alguém logado neste navegador, aquela sessão é trocada por esta.
     */
    public function entrar(Request $request): RedirectResponse
    {
        abort_unless(PortaGersen::ativa(), 404);

        $dados = PortaGersen::ler($request->query('b'), PortaGersen::TIPO_BILHETE);

        // Uso único: Cache::add só grava se a chave ainda não existe (o bilhete vive 60 s; guarda 120 s).
        if (! $dados || ! Cache::add('porta_gersen:bilhete:' . $dados['jti'], 1, 120)) {
            return $this->falhaNaEntrada();
        }

        $user = PortaGersen::usuarioDoPasse($dados);

        if (! $user || ! $user->estaAtivo()) {
            return $this->falhaNaEntrada();
        }

        // Sessão nova de verdade: nada de quem estava logado antes (loja escolhida,
        // "acessar como" do admin etc.) pode sobrar para a pessoa que está entrando.
        if (Auth::check() && (int) Auth::id() !== (int) $user->id) {
            Auth::logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Auth::login($user);
        $request->session()->regenerate();
        session()->forget(['empresa_id', 'unidade_id']);
        session([PortaGersen::SESSAO => true]);

        activity('porta_gersen')
            ->causedBy($user)
            ->performedOn($user)
            ->withProperties([
                'empresa_id' => $user->empresa_id,
                'usuario_email' => $user->email,
                'ip' => $request->ip(),
            ])
            ->log('entrada_pelo_gersen');

        // Mesmo destino do login normal (loja única entra direto; várias, escolhe a loja).
        return app(AuthController::class)->redirectAfterLogin($user);
    }

    private function recusa(string $motivo): JsonResponse
    {
        return response()->json(['ok' => false, 'motivo' => $motivo]);
    }

    /** Bilhete ruim: volta para a tela de sistemas do Gersen (ou para o login do ERP, sem endereço configurado). */
    private function falhaNaEntrada(): RedirectResponse
    {
        $url = PortaGersen::url();

        return $url
            ? redirect()->away($url . '/sistemas?erro=bilhete')
            : redirect()->route('login');
    }

    /**
     * A senha exatamente como foi digitada. O Laravel apara espaços de todo campo
     * que não se chama "password"; a tela de login do ERP usa "password" e por isso
     * confere a senha inteira — aqui o campo é "senha", então lemos o corpo cru.
     */
    private function senhaComoVeio(Request $request): string
    {
        $corpo = json_decode((string) $request->getContent(), true);

        if (is_array($corpo) && is_string($corpo['senha'] ?? null)) {
            return $corpo['senha'];
        }

        return (string) $request->input('senha');
    }
}
