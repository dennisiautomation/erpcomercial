<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Porta Gersen — login único (11/12/2026).
 *
 * Um lugar só para: saber se a porta está ligada, saber se a sessão atual
 * entrou por ela (marca Gersen nas telas) e assinar/ler os dois passes
 * (vínculo de 7 dias e bilhete de 60 segundos). Nada é gravado no banco:
 * os passes são assinados (HMAC-SHA256) com uma chave tirada do segredo da
 * porta + a chave do sistema. Ver docs.md, seção "Porta Gersen (login único)".
 */
final class PortaGersen
{
    public const TIPO_VINCULO = 'vinculo';
    public const TIPO_BILHETE = 'bilhete';

    public const VINCULO_SEGUNDOS = 7 * 24 * 60 * 60;
    public const BILHETE_SEGUNDOS = 60;

    /** Marca na sessão de quem entrou pela porta. */
    public const SESSAO = 'porta_gersen';

    public static function segredo(): string
    {
        return (string) config('porta_gersen.secret', '');
    }

    /** Ligada = segredo preenchido no .env. Desligada, as rotas respondem 404. */
    public static function ativa(): bool
    {
        return self::segredo() !== '';
    }

    /** Endereço público do Gersen (sem barra no fim) ou null se não foi configurado. */
    public static function url(): ?string
    {
        $url = rtrim((string) config('porta_gersen.url', ''), '/');

        return $url !== '' ? $url : null;
    }

    /**
     * A ÚNICA pergunta "esta sessão é do Gersen?" — as telas e o logout leem daqui.
     * Devolve null (tudo como sempre) ou os dados da marca.
     *
     * @return array{nome:string,logo:string,sistemas:string,sair:string}|null
     */
    public static function marca(): ?array
    {
        $url = self::url();

        if (! $url || ! session(self::SESSAO)) {
            return null;
        }

        return [
            'nome' => 'Gersen',
            // Arte clara (letras claras + seta verde): menu, PDV e escolha de loja têm fundo escuro.
            'logo' => asset('img/gersen-dark.png'),
            'sistemas' => $url . '/sistemas',
            'sair' => $url . '/api/porta/sair',
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Passes assinados                                                   */
    /* ------------------------------------------------------------------ */

    public static function emitirVinculo(User $user): string
    {
        return self::assinar([
            't' => self::TIPO_VINCULO,
            'u' => (int) $user->id,
            'exp' => now()->timestamp + self::VINCULO_SEGUNDOS,
            'fp' => self::digitalDaSenha($user),
        ]);
    }

    public static function emitirBilhete(User $user): string
    {
        return self::assinar([
            't' => self::TIPO_BILHETE,
            'u' => (int) $user->id,
            'exp' => now()->timestamp + self::BILHETE_SEGUNDOS,
            'jti' => Str::random(32),
            'fp' => self::digitalDaSenha($user),
        ]);
    }

    /**
     * Confere assinatura, tipo e validade. Devolve os dados do passe ou null.
     *
     * @return array<string,mixed>|null
     */
    public static function ler(mixed $passe, string $tipo): ?array
    {
        if (! self::ativa() || ! is_string($passe) || $passe === '' || strlen($passe) > 2048) {
            return null;
        }

        $partes = explode('.', $passe);
        if (count($partes) !== 2 || $partes[0] === '' || $partes[1] === '') {
            return null;
        }
        [$corpo, $assinatura] = $partes;

        if (! hash_equals(self::assinatura($corpo), $assinatura)) {
            return null;
        }

        $dados = json_decode((string) self::b64Decode($corpo), true);
        if (! is_array($dados)
            || ($dados['t'] ?? null) !== $tipo
            || ! is_int($dados['u'] ?? null)
            || ! is_int($dados['exp'] ?? null)
            || ! is_string($dados['fp'] ?? null)
            || $dados['exp'] < now()->timestamp) {
            return null;
        }
        if ($tipo === self::TIPO_BILHETE && (! is_string($dados['jti'] ?? null) || $dados['jti'] === '')) {
            return null;
        }

        return $dados;
    }

    /**
     * A pessoa do passe, só se ainda puder entrar por ele: existe, não é admin da
     * plataforma e a senha é a mesma de quando o passe saiu (trocar a senha mata o passe).
     * Usuário desativado VOLTA aqui — quem chama decide a resposta ("inativo").
     */
    public static function usuarioDoPasse(array $dados): ?User
    {
        $user = User::withoutGlobalScopes()->find($dados['u'] ?? 0);

        if (! $user || $user->is_admin || ! hash_equals(self::digitalDaSenha($user), (string) ($dados['fp'] ?? ''))) {
            return null;
        }

        return $user;
    }

    /** Impressão digital do hash da senha atual (não é a senha nem o hash). */
    public static function digitalDaSenha(User $user): string
    {
        return substr(hash_hmac('sha256', 'senha|' . $user->id . '|' . (string) $user->password, self::chave()), 0, 32);
    }

    private static function assinar(array $dados): string
    {
        $corpo = self::b64(json_encode($dados, JSON_UNESCAPED_SLASHES));

        return $corpo . '.' . self::assinatura($corpo);
    }

    private static function assinatura(string $corpo): string
    {
        return self::b64(hash_hmac('sha256', $corpo, self::chave(), true));
    }

    /** Chave de assinatura: segredo da porta + chave do sistema (trocar qualquer um invalida todos os passes). */
    private static function chave(): string
    {
        return hash_hmac('sha256', 'porta-gersen|v1|' . (string) config('app.key'), self::segredo(), true);
    }

    private static function b64(string $bruto): string
    {
        return rtrim(strtr(base64_encode($bruto), '+/', '-_'), '=');
    }

    private static function b64Decode(string $texto): string|false
    {
        return base64_decode(strtr($texto, '-_', '+/'), true);
    }
}
