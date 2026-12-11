# ERP Comercial SaaS — Guia para Agentes
## Visão Geral
Sistema ERP SaaS multi-tenant para micro/pequenas/médias empresas. Admin (IA365) gerencia a plataforma. Cada empresa tem múltiplas unidades com estoque, caixa e fiscal independentes. Integração fiscal completa via Focus NFe (NFC-e, NF-e, NFS-e + CC-e + manifestação do destinatário). Substituição tributária interestadual.

## Stack
Laravel 12 (PHP 8.4) | Blade + Bootstrap 5.3 (CDN) + Bootstrap Icons | MySQL 8.0 | Redis | Docker (app, mysql, redis, nginx) | Focus NFe (REST) | Chart.js | JsBarcode | spatie/laravel-activitylog
- Chart.js **não** está no layout: a view que usa gráfico carrega o `<script>` do CDN dentro do seu `@push('scripts')` (ver `app/dashboard.blade.php`). Não há npm/Vite: as views usam só assets estáticos em `public/` e CDN.

## Estado Atual
- **17/11/2026 — `main` = GitHub = produção** com a unificada: maquininha Stone (`api/integracao/pos/v1`, aberta a toda empresa ativa), cafeteria, grade, loja online, cobrança pelo caixa.ia365 e Open Finance. **Loja online e Open Finance desligados para todos** (`lojas_online` vazia; `empresas.open_finance_ocultar` nasce `true`; chaves da Tecnospeed de produção no `.env`). O site novo subiu em 20/11 (linha abaixo). Detalhe em docs.md "Unificada em produção (17/11/2026)".
- **20/11/2026 — branch `site-autocontratacao-20nov`, EM PRODUÇÃO 11:23 BRT com a chave DESLIGADA; `main` = GitHub = produção:** site novo (`site.redes`) como página inicial + autocontratação com teste grátis (`/teste-gratis`, `TesteGratisController`, `App\Services\Plataforma\ContratacaoSite`). UMA chave em Admin → Planos (`site_contratacao_ativa`, nasce desligada): desligada = site sem preço ("Sob consulta") e cadastro fechado. Empresa que veio do site (`empresas.origem_cadastro='site'`) tem o sistema inteiro bloqueado quando o teste vence e os limites de usuários/produtos cobrados; as demais não mudam. O aviso de cada cadastro novo vai para a lista de e-mails de Admin → Planos (`ContratacaoSite::emailsAviso()`; incluir/remover; vazia = remetente do sistema). Ver docs.md, seção própria (inclui a conferência dos planos e a situação ao fim de 20/11).
- **20/11/2026 — branch `produto-duplo-envio-20nov`, EM PRODUÇÃO 13:32 BRT; `main` = GitHub = produção:** formulário POST não aceita segundo envio (`ERP.initEnvioUnico` no `erp-core.js`), `ERP.moneyToDecimal` não multiplica valor já convertido e `ProdutoController::store` recusa o mesmo nome do mesmo usuário em 10 s. Era o cadastro de produto duplicando com preço 100× a cada toque no Salvar (chamados da Stilo Vinte). Ver docs.md, seção própria e armadilha 118.
- **20/11/2026 — branches `assinatura-site-20nov` + `treinamento-loja-telas-20nov`, EM PRODUÇÃO 18:22–18:34 BRT; `main` = GitHub = produção:** treinamento por seção (`treinamentos.secao`, curso da Loja online, `treinamento:importar`), padrões novos no `erp.css` (`.erp-acoes`, `.btn-toque`, `.erp-opcao`, `.erp-linha`) e assinatura pelo sistema para empresa que veio do site — tela `/app/assinatura` (PIX, boleto, cartão), regra em `App\Services\Plataforma\AssinaturaSite`. A cobrança nasce no caixa.ia365 (`CAIXA_IA365_URL` + `CAIXA_IA365_TOKEN`; o ERP chama `/api/erp/maquina/*` de lá); cartão = link avulso da InfinitePay por fatura (a InfinitePay não tem débito automático), baixa só com `payment_check`. Bloqueio: teste vencido sem assinar, ou fatura vencida além da tolerância de Admin → Planos. Empresas criadas pelo admin não mudam. Ver docs.md, seção própria.
- **30/11/2026 — branch `nota-devolucao-compra-30nov` (no GitHub), EM PRODUÇÃO 14:03 BRT; `main` = GitHub = produção:** NF-e de devolução de compra ao fornecedor a partir da devolução da entrada de NF-e (`App\Services\EntradaNFe\NotaDevolucaoCompra`, lê o XML da compra; finalidade 4, ou 1 para bonificação 5949/6949; CSOSN 900 no Simples; IPI em `valor_ipi_devolvido`). Estorno da devolução travado com nota autorizada. Envio sem resposta da Focus fica pendente (`SEM_RESPOSTA`) e a consulta pela referência decide; a nota que fecha o item leva o resto dos centavos; uma emissão por vez (`Cache::lock`). Casos autorizados na homologação da Focus com XMLs da DK (inclusive a entrada 12 inteira e notas de fechamento). Ver docs.md, seção própria e armadilhas 127–132.
- **01/12/2026 — branch `cancelar-venda-antiga-01dez`, EM PRODUÇÃO 10:41 BRT; `main` = GitHub = produção (a branch também trouxe para o git 5 arquivos que estavam só em produção):** dono e gerente cancelam venda de caixa já fechado sem abrir caixa — o estorno fica no caixa do dia da venda marcado `movimentacoes_caixa.apos_fechamento` (abate o vendido, não mexe na gaveta nem no fechamento gravado); dinheiro em espécie só sai de um caixa aberto se quem cancela disser que está devolvendo agora. Motivo obrigatório (`vendas.cancelada_em/cancelada_por/cancelamento_motivo`), comissão pendente cancelada junto, parcela de crediário já recebida bloqueia, gerente até 30 dias (dono sem limite). Regra única em `App\Services\VendaCancelamentoService`; a janela fica em `vendas/show`. Ver docs.md, seção própria e armadilhas 134–137.
- **07/12/2026 — branch `serie-focus-07dez`, EM PRODUÇÃO 20:16 BRT; `main` = GitHub = produção:** série e próximo número de NF-e/NFC-e são do **cadastro da empresa na Focus, por CNPJ** (o envio da nota não leva `serie`). A tela Fiscal → Configuração lê e mostra o que vale na Focus e, ao salvar, grava só o que a pessoa mudou e copia a série para as lojas do mesmo CNPJ e ambiente — regra única em `App\Services\FocusNFe\NumeracaoFocus`. NF-e/NFC-e recusadas guardam o detalhe dos erros (`FocusNFeClient::detalheErros`). Ver docs.md, seção própria e armadilhas 150–153.
- **11/12/2026 — branch `login-unico-gersen-11dez`, EM PRODUÇÃO 11/12 01:33 BRT e LIGADA 01:36 só para o Gersen de homologação (`apple.gersen.com.br`); `main` = GitHub = produção (merge e push em 11/12 a pedido do Dennis); as 2 chaves `PORTA_GERSEN_*` vivem só no `.env` de dentro do contêiner (ver docs.md, "Em produção"):** Porta Gersen — login único. O Gersen (`app.gersen.com.br`) vira a tela de entrada: o servidor dele confere e-mail+senha em `POST /api/porta-gersen/verificar` e pede bilhete de 60 s em `POST /api/porta-gersen/bilhete` (cabeçalho `X-Porta-Secret`); o navegador chega em `GET /entrar-gersen?b=…` e o ERP abre a sessão da própria pessoa com `session('porta_gersen')`, que mostra o botão Sistemas (menu, PDV, escolha de loja) e faz o Sair voltar para o Gersen. **O logo e o nome do ERP NÃO mudam** (Dennis, 11/12 01:46 BRT: "no ERP não precisa trocar o logo, mantém o que tinha"; a troca de marca que subiu às 01:33 foi retirada). Admin da plataforma nunca entra por ali; a trava de senha errada é a mesma do login (§343). Regra única em `App\Support\PortaGersen` (`marca()` é a ÚNICA pergunta "é sessão Gersen?"); passes assinados, sem tabela e sem migration. **Sem `PORTA_GERSEN_SECRET` no `.env` tudo responde 404 e nenhuma tela muda** (`PORTA_GERSEN_URL` = endereço do Gersen). Ver docs.md, seção "Porta Gersen — login único".
- **Maquininha:** o APK release (o da Stone) tenta `erp.ia365.com.br` e cai para a homologação só com 404/422; o build `positivo` (Gertec de teste) fala SÓ com a homologação — login de cliente real nele dá "não confere". Ver `STATUS-POS-STONE.md`.
- **274+ rotas** registradas (após Fase 2 fiscal: +saude-focus, +fiscal.dashboard, +resincronizar)
- **142+ views** Blade (saude-focus, fiscal/dashboard)
- **232 testes** na suíte — `tools/validar/validar.sh … depois` roda todos: 230 ✅ / 2 ❌ pré-existentes em 28/10/2026 (ver docs.md 9ag)
- **27 commits** + integração fiscal completa (Maio/2026)
- Integração Focus NFe: ~99% (CT-e/MDF-e ainda fora de escopo)

