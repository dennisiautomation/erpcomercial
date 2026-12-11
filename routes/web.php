<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UnidadeSelecaoController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\App;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/* ------------------------------------------------------------------ */
/*  Public                                                             */
/* ------------------------------------------------------------------ */

Route::get('/', [\App\Http\Controllers\SiteController::class, 'index'])->name('site.home');
Route::get('/redes', [\App\Http\Controllers\SiteController::class, 'redes'])->name('site.redes');

// Teste grátis pelo site (autocontratação, 20/11/2026). Só responde com a chave
// "Contratação pelo site" ligada em Admin → Planos; desligada, volta para a página inicial.
Route::get('/teste-gratis', [\App\Http\Controllers\TesteGratisController::class, 'create'])->name('site.teste.create');
Route::post('/teste-gratis', [\App\Http\Controllers\TesteGratisController::class, 'store'])
    ->middleware('throttle:12,10,teste-gratis')->name('site.teste.store');
Route::get('/teste-gratis/enviado', [\App\Http\Controllers\TesteGratisController::class, 'enviado'])->name('site.teste.enviado');
Route::get('/teste-gratis/confirmar/{token}', [\App\Http\Controllers\TesteGratisController::class, 'confirmar'])
    ->middleware('throttle:20,1,teste-confirmar')->name('site.teste.confirmar');
Route::post('/agendar-demonstracao', [\App\Http\Controllers\SiteController::class, 'storeDemo'])
    ->middleware('throttle:10,1')
    ->name('site.demo.store');

/* ------ PWA — instalar o ERP como aplicativo (manifest, SW, ícones, offline) ------
   Servidos por rota, e não por arquivo em public/: o deploy por tar não leva
   public/ (armadilha 46), então o PWA sobe junto com o resto do código. */
Route::get('/manifest.webmanifest', [\App\Http\Controllers\PwaController::class, 'manifest'])
    ->name('pwa.manifest');
Route::get('/sw.js', [\App\Http\Controllers\PwaController::class, 'serviceWorker'])
    ->name('pwa.sw');
Route::get('/pwa/{arquivo}', [\App\Http\Controllers\PwaController::class, 'icone'])
    ->where('arquivo', '[a-z0-9\-]+\.png')
    ->name('pwa.icone');
Route::get('/offline', [\App\Http\Controllers\PwaController::class, 'offline'])
    ->name('pwa.offline');

/* ------------------------------------------------------------------ */
/*  Loja online (e-commerce) — vitrine pública, 14/11/2026             */
/* ------------------------------------------------------------------ */
// As rotas existem UMA vez, em /loja/{slug}/...; subdomínio e domínio próprio
// chegam aqui pelo ResolverLojaPorHost (reescreve o caminho antes do roteador).
// Por isso as views montam link com $ctx->url(), nunca com route().
Route::prefix('loja/{loja}')->where(['loja' => '[a-z0-9\-]+'])->name('loja.')
    ->middleware(\App\Http\Middleware\LojaOnlineMiddleware::class)
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Loja\VitrineController::class, 'home'])->name('home');
        Route::get('/produtos', [\App\Http\Controllers\Loja\VitrineController::class, 'produtos'])->name('produtos');
        Route::get('/p/{produto}', [\App\Http\Controllers\Loja\VitrineController::class, 'produto'])
            ->where('produto', '[0-9]+(-[a-z0-9\-]*)?')->name('produto');
        Route::get('/informacoes', [\App\Http\Controllers\Loja\VitrineController::class, 'informacoes'])->name('informacoes');
        Route::get('/buscar', [\App\Http\Controllers\Loja\VitrineController::class, 'buscar'])->middleware('throttle:60,1,lj-buscar')->name('buscar');
        Route::get('/vistos', [\App\Http\Controllers\Loja\VitrineController::class, 'vistos'])->middleware('throttle:30,1,lj-vistos')->name('vistos');
        Route::get('/carrinho/resumo', [\App\Http\Controllers\Loja\CarrinhoController::class, 'resumo'])->name('carrinho.resumo');
        Route::get('/sitemap.xml', [\App\Http\Controllers\Loja\VitrineController::class, 'sitemap'])->name('sitemap');
        Route::get('/politica/{tipo}', [\App\Http\Controllers\Loja\VitrineController::class, 'politica'])
            ->where('tipo', 'privacidade|trocas|entrega|termos')->name('politica');
        Route::get('/ofertas', [\App\Http\Controllers\Loja\VitrineController::class, 'ofertas'])->name('ofertas');
        Route::post('/contato', [\App\Http\Controllers\Loja\VitrineController::class, 'contato'])
            ->middleware('throttle:8,1,lj-contato')->name('contato');
        Route::post('/carrinho/cupom', [\App\Http\Controllers\Loja\CarrinhoController::class, 'cupom'])
            ->middleware('throttle:15,1,lj-cupom')->name('carrinho.cupom');

        Route::get('/carrinho', [\App\Http\Controllers\Loja\CarrinhoController::class, 'ver'])->name('carrinho');
        Route::post('/carrinho/adicionar', [\App\Http\Controllers\Loja\CarrinhoController::class, 'adicionar'])
            ->middleware('throttle:60,1,lj-carrinho')->name('carrinho.adicionar');
        Route::post('/carrinho/atualizar', [\App\Http\Controllers\Loja\CarrinhoController::class, 'atualizar'])
            ->middleware('throttle:60,1,lj-carrinho')->name('carrinho.atualizar');
        Route::post('/frete', [\App\Http\Controllers\Loja\CarrinhoController::class, 'frete'])
            ->middleware('throttle:20,1,lj-frete')->name('frete');
        Route::get('/finalizar', [\App\Http\Controllers\Loja\CarrinhoController::class, 'finalizar'])->name('finalizar');
        Route::post('/finalizar', [\App\Http\Controllers\Loja\CarrinhoController::class, 'fechar'])
            ->middleware('throttle:10,1,lj-fechar')->name('fechar');

        // 4ª rodada (15/11/2026): conta do comprador, favoritos, avise-me, avaliações e carrinho salvo
        Route::get('/entrar', [\App\Http\Controllers\Loja\ContaController::class, 'entrar'])->name('entrar');
        Route::post('/entrar', [\App\Http\Controllers\Loja\ContaController::class, 'autenticar'])->middleware('throttle:8,1,lj-entrar')->name('autenticar');
        Route::post('/conta/criar', [\App\Http\Controllers\Loja\ContaController::class, 'criar'])->middleware('throttle:6,1,lj-criar')->name('conta.criar');
        Route::post('/sair', [\App\Http\Controllers\Loja\ContaController::class, 'sair'])->name('sair');
        Route::get('/conta', [\App\Http\Controllers\Loja\ContaController::class, 'conta'])->name('conta');
        Route::post('/conta', [\App\Http\Controllers\Loja\ContaController::class, 'atualizar'])->middleware('throttle:10,1,lj-conta')->name('conta.atualizar');
        Route::post('/esqueci', [\App\Http\Controllers\Loja\ContaController::class, 'esqueci'])->middleware('throttle:4,1,lj-esqueci')->name('esqueci');
        Route::get('/redefinir/{token}', [\App\Http\Controllers\Loja\ContaController::class, 'redefinir'])->name('redefinir');
        Route::post('/redefinir/{token}', [\App\Http\Controllers\Loja\ContaController::class, 'redefinirSalvar'])->middleware('throttle:6,1,lj-redefinir')->name('redefinir.salvar');
        Route::get('/favoritos', [\App\Http\Controllers\Loja\ContaController::class, 'favoritos'])->name('favoritos');
        Route::post('/favoritos', [\App\Http\Controllers\Loja\ContaController::class, 'favoritosSincronizar'])->middleware('throttle:40,1,lj-fav')->name('favoritos.sincronizar');
        Route::post('/avise-me', [\App\Http\Controllers\Loja\ExtrasController::class, 'aviseMe'])->middleware('throttle:8,1,lj-avise')->name('avise-me');
        Route::post('/carrinho/lembrar', [\App\Http\Controllers\Loja\ExtrasController::class, 'lembrar'])->middleware('throttle:30,1,lj-lembrar')->name('carrinho.lembrar');
        Route::get('/carrinho/recuperar/{token}', [\App\Http\Controllers\Loja\ExtrasController::class, 'recuperar'])->name('carrinho.recuperar');
        Route::post('/pedido/{token}/avaliar', [\App\Http\Controllers\Loja\ExtrasController::class, 'avaliar'])->middleware('throttle:12,1,lj-avaliar')->name('pedido.avaliar');

        Route::get('/pedido/{token}', [\App\Http\Controllers\Loja\CarrinhoController::class, 'pedidoVer'])->name('pedido');
        Route::post('/pedido/{token}/pagar', [\App\Http\Controllers\Loja\CarrinhoController::class, 'pagar'])
            ->middleware('throttle:12,1,lj-pagar')->name('pedido.pagar');
        Route::get('/pedido/{token}/situacao', [\App\Http\Controllers\Loja\CarrinhoController::class, 'situacao'])
            ->middleware('throttle:40,1,lj-situacao')->name('pedido.situacao');
    });


/* ------------------------------------------------------------------ */
/*  Auth                                                               */
/* ------------------------------------------------------------------ */

// /app sem sub-rota caía em 404 — manda para o dashboard (auth redireciona p/ login)
Route::redirect('/app', '/app/dashboard');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1'); // §343: 30 req/min por IP
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/* ------ Password Reset ------ */
Route::get('/esqueci-senha', [\App\Http\Controllers\Auth\PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('/esqueci-senha', [\App\Http\Controllers\Auth\PasswordResetController::class, 'sendReset'])->name('password.email');
Route::get('/reset-senha/{token}', [\App\Http\Controllers\Auth\PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-senha', [\App\Http\Controllers\Auth\PasswordResetController::class, 'reset'])->name('password.update');

/* ------------------------------------------------------------------ */
/*  Selecao de Unidade (pos-login, pre-sistema)                       */
/* ------------------------------------------------------------------ */

/* ------ Acesso suspenso (pendência financeira da plataforma) ------ */
Route::middleware('auth')->get('/acesso-suspenso', function () {
    $empresa = auth()->user()->empresa;

    if (! $empresa || ! $empresa->estaSuspensa() || auth()->user()->is_admin) {
        return redirect('/app/dashboard');
    }

    $faturas = $empresa->plataformaFaturas()->pendentes()->orderBy('vencimento')->get();

    return view('auth.acesso-suspenso', compact('empresa', 'faturas'));
})->name('acesso-suspenso');

Route::middleware('auth')->group(function () {
    Route::get('/selecionar-unidade', [UnidadeSelecaoController::class, 'index'])
        ->name('selecionar-unidade');
    Route::post('/selecionar-unidade', [UnidadeSelecaoController::class, 'selecionar'])
        ->name('selecionar-unidade.store');

    // Fim do "acessar como" — quem clica está logado como o cliente,
    // por isso a rota fica fora do grupo /admin
    Route::post('/acesso-como/voltar', [Admin\AcessoComoController::class, 'sair'])
        ->name('acesso-como.voltar');
});

/* ------------------------------------------------------------------ */
/*  Admin (usuarios is_admin)                                         */
/* ------------------------------------------------------------------ */

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
    // Cobrança / cortesias — antes do resource pra não bater com show
    Route::post('/empresas/{empresa}/estender-trial', [Admin\EmpresaController::class, 'estenderTrial'])
        ->name('empresas.estender-trial');
    Route::post('/empresas/{empresa}/reenviar-acesso', [Admin\EmpresaController::class, 'reenviarAcesso'])
        ->name('empresas.reenviar-acesso');
    // "Acessar como": loga como o dono da empresa-cliente
    Route::post('/empresas/{empresa}/acessar-como', [Admin\AcessoComoController::class, 'entrar'])
        ->name('empresas.acessar-como');
    // Saúde da integração Focus (antes do resource para não bater com show/{id})
    Route::get('/empresas/{empresa}/saude-focus', [Admin\SaudeFocusController::class, 'show'])
        ->name('empresas.saude-focus');
    Route::post('/empresas/{empresa}/saude-focus/resincronizar', [Admin\SaudeFocusController::class, 'resincronizar'])
        ->name('empresas.saude-focus.resincronizar');
    // Tokens da API de Integração (Gersen) — aba Integração da empresa
    Route::post('/empresas/{empresa}/integracao-tokens', [Admin\IntegracaoTokenController::class, 'store'])
        ->name('empresas.integracao-tokens.store');
    Route::post('/empresas/{empresa}/integracao-tokens/{token}/revogar', [Admin\IntegracaoTokenController::class, 'revogar'])
        ->name('empresas.integracao-tokens.revogar');
    Route::post('/empresas/{empresa}/agente-ia/toggle', [Admin\AgenteIaController::class, 'toggle'])
        ->name('empresas.agente-ia.toggle');
    Route::post('/empresas/{empresa}/agente-ia/reindexar', [Admin\AgenteIaController::class, 'reindexar'])
        ->name('empresas.agente-ia.reindexar');
    // Gateway PIX Sicredi (Agente IA) — aba Integração da empresa
    Route::post('/empresas/{empresa}/gateway-pix', [Admin\EmpresaGatewayController::class, 'store'])
        ->name('empresas.gateway-pix.store');
    Route::post('/empresas/{empresa}/gateway-pix/testar', [Admin\EmpresaGatewayController::class, 'testar'])
        ->name('empresas.gateway-pix.testar');
    Route::post('/empresas/{empresa}/gateway-pix/webhook', [Admin\EmpresaGatewayController::class, 'registrarWebhook'])
        ->name('empresas.gateway-pix.webhook');
    // Entrega Uber Direct por empresa (Fase 3) — aba Integração
    Route::post('/empresas/{empresa}/gateway-uber', [Admin\EmpresaEntregaController::class, 'store'])
        ->name('empresas.gateway-uber.store');
    Route::post('/empresas/{empresa}/gateway-uber/testar', [Admin\EmpresaEntregaController::class, 'testar'])
        ->name('empresas.gateway-uber.testar');
    // Asaas (cartão via link) por empresa (Fase 2) — aba Integração
    Route::post('/empresas/{empresa}/gateway-asaas', [Admin\EmpresaAsaasController::class, 'store'])
        ->name('empresas.gateway-asaas.store');
    Route::post('/empresas/{empresa}/gateway-asaas/testar', [Admin\EmpresaAsaasController::class, 'testar'])
        ->name('empresas.gateway-asaas.testar');
    // InfinitePay (cartão/PIX por link) por empresa (25/09/2026) — aba Integração
    Route::post('/empresas/{empresa}/gateway-infinitepay', [Admin\EmpresaInfinitePayController::class, 'store'])
        ->name('empresas.gateway-infinitepay.store');
    Route::post('/empresas/{empresa}/gateway-infinitepay/testar', [Admin\EmpresaInfinitePayController::class, 'testar'])
        ->name('empresas.gateway-infinitepay.testar');
    // Loja online (e-commerce) por empresa (14/11/2026) — aba Integração
    Route::post('/empresas/{empresa}/loja-online/toggle', [Admin\LojaOnlineController::class, 'toggle'])
        ->name('empresas.loja-online.toggle');
    Route::post('/empresas/{empresa}/loja-online/dominio-no-ar', [Admin\LojaOnlineController::class, 'dominioNoAr'])
        ->name('empresas.loja-online.dominio-no-ar');
    Route::post('/empresas/{empresa}/loja-online/modelo-exclusivo', [Admin\LojaOnlineController::class, 'modeloExclusivo'])
        ->name('empresas.loja-online.modelo-exclusivo');
    Route::post('/empresas/{empresa}/loja-online', [Admin\LojaOnlineController::class, 'salvar'])
        ->name('empresas.loja-online.salvar');
    // Qual cartão o agente usa quando a empresa tem mais de um ligado (25/09/2026)
    Route::post('/empresas/{empresa}/agente-ia/cartao', [Admin\AgenteIaController::class, 'cartao'])
        ->name('empresas.agente-ia.cartao');
    // Melhor Envio por empresa (05/09/2026) — aba Integração: a empresa autoriza a própria conta (OAuth)
    Route::post('/empresas/{empresa}/gateway-melhor-envio', [Admin\EmpresaMelhorEnvioController::class, 'store'])
        ->name('empresas.gateway-melhor-envio.store');
    Route::post('/empresas/{empresa}/gateway-melhor-envio/conectar', [Admin\EmpresaMelhorEnvioController::class, 'conectar'])
        ->name('empresas.gateway-melhor-envio.conectar');
    Route::post('/empresas/{empresa}/gateway-melhor-envio/testar', [Admin\EmpresaMelhorEnvioController::class, 'testar'])
        ->name('empresas.gateway-melhor-envio.testar');
    Route::post('/empresas/{empresa}/gateway-melhor-envio/desconectar', [Admin\EmpresaMelhorEnvioController::class, 'desconectar'])
        ->name('empresas.gateway-melhor-envio.desconectar');
    // Integrações da PLATAFORMA (credenciais da IA365, valem para todas as empresas) — 05/09/2026
    Route::get('/integracoes', [Admin\IntegracoesPlataformaController::class, 'index'])->name('integracoes.index');
    Route::post('/integracoes/ajuda', [Admin\IntegracoesPlataformaController::class, 'storeAjuda'])
        ->name('integracoes.ajuda.store');
    Route::post('/integracoes/melhor-envio', [Admin\IntegracoesPlataformaController::class, 'storeMelhorEnvio'])
        ->name('integracoes.melhor-envio.store');
    Route::resource('empresas', Admin\EmpresaController::class);
    Route::resource('empresas.unidades', Admin\UnidadeController::class)->shallow();
    Route::resource('usuarios', Admin\UsuarioController::class);
    Route::post('/planos/contratacao-site', [Admin\PlanoController::class, 'contratacaoSite'])->name('planos.contratacao-site');
    Route::post('/planos/contratacao-site/cobranca', [Admin\PlanoController::class, 'contratacaoSiteCobranca'])->name('planos.contratacao-site.cobranca');
    Route::post('/planos/contratacao-site/email', [Admin\PlanoController::class, 'contratacaoSiteEmail'])->name('planos.contratacao-site.email');
    Route::post('/planos/contratacao-site/email/remover', [Admin\PlanoController::class, 'contratacaoSiteEmailRemover'])->name('planos.contratacao-site.email.remover');
    Route::resource('planos', Admin\PlanoController::class)->except(['show']);
    // Treinamento (19/10/2026): vídeo chega em pedaços pelo `upload`
    Route::post('/treinamentos/upload', [Admin\TreinamentoController::class, 'upload'])->name('treinamentos.upload');
    Route::get('/treinamentos/{treinamento}/video', [Admin\TreinamentoController::class, 'video'])->name('treinamentos.video');
    Route::resource('treinamentos', Admin\TreinamentoController::class)->except(['show']);

    // Financeiro da plataforma (cobrança direta — só admins com pode_ver_financeiro)
    Route::prefix('financeiro')->name('financeiro.')->group(function () {
        Route::get('/', [Admin\FinanceiroPlataformaController::class, 'index'])->name('index');
        Route::post('/faturas', [Admin\FinanceiroPlataformaController::class, 'store'])->name('faturas.store');
        Route::post('/faturas/{fatura}/pagar', [Admin\FinanceiroPlataformaController::class, 'marcarPaga'])->name('faturas.pagar');
        Route::post('/faturas/{fatura}/cancelar', [Admin\FinanceiroPlataformaController::class, 'cancelar'])->name('faturas.cancelar');
        Route::post('/empresas/{empresa}/suspender', [Admin\FinanceiroPlataformaController::class, 'suspender'])->name('empresas.suspender');
        Route::post('/empresas/{empresa}/reativar', [Admin\FinanceiroPlataformaController::class, 'reativar'])->name('empresas.reativar');
    });

    // Leads de demonstração (capturados pela landing pública)
    Route::get('/demonstracoes', [Admin\DemonstracaoController::class, 'index'])->name('demonstracoes.index');
    Route::patch('/demonstracoes/{demonstracao}', [Admin\DemonstracaoController::class, 'updateStatus'])->name('demonstracoes.status');

    // Onboarding
    Route::prefix('onboarding')->name('onboarding.')->group(function () {
        Route::get('/step1', [Admin\OnboardingController::class, 'step1'])->name('step1');
        Route::post('/step1', [Admin\OnboardingController::class, 'storeStep1'])->name('step1.store');
        Route::get('/step2', [Admin\OnboardingController::class, 'step2'])->name('step2');
        Route::post('/step2', [Admin\OnboardingController::class, 'storeStep2'])->name('step2.store');
        Route::get('/step3', [Admin\OnboardingController::class, 'step3'])->name('step3');
        Route::post('/step3', [Admin\OnboardingController::class, 'storeStep3'])->name('step3.store');
        Route::get('/step4', [Admin\OnboardingController::class, 'step4'])->name('step4');
        Route::post('/step4', [Admin\OnboardingController::class, 'storeStep4'])->name('step4.store');
        Route::get('/concluido/{empresa}', [Admin\OnboardingController::class, 'concluido'])->name('concluido');
    });
});

/* ------------------------------------------------------------------ */
/*  App (usuarios empresa, unidade selecionada)                       */
/* ------------------------------------------------------------------ */

// O 4º middleware é registrado POR CLASSE de propósito: alias exigiria mexer em
// `bootstrap/app.php`, que só chega à produção com rebuild (armadilha 46).
// Ordem importa — ele roda DEPOIS de `unidade`, senão o vendedor sem loja na
// sessão seria mandado ao PDV antes de escolher a loja.
Route::middleware(['auth', 'suspensao', 'unidade', \App\Http\Middleware\RestringeVendedorAoPdv::class])
    ->prefix('app')->name('app.')->group(function () {

    Route::get('/dashboard', [App\DashboardController::class, 'index'])->name('dashboard');

    /* ------ Minha Empresa & Minhas Lojas (dono/gerente — pedido 05/08) ------ */
    Route::get('/empresa', [App\MinhaEmpresaController::class, 'edit'])->name('empresa.edit');
    Route::put('/empresa', [App\MinhaEmpresaController::class, 'update'])->name('empresa.update');
    Route::prefix('lojas')->name('lojas.')->group(function () {
        Route::get('/', [App\LojaController::class, 'index'])->name('index')
            ->middleware('permission:unidades');
        Route::get('/nova', [App\LojaController::class, 'create'])->name('create')
            ->middleware('permission:unidades,criar');
        Route::post('/', [App\LojaController::class, 'store'])->name('store')
            ->middleware('permission:unidades,criar');
        Route::get('/{loja}/editar', [App\LojaController::class, 'edit'])->name('edit')
            ->middleware('permission:unidades,editar');
        Route::put('/{loja}', [App\LojaController::class, 'update'])->name('update')
            ->middleware('permission:unidades,editar');
    });

    /* ------ Faturas do sistema (IA365 → esta loja); o filtro é por perfil, no controller ------ */
    Route::get('/faturas', [App\FaturaPlataformaController::class, 'index'])->name('faturas.index');
    /* Assinatura pela própria empresa (20/11/2026) — só empresa que veio do site; filtro no controller */
    Route::get('/faturas/cartao/retorno', [App\AssinaturaController::class, 'retornoCartao'])->name('faturas.cartao.retorno');
    Route::post('/faturas/{fatura}/cartao', [App\AssinaturaController::class, 'cartao'])->name('faturas.cartao')->middleware('throttle:20,1');
    Route::post('/faturas/{fatura}/emitir', [App\AssinaturaController::class, 'emitir'])->name('faturas.emitir')->middleware('throttle:10,1');
    Route::get('/assinatura', [App\AssinaturaController::class, 'index'])->name('assinatura.index');
    Route::post('/assinatura', [App\AssinaturaController::class, 'assinar'])->name('assinatura.assinar')->middleware('throttle:10,1');

    /* ------ Plano / Assinatura ------ */
    Route::get('/plano', [App\PlanoController::class, 'index'])->name('plano.index');
    Route::get('/plano/expirado', [App\PlanoController::class, 'expirado'])->name('plano-expirado');
    Route::get('/plano/comparar', [App\PlanoController::class, 'comparar'])->name('plano.comparar');

    /* ------ Treinamento (vídeos do ERP) — sem `permission:`: o filtro é por perfil, no model ------ */
    Route::get('/treinamento', [App\TreinamentoController::class, 'index'])->name('treinamento.index');
    Route::get('/treinamento/{treinamento}/video', [App\TreinamentoController::class, 'video'])->name('treinamento.video');
    Route::post('/treinamento/{treinamento}/concluir', [App\TreinamentoController::class, 'concluir'])->name('treinamento.concluir');

    // Agente de ajuda (botão "Ajuda" em todas as telas) — 21/11/2026
    Route::get('/ajuda/conversa', [App\AjudaController::class, 'atual'])->name('ajuda.atual');
    Route::post('/ajuda/nova', [App\AjudaController::class, 'nova'])->name('ajuda.nova');
    Route::post('/ajuda/mensagem', [App\AjudaController::class, 'mensagem'])->middleware('throttle:20,1,ajuda-msg')->name('ajuda.mensagem');
    Route::post('/ajuda/{conversa}/avaliar', [App\AjudaController::class, 'avaliar'])->whereNumber('conversa')->name('ajuda.avaliar');

    /* ------ Importação CSV ------ */
    Route::prefix('import')->name('import.')->group(function () {
        Route::post('/clientes', [App\ImportController::class, 'clientes'])->name('clientes')
            ->middleware('permission:clientes,criar');
        Route::post('/produtos', [App\ImportController::class, 'produtos'])->name('produtos')
            ->middleware('permission:produtos,criar');
        Route::post('/fornecedores', [App\ImportController::class, 'fornecedores'])->name('fornecedores')
            ->middleware('permission:produtos,criar');
        Route::post('/vendas', [App\ImportController::class, 'vendas'])->name('vendas')
            ->middleware('permission:vendas,criar');
        Route::post('/contas-receber', [App\ImportController::class, 'contasReceber'])->name('contas-receber')
            ->middleware('permission:financeiro,criar');
        Route::post('/estoque', [App\ImportController::class, 'estoque'])->name('estoque')
            ->middleware('permission:estoque,criar');
        Route::get('/template/{tipo}', [App\ImportController::class, 'template'])->name('template');
    });

    /* ------ Etiquetas ------ */
    Route::get('/etiquetas', [App\EtiquetaController::class, 'index'])->name('etiquetas.index')->middleware('permission:produtos');
    Route::post('/etiquetas/gerar', [App\EtiquetaController::class, 'gerar'])->name('etiquetas.gerar')->middleware('permission:produtos');
    // Formatos próprios da empresa. O parâmetro {etiquetaFormato} PRECISA casar com
    // o nome da variável tipada no controller — binding que não casa entrega model
    // VAZIO em silêncio (armadilha do route model binding, fix de 25/07).
    Route::post('/etiquetas/formatos', [App\EtiquetaController::class, 'formatoStore'])->name('etiquetas.formatos.store')->middleware('permission:produtos,criar');
    Route::delete('/etiquetas/formatos/{etiquetaFormato}', [App\EtiquetaController::class, 'formatoDestroy'])->name('etiquetas.formatos.destroy')->middleware('permission:produtos,criar');
    // Editor visual do layout. O formato FIXO entra pela rota /layout-fixo/{chave}:
    // ela cria (uma vez) o registro que guarda o desenho daquele fixo para esta
    // empresa e cai no mesmo editor — o fixo em si continua sendo constante.
    Route::get('/etiquetas/formatos/{etiquetaFormato}/editor', [App\EtiquetaController::class, 'editor'])->name('etiquetas.formatos.editor')->middleware('permission:produtos,criar');
    Route::put('/etiquetas/formatos/{etiquetaFormato}/layout', [App\EtiquetaController::class, 'layoutUpdate'])->name('etiquetas.formatos.layout')->middleware('permission:produtos,criar');
    Route::delete('/etiquetas/formatos/{etiquetaFormato}/layout', [App\EtiquetaController::class, 'layoutReset'])->name('etiquetas.formatos.layout.reset')->middleware('permission:produtos,criar');
    Route::get('/etiquetas/layout-fixo/{chave}', [App\EtiquetaController::class, 'editorFixo'])->name('etiquetas.formatos.editor-fixo')->middleware('permission:produtos,criar');
    // Galeria de imagens do editor — respondem JSON (o envio acontece com o
    // editor aberto e o desenho ainda não salvo na tela).
    Route::post('/etiquetas/imagens', [App\EtiquetaController::class, 'imagemStore'])->name('etiquetas.imagens.store')->middleware('permission:produtos,criar');
    Route::delete('/etiquetas/imagens/{etiquetaImagem}', [App\EtiquetaController::class, 'imagemDestroy'])->name('etiquetas.imagens.destroy')->middleware('permission:produtos,criar');

    /* ------ Cadastros ------ */
    Route::post('clientes/quick', [App\ClienteController::class, 'quickStore'])
        ->name('clientes.quick')
        ->middleware('permission:clientes');
    Route::resource('clientes', App\ClienteController::class)->middleware('permission:clientes');
    // Troca de foto apartada do update: ação 'foto' permite ao vendedor mexer
    // só na imagem, sem herdar 'editar' (preço/fiscal) — 25/08/2026
    Route::post('produtos/{produto}/foto', [App\ProdutoController::class, 'atualizarFoto'])
        ->name('produtos.foto')
        ->middleware('permission:produtos,foto');
    // O update sai do gate por verbo (PUT→editar) e entra com o gate 'foto':
    // quem só tem 'foto' (vendedor) passa pelo middleware e o controller salva
    // SOMENTE a imagem; quem tem 'editar' segue com o update completo.
    Route::match(['put', 'patch'], 'produtos/{produto}', [App\ProdutoController::class, 'update'])
        ->name('produtos.update')
        ->middleware('permission:produtos,foto');
    // Preço direto na lista de produtos (AJAX) — só quem tem 'editar' (27/10/2026)
    Route::patch('produtos/{produto}/preco', [App\ProdutoController::class, 'atualizarPreco'])
        ->name('produtos.preco')
        ->middleware('permission:produtos,editar');
    // Cafeteria (30/10/2026): ficha técnica + grupos de opções do produto, e o
    // cadastro dos grupos reutilizáveis (Tamanho, Leite, Extras)
    Route::get('produtos/{produto}/composicao', [App\ComposicaoProdutoController::class, 'edit'])
        ->name('produtos.composicao')
        ->middleware('permission:produtos');
    Route::put('produtos/{produto}/composicao', [App\ComposicaoProdutoController::class, 'update'])
        ->name('produtos.composicao.update')
        ->middleware('permission:produtos,editar');
    Route::resource('grupos-opcoes', App\GrupoOpcaoController::class)
        ->parameters(['grupos-opcoes' => 'grupoOpcao'])
        ->except(['show'])
        ->middleware('permission:produtos');
    // Grade (tamanhos e cores) no cadastro do produto — qualquer empresa, com ou sem loja online (16/11/2026)
    Route::prefix('produtos/{produto}/grade')->name('produtos.grade.')->middleware('permission:produtos,editar')->group(function () {
        Route::post('/gerar', [App\ProdutoGradeController::class, 'gerar'])->name('gerar');
        Route::post('/acrescentar', [App\ProdutoGradeController::class, 'acrescentar'])->name('acrescentar');
        Route::post('/juntar', [App\ProdutoGradeController::class, 'juntar'])->name('juntar');
        Route::post('/tirar', [App\ProdutoGradeController::class, 'tirar'])->name('tirar');
        Route::post('/preco', [App\ProdutoGradeController::class, 'preco'])->name('preco');
        Route::post('/foto', [App\ProdutoGradeController::class, 'foto'])->name('foto');
    });
    Route::resource('produtos', App\ProdutoController::class)->except(['update'])->middleware('permission:produtos');
    // Promoções por período (05/11/2026) — quem edita preço de produto
    Route::middleware('permission:produtos,editar')->prefix('promocoes')->name('promocoes.')->group(function () {
        Route::get('/', [App\PromocaoController::class, 'index'])->name('index');
        Route::get('/nova', [App\PromocaoController::class, 'create'])->name('create');
        Route::get('/buscar-produtos', [App\PromocaoController::class, 'buscarProdutos'])->name('buscar-produtos');
        Route::get('/todos-produtos', [App\PromocaoController::class, 'todosProdutos'])->name('todos-produtos');
        Route::post('/', [App\PromocaoController::class, 'store'])->name('store');
        Route::post('/rascunho', [App\PromocaoController::class, 'salvarRascunho'])->name('rascunho');
        Route::get('/{promocao}/editar', [App\PromocaoController::class, 'editar'])->name('editar');
        Route::get('/{promocao}', [App\PromocaoController::class, 'show'])->name('show');
        Route::get('/{promocao}/itens', [App\PromocaoController::class, 'itens'])->name('itens');
        Route::post('/{promocao}/encerrar', [App\PromocaoController::class, 'encerrar'])->name('encerrar');
        Route::delete('/{promocao}', [App\PromocaoController::class, 'destroy'])->name('destroy');
    });
    Route::resource('fornecedores', App\FornecedorController::class)->middleware('permission:produtos');
    Route::resource('categorias', App\CategoriaController::class)->middleware('permission:produtos');
    Route::resource('servicos', App\ServicoController::class)->middleware('permission:produtos');
    Route::resource('funcionarios', App\FuncionarioController::class)->middleware('permission:funcionarios');

    /* ------ Vendas ------ */
    Route::resource('orcamentos', App\OrcamentoController::class)->middleware('permission:orcamentos');
    Route::get('orcamentos/{orcamento}/imprimir', [App\OrcamentoController::class, 'imprimir'])
        ->name('orcamentos.imprimir')
        ->middleware('permission:orcamentos');
    Route::post('orcamentos/{orcamento}/converter', [App\OrcamentoController::class, 'converter'])
        ->name('orcamentos.converter')
        ->middleware('permission:orcamentos');
    Route::resource('pedidos', App\PedidoController::class)->middleware('permission:pedidos');
    Route::post('pedidos/{pedido}/status', [App\PedidoController::class, 'updateStatus'])
        ->name('pedidos.update-status')
        ->middleware('permission:pedidos');
    Route::post('pedidos/{pedido}/vendedor', [App\PedidoController::class, 'trocarVendedor'])
        ->name('pedidos.trocar-vendedor')
        ->middleware('permission:pedidos,trocar_vendedor');
    Route::post('pedidos/{pedido}/faturar', [App\PedidoController::class, 'faturar'])
        ->name('pedidos.faturar')
        ->middleware('permission:pedidos');
    Route::get('pedidos/{pedido}/imprimir', [App\PedidoController::class, 'imprimir'])
        ->name('pedidos.imprimir')
        ->middleware('permission:pedidos');
    Route::post('orcamentos/{orcamento}/status', [App\OrcamentoController::class, 'updateStatus'])
        ->name('orcamentos.update-status')
        ->middleware('permission:orcamentos');
    Route::get('vendas/{venda}/recibo', [App\VendaController::class, 'recibo'])
        ->name('vendas.recibo')
        ->middleware('permission:vendas');
    Route::post('vendas/{venda}/vendedor', [App\VendaController::class, 'trocarVendedor'])
        ->name('vendas.trocar-vendedor')
        ->middleware('permission:vendas,trocar_vendedor');
    Route::resource('vendas', App\VendaController::class)
        ->except(['edit', 'update']) // venda concluída não é editável (cancelar/devolver são os fluxos)
        ->middleware('permission:vendas');

    /* ------ PDV ------ */
    Route::get('/pdv', [App\PdvController::class, 'index'])
        ->name('pdv.index')
        ->middleware('permission:vendas,criar');
    Route::post('/pdv/venda', [App\PdvController::class, 'registrarVenda'])
        ->name('pdv.venda')
        ->middleware('permission:vendas,criar');
    // Mantém a sessão viva enquanto o PDV está aberto no balcão (armadilha 74).
    // Entra no grupo `app.pdv.*`, então já está liberada no modo "vendedor só PDV".
    Route::get('/pdv/ping', [App\PdvController::class, 'ping'])
        ->name('pdv.ping')
        ->middleware('permission:vendas,criar');

    // Reimpressão de recibo/cupom de vendas do dia (09/09/2026) — só leitura, loja da sessão
    Route::get('/pdv/reimprimir/vendas', [App\PdvController::class, 'reimprimirVendas'])
        ->name('pdv.reimprimir.vendas')
        ->middleware('permission:vendas,criar');
    Route::get('/pdv/venda/{venda}/recibo', [App\PdvController::class, 'reimprimirRecibo'])
        ->name('pdv.venda.recibo')
        ->middleware('permission:vendas,criar');

    Route::get('/pdv/produto/{codigo}', [App\PdvController::class, 'buscarProduto'])
        ->name('pdv.buscar-produto')
        ->middleware('permission:vendas,criar');
    // Cafeteria (30/10/2026): janela de adicionais e botões de atalho
    Route::get('/pdv/produto/{produto}/opcoes', [App\PdvController::class, 'opcoesProduto'])
        ->name('pdv.produto.opcoes')
        ->middleware('permission:vendas,criar');
    Route::get('/pdv/atalhos', [App\PdvController::class, 'atalhos'])
        ->name('pdv.atalhos')
        ->middleware('permission:vendas,criar');
    Route::get('/pdv/cliente/{termo}', [App\PdvController::class, 'buscarCliente'])
        ->name('pdv.buscar-cliente')
        ->middleware('permission:vendas,criar');
    Route::get('/pdv/estoque/{produto}', [App\PdvController::class, 'verificarEstoque'])
        ->name('pdv.verificar-estoque')
        ->middleware('permission:vendas,criar');
    // Trocas no PDV (F6) e consulta de vale — módulo 'trocas' (03/09/2026)
    Route::get('/pdv/troca/vendas', [App\PdvController::class, 'trocaBuscarVendas'])
        ->name('pdv.troca.vendas')
        ->middleware('permission:trocas,criar');
    Route::get('/pdv/troca/sem-venda', [App\PdvController::class, 'trocaSemVenda'])
        ->name('pdv.troca.sem-venda')
        ->middleware('permission:trocas,criar');
    Route::get('/pdv/troca/venda/{venda}', [App\PdvController::class, 'trocaVenda'])
        ->name('pdv.troca.venda')
        ->middleware('permission:trocas,criar');
    Route::post('/pdv/troca', [App\PdvController::class, 'trocaRegistrar'])
        ->name('pdv.troca.registrar')
        ->middleware('permission:trocas,criar');
    Route::get('/pdv/vale/{codigo}', [App\PdvController::class, 'valeConsultar'])
        ->name('pdv.vale')
        ->middleware('permission:vendas,criar');

    /* ------ Fiado / pagamento direto com a loja (16/11/2026) ------ */
    Route::prefix('fiado')->name('fiado.')->middleware('permission:vendas')->group(function () {
        Route::get('/', [App\FiadoController::class, 'index'])->name('index');
        Route::get('/cliente/{cliente}', [App\FiadoController::class, 'cliente'])->name('cliente')->whereNumber('cliente');
        Route::get('/cliente/{cliente}/situacao', [App\FiadoController::class, 'situacao'])->name('situacao')->whereNumber('cliente');
        Route::post('/cliente/{cliente}/receber', [App\FiadoController::class, 'receber'])->name('receber')
            ->whereNumber('cliente')->middleware('permission:vendas,criar');
        Route::get('/recibo/{recebimento}', [App\FiadoController::class, 'recibo'])->name('recibo')->whereNumber('recebimento');
    });

    /* ------ Trocas, devoluções e vales (03/09/2026) ------ */
    Route::prefix('trocas')->name('trocas.')->middleware('permission:trocas')->group(function () {
        Route::get('/', [App\TrocaController::class, 'index'])->name('index');
        Route::get('/nova', [App\TrocaController::class, 'create'])->name('create')->middleware('permission:trocas,criar');
        Route::post('/', [App\TrocaController::class, 'store'])->name('store')->middleware('permission:trocas,criar');
        Route::get('/vales', [App\TrocaController::class, 'vales'])->name('vales');
        Route::get('/vales/{vale}/imprimir', [App\TrocaController::class, 'imprimirVale'])->name('vales.imprimir');
        Route::post('/vales/{vale}/cancelar', [App\TrocaController::class, 'cancelarVale'])->name('vales.cancelar')->middleware('permission:trocas,editar');
        Route::post('/{devolucao}/cancelar', [App\TrocaController::class, 'cancelar'])->name('cancelar')->middleware('permission:trocas,criar');
        Route::get('/{devolucao}', [App\TrocaController::class, 'show'])->name('show');
        Route::get('/{devolucao}/comprovante', [App\TrocaController::class, 'comprovante'])->name('comprovante');
    });

    /* ------ Caixa ------ */
    // Histórico de caixas (extrato + conferência) — leitura
    Route::get('/caixa', [App\CaixaController::class, 'index'])->name('caixa.index')
        ->middleware('permission:vendas');

    // permission:vendas,criar — mesmo gate do PDV (caixa/vendedor operam; consulta não)
    Route::match(['get', 'post'], '/caixa/abrir', [App\CaixaController::class, 'abrir'])->name('caixa.abrir')
        ->middleware('permission:vendas,criar');
    Route::match(['get', 'post'], '/caixa/fechar', [App\CaixaController::class, 'fechar'])->name('caixa.fechar')
        ->middleware('permission:vendas,criar');
    Route::post('/caixa/sangria', [App\CaixaController::class, 'sangria'])->name('caixa.sangria')
        ->middleware('permission:vendas,criar');
    Route::post('/caixa/suprimento', [App\CaixaController::class, 'suprimento'])->name('caixa.suprimento')
        ->middleware('permission:vendas,criar');
    Route::get('/caixa/anexo/{anexo}', [App\CaixaController::class, 'anexo'])->name('caixa.anexo')
        ->middleware('permission:vendas');
    // Comprovante de fechamento na bobina 80mm (2ª via; ?print=1 imprime sozinho)
    Route::get('/caixa/{caixa}/comprovante', [App\CaixaController::class, 'comprovante'])
        ->name('caixa.comprovante')
        ->middleware('permission:vendas');
    // Fechar um caixa ESCOLHIDO na tela de Caixas (o da sessão continua em
    // /caixa/fechar, que é o caminho do PDV). Guarda de quem pode fechar o
    // caixa de outro operador fica no controller (podeFechar).
    Route::match(['get', 'post'], '/caixa/{caixa}/fechar', [App\CaixaController::class, 'fechar'])
        ->name('caixa.fechar-caixa')
        ->middleware('permission:vendas,criar');
    // Wildcard por último para não capturar /caixa/abrir|fechar
    Route::get('/caixa/{caixa}', [App\CaixaController::class, 'show'])->name('caixa.show')
        ->middleware('permission:vendas');

    /* ------ Estoque ------ */
    Route::resource('estoque/movimentacoes', App\EstoqueMovimentacaoController::class)
        ->only(['index', 'create', 'store', 'show']) // movimentação é imutável (auditoria)
        ->parameters(['movimentacoes' => 'movimentacao']) // casar com $movimentacao (binding)
        ->middleware('permission:estoque');
    // Entrada de mercadoria pela NF-e de compra (23/10/2026). {entrada} casa com
    // $entrada do controller; o binding passa pelos scopes de empresa/loja.
    Route::get('estoque/entradas-nfe', [App\EntradaNFeController::class, 'index'])
        ->name('entradas-nfe.index')
        ->middleware('permission:estoque,criar');
    Route::post('estoque/entradas-nfe', [App\EntradaNFeController::class, 'store'])
        ->name('entradas-nfe.store')
        ->middleware('permission:estoque,criar');
    Route::post('estoque/entradas-nfe/recebida/{nfeRecebida}', [App\EntradaNFeController::class, 'daRecebida'])
        ->name('entradas-nfe.da-recebida')
        ->middleware('permission:estoque,criar');
    Route::get('estoque/entradas-nfe/{entrada}', [App\EntradaNFeController::class, 'show'])
        ->name('entradas-nfe.show')
        ->middleware('permission:estoque,criar');
    Route::post('estoque/entradas-nfe/{entrada}/confirmar', [App\EntradaNFeController::class, 'confirmar'])
        ->name('entradas-nfe.confirmar')
        ->middleware('permission:estoque,criar');
    // Devolução de compra ao fornecedor (24/11/2026): estoque sai + contas a pagar abatidas
    Route::post('estoque/entradas-nfe/{entrada}/devolver', [App\EntradaNFeController::class, 'devolver'])
        ->name('entradas-nfe.devolver')
        ->middleware('permission:estoque,criar');
    Route::post('estoque/entradas-nfe/{entrada}/devolucoes/{devolucao}/estornar', [App\EntradaNFeController::class, 'estornarDevolucao'])
        ->whereNumber('devolucao')
        ->name('entradas-nfe.devolucoes.estornar')
        ->middleware('permission:estoque,criar');
    // NF-e de devolução de compra (30/11/2026): emite a nota de uma devolução já registrada
    Route::post('estoque/entradas-nfe/{entrada}/devolucoes/{devolucao}/nota', [App\EntradaNFeController::class, 'emitirNotaDevolucao'])
        ->whereNumber('devolucao')
        ->name('entradas-nfe.devolucoes.nota')
        ->middleware(['permission:notas_fiscais,criar', 'plano:fiscal']);
    Route::delete('estoque/entradas-nfe/{entrada}', [App\EntradaNFeController::class, 'destroy'])
        ->name('entradas-nfe.destroy')
        ->middleware('permission:estoque,criar');
    Route::resource('estoque/transferencias', App\TransferenciaEstoqueController::class)
        ->except(['edit', 'update']) // fluxo é aprovar/cancelar, não editar
        ->middleware('permission:estoque');
    Route::patch('estoque/transferencias/{transferencia}/aprovar', [App\TransferenciaEstoqueController::class, 'aprovar'])
        ->name('transferencias.aprovar')
        ->middleware('permission:estoque');
    Route::patch('estoque/transferencias/{transferencia}/em-transito', [App\TransferenciaEstoqueController::class, 'emTransito'])
        ->name('transferencias.em-transito')
        ->middleware('permission:estoque');
    Route::patch('estoque/transferencias/{transferencia}/concluir', [App\TransferenciaEstoqueController::class, 'concluir'])
        ->name('transferencias.concluir')
        ->middleware('permission:estoque');
    Route::patch('estoque/transferencias/{transferencia}/cancelar', [App\TransferenciaEstoqueController::class, 'cancelar'])
        ->name('transferencias.cancelar')
        ->middleware('permission:estoque');

    // Peças em poder de terceiros (bonificação que deve voltar)
    // {comodato} casa com $comodato do controller — ver armadilha do binding
    Route::get('estoque/comodatos', [App\ComodatoController::class, 'index'])
        ->name('comodatos.index')
        ->middleware('permission:estoque');
    Route::post('estoque/comodatos/{comodato}/devolver', [App\ComodatoController::class, 'devolver'])
        ->name('comodatos.devolver')
        ->middleware('permission:estoque');
    Route::post('estoque/comodatos/{comodato}/perda', [App\ComodatoController::class, 'baixarPerda'])
        ->name('comodatos.perda')
        ->middleware('permission:estoque');

    /* ------ Financeiro ------ */
    Route::resource('financeiro/contas-receber', App\ContaReceberController::class)
        ->except(['edit', 'update']) // fluxo é baixar/estornar, não editar
        ->parameters(['contas-receber' => 'contaReceber']) // casar com $contaReceber (binding)
        ->middleware('permission:financeiro');
    Route::post('financeiro/contas-receber/{contaReceber}/baixar', [App\ContaReceberController::class, 'baixar'])
        ->name('contas-receber.baixar')
        ->middleware('permission:financeiro');
    Route::resource('financeiro/contas-pagar', App\ContaPagarController::class)
        // editar só vale para conta pendente (o controller recusa a paga: estorne a baixa antes)
        ->parameters(['contas-pagar' => 'contaPagar']) // casar com $contaPagar (binding)
        ->middleware('permission:financeiro');
    Route::post('financeiro/contas-pagar/{contaPagar}/baixar', [App\ContaPagarController::class, 'baixar'])
        ->name('contas-pagar.baixar')
        ->middleware('permission:financeiro');
    Route::post('financeiro/contas-pagar/{contaPagar}/estornar', [App\ContaPagarController::class, 'estornar'])
        ->name('contas-pagar.estornar')
        ->middleware('permission:financeiro');
    /* ------ Folha de pagamento: lança salário, vale, guias e benefícios no Contas a Pagar ------ */
    // permission:financeiro deixa o gerente passar (ele tem "ver"); o controller restringe a dono e financeiro.
    Route::prefix('financeiro/folha')->name('folha.')->middleware('permission:financeiro')->group(function () {
        Route::get('/', [App\FolhaController::class, 'index'])->name('index');
        Route::post('/lancar', [App\FolhaController::class, 'lancar'])->name('lancar');
        Route::get('/funcionarios/{funcionario}', [App\FolhaController::class, 'fichaEdit'])->name('ficha.edit');
        Route::put('/funcionarios/{funcionario}', [App\FolhaController::class, 'fichaUpdate'])->name('ficha.update');
        Route::get('/itens/novo', [App\FolhaController::class, 'itemCreate'])->name('itens.create');
        Route::post('/itens', [App\FolhaController::class, 'itemStore'])->name('itens.store');
        Route::get('/itens/{item}', [App\FolhaController::class, 'itemEdit'])->name('itens.edit');
        Route::put('/itens/{item}', [App\FolhaController::class, 'itemUpdate'])->name('itens.update');
        Route::delete('/itens/{item}', [App\FolhaController::class, 'itemDestroy'])->name('itens.destroy');
    });

    /* ------ Adquirentes (máquinas de cartão: taxas e prazos) ------ */
    Route::prefix('adquirentes')->name('adquirentes.')->middleware('permission:financeiro')->group(function () {
        Route::get('/', [App\AdquirenteController::class, 'index'])->name('index');
        Route::get('/recebiveis', [App\AdquirenteController::class, 'recebiveis'])->name('recebiveis');
        Route::post('/', [App\AdquirenteController::class, 'store'])->name('store')
            ->middleware('permission:financeiro,criar');
        Route::put('/{adquirente}', [App\AdquirenteController::class, 'update'])->name('update')
            ->middleware('permission:financeiro,editar');
        Route::delete('/{adquirente}', [App\AdquirenteController::class, 'destroy'])->name('destroy')
            ->middleware('permission:financeiro,excluir');
    });

    Route::get('/financeiro/fluxo-caixa', [App\FluxoCaixaController::class, 'index'])
        ->name('financeiro.fluxo-caixa')
        ->middleware('permission:financeiro');
    // Fica no Financeiro (e não em Relatórios, aberto a vendedor/caixa) porque mostra salário.
    Route::get('/financeiro/despesas-centro-custo', [App\DespesaCentroCustoController::class, 'index'])
        ->name('financeiro.despesas-centro-custo')
        ->middleware('permission:financeiro');

    /* ------ Contratos / Cobranças Recorrentes ------ */
    Route::resource('contratos', App\ContratoController::class)->middleware(['permission:financeiro', 'plano:contratos']);
    Route::post('contratos/{contrato}/faturar', [App\ContratoController::class, 'faturar'])
        ->name('contratos.faturar')
        ->middleware(['permission:financeiro', 'plano:contratos']);

    /* ------ Boletos ------ */
    Route::prefix('boletos')->name('boletos.')->middleware(['permission:financeiro', 'plano:boletos'])->group(function () {
        Route::get('/', [App\BoletoController::class, 'index'])->name('index');
        Route::get('/{boleto}', [App\BoletoController::class, 'show'])->name('show');
        Route::post('/gerar', [App\BoletoController::class, 'gerar'])->name('gerar');
        Route::post('/carne', [App\BoletoController::class, 'gerarCarne'])->name('carne');
        Route::post('/{boleto}/cancelar', [App\BoletoController::class, 'cancelar'])->name('cancelar');
        Route::post('/{boleto}/baixar', [App\BoletoController::class, 'baixar'])->name('baixar');
    });

    /* ------ Plano de Contas ------ */
    // Antes do resource: cria as contas padrão (pessoal, encargos, benefícios, despesas fixas).
    Route::post('plano-contas/padrao', [App\PlanoContasController::class, 'padrao'])
        ->name('plano-contas.padrao')
        ->middleware('permission:financeiro');
    Route::resource('plano-contas', App\PlanoContasController::class)
        ->except(['show'])
        ->parameters(['plano-contas' => 'planoContas']) // casar com $planoContas (binding)
        ->middleware('permission:financeiro');

    /* ------ Centro de Custos ------ */
    Route::resource('centros-custo', App\CentroCustoController::class)
        ->except(['show'])
        ->middleware('permission:financeiro');

    /* ------ DRE ------ */
    Route::prefix('dre')->name('dre.')->middleware(['permission:financeiro', 'plano:dre'])->group(function () {
        Route::get('/', [App\DreController::class, 'index'])->name('index');
        Route::get('/por-unidade', [App\DreController::class, 'porUnidade'])->name('por-unidade');
        Route::get('/exportar', [App\DreController::class, 'exportar'])->name('exportar');
    });

    /* ------ Comissoes ------ */
    Route::prefix('comissoes')->name('comissoes.')->middleware('permission:vendas')->group(function () {
        Route::get('/', [App\ComissaoController::class, 'index'])->name('index');
        Route::get('/relatorio', [App\ComissaoController::class, 'relatorio'])->name('relatorio');
        // pagar/configurar mexem em dinheiro e percentuais — só financeiro/dono
        Route::post('/pagar', [App\ComissaoController::class, 'pagar'])->name('pagar')
            ->middleware('permission:financeiro,editar');
        Route::get('/configurar', [App\ComissaoController::class, 'configurar'])->name('configurar')
            ->middleware('permission:financeiro,editar');
        Route::post('/configurar', [App\ComissaoController::class, 'salvarConfiguracao'])->name('configurar.store')
            ->middleware('permission:financeiro,editar');
    });

    /* ------ Bancos / Open Finance (17/11/2026): contas ligadas ao banco e conciliação por sugestão ------ */
    Route::prefix('financeiro/bancos')->name('bancos.')->middleware('permission:financeiro')->group(function () {
        Route::get('/', [App\BancoController::class, 'index'])->name('index');
        Route::post('/contas', [App\BancoController::class, 'store'])->name('contas.store');
        Route::post('/contas/{conta}/atualizar', [App\BancoController::class, 'atualizar'])->name('contas.atualizar');
        Route::post('/contas/{conta}/desconectar', [App\BancoController::class, 'desconectar'])->name('contas.desconectar');
        Route::post('/contas/{conta}/cartoes', [App\BancoController::class, 'buscarCartoes'])->name('contas.cartoes');
        Route::post('/cartoes/{cartao}/alternar', [App\BancoController::class, 'alternarCartao'])->name('cartoes.alternar');
        Route::post('/lancamentos/{lancamento}/fatura', [App\BancoController::class, 'marcarFatura'])->name('lancamentos.fatura');
        Route::post('/confirmar-certos', [App\BancoController::class, 'confirmarCertos'])->name('confirmar-certos');
        Route::post('/lancamentos/{lancamento}/confirmar', [App\BancoController::class, 'confirmar'])->name('lancamentos.confirmar');
        Route::post('/lancar-conhecidos', [App\BancoController::class, 'lancarConhecidos'])->name('lancar-conhecidos');
        Route::post('/lancamentos/{lancamento}/lancar', [App\BancoController::class, 'lancar'])->name('lancamentos.lancar');
        Route::post('/lancamentos/{lancamento}/recusar', [App\BancoController::class, 'recusar'])->name('lancamentos.recusar');
        Route::post('/lancamentos/{lancamento}/ignorar', [App\BancoController::class, 'ignorar'])->name('lancamentos.ignorar');
        Route::post('/lancamentos/{lancamento}/desfazer', [App\BancoController::class, 'desfazer'])->name('lancamentos.desfazer');
    });

    /* ------ Conciliação Bancária ------ */
    Route::prefix('conciliacao')->name('conciliacao.')->middleware(['permission:financeiro', 'plano:conciliacao'])->group(function () {
        Route::get('/', [App\ConciliacaoBancariaController::class, 'index'])->name('index');
        Route::get('/create', [App\ConciliacaoBancariaController::class, 'create'])->name('create');
        Route::post('/', [App\ConciliacaoBancariaController::class, 'store'])->name('store');
        Route::get('/{conciliacao}', [App\ConciliacaoBancariaController::class, 'show'])->name('show');
        Route::post('/extrato/{extrato}/conciliar', [App\ConciliacaoBancariaController::class, 'conciliar'])->name('conciliar');
        Route::post('/{conciliacao}/auto', [App\ConciliacaoBancariaController::class, 'conciliarAutomatico'])->name('auto');
        Route::post('/{conciliacao}/finalizar', [App\ConciliacaoBancariaController::class, 'finalizar'])->name('finalizar');
    });

    /* ------ Notas Fiscais ------ */
    Route::prefix('notas-fiscais')->name('notas-fiscais.')->middleware(['permission:notas_fiscais', 'plano:fiscal'])->group(function () {
        Route::get('/', [App\NotaFiscalController::class, 'index'])->name('index');
        Route::get('/emitir-nfse', [App\NotaFiscalController::class, 'emitirNFSeForm'])->name('emitir-nfse');
        Route::post('/emitir-nfse', [App\NotaFiscalController::class, 'emitirNFSe'])->name('emitir-nfse.store');
        Route::get('/inutilizar', [App\NotaFiscalController::class, 'inutilizarForm'])->name('inutilizar');
        Route::post('/inutilizar', [App\NotaFiscalController::class, 'inutilizar'])->name('inutilizar.store');
        Route::post('/emitir-nfe/{venda}', [App\NotaFiscalController::class, 'emitirNFe'])->name('emitir-nfe');
        Route::post('/emitir-nfce/{venda}', [App\NotaFiscalController::class, 'emitirNFCe'])->name('emitir-nfce');
        Route::get('/{notaFiscal}', [App\NotaFiscalController::class, 'show'])->name('show');
        Route::get('/{notaFiscal}/consultar', [App\NotaFiscalController::class, 'consultar'])->name('consultar');
        Route::post('/{notaFiscal}/cancelar', [App\NotaFiscalController::class, 'cancelar'])->name('cancelar');
        Route::post('/{notaFiscal}/carta-correcao', [App\NotaFiscalController::class, 'cartaCorrecao'])->name('carta-correcao');
        Route::post('/{notaFiscal}/ator-interessado', [App\NFeEventoController::class, 'atorInteressado'])->name('ator-interessado');
        Route::post('/{notaFiscal}/insucesso-entrega', [App\NFeEventoController::class, 'insucessoEntrega'])->name('insucesso-entrega');
        Route::get('/{notaFiscal}/xml', [App\NotaFiscalController::class, 'downloadXml'])->name('xml');
        Route::get('/{notaFiscal}/danfe', [App\NotaFiscalController::class, 'downloadDanfe'])->name('danfe');
    });

    /* ------ Configurações da Loja (operacional, por unidade) ------ */
    Route::prefix('configuracoes')->name('configuracoes.')->middleware('permission:configuracoes')->group(function () {
        Route::get('/', [App\ConfiguracaoLojaController::class, 'edit'])->name('edit');
        Route::put('/', [App\ConfiguracaoLojaController::class, 'update'])->name('update');
    });

    // Formas de pagamento (14/11/2026): botões do PDV + selects de faturar e balcão.
    // Da empresa inteira; mora dentro de Configurações, como os estoques.
    /* ------ Loja online (e-commerce) — 14/11/2026 ------
       O controller devolve 404 para empresa sem lojas_online.ativo (chave da plataforma). */
    Route::prefix('loja-online')->name('loja-online.')->middleware('permission:loja_online')->group(function () {
        Route::get('/', [App\LojaOnlineController::class, 'index'])->name('index');
        Route::get('/configuracoes', [App\LojaOnlineController::class, 'configuracoes'])->name('configuracoes');
        Route::put('/configuracoes', [App\LojaOnlineController::class, 'salvarConfiguracoes'])->middleware('permission:loja_online,editar')->name('configuracoes.salvar');
        Route::post('/publicar', [App\LojaOnlineController::class, 'publicar'])->middleware('permission:loja_online,editar')->name('publicar');
        Route::get('/produtos', [App\LojaOnlineController::class, 'produtos'])->name('produtos');
        Route::post('/produtos', [App\LojaOnlineController::class, 'marcarProdutos'])->middleware('permission:loja_online,editar')->name('produtos.marcar');
        // 2ª rodada: promoções (cupons, frete grátis, popup, contatos), avisos por e-mail, políticas e rastreamento
        foreach (['promocoes', 'avisos', 'politicas', 'rastreamento'] as $secaoLoja) {
            Route::get('/' . $secaoLoja, [App\LojaOnlineController::class, $secaoLoja])->name($secaoLoja);
        }
        Route::middleware('permission:loja_online,editar')->group(function () {
            Route::put('/secao/{secao}', [App\LojaOnlineController::class, 'salvarSecao'])->where('secao', 'promocoes|avisos|politicas|rastreamento|vendas')->name('secao.salvar');
            Route::post('/cupons', [App\LojaOnlineController::class, 'criarCupom'])->name('cupons.criar');
            Route::patch('/cupons/{cupom}', [App\LojaOnlineController::class, 'alternarCupom'])->whereNumber('cupom')->name('cupons.alternar');
            Route::delete('/cupons/{cupom}', [App\LojaOnlineController::class, 'excluirCupom'])->whereNumber('cupom')->name('cupons.excluir');
            Route::post('/avisos/testar', [App\LojaOnlineController::class, 'testarAviso'])->middleware('throttle:6,1,lj-teste-email')->name('avisos.testar');
        });
        Route::get('/contatos/exportar', [App\LojaOnlineController::class, 'exportarContatos'])->name('contatos.exportar');
        // 4ª rodada (15/11/2026): pedidos (envio, cancelar, devolver), grade, avaliações, carrinhos e resultados
        Route::get('/pedidos', [App\LojaOnlineGestaoController::class, 'pedidos'])->name('pedidos');
        Route::get('/grade', [App\LojaOnlineGestaoController::class, 'grade'])->name('grade');
        Route::get('/avaliacoes', [App\LojaOnlineGestaoController::class, 'avaliacoes'])->name('avaliacoes');
        Route::get('/carrinhos', [App\LojaOnlineGestaoController::class, 'carrinhos'])->name('carrinhos');
        Route::get('/resultados', [App\LojaOnlineGestaoController::class, 'resultados'])->name('resultados');
        Route::get('/resultados/agora', [App\LojaOnlineGestaoController::class, 'resultadosAgora'])->name('resultados.agora');
        Route::get('/dominio', [App\LojaOnlineGestaoController::class, 'dominio'])->name('dominio');
        // 27/11/2026: categorias da vitrine montadas pelo lojista (nome, ordem, foto e o que vai dentro)
        Route::get('/categorias', [App\LojaOnlineGestaoController::class, 'categorias'])->name('categorias');
        Route::middleware('permission:loja_online,editar')->group(function () {
            Route::post('/categorias', [App\LojaOnlineGestaoController::class, 'salvarCategoria'])->name('categorias.criar');
            Route::put('/categorias/{categoria}', [App\LojaOnlineGestaoController::class, 'salvarCategoria'])->whereNumber('categoria')->name('categorias.salvar');
            Route::patch('/categorias/{categoria}', [App\LojaOnlineGestaoController::class, 'alternarCategoria'])->whereNumber('categoria')->name('categorias.alternar');
            Route::post('/categorias/{categoria}/mover', [App\LojaOnlineGestaoController::class, 'moverCategoria'])->whereNumber('categoria')->name('categorias.mover');
            Route::delete('/categorias/{categoria}', [App\LojaOnlineGestaoController::class, 'excluirCategoria'])->whereNumber('categoria')->name('categorias.excluir');
        });
        // 02/12/2026: lojas físicas no site (quais aparecem, nome, horário, ponto no mapa e retirada em cada uma)
        Route::get('/lojas-fisicas', [App\LojaOnlineGestaoController::class, 'lojasFisicas'])->name('lojas-fisicas');
        Route::middleware('permission:loja_online,editar')->group(function () {
            Route::put('/lojas-fisicas', [App\LojaOnlineGestaoController::class, 'salvarLojasFisicas'])->name('lojas-fisicas.salvar');
            Route::post('/lojas-fisicas/{unidade}/localizar', [App\LojaOnlineGestaoController::class, 'localizarLojaFisica'])->whereNumber('unidade')
                ->middleware('throttle:20,1,lj-localizar')->name('lojas-fisicas.localizar');
        });
        Route::middleware('permission:loja_online,editar')->group(function () {
            Route::post('/dominio', [App\LojaOnlineGestaoController::class, 'salvarDominio'])->name('dominio.salvar');
            Route::post('/dominio/conferir', [App\LojaOnlineGestaoController::class, 'conferirDominio'])->middleware('throttle:12,1,lj-dominio')->name('dominio.conferir');
            Route::post('/dominio/tirar', [App\LojaOnlineGestaoController::class, 'tirarDominio'])->name('dominio.tirar');
            Route::post('/pedidos/{pedido}/envio', [App\LojaOnlineGestaoController::class, 'informarEnvio'])->whereNumber('pedido')->name('pedidos.envio');
            Route::post('/pedidos/{pedido}/cancelar', [App\LojaOnlineGestaoController::class, 'cancelarPedido'])->whereNumber('pedido')->name('pedidos.cancelar');
            Route::post('/pedidos/{pedido}/devolver', [App\LojaOnlineGestaoController::class, 'devolverPedido'])->whereNumber('pedido')->name('pedidos.devolver');
            Route::post('/grade/gerar', [App\LojaOnlineGestaoController::class, 'gerarGrade'])->name('grade.gerar');
            Route::post('/grade/juntar', [App\LojaOnlineGestaoController::class, 'juntarGrade'])->name('grade.juntar');
            Route::post('/grade/tirar', [App\LojaOnlineGestaoController::class, 'tirarGrade'])->name('grade.tirar');
            Route::post('/avaliacoes/{avaliacao}', [App\LojaOnlineGestaoController::class, 'moderarAvaliacao'])->whereNumber('avaliacao')->name('avaliacoes.moderar');
        });
        Route::get('/editor', [App\LojaOnlineController::class, 'editor'])->name('editor');
        Route::middleware('permission:loja_online,editar')->group(function () {
            Route::post('/editor/rascunho', [App\LojaOnlineController::class, 'salvarRascunho'])->name('editor.rascunho');
            Route::post('/editor/modelo', [App\LojaOnlineController::class, 'aplicarModelo'])->name('editor.modelo');
            Route::post('/editor/publicar', [App\LojaOnlineController::class, 'publicarRascunho'])->name('editor.publicar');
            Route::post('/editor/descartar', [App\LojaOnlineController::class, 'descartarRascunho'])->name('editor.descartar');
            Route::post('/editor/imagem', [App\LojaOnlineController::class, 'enviarImagem'])->name('editor.imagem');
        });
    });

    Route::prefix('configuracoes/formas-pagamento')->name('formas-pagamento.')->middleware('permission:configuracoes')->group(function () {
        Route::get('/', [App\FormaPagamentoController::class, 'index'])->name('index');
        Route::put('/', [App\FormaPagamentoController::class, 'update'])->middleware('permission:configuracoes,editar')->name('update');
        Route::post('/restaurar', [App\FormaPagamentoController::class, 'restaurar'])->middleware('permission:configuracoes,editar')->name('restaurar');
    });

    /* ------ Pagamento e entrega (16/11/2026): o lojista liga as próprias contas ------
       PIX Sicredi, Asaas, InfinitePay, Melhor Envio e Uber Direct. Mesmo recorte dos
       tokens (dono/admin): são credenciais da empresa inteira. A gravação é a dos
       controllers de Admin — ver App\PagamentoEntregaController. */
    Route::prefix('configuracoes/pagamento-entrega')->name('pagamento-entrega.')->middleware('permission:integracoes')->group(function () {
        Route::get('/', [App\PagamentoEntregaController::class, 'index'])->name('index');
        Route::post('/{provedor}/{acao}', [App\PagamentoEntregaController::class, 'acao'])
            ->where(['provedor' => '[a-z-]+', 'acao' => '[a-z]+'])
            ->middleware('permission:integracoes,editar')->name('acao');
    });

    /* ------ Integrações (tokens da API — Gersen) ------ */
    // {token} casa com $token do controller (armadilha do route model binding)
    // Módulo 'integracoes' (não 'configuracoes'): o token lê a empresa inteira,
    // todas as lojas, fora do escopo de unidade — fica com admin/dono (02/09/2026).
    Route::prefix('configuracoes/integracao')->name('integracao.')->middleware('permission:integracoes')->group(function () {
        Route::get('/', [App\IntegracaoTokenController::class, 'index'])->name('index');
        Route::post('/', [App\IntegracaoTokenController::class, 'store'])->name('store');
        Route::post('/{token}/revogar', [App\IntegracaoTokenController::class, 'revogar'])->name('revogar');
    });

    // Estoques da loja (salão, depósito, avaria) — mora dentro de Configurações,
    // não vira item de menu: loja com um estoque só não precisa saber que existe.
    Route::prefix('configuracoes/estoques')->name('estoques.')->middleware('permission:configuracoes')->group(function () {
        Route::get('/', [App\EstoqueController::class, 'index'])->name('index');
        Route::get('/novo', [App\EstoqueController::class, 'create'])->name('create');
        Route::post('/', [App\EstoqueController::class, 'store'])->name('store');
        Route::get('/{estoque}/editar', [App\EstoqueController::class, 'edit'])->name('edit');
        Route::put('/{estoque}', [App\EstoqueController::class, 'update'])->name('update');
        Route::post('/{estoque}/inativar', [App\EstoqueController::class, 'inativar'])->name('inativar');
    });

    /* ------ Configuração Fiscal ------ */
    // Módulo 'configuracoes_fiscais' (não 'configuracoes'): certificado A1, token
    // da Focus, CSC, série e regime — admin/dono só (02/09/2026).
    Route::prefix('configuracao-fiscal')->name('configuracao-fiscal.')->middleware(['permission:configuracoes_fiscais', 'plano:fiscal'])->group(function () {
        Route::get('/', [App\ConfiguracaoFiscalController::class, 'edit'])->name('edit');
        Route::put('/', [App\ConfiguracaoFiscalController::class, 'update'])->name('update');
        Route::post('/testar', [App\ConfiguracaoFiscalController::class, 'testarConexao'])->name('testar');
        Route::post('/certificado', [App\ConfiguracaoFiscalController::class, 'uploadCertificado'])->name('certificado');
        Route::get('/sefaz-status', [App\ConfiguracaoFiscalController::class, 'statusSefaz'])->name('sefaz-status');
        Route::put('/regime', [App\ConfiguracaoFiscalController::class, 'atualizarRegime'])->name('regime');
    });
    // Liga/desliga a emissão da loja atual (07/12/2026): ação 'ligar' — o gerente tem só esta.
    // Fora do grupo de propósito: o grupo deriva 'editar' do PUT e barraria o gerente.
    Route::put('configuracao-fiscal/emissao', [App\ConfiguracaoFiscalController::class, 'alternarEmissao'])
        ->middleware(['permission:configuracoes_fiscais,ligar', 'plano:fiscal'])
        ->name('configuracao-fiscal.emissao');

    /* ------ NFes Recebidas (Manifestação do Destinatário) ------ */
    Route::prefix('nfes-recebidas')->name('nfes-recebidas.')
        ->middleware(['permission:notas_fiscais', 'plano:fiscal'])
        ->group(function () {
            Route::get('/', [App\NFeRecebidaController::class, 'index'])->name('index');
            Route::post('/sincronizar', [App\NFeRecebidaController::class, 'sincronizar'])->name('sincronizar');
            Route::post('/{nfeRecebida}/manifestar', [App\NFeRecebidaController::class, 'manifestar'])->name('manifestar');
        });

    /* ------ NFSes Recebidas (tomadas — serviços contratados) ------ */
    Route::prefix('nfses-recebidas')->name('nfses-recebidas.')
        ->middleware(['permission:notas_fiscais', 'plano:fiscal'])
        ->group(function () {
            Route::get('/', [App\NFSeRecebidaController::class, 'index'])->name('index');
            Route::post('/sincronizar', [App\NFSeRecebidaController::class, 'sincronizar'])->name('sincronizar');
            Route::get('/{nfseRecebida}', [App\NFSeRecebidaController::class, 'show'])->name('show');
        });

    /* ------ Emails bloqueados (Focus — bounces fiscais) ------ */
    Route::prefix('emails-bloqueados')->name('emails-bloqueados.')
        ->middleware(['permission:notas_fiscais', 'plano:fiscal'])
        ->group(function () {
            Route::get('/', [App\EmailsBloqueadosController::class, 'index'])->name('index');
            Route::delete('/{email}', [App\EmailsBloqueadosController::class, 'desbloquear'])->name('desbloquear');
        });

    /* ------ Backups XML (mensais) ------ */
    Route::prefix('backups-xml')->name('backups-xml.')
        ->middleware(['permission:notas_fiscais', 'plano:fiscal'])
        ->group(function () {
            Route::get('/', [App\BackupsXmlController::class, 'index'])->name('index');
            Route::post('/gerar', [App\BackupsXmlController::class, 'gerar'])->name('gerar');
            // Serve o zip do NOSSO storage (pacote montado localmente — o
            // /v2/backups da Focus não existe; ver BackupXmlService).
            Route::get('/download/{mes}', [App\BackupsXmlController::class, 'download'])->name('download');
        });

    /* ------ Relatorios ------ */
    Route::prefix('relatorios')->name('relatorios.')->middleware('permission:relatorios')->group(function () {
        Route::get('/vendas', [App\RelatorioController::class, 'vendas'])->name('vendas');
        // Produtos vendidos (06/11/2026): item a item, forma de pagamento, loja da venda e de saída
        Route::get('/produtos', [App\RelatorioController::class, 'produtos'])->name('produtos');
        Route::get('/estoque', [App\RelatorioController::class, 'estoque'])->name('estoque');
        // Entradas e saídas do estoque por período (13/11/2026). Relatórios é aberto a
        // caixa e financeiro; este só abre para quem já vê o módulo Estoque.
        Route::get('/movimentacoes-estoque', [App\RelatorioController::class, 'movimentacoesEstoque'])
            ->name('movimentacoes-estoque')->middleware('permission:estoque');
        // Folha de contagem física — sem o saldo do sistema, de propósito
        Route::get('/estoque-cego', [App\RelatorioController::class, 'estoqueCego'])->name('estoque-cego');
        Route::get('/financeiro', [App\RelatorioController::class, 'financeiro'])->name('financeiro');
    });

    /* ------ Auditoria (Dono/Admin) ------ */
    Route::get('/auditoria', [App\AuditoriaController::class, 'index'])
        ->name('auditoria.index')
        ->middleware('permission:auditoria');

    /* ------ Multilojas (Dono/Admin/Gerente — gerente vê só as lojas vinculadas) ------ */
    Route::prefix('multilojas')->name('multilojas.')->middleware(['plano:multilojas', 'permission:multilojas'])->group(function () {
        Route::get('/', [App\MultilojaController::class, 'index'])->name('index');
        Route::get('/comparar', [App\MultilojaController::class, 'comparar'])->name('comparar');
        Route::get('/estoque', [App\MultilojaController::class, 'estoque'])->name('estoque');
        // POST derivaria 'criar' pelo verbo; o ajuste é edição de saldo, não criação
        Route::post('/estoque/ajustar', [App\MultilojaController::class, 'ajustarEstoque'])
            ->middleware('permission:multilojas,editar')->name('estoque.ajustar');
    });

    /* ------ Fiscal — Dashboard ------ */
    Route::get('/fiscal/dashboard', [App\DashboardFiscalController::class, 'index'])
        ->middleware(['permission:notas_fiscais', 'plano:fiscal'])
        ->name('fiscal.dashboard');

    /* ------ Fiscal — ICMS ST Calculator (AJAX) ------ */
    Route::get('/fiscal/calcular-st', function (Request $request) {
        $request->validate([
            'uf_origem'  => ['required', 'string', 'size:2'],
            'uf_destino' => ['required', 'string', 'size:2'],
            'valor'      => ['required', 'numeric', 'min:0'],
        ]);

        $result = \App\Services\ICMSCalculator::calcular(
            $request->uf_origem,
            $request->uf_destino,
            (float) $request->valor,
            $request->mva,
        );

        return response()->json($result);
    })->name('fiscal.calcular-st');

    Route::get('/fiscal/tabela-st/{uf}', function (string $uf) {
        $tabela = \App\Services\ICMSCalculator::tabelaPorEstado(strtoupper($uf));

        return response()->json($tabela);
    })->name('fiscal.tabela-st');

    /* ------ Notificacoes ------ */
    Route::prefix('notificacoes')->name('notificacoes.')->group(function () {
        Route::get('/', [App\NotificacaoController::class, 'index'])->name('index');
        Route::post('/{notificacao}/lida', [App\NotificacaoController::class, 'marcarLida'])->name('lida');
        Route::post('/todas-lidas', [App\NotificacaoController::class, 'marcarTodasLidas'])->name('todas-lidas');
        Route::get('/contar', [App\NotificacaoController::class, 'contar'])->name('contar');
    });

    /* ------ Dismiss Wizard ------ */
    Route::post('/dismiss-wizard', function () {
        session(['wizard_dismissed' => true]);
        return response()->json(['ok' => true]);
    })->name('dismiss-wizard');

    /* ------ Search API (autocomplete) ------ */
    Route::prefix('search')->name('search.')->group(function () {
        Route::get('/clientes', [App\SearchController::class, 'clientes'])->name('clientes');
        Route::get('/produtos', [App\SearchController::class, 'produtos'])->name('produtos');
        Route::get('/servicos', [App\SearchController::class, 'servicos'])->name('servicos');
        Route::get('/fornecedores', [App\SearchController::class, 'fornecedores'])->name('fornecedores');
        Route::get('/vendedores', [App\SearchController::class, 'vendedores'])->name('vendedores');
        Route::get('/global', [App\SearchController::class, 'global'])->name('global');
    });

    /* ------ Autocomplete via Focus NFe (NCM/CFOP/CNAE/Municípios/CNPJ) ------ */
    Route::prefix('focus-autocomplete')->name('focus-autocomplete.')->group(function () {
        Route::get('/ncm',               [App\FocusAutocompleteController::class, 'ncm'])->name('ncm');
        Route::get('/cfop',              [App\FocusAutocompleteController::class, 'cfop'])->name('cfop');
        Route::get('/cnae',              [App\FocusAutocompleteController::class, 'cnae'])->name('cnae');
        Route::get('/municipios/{uf}',   [App\FocusAutocompleteController::class, 'municipios'])->name('municipios');
        Route::get('/cnpj/{cnpj}',       [App\FocusAutocompleteController::class, 'cnpj'])->name('cnpj');
    });

    /* ------ Exportacao CSV ------ */
    Route::prefix('export')->name('export.')->group(function () {
        Route::get('/clientes', [App\ExportController::class, 'clientes'])->name('clientes')
            ->middleware('permission:clientes');
        Route::get('/produtos', [App\ExportController::class, 'produtos'])->name('produtos')
            ->middleware('permission:produtos');
        Route::get('/fornecedores', [App\ExportController::class, 'fornecedores'])->name('fornecedores')
            ->middleware('permission:produtos');
        Route::get('/vendas', [App\ExportController::class, 'vendas'])->name('vendas')
            ->middleware('permission:vendas');
        Route::get('/contas-receber', [App\ExportController::class, 'contasReceber'])->name('contas-receber')
            ->middleware('permission:financeiro');
        Route::get('/contas-pagar', [App\ExportController::class, 'contasPagar'])->name('contas-pagar')
            ->middleware('permission:financeiro');
    });

    /* ------ Ordens de Servico ------ */
    Route::resource('ordens-servico', App\OrdemServicoController::class)
        ->parameters(['ordens-servico' => 'ordemServico']) // casar com $ordemServico (binding)
        ->middleware(['permission:vendas', 'plano:os']);
    Route::post('ordens-servico/{ordemServico}/status', [App\OrdemServicoController::class, 'updateStatus'])
        ->name('ordens-servico.update-status')
        ->middleware(['permission:vendas', 'plano:os']);
    Route::post('ordens-servico/{ordemServico}/converter-venda', [App\OrdemServicoController::class, 'converterEmVenda'])
        ->name('ordens-servico.converter-venda')
        ->middleware(['permission:vendas', 'plano:os']);
});

/* ------------------------------------------------------------------ */
/*  API de Integração v1 (somente leitura — Gersen)                    */
/* ------------------------------------------------------------------ */

// Autenticação por token Bearer gerado no /admin (aba Integração da empresa).
// O middleware entra POR CLASSE, sem alias: alias novo mora no bootstrap/app.php
// e bootstrap/ só chega em produção com rebuild da imagem (armadilha 46).
Route::prefix('api/integracao/v1')->name('api.integracao.')
    ->middleware([\App\Http\Middleware\ForceJsonForIntegracaoApi::class, \App\Http\Middleware\IntegracaoApiToken::class, 'throttle:300,1'])
    ->group(function () {
        Route::get('/ping', [\App\Http\Controllers\Api\IntegracaoGersenController::class, 'ping'])->name('ping');
        Route::get('/lojas', [\App\Http\Controllers\Api\IntegracaoGersenController::class, 'lojas'])->name('lojas');
        Route::get('/vendedores', [\App\Http\Controllers\Api\IntegracaoGersenController::class, 'vendedores'])->name('vendedores');
        Route::get('/situacoes', [\App\Http\Controllers\Api\IntegracaoGersenController::class, 'situacoes'])->name('situacoes');
        Route::get('/canais', [\App\Http\Controllers\Api\IntegracaoGersenController::class, 'canais'])->name('canais'); // 05/09: presencial|whatsapp|online
        Route::get('/vendas', [\App\Http\Controllers\Api\IntegracaoGersenController::class, 'vendas'])->name('vendas');

        // Agente IA (app.ia365) — exige módulo ativo na empresa do token
        // (exceto /agente/ativar, que é quem liga o módulo).
        // POST /pedidos é a única escrita de negócio: pedido RASCUNHO, humano confirma.
        Route::post('/agente/ativar', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'ativarAgente'])->name('agente.ativar');
        // 08/09/2026: o que a empresa tem ligado (gateways utilizáveis + agente ativo + lojas) —
        // a plataforma lê isto para ativar ferramentas/treinamento do agente. Leitura pura, sem gate.
        Route::get('/capacidades', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'capacidades'])->name('capacidades');
        Route::post('/produtos/buscar', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'buscarProdutos'])->name('produtos.buscar');
        Route::get('/produtos/{id}', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'produto'])->whereNumber('id')->name('produtos.show');
        Route::get('/produtos/{id}/estoque', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'estoqueProduto'])->whereNumber('id')->name('produtos.estoque');
        Route::get('/pedidos', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'pedidos'])->name('pedidos.index');
        Route::get('/pedidos/resumo', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'resumoPedidos'])->name('pedidos.resumo');
        Route::get('/dashboard', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'dashboard'])->name('dashboard');
        Route::get('/pedidos/{id}', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'pedido'])->whereNumber('id')->name('pedidos.show');
        Route::post('/pedidos', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'criarPedido'])->name('pedidos.store');
        Route::post('/pedidos/{id}/pix', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'pixPedido'])->whereNumber('id')->name('pedidos.pix');
        // 25/09/2026: link de cartão do pedido (2ª via) no provedor em uso — Asaas ou InfinitePay.
        Route::post('/pedidos/{id}/cartao', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'cartaoPedido'])->whereNumber('id')->name('pedidos.cartao');
        Route::post('/entrega/cotar', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'cotarEntrega'])->name('entrega.cotar');
        // Venda humana pelo app.ia365 (05/09/2026): o atendente opera o pedido
        // pelo painel do CRM — transições espelham PedidoController::updateStatus.
        Route::post('/pedidos/{id}/verificar-pagamento', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'verificarPagamento'])->whereNumber('id')->name('pedidos.verificar-pagamento');
        Route::post('/pedidos/{id}/confirmar-pagamento', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'confirmarPagamento'])->whereNumber('id')->name('pedidos.confirmar-pagamento');
        Route::post('/pedidos/{id}/cancelar', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'cancelarPedido'])->whereNumber('id')->name('pedidos.cancelar');
        Route::post('/pedidos/{id}/entregue', [\App\Http\Controllers\Api\IntegracaoAgenteController::class, 'marcarEntregue'])->whereNumber('id')->name('pedidos.entregue');
    });