## Docker (produção atual)
**Compose ativo:** `docker-compose.prod.yml` (não o `.yml` original).
```bash
docker exec -i erp-com-app php artisan migrate --force
docker exec -i erp-com-app php artisan schedule:list
docker cp .env erp-com-app:/var/www/.env   # .env NÃO está bind-mounted em prod
docker exec -i erp-com-app php artisan config:clear
```
| Container | Porta host | Porta container |
|---|---|---|
| erp-com-app | 8091 | 80 |
| erp-com-mysql | 3310 | 3306 |
| erp-com-redis | 6381 | 6379 |

**MySQL:** user=erp_user, pass=erp_password, db=erp_comercial, test_db=erp_comercial_test

## Logins Demo
| Perfil | Email | Senha |
|---|---|---|
| Admin | admin@ia365.com.br | admin123 |
| Dono | dono@demo.com | dono123 |
| Gerente | gerente@demo.com | gerente123 |
| Vendedor | vendedor@demo.com | vendedor123 |
| Caixa | caixa@demo.com | caixa123 |

## Arquitetura Multi-Tenant
- **empresa_id** em TODAS as tabelas de dados
- **unidade_id** em tabelas operacionais (vendas, estoque, caixa, notas fiscais)
- **Traits**: `BelongsToEmpresa`, `BelongsToUnidade` (app/Traits/)
- **Scopes**: `EmpresaScope`, `UnidadeScope` — TEM flag anti-recursão `static $applying`
- **CUIDADO**: `auth()->user()` dentro de scope causa recursão infinita se o User model também tem o scope
- `session('unidade_id')` define a unidade ativa — setar em testes com `withSession()`
- Admin/Dono veem todas as unidades (UnidadeScope não aplica para eles)

## RBAC
7 perfis em `App\Enums\Perfil`: admin(100), dono(90), gerente(70), financeiro(60), vendedor(50), caixa(40), consulta(10)
- Middleware `permission:modulo,acao` — ação padrão: `ver`
- Middleware `plano:feature` — verifica se plano da empresa inclui a feature
- `$user->perfil` é enum — usar `->value` para string
- Matriz em `app/Http/Middleware/CheckPermission.php::PERMISSIONS`

## Estrutura
```
app/
├── Enums/               # TipoNotaFiscal, StatusNotaFiscal, TipoManifestacao,
│                        # Perfil, StatusVenda, StatusEmpresa, RegimeTributario, ...
├── Exceptions/          # NotaFiscalCancelException, CartaCorrecaoException,
│                        # CertificadoDigitalException, ManifestacaoException,
│                        # NotaFiscalEmissaoException
├── Http/Controllers/
│   ├── Admin/           # Dashboard, Empresa, Unidade, Usuario, Onboarding, Plano
│   ├── App/             # 38+ (todos os módulos, incluindo AuditoriaController,
│   │                    # NFeRecebidaController)
│   ├── Auth/            # PasswordResetController
│   └── Webhook/         # FocusNFeWebhookController
├── Http/Middleware/     # CheckPermission, CheckPlano, EnsureUnidadeSelected
├── Jobs/                # EmitirNFeJob, EmitirNFSeJob, EmitirNFCeJob,
│                        # ConsultarNotaFiscalJob (polling NF-e/NFS-e),
│                        # SincronizarNFesRecebidasJob
├── Models/              # 40+ models incluindo CartaCorrecao, NFeRecebida
├── Providers/           # AppServiceProvider (enriquece Activity com empresa_id)
├── Scopes/              # EmpresaScope, UnidadeScope
├── Services/
│   ├── FocusNFe/        # FocusNFeClient (com postMultipart),
│   │                    # NFCeService, NFeService, NFSeService,
│   │                    # CertificadoDigitalService, SefazStatusService,
│   │                    # ManifestacaoService
│   ├── FiscalAutoConfig.php  # Presets CST/CSOSN/alíquotas por regime
│   ├── ICMSCalculator.php    # Cálculo ST interestadual
│   ├── NotificacaoService.php
│   └── OFXParser.php
└── Traits/              # BelongsToEmpresa, BelongsToUnidade, AuditableModel

resources/views/
├── admin/               # Dashboard, empresas, unidades, usuarios, planos, onboarding
├── app/                 # Todos os módulos incluindo auditoria/, nfes-recebidas/
├── auth/                # Login, reset-password
├── components/
│   ├── erp/             # page-header, stat-card, card, data-table, filter-bar,
│   │                    # status-badge, form-section, import-buttons,
│   │                    # empty-state, fiscal-tooltip
│   ├── alert.blade.php  # Flash messages (erro NÃO auto-dismissa)
│   ├── delete-form.blade.php
│   └── trial-banner.blade.php
└── layouts/app.blade.php

public/
├── css/erp.css          # Design system (tokens; o Bootstrap herda --bs-primary = #4f46e5;
│                        # --success-text/--warning-text/--danger-text/--info-text para texto
│                        # sobre fundos claros; :focus-visible; interruptores maiores no toque)
└── js/erp-core.js       # Masks, ViaCEP, CNPJ lookup, autocomplete, import CSV,
                         # ERP.toast (com close manual),
                         # ERP.confirm (modal Bootstrap),
                         # spinner automático em submit e autocomplete
```