/* ------------------------------------------------------------------ */
/*  Porta Gersen — login único (11/12/2026)                            */
/* ------------------------------------------------------------------ */

// O Gersen (app.gersen.com.br) é a tela de entrada: o SERVIDOR dele confere
// e-mail+senha aqui e pede um bilhete de 60 s; o navegador chega em
// /entrar-gersen com o bilhete e o ERP abre a sessão da própria pessoa.
// Sem PORTA_GERSEN_SECRET no .env as três rotas respondem 404.
// As duas de servidor: segredo no cabeçalho X-Porta-Secret, sem sessão e sem
// CSRF — tirados NA ROTA (withoutMiddleware) e middleware POR CLASSE, porque
// bootstrap/app.php só chega em produção com rebuild da imagem (armadilhas 46 e 50).
// Ver docs.md "Porta Gersen (login único)".
Route::prefix('api/porta-gersen')->name('api.porta-gersen.')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->middleware([\App\Http\Middleware\ForceJsonForIntegracaoApi::class, \App\Http\Middleware\PortaGersenSecret::class])
    ->group(function () {
        Route::post('/verificar', [\App\Http\Controllers\PortaGersenController::class, 'verificar'])->name('verificar');
        Route::post('/bilhete', [\App\Http\Controllers\PortaGersenController::class, 'bilhete'])->name('bilhete');
    });