## Módulos Implementados

### Admin
- Dashboard com stats, onboarding wizard 4 steps (empresa→unidade→dono→fiscal)
- CRUD empresas, unidades, usuarios, planos

### Cadastros (todos com wizard step-by-step)
- **Clientes**: Wizard PF/PJ; endereço opcional; CPF/CNPJ auto-preenche via BrasilAPI; ViaCEP
- **Cliente rápido** (AJAX): `POST /app/clientes/quick` retorna JSON; modal em pedidos quando busca não acha
- **Produtos**: Wizard 3 steps; fiscal adaptativo (mostra campos quando `emissao_fiscal_ativa=true`, com badges indicando NF-e/NFC-e)
- **Fornecedores**: Wizard 3 steps; CNPJ lookup BrasilAPI
- **Serviços**: Wizard 2 steps; skip fiscal se não emite NFS-e
- **Funcionários**: Wizard 3 steps; perfil como cards visuais
- **Categorias**: CRUD hierárquico (parent/child)
- **Etiquetas**: Código de barras (JsBarcode), 3 formatos (10/21/40 por página)
- **Import/Export CSV**: Auto-detect delimitador; template download

### Vendas
- Orçamentos → Pedidos → Vendas (workflow com confirmação de transição)
- **Venda Balcão**: Fora do PDV, com itens dinâmicos + autocomplete
- **Pedido impresso em A4 + venda de pedido/balcão no caixa + loja de saída (28/10/2026, DK Med)**: `GET pedidos/{id}/imprimir` (view `pedidos/print`, irmã da do orçamento; orçamento convertido imprime o pedido); faturar pedido e venda de balcão **exigem caixa aberto** do usuário na loja da venda e lançam `movimentacoes_caixa` por forma via `App\Services\LancamentoCaixaService` (PDV intocado); faturar baixa a conta a receber do pedido (`contas_receber.pedido_id`); "Loja de saída" nas telas e nos impressos. Ver docs.md seção própria e armadilha 92
- PDV fullscreen dark, atalhos F1-F12, split payment, verificação estoque
- **Cafeteria Fase 1 (30/10/2026, em produção desde 17/11/2026, desligada por padrão)**: `produtos.tipo` (revenda/produzido/insumo/adicional), ficha técnica (`produto_ficha_itens`), grupos de opções no PDV, atalhos F5. Liga com `empresas.usa_ficha_tecnica` e `configuracoes_loja.pdv_atalhos`. Toda baixa de venda passa por `App\Services\ComposicaoEstoque` (docs.md armadilha 103)
- **Lógica de emissão no PDV**: `emissao_fiscal_ativa && emite_nfce` → emite NFC-e; senão, só cupom/recibo. Cupom/recibo **sempre é impresso**. Falha na NFC-e cai silenciosamente no recibo.
- Devoluções; Comissões (config por produto/categoria, pagamento em lote)
- **Formas de pagamento configuráveis (14/11/2026)**: cada empresa liga/renomeia/ordena os botões (`formas_pagamento`, `FormaPagamentoService`); o código gravado continua o do sistema (`codigoGravado`). Ver docs.md 9am
- **Pagamento direto com a loja / "fiado" (16/11/2026)**: venda na forma de código `crediario` vira conta a receber **pendente** (cliente obrigatório, limite do cadastro, vencimento + parcelas no PDV); o cliente paga depois no caixa ("Receber <nome>" no PDV ou `/app/fiado/cliente/{id}`), entra no caixa aberto de quem recebe como movimento `recebimento` e gera recibo. Regra única em `App\Services\FiadoService`. **Nenhum texto de tela diz "fiado"/"crediário" fixo**: usar `FiadoService::nome($empresaId)` (nome do botão da loja). Ver docs.md 9an e armadilhas 103-104

### Fiscal (Focus NFe — 95% cobertura)

**Configuração**
- Tela per-unidade: toggle geral + switches independentes `emite_nfe / emite_nfce / emite_nfse`
- Alerta se fiscal ativo mas nenhum tipo marcado (JS tempo-real)
- Campos NFS-e específicos: série, item LC 116, código tributação, regime especial, incentivador cultural
- **Upload certificado A1 (.pfx)**: enviado direto à Focus via multipart. Arquivo e senha NÃO armazenados localmente; só metadados (validade, CNPJ, nome, data). Badge colorido por vencimento.
- **Status SEFAZ por UF**: badge online/instável/offline, cache global 2min, refresh 60s
- Teste de conexão Focus (valida token)

**NFC-e (cupom, síncrona, PDV)**
- Emissão direta no fechamento de venda
- Consulta, cancelamento, inutilização de numeração
- Mensagens de erro SEFAZ traduzidas pt-BR (prazo, duplicidade, certificado, token, 5xx)

**NF-e (DANFE, assíncrona)**
- Emissão via `EmitirNFeJob` → encadeia `ConsultarNotaFiscalJob` (polling até 10 tentativas com backoff 30s→600s)
- Cancelamento, inutilização, reenvio email
- **Carta de Correção (CC-e)**: persistida em tabela `cartas_correcao` com sequência 1-20 (limite SEFAZ); histórico na view de show da nota com PDF/XML; erros Focus traduzidos