Route::get('/entrar-gersen', [\App\Http\Controllers\PortaGersenController::class, 'entrar'])
    ->middleware('throttle:60,1,porta-gersen')->name('porta-gersen.entrar');

/* ------------------------------------------------------------------ */
/*  App de vendas na maquininha Stone — POS v1 (28/10/2026)           */
/* ------------------------------------------------------------------ */

// Mora sob api/integracao/* para herdar a isenção de CSRF sem tocar no
// bootstrap/ (armadilha 46); middleware POR CLASSE pelo mesmo motivo. Sem a
// sessão de navegador: o PosApiToken cria uma sessão em memória por request
// com empresa/loja/caixa do token do operador. Ver docs.md "App POS Stone".
Route::prefix('api/integracao/pos/v1')->name('api.pos.')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->middleware([\App\Http\Middleware\ForceJsonForIntegracaoApi::class])
    ->group(function () {
        // Limitadores nomeados em AppServiceProvider (por aparelho / por e-mail+IP).
        Route::post('/auth/login', [\App\Http\Controllers\Api\Pos\PosAuthController::class, 'login'])
            ->middleware('throttle:pos-login')->name('login');

        // Sem loja ainda escolhida (operador com várias lojas)
        Route::middleware([\App\Http\Middleware\PosApiToken::class . ':nao', 'throttle:pos'])->group(function () {
            Route::post('/auth/loja', [\App\Http\Controllers\Api\Pos\PosAuthController::class, 'escolherLoja'])->name('loja');
            Route::post('/auth/logout', [\App\Http\Controllers\Api\Pos\PosAuthController::class, 'logout'])->name('logout');
        });

        Route::middleware([\App\Http\Middleware\PosApiToken::class, 'throttle:pos'])->group(function () {
            Route::get('/me', [\App\Http\Controllers\Api\Pos\PosAuthController::class, 'me'])->name('me');

            Route::get('/produtos', [\App\Http\Controllers\Api\Pos\PosCatalogoController::class, 'produtos'])->name('produtos');
            Route::get('/produtos/{id}', [\App\Http\Controllers\Api\Pos\PosCatalogoController::class, 'produto'])->whereNumber('id')->name('produtos.show');
            Route::get('/categorias', [\App\Http\Controllers\Api\Pos\PosCatalogoController::class, 'categorias'])->name('categorias');
            Route::get('/clientes', [\App\Http\Controllers\Api\Pos\PosCatalogoController::class, 'clientes'])->name('clientes');
            Route::post('/clientes', [\App\Http\Controllers\Api\Pos\PosCatalogoController::class, 'criarCliente'])->name('clientes.store');

            Route::get('/caixa', [\App\Http\Controllers\Api\Pos\PosCaixaController::class, 'atual'])->name('caixa');
            Route::post('/caixa/abrir', [\App\Http\Controllers\Api\Pos\PosCaixaController::class, 'abrir'])->name('caixa.abrir');
            Route::post('/caixa/fechar', [\App\Http\Controllers\Api\Pos\PosCaixaController::class, 'fechar'])->name('caixa.fechar');
            Route::post('/caixa/sangria', [\App\Http\Controllers\Api\Pos\PosCaixaController::class, 'sangria'])->name('caixa.sangria');
            Route::post('/caixa/suprimento', [\App\Http\Controllers\Api\Pos\PosCaixaController::class, 'suprimento'])->name('caixa.suprimento');
            Route::get('/caixa/{id}/comprovante', [\App\Http\Controllers\Api\Pos\PosEventoController::class, 'comprovanteCaixa'])->whereNumber('id')->name('caixa.comprovante');

            Route::post('/vendas/cotar', [\App\Http\Controllers\Api\Pos\PosVendaController::class, 'cotar'])->name('vendas.cotar');
            Route::post('/vendas', [\App\Http\Controllers\Api\Pos\PosVendaController::class, 'registrar'])->name('vendas.store');
            Route::get('/vendas', [\App\Http\Controllers\Api\Pos\PosVendaController::class, 'listar'])->name('vendas');
            Route::get('/vendas/{id}', [\App\Http\Controllers\Api\Pos\PosVendaController::class, 'mostrar'])->whereNumber('id')->name('vendas.show');
            Route::post('/vendas/{id}/cancelamento/validar', [\App\Http\Controllers\Api\Pos\PosVendaController::class, 'validarCancelamento'])->whereNumber('id')->name('vendas.cancelamento.validar');
            Route::post('/vendas/{id}/cancelar', [\App\Http\Controllers\Api\Pos\PosVendaController::class, 'cancelar'])->whereNumber('id')->name('vendas.cancelar');

            Route::post('/pedidos', [\App\Http\Controllers\Api\Pos\PosPedidoController::class, 'criar'])->name('pedidos.store');
            Route::get('/pedidos', [\App\Http\Controllers\Api\Pos\PosPedidoController::class, 'listar'])->name('pedidos');
            Route::get('/pedidos/{id}', [\App\Http\Controllers\Api\Pos\PosPedidoController::class, 'mostrar'])->whereNumber('id')->name('pedidos.show');
            Route::post('/pedidos/{id}/faturar', [\App\Http\Controllers\Api\Pos\PosPedidoController::class, 'faturar'])->whereNumber('id')->name('pedidos.faturar');
            Route::post('/pedidos/{id}/cancelar', [\App\Http\Controllers\Api\Pos\PosPedidoController::class, 'cancelar'])->whereNumber('id')->name('pedidos.cancelar');

            Route::post('/eventos', [\App\Http\Controllers\Api\Pos\PosEventoController::class, 'registrar'])->name('eventos');
        });
    });