**NFS-e**
- Emissão assíncrona + polling automático (paridade com NF-e)
- Validação obrigatória de `discriminacao` (aceita alias `descricao`) antes de chamar Focus
- Cancelamento

**Transversal**
- Webhooks Focus NFe atualizam status
- **Manifestação do destinatário** (NFes recebidas): Ciência, Confirmação, Não Realizada, Desconhecimento. Sincronização automática a cada 4h (scheduler) + botão "Sincronizar agora". Exige justificativa ≥15 chars para Não Realizada/Desconhecimento. Modal com aviso reforçado para Desconhecimento (ato grave).
- **ST interestadual**: tabela `regras_icms` com alíquotas reais, calculadora ICMS-ST, FCP
- `FiscalAutoConfig`: presets CST/CSOSN/alíquotas por regime (Simples/Presumido/Real)

### Loja online — e-commerce por empresa (14/11/2026; em produção desde 17/11/2026, DESLIGADA para todos — a plataforma liga por empresa)
- **Onde vive:** a loja NÃO tem produto, estoque, pedido nem gateway próprios. Mostra os produtos com `produtos.loja_online`, lê o saldo da loja/estoque escolhidos e cada compra vira um **Pedido** comum (rascunho, canal `online`, `pedidos.loja_token`). O que é só dela mora em `lojas_online` (1 por empresa).
- **Duas chaves:** `lojas_online.ativo` (PLATAFORMA liga em `/admin/empresas/{id}` → Integração) e `publicada` (LOJISTA, em Gestão → Loja online). Sem `ativo`: vitrine 404, menu some, `/app/loja-online` 404.
- **Rotas públicas existem UMA vez em `/loja/{slug}/...`**; subdomínio (`LOJA_ONLINE_DOMINIO_BASE`) e domínio do cliente (`lojas_online.dominio`) chegam por `ResolverLojaPorHost` (global, registrado no `AppServiceProvider`), que reescreve o caminho. **Nas views da loja o link é `$ctx->url()`, nunca `route()`**; erro de formulário volta com `redirect($ctx->url(...))`, nunca `back()`.
- **Vitrine é pública:** toda consulta filtra `empresa_id` na mão (`withoutGlobalScope(EmpresaScope)`); o visitante pode estar logado no ERP de outra empresa.
- `app/Services/LojaOnline/`: `CatalogoLoja` (o que aparece, preço à vista, saldo), `CarrinhoLoja` (sessão, por loja), `CheckoutLoja` (cria o pedido; frete recalculado no servidor), `PagamentoLoja` (PIX Sicredi → Asaas → link InfinitePay; cartão por link; combinar), `ModelosLoja` (6 modelos + tipos de bloco + higiene do editor), `TemaCss`, `LojaContexto`.
- **Frete:** `App\Services\Entrega\CotacaoEntregaService::resolver` — regra única, usada pelo agente (`IntegracaoAgenteController` delega) e pela loja.
- **Editor visual** grava em `lojas_online.rascunho`; a loja no ar só muda em Publicar. Nenhum HTML é aceito do editor.
- **Limites (`throttle`) da loja levam prefixo próprio** (`throttle:10,1,lj-fechar`) — sem prefixo o Laravel soma todas as rotas limitadas do IP num contador só.
- Produto: `produto_fotos` = fotos adicionais (a capa continua em `produtos.foto`); `ProdutoController::gravarLojaOnline` só muda as marcas quando a tela manda `loja_online_bloco`.
- **2ª rodada (14/11, tarde):** configuração em `lojas_online.config`; listas em `loja_cupons` e `loja_contatos`; `pedidos.loja_cupom`. `CupomLoja` (cupom + frete grátis, conta refeita em `CheckoutLoja`), `AvisosLoja` + `Mail\PedidoLoja` + `PedidoLojaObserver` (e-mail ao fechar e a cada mudança de situação de pedido com `loja_token`), `PoliticasLoja` (texto de partida + texto da loja). `loja/partials/extras.blade.php`: aviso de cookies, popup, WhatsApp flutuante e o carregador de rastreamento — **nenhuma tag de terceiro no HTML; Meta/Google/TikTok só carregam depois do aceite**. Painel com 8 abas; telas de configuração passam por `LojaOnlineController::salvarSecao` (`SECOES`). Movimento em `loja/partials/estilo2.blade.php` (tema `movimento`: completo/suave/nenhum).
- **3ª rodada (14/11, noite) — layouts no nível de tema pronto, sem migration:** cabeçalho com busca e sugestões (`GET /buscar`), sacola lateral (`GET /carrinho/resumo`), cartão com 2ª foto e selos, página do produto com lupa/foto ampliada/abas/"Comprar agora"/vistos recentemente (`GET /vistos`), lista com filtros de preço, rodapé com formas de pagamento. Blocos novos `carrossel`, `banners`, `galeria`; vitrine em carrossel; categorias em círculos; cabeçalho `compacto`. CSS em `loja/partials/estilo3.blade.php`, JS em `extras2.blade.php`. Parcelas e selo "Novo" em `lojas_online.config` (`parcelas_max`, `parcela_minima`, `parcelas_sem_juros`, `selo_novo_dias`) — **só texto da vitrine**, e só com cartão ligado. **Atributo `data-lj-…` é nome global do documento da loja: `grep` antes de criar** (`data-lj-fechar` é do formulário do fechamento; botão de fechar gaveta é `data-lj-x`). Num Blade com bloco `@php … @endphp`, nunca `@php(...)` em linha antes dele.
- **Loja online — 4ª rodada (15/11/2026, em produção desde 17/11):** grade de tamanho/cor (variação = produto comum; `GradeLoja`), reserva de estoque (conta, não grava — `ReservaLoja`; o PDV não enxerga), envio com rastreio, cancelar e devolver (devolver = só dono; automático só no Asaas), boleto (Asaas), conta do comprador, favoritos, avise-me, avaliações, carrinho abandonado e Resultados. Rotina `loja:rotinas`. Detalhe e armadilhas 108–112 no `docs.md`, seção "Loja online — 4ª rodada".
- **Loja online 5ª rodada (16/11/2026):** rastreio por visita em `loja_sessoes`/`loja_buscas` (`MetricasLoja`), aba **Domínio** (`DominioLoja`; certificado é do servidor: `loja:dominios` + `scripts/loja-dominios-host.sh`, não instalado), dicas do editor em `ModelosLoja::DICAS`. Ver docs.md, armadilhas 114–117.
- **Grade no ERP (16/11/2026):** tamanhos e cores se criam no CADASTRO do produto (`ProdutoGradeController`, `produtos/_grade.blade.php`), com ou sem loja online; `configuracoes_loja.agrupar_grade` (por loja, padrão desligado) faz PDV (`?grade=1` → `PDV.escolherVariacao`) e lista de produtos mostrarem a grade como uma linha. Cada variação segue sendo produto comum. Ver docs.md "Grade (tamanhos e cores) no dia a dia do ERP".
- **Modelo EXCLUSIVO por loja (17/11/2026, MISS MERLINDA):** `lojas_online.modelo_exclusivo` (só o admin grava, card Loja online). `ModelosLoja::todos()` = só os 6 públicos; `paraLoja($loja)` = exclusivo dela + públicos (editor e validação usam este); `catalogo()` = tudo que a vitrine desenha. Cada exclusivo é uma classe em `app/Services/LojaOnline/Exclusivos/` + visual em `loja/modelos/{chave}.blade.php` (preso a `body[data-modelo]`) + imagens em `resources/loja-modelos/{chave}/`. Produtos de exemplo só na prévia e só sem produto marcado. Ver docs.md "Modelo EXCLUSIVO da loja online".
- **Loja de ATACADO + modelo exclusivo CELL MASTER (27/11/2026, branch `loja-cellmaster-27nov`, EM PRODUÇÃO 08:16 BRT; `main` = GitHub = produção):** a regra é da loja, em `lojas_online.config` — `pecas_minimo` (mínimo de peças no pedido INTEIRO; `CarrinhoLoja::faltamPecas` é a regra única de carrinho, sacola, fechamento e gravação) e `preco_atacado` (`CatalogoLoja::precos` usa a coluna `atacado`); as duas nascem desligadas. O visual é o exclusivo `cellmaster` (`Exclusivos/CellMaster.php`, `loja/modelos/cellmaster.blade.php`, bloco `atacado_passos`), que só liga a regra ao ser aplicado e se a loja ainda não decidiu. Ver docs.md, seção própria e armadilhas 124–126.
- **Categorias da vitrine montadas pelo lojista (27/11/2026, branch `loja-categorias-27nov`, EM PRODUÇÃO 08:43 BRT; `main` = GitHub = produção):** `loja_categorias` (nome, ordem, foto, ligada; dentro vão categorias do cadastro inteiras e/ou produtos um a um). Regra única em `CategoriasLoja`: loja com uma própria ligada mostra SÓ as próprias; sem nenhuma, as do cadastro. Na vitrine a categoria da loja usa **id negativo** (`?categoria=-5`). Tela em Loja online → Categorias. Ver docs.md, seção própria.
- **Lojas físicas no mapa + retirada por unidade + modelo exclusivo STILO VINTE (02/12/2026, branch `loja-stilovinte-02dez` no GitHub, EM PRODUÇÃO 03/12/2026 07:29 BRT; modelo aplicado na empresa 3, loja fora do ar; `main` = GitHub = produção):** a regra é da loja, em `lojas_online.config['lojas_fisicas'][unidade_id]` (mostrar, nome, retirada, horario, lat, lng), lida só por `App\Services\LojaOnline\LojasFisicas` e editada em Loja online → Lojas físicas; nada gravado = retirada só na loja de origem, como sempre. Com mais de uma loja de retirada a cliente escolhe no fechamento (`retirada_unidade_id`), só entre as que têm todas as peças; o pedido **nasce na unidade escolhida** e é o estoque de venda dela que baixa; a reserva (`ReservaLoja`) passou a ser por unidade. Vitrine e entrega continuam no estoque da loja de origem. O visual é o exclusivo `stilovinte` (`Exclusivos/StiloVinte.php`, `loja/modelos/stilovinte.blade.php`, bloco `lojas_mapa` com Leaflet + OpenStreetMap). **Topo em duas versões (03/12):** opção `lojas_online.tema['topo']` (`rosa`/`vinho`) que só este modelo tem (`opcoes_tema` na definição do exclusivo → `ModelosLoja::opcoesTema($modelo)`, `limparTema($tema, $modelo)`, `data-topo` no body); a lojista troca em Editor visual (aba Modelo, embaixo do cartão do modelo, ou Formas), sem mexer nos blocos. **Link de prévia sem login (03/12):** `App\Services\LojaOnline\PreviaLoja` — link assinado (30 dias, nada no banco) que abre a loja FORA DO AR só para olhar (não fecha pedido, não grava cadastro, não conta visita), um por versão do modelo; `LojaOnlineMiddleware` decide a entrada (`$ctx->convidado`). O monograma SV da capa é vetor (`resources/loja-modelos/stilovinte/marca.svg`, refeito por `scripts/tracar-marca-stilovinte.py` a partir de `origem-logo.jpg`). Ver docs.md, seção própria e armadilhas 138–144.
- Validação: `scripts/validar-loja-online-14nov.py` (HTTP+banco), `…-pagamentos-14nov.php` (provedores simulados), `…browser.mjs` (navegador) e `tests/Feature/App/LojaOnlineTest.php`. Ver docs.md, seção própria.