// Retorno do OAuth do Melhor Envio (05/09/2026) — GET, UMA URL para todas as empresas
// (é a URL do app IA365 cadastrada no painel do Melhor Envio); o `state` cifrado diz a empresa.
Route::get('/integracao/melhor-envio/callback', [\App\Http\Controllers\Integracao\MelhorEnvioCallbackController::class, 'callback'])
    ->name('integracao.melhor-envio.callback');

// caixa.ia365 → ERP (16/11/2026): a cobrança da plataforma nasce e é baixada lá;
// aqui chega o espelho. Segredo próprio (CAIXA_IA365_TOKEN), sob api/integracao/*
// para ficar fora do CSRF sem mexer em bootstrap/.
Route::prefix('api/integracao/v1/plataforma/caixa')->middleware([\App\Http\Middleware\ForceJsonForIntegracaoApi::class, 'throttle:240,1'])->group(function () {
    Route::get('/empresas', [\App\Http\Controllers\Integracao\CaixaIa365Controller::class, 'empresas']);
    Route::post('/vinculo', [\App\Http\Controllers\Integracao\CaixaIa365Controller::class, 'vinculo']);
    Route::post('/fatura', [\App\Http\Controllers\Integracao\CaixaIa365Controller::class, 'fatura']);
    Route::post('/conferir', [\App\Http\Controllers\Integracao\CaixaIa365Controller::class, 'conferir']);
});