### Estoque
- Movimentações (entrada/saída/ajuste/transferência)
- Transferências entre unidades (solicitação→aprovação)

### Financeiro
- Contas receber/pagar com parcelas
- **Contas a pagar de pessoal (10/11/2026, branch `folha-contas-pagar-10nov`)**: favorecido = fornecedor, funcionário (`funcionario_id` → users) ou nome livre (`favorecido_nome`: INSS, FGTS...); `plano_conta_id`/`centro_custo_id` gravam o vínculo (o DRE lê o vínculo) e copiam o nome para `categoria`/`centro_custo`; `competencia`; recorrência lança 12 meses com `serie_id`; editar só pendente (com "aplicar nas próximas"); baixa com valor/data/forma; estornar. `POST plano-contas/padrao` cria o plano padrão. Ver docs.md, seção própria
- **Folha de Pagamento (10/11/2026, mesma branch)**: Financeiro → Folha (`FolhaController`, só dono/financeiro). `funcionario_fichas` (salário, vale) + `folha_itens` (guias e benefícios de valor digitado) → `FolhaService::lancar` cria contas no Contas a Pagar por competência, sem duplicar (`contas_pagar.folha_ref`). A folha NÃO paga nem calcula imposto; fluxo e DRE leem só o Contas a Pagar. Ver docs.md
- **DRE / fluxo / centro de custo (10/11/2026, mesma branch)**: DRE com linha "Despesas com Pessoal" e `?regime=pagamento|competencia` (`ContaPagar::scopeDoPeriodo`, `valor_efetivo`, `eh_pessoal`); linhas do DRE têm `chave` (período anterior e por-unidade alinham por ela, não por posição); fluxo com quadro "Programado" e filtros de saída; `GET financeiro/despesas-centro-custo` (`DespesaCentroCustoController`). Ver docs.md
- Fluxo de caixa com Chart.js
- Boletos e carnês (geração ainda placeholder — gap conhecido)
- Conciliação bancária (parser OFX)
- Contratos recorrentes com faturamento automático
- DRE por unidade/consolidado
- Plano de contas hierárquico + Centro de custos