// Webhook PIX Sicredi — SEM Bearer (o PSP chama), mas sob api/integracao/*
// para herdar a isenção de CSRF sem tocar no bootstrap/ (armadilha 46).
// O Sicredi registra {url} e entrega em {url}/pix — aceitamos os dois.
Route::post('/api/integracao/v1/webhooks/sicredi', [\App\Http\Controllers\Webhook\SicrediPixWebhookController::class, 'handle'])
    ->name('webhooks.sicredi');
Route::post('/api/integracao/v1/webhooks/sicredi/pix', [\App\Http\Controllers\Webhook\SicrediPixWebhookController::class, 'handle'])
    ->name('webhooks.sicredi.pix');

// Webhook Asaas (cartão do pedido do agente) — SEM Bearer (o Asaas chama),
// autenticado pelo asaas-access-token do gateway; sob api/integracao/* p/
// herdar a isenção de CSRF (mesma razão do Sicredi acima).
Route::post('/api/integracao/v1/webhooks/asaas', [\App\Http\Controllers\Webhook\AsaasWebhookController::class, 'handle'])
    ->name('webhooks.asaas');

// Webhook InfinitePay da PLATAFORMA (20/11/2026) — fatura do sistema paga no cartão. SEM Bearer:
// o token da plataforma vai no caminho e o aviso é reconfirmado em payment_check.
Route::post('/api/integracao/v1/webhooks/infinitepay-plataforma/{token}', [\App\Http\Controllers\Webhook\InfinitePayPlataformaWebhookController::class, 'handle'])
    ->middleware('throttle:120,1')->name('webhooks.infinitepay-plataforma');

// Webhook InfinitePay (25/09/2026) — SEM Bearer; o token da empresa vai no
// caminho e todo aviso é reconfirmado em payment_check (o aviso não é assinado).
Route::post('/api/integracao/v1/webhooks/infinitepay/{token}', [\App\Http\Controllers\Webhook\InfinitePayWebhookController::class, 'handle'])
    ->where('token', '[A-Za-z0-9]{20,80}')
    ->name('webhooks.infinitepay');

/* ------------------------------------------------------------------ */
/*  Webhooks (sem autenticação)                                        */
/* ------------------------------------------------------------------ */

Route::post('/webhooks/focusnfe', [\App\Http\Controllers\Webhook\FocusNFeWebhookController::class, 'handle'])
    ->name('webhooks.focusnfe');