### Auditoria (NOVO)
- `spatie/laravel-activitylog` 5.x
- Trait `AuditableModel` em: User, Cliente, Produto, Fornecedor, Venda, NotaFiscal, ConfiguracaoFiscal
- Activities enriquecidas com `empresa_id` (isolamento multi-tenant) via listener no `AppServiceProvider`
- Página `/app/auditoria` com filtros (tipo, evento, usuário, período) e drill-down antes/depois
- Acesso restrito a dono/admin (permission `auditoria:ver`)

### Planos e Assinatura
- **Cobrança da plataforma vinda do caixa.ia365 (16/11/2026, branch `cobranca-caixa-16nov`)**: a cobrança nasce e é baixada no caixa.ia365; o ERP espelha em `plataforma_faturas` (`origem='caixa'`) pelas rotas `api/integracao/v1/plataforma/caixa/*` (segredo `CAIXA_IA365_TOKEN`; vazio = 503) e com isso mostra a faixa (`components/fatura-banner`), a tela `/app/faturas`, manda sino + e-mail a dono/gerente/admin/financeiro e bloqueia. Regra toda em `App\Services\Plataforma\FaturasPlataforma`. Empresa vinculada não gera fatura pelo ERP. O vencimento do teste grátis NÃO bloqueia o sistema inteiro (`CheckPlano` só nas rotas `plano:`); bloqueio total é só por fatura em atraso. Ver docs.md, seção própria
- 3 planos (Básico R$97, Profissional R$197, Enterprise R$397)
- Trial com dias restantes
- Feature gating por plano (middleware `plano:feature`)
- Limites: max_unidades, max_usuarios, max_produtos, max_notas_mes

### Funcionalidades Transversais
- **Reset de senha**, **Busca global** (clientes/produtos/vendas)
- **Notificações**: sino no topbar, contas vencidas, estoque baixo, trial expirando
- **Dashboard**: wizard setup 7 etapas (dispensável), stats/gráficos depois
- **Modal de confirmação Bootstrap** (`ERP.confirm`) substitui `window.confirm()` em 27 fluxos — via `data-confirm` no form ou button
- **Toasts** (`ERP.toast`) com botão close manual; erros ficam 8s ou até fechar
- **Loading spinner automático** em submit de form e autocomplete
- **Tooltips fiscais**: `<x-erp.fiscal-tooltip field="ncm" />` em linguagem leiga (NOTA: subutilizado — ver Gaps UX abaixo)

## Schema de Tabelas Importantes
```
empresas: cnpj, razao_social, nome_fantasia, regime_tributario, plano_id, em_trial, trial_inicio/fim, status
unidades: empresa_id, nome, cnpj, status (ativa/inativa/em_implantacao)
users: empresa_id, perfil (enum), is_admin, comissao_percentual, status
produtos: empresa_id, codigo_interno, descricao, preco_custo, markup, preco_venda, ncm, cfop, cst_csosn, icms/pis/cofins/ipi_aliquota
clientes: empresa_id, tipo_pessoa (pf/pj), cpf_cnpj, nome_razao_social  [endereço NULLABLE]
fornecedores: empresa_id, cpf_cnpj, razao_social (NÃO nome_razao_social!)
servicos: empresa_id, codigo_lc116 (NÃO codigo!), descricao, valor_padrao, iss_aliquota
vendas: empresa_id, unidade_id, total, status (concluida/cancelada/devolvida — NÃO 'finalizada')
venda_itens: total (NÃO subtotal!)
notas_fiscais: tipo (nfe/nfce/nfse), status, focus_ref, chave_acesso, xml_url, danfe_url
cartas_correcao: nota_fiscal_id, numero_sequencia (1-20), correcao, status, protocolo, xml_url, pdf_url
nfes_recebidas: chave_acesso UNIQUE, cnpj_emitente, tipo_ultima_manifestacao, protocolo_manifestacao
regras_icms: uf_origem, uf_destino, aliquota_interna, aliquota_interestadual, mva, fcp, tem_st
configuracoes_fiscais: empresa_id+unidade_id (unique), focus_token, emissao_fiscal_ativa,
  emite_nfe/nfce/nfse, serie_nfe/nfce/nfse, csc_nfce, csc_id_nfce,
  nfse_* (item_lista_servico, codigo_tributacao, regime_especial, incentivador_cultural),
  certificado_validade, certificado_enviado_em, certificado_cnpj, certificado_nome,
  tipo_cupom_pdv (legado)
activity_log: log_name, event, subject_type/id, causer_type/id, properties (→ empresa_id)
notificacoes: user_id, tipo, titulo, mensagem, url, lida
```

## ARMADILHAS CONHECIDAS (LEIA ANTES DE CODAR)
1. **EmpresaScope recursão**: `auth()->user()` dentro do scope chama User model que tem o scope → loop infinito. Scopes têm `static $applying` flag. Não remover.
2. **Fornecedor NÃO tem nome_razao_social** — usa `razao_social`. Cliente SIM tem `nome_razao_social`.
3. **Fornecedor NÃO tem coluna status** — não filtrar por status.
4. **Servico usa `codigo_lc116`** — NÃO `codigo` nem `codigo_servico_municipal`.
5. **Unidade status é `ativa/inativa`** — NÃO `ativo/inativo`.
6. **Venda status é `concluida`** — NÃO `finalizada`.
7. **VendaItem total é `total`** — NÃO `subtotal`.
8. **ConfiguracaoFiscal tem unique (empresa_id, unidade_id)** — NÃO usar `updateOrCreate` direto. Usar `where()->first()` + `update()` ou `create()`.
9. **$user->perfil é enum Perfil** — converter com `->value` antes de usar como string/array key.
10. **$errors pode ser null em views standalone** — usar `$errors = $errors ?? new ViewErrorBag()`.
11. **OrdemServico table = `ordens_servico`** — definir `$table` no model.
12. **Porta host é 8091** (container escuta em 80; 8091 no `docker-compose.prod.yml`, exposto só em 127.0.0.1 e publicado pelo nginx do host). A porta 8080/8000 da primeira versão não é mais usada.
13. **Services Focus NFe exigem FocusNFeClient com token** — nunca use `app(NFSeService::class)`, use `FocusNFeClient::fromConfig($config)`.
14. **NFSeService emitir() aceita aliases** (`descricao` → `discriminacao`, `valor_servico` → `valor_servicos`). Validação de obrigatórios é ANTES da chamada à Focus.
15. **Certificado .pfx NÃO é persistido local** — upload direto à Focus via multipart. Só metadados ficam no banco.
16. **Activity log** automaticamente preserva `empresa_id` nas properties via listener no AppServiceProvider.

## Blade Components (resources/views/components/erp/)
```blade
<x-erp.page-header title="Clientes" icon="people" subtitle="opcional">botões aqui</x-erp.page-header>
{{-- título é <h1>; breadcrumb opcional: <x-slot:breadcrumb><nav aria-label="breadcrumb">...</nav></x-slot:breadcrumb> --}}
<x-erp.stat-card icon="people" color="primary" :value="$total" label="Ativos" />
<x-erp.card title="Dados" icon="info-circle">conteúdo</x-erp.card>
<x-erp.data-table>thead+tbody<x-slot:pagination>{{ $items->links() }}</x-slot:pagination></x-erp.data-table>
<x-erp.filter-bar :action="route('...')">inputs</x-erp.filter-bar>
<x-erp.status-badge :status="$item->status" />
<x-erp.form-section title="Endereço" icon="geo-alt">campos</x-erp.form-section>
<x-erp.import-buttons :importRoute="route('app.import.clientes')" templateType="clientes" />
<x-erp.empty-state title="Nenhum registro" icon="inbox" description="..." />
<x-erp.fiscal-tooltip field="ncm" />
```

## JS Core (public/js/erp-core.js)
```html
<!-- Masks -->
<input data-mask="cpf|cnpj|cpfCnpj|cep|telefone|money|ncm">

<!-- ViaCEP -->
<input data-cep name="cep">

<!-- CNPJ BrasilAPI (retorna razao_social, nome_fantasia, endereço, ddd_telefone_1) -->
<input data-cnpj-lookup>

<!-- Autocomplete com loading spinner -->
<input data-autocomplete="/app/search/clientes" data-autocomplete-target="cliente_id"
       data-autocomplete-display="nome_razao_social">

<!-- Modal de confirmação (substitui window.confirm) -->
<form data-confirm="Tem certeza?">...</form>
<button data-confirm="Baixar pagamento?">...</button>

<!-- Toast -->
ERP.toast('Salvo!', 'success');
ERP.toast('Erro crítico', 'danger', {title: 'Atenção', duration: 0}); // 0 = não auto-dismiss
```

## Rotas de API (AJAX)
```
# Busca / Autocomplete
GET /app/search/clientes?q=     → [{id, nome_razao_social, cpf_cnpj, telefone}]
GET /app/search/produtos?q=     → [{id, descricao, codigo_interno, preco_venda}]
GET /app/search/fornecedores?q= → [{id, razao_social, cpf_cnpj}]
GET /app/search/vendedores?q=   → [{id, name, perfil}]
GET /app/search/global?q=       → {clientes, produtos, vendas}

# Fiscal
GET  /app/fiscal/calcular-st?uf_origem=SP&uf_destino=MG&valor=100
GET  /app/fiscal/tabela-st/SP
POST /app/configuracao-fiscal/testar     (valida token Focus)
POST /app/configuracao-fiscal/certificado (upload .pfx)
GET  /app/configuracao-fiscal/sefaz-status?uf=SP

# NFes Recebidas (manifestação do destinatário)
POST /app/nfes-recebidas/sincronizar
POST /app/nfes-recebidas/{id}/manifestar  {tipo, justificativa?}

# Cadastros rápidos
POST /app/clientes/quick        → JSON cliente criado

# Notificações / Import / Export
GET /app/notificacoes/contar     → {count}
GET /app/import/template/{tipo}
POST /app/import/{tipo}
GET /app/export/{tipo}

# Webhooks
POST /webhooks/focusnfe
```

## Scheduler (routes/console.php)
- `sincronizar-nfes-recebidas`: a cada 4h, despacha `SincronizarNFesRecebidasJob` para cada unidade com fiscal ativo

## Seeders (DatabaseSeeder chama nesta ordem)
1. **AdminSeeder** — cria admin@ia365.com.br
2. **PermissaoSeeder** — permissões por módulo/ação
3. **PlanoSeeder** — 3 planos
4. **EmpresaDemoSeeder** — empresa demo completa (unidade, usuários, config fiscal, caixa, categorias, produtos, estoque, cliente, fornecedor)
5. **RegraICMSSeeder** — alíquotas ICMS interestaduais (SP/RJ/MG/PR → todos)

## Gaps de UX conhecidos (para melhorar)
1. **Tooltips fiscais subutilizados**: existem em `<x-erp.fiscal-tooltip>` mas não estão aplicados em CSC, ID CSC, item LC 116, regime especial, incentivador cultural na tela de config fiscal. Nem em IE/IM nos cadastros de empresa/unidade.
2. **Mudança de regime tributário na empresa** não avisa sobre impacto em cascata nos produtos / config fiscal.
3. **IE/IM**: falta contexto de quando são obrigatórios. Validação por UF inexistente.
4. **Features do plano** (admin): checkboxes sem descrição de impacto prático. "Multilojas" vs "max_unidades" não tem diferença explicada.
5. **Comissão do vendedor** aparece em qualquer perfil (deveria aparecer só se perfil=vendedor).
6. **CNPJ da unidade**: opcional, mas falta contexto "se não tem, usa CNPJ da empresa".

## Gaps técnicos conhecidos
- **Gateway de pagamento real (PIX/cartão)**: hoje só strings estáticas ('pix'=>'17'). Sem integração Asaas/Mercado Pago.
- **Boletos**: geração em placeholder, PDF fake.
- **CT-e / MDF-e**: não implementados (fora de escopo atual).
- **Responsividade mobile/tablet**: só 1 `@media` em `erp.css`. PDV em tablet precisa revisão.

## Integração Fiscal — Estado pós Maio/2026

**Auto-provisionamento Focus NFe (Fase 1 do plano fiscal):**
- `FOCUS_MASTER_TOKEN` no `.env` — usar `docker cp .env erp-com-app:/var/www/.env`
- `EmpresaController::store` e `UnidadeController::store` despacham `ProvisionarEmpresaFocusJob` automaticamente
- Job cria/atualiza empresa-filha na Focus (`POST/PUT /v2/empresas`) + sincroniza webhooks (1 POST `/v2/hooks` por evento — **NÃO** mandar array em `eventos`)
- Eventos Focus suportados (constante `FocusEmpresaService::EVENTOS_SUPORTADOS`): `nfe, nfse, nfce_contingencia, nfe_recebida, nfse_recebida, inutilizacao, cte, mdfe`
- Página `/admin/empresas/{id}/saude-focus` mostra status por unidade + botão Resincronizar (dispara o job)
- IDs de webhook persistidos em `configuracoes_fiscais.focus_webhook_ids` (JSON, evento → hook_id)

**Payloads completos (Fase 2):**
- `FiscalPayloadBuilder` centraliza emitente, destinatário, itens, totais, formas de pagamento, troco, ST, DI, Reforma — usado por NFeService + NFCeService
- **NF-e**: agora envia `local_destino`, `indicador_intermediario`, responsável técnico (NT 2018/003), totais ICMS/ST/FCP/IPI/PIS/COFINS, `valor_total_tributos` (IBPT — LC 165/2018), fatura+duplicatas quando pagamento a prazo
- **NFC-e**: agora envia `valor_troco`, `local_destino`, `valor_total_tributos`
- **NFS-e**: payload aninhado `prestador/tomador/servico` (canônico Focus), `codigo_municipio` IBGE, fix `cliente->im` (era `cliente->ie`)
- **Pre-flight validation**: rejeita antes de chamar Focus se NCM `00000000`, CFOP vazio, endereço destinatário incompleto, ou resp.técnico não configurado

**Inteligência fiscal (Fase 3):**
- `ICMSCalculator::calcular` agora pluga no item NF-e/NFC-e quando CST de ST e UF origem ≠ destino — gera base ST, ICMS-ST, FCP-ST, MVA no payload
- `ReformaTributariaCalculator::blocoPayload` agora pluga item-por-item em NF-e/NFC-e (antes só NFSe Nacional) — gated por `config.ibs_ativo/cbs_ativo/is_ativo`
- **Snapshot fiscal automático** em `venda_itens` via `VendaItemObserver` — emissão lê `snapshot_*` com fallback no Produto. Imuniza histórico contra edição do produto
- `FiscalAutoConfig` expandido: presets `cst_pis/cst_cofins/cst_ipi` por regime; dropdowns `cstPisCofinsOptions`, `cstIpiOptions`, `modalidadeBcOptions`, `modalidadeBcStOptions`

**Robustez operacional (Fase 4):**
- Cron diário 03h `fiscal:backup-xmls` → solicita backup mensal Focus, baixa para `storage/app/fiscal/backups/{cnpj}/{YYYY-MM}.zip` (retenção 5 anos)
- Cron semanal seg 04h `fiscal:saude-webhooks` → compara `focus_webhook_ids` locais vs Focus remoto, recadastra ausentes, notifica dono
- Cron diário 08h `fiscal:alertar-certificado` → janelas 30/15/7/1 dias antes do vencimento, notificação no sino
- Dashboard `/app/fiscal/dashboard` — NF-es por status (30d), top 5 erros SEFAZ, série diária 14d (Chart.js), saúde por unidade, último backup, status SEFAZ por UF

**Novas colunas (migrations 2026-05-28):**
- `configuracoes_fiscais`: `focus_webhook_ids` JSON, `webhooks_sincronizados_em`, `responsavel_tecnico_*` (cnpj/nome/email/telefone)
- `produtos`: `cst_pis`, `cst_cofins`, `cst_ipi`, `icms_modalidade_bc`, `icms_modalidade_bc_st`, `mva_st`, `percentual_tributos_ibpt`
- `clientes`: `im` (Inscrição Municipal)
- `venda_itens`: 13 campos `snapshot_*` (ncm/cest/cfop/cst_csosn/cst_pis/cst_cofins/cst_ipi/origem/icms/pis/cofins/ipi/unidade_medida)
- `empresas`, `unidades`, `clientes`: `codigo_municipio` (IBGE 7 dígitos)

**Arquivos críticos para entender o fluxo:**
- `app/Services/FocusNFe/FiscalPayloadBuilder.php` — coração do payload
- `app/Services/FocusNFe/FocusEmpresaService.php` — modelo revenda + webhooks (event singular!)
- `app/Jobs/ProvisionarEmpresaFocusJob.php` — orquestração auto-provisionamento
- `app/Observers/VendaItemObserver.php` — captura snapshot fiscal
- `app/Http/Controllers/Admin/SaudeFocusController.php` — UI de saúde

## Commits (ordem cronológica inversa)
```
74235ad feat(fiscal): manifestação do destinatário (NFes recebidas)
6d7b378 feat(fiscal): status SEFAZ por UF com cache global e badge
b048109 feat(fiscal): valida discriminacao NFS-e antes de enviar + aliases
32d4d7e feat(fiscal): polling automático de NFS-e + EmitirNFSeJob
0e471ed feat(fiscal): upload certificado digital A1 (.pfx) via Focus
bdb758f fix(produto): mostra campos fiscais quando emissão ativa
1539e71 feat: PDV decide emissão por emite_nfce + produto com badges
cbbc6ee feat: Carta de Correção + Auditoria com activity log
e8361fe feat: UX — modal de confirmação, toasts com close, cancel NFC-e feedback
7d5affa feat: cadastro rápido de cliente + config fiscal por tipo + BrasilAPI
b9946f9 docs: CLAUDE.md
4ce9598 feat: wizard setup expandido — 7 etapas
e9bee6c docs: CLAUDE.md
4552ad5 fix: config fiscal update sem duplicate key
2f36855 fix: servico codigo_lc116, config fiscal, search
11ebbd0 feat: wizards, ST interestadual, reset senha, busca global, notificações
598b553 feat: venda balcão, etiquetas, views padronizadas
3887a7a fix: dashboard setup, status concluida
7fe36d2 fix: botão recibo, fornecedor sem status
9951290 feat: onboarding, smart forms, import CSV, fiscal inteligente
fc36b55 fix: rebuild UX + bugfixes + smart forms
642c9de feat: ERP Comercial SaaS completo — Fases 1, 2 e 3
475f128 chore: setup inicial Laravel 12 + Docker
```

## Comandos
```bash
docker compose up -d
docker compose exec app php artisan migrate:fresh --seed --force
docker compose exec app php artisan test
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan route:list
docker compose exec app php artisan queue:work           # processar jobs (NF-e polling, manifestação)
docker compose exec app php artisan schedule:work        # scheduler (sync NFes recebidas 4h)
docker compose exec app composer dump-autoload           # após criar classes novas
```
