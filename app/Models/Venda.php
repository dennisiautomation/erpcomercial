<?php

namespace App\Models;

use App\Enums\CanalVenda;
use App\Enums\StatusVenda;
use App\Traits\AuditableModel;
use App\Traits\BelongsToEmpresa;
use App\Traits\BelongsToUnidade;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Venda extends Model
{
    /**
     * Origem da venda (06/11/2026, decisão do Dennis): UM filtro no lugar de Tipo + Canal,
     * que eram quase redundantes (PDV é sempre presencial; canal só varia no pedido).
     * Loja = PDV, balcão e pedido presencial (ou sem canal); WhatsApp/Online = canal do
     * pedido; Histórico = vendas importadas de outro sistema.
     */
    public const ORIGENS = [
        'loja'      => 'Loja',
        'whatsapp'  => 'WhatsApp',
        'online'    => 'Online',
        'importada' => 'Histórico importado',
    ];

    /** Filtro "forma de pagamento" das listas e relatórios (14/11/2026). */
    public function scopeComForma($query, ?string $chave)
    {
        // Vendas que tiveram ALGUM pagamento na linha de forma (14/11/2026) — mesma regra de
        // FormaPagamentoService::chaveDoPagamento: forma criada pela chave fp_; forma do
        // sistema pelo código, sem contar o que foi pago numa forma criada do mesmo tipo.
        if ($chave === null || $chave === '') {
            return $query;
        }
        if (str_starts_with($chave, 'fp_')) {
            return $query->whereRaw("JSON_CONTAINS(pagamento_detalhes, JSON_OBJECT('forma_chave', ?))", [$chave]);
        }

        return $query->where(function ($q) use ($chave) {
            // venda nova: o botão do sistema gravou forma_chave = código
            $q->whereRaw("JSON_CONTAINS(pagamento_detalhes, JSON_OBJECT('forma', ?, 'forma_chave', ?))", [$chave, $chave])
              // venda de antes das formas configuráveis: sem forma_chave nenhuma
              ->orWhere(fn ($q2) => $q2->whereRaw("JSON_CONTAINS(pagamento_detalhes, JSON_OBJECT('forma', ?))", [$chave])
                  ->whereRaw("JSON_SEARCH(pagamento_detalhes, 'one', '%', NULL, '$[*].forma_chave') IS NULL"))
              // venda sem detalhes (importada)
              ->orWhere(fn ($q2) => $q2->where(fn ($q3) => $q3->whereNull('pagamento_detalhes')->orWhereRaw('JSON_LENGTH(pagamento_detalhes) = 0'))
                  ->where('forma_pagamento', $chave));
        });
    }

    /**
     * Filtra pela origem. Aceita também os valores antigos do filtro dos relatórios
     * (`vendas` = PDV/balcão, `pedidos` = pedidos faturados) para links salvos.
     */
    public function scopeDaOrigem($query, ?string $origem)
    {
        return match ($origem) {
            'loja' => $query->where('tipo', '!=', 'importada')
                ->where(fn ($q) => $q->whereNull('canal')->orWhere('canal', CanalVenda::Presencial->value)),
            'whatsapp' => $query->where('canal', CanalVenda::Whatsapp->value),
            'online' => $query->where('canal', CanalVenda::Online->value),
            'importada' => $query->where('tipo', 'importada'),
            'pedidos' => $query->where('tipo', 'pedido'),
            'vendas' => $query->where(fn ($q) => $q->where('tipo', '!=', 'pedido')->orWhereNull('tipo')),
            default => $query,
        };
    }

    /**
     * Filtro "Documento fiscal" dos relatórios (10/12/2026, pedido do Dennis).
     * Nota que VALE = autorizada (ou em contingência, que é documento emitido fora do ar e
     * entregue ao cliente). Nota cancelada ou recusada não vale: a venda conta como sem nota.
     * "problema" = sem nota que valha, mas com nota recusada/pendente (tentou e não saiu).
     * NFC-e, NF-e, NFS-e, sem nota e problema não se repetem: somadas dão todas as vendas.
     */
    public const FILTROS_FISCAIS = [
        'com_nota' => 'Com nota (qualquer)',
        'nfce'     => 'NFC-e',
        'nfe'      => 'NF-e',
        'nfse'     => 'NFS-e',
        'sem_nota' => 'Sem nota (recibo)',
        'problema' => 'Nota recusada ou pendente',
    ];

    public const STATUS_NOTA_VALE = ['autorizada', 'contingencia'];

    public const STATUS_NOTA_PROBLEMA = ['rejeitada', 'pendente'];

    public function scopeDoFiscal($query, ?string $filtro)
    {
        // Subconsulta direta na tabela: os scopes globais da NotaFiscal (empresa/loja da
        // sessão) não podem recortar a nota de uma venda de outra loja marcada no filtro.
        $notas = function (array $status, ?string $tipo = null) {
            return function ($q) use ($status, $tipo) {
                $q->selectRaw('1')->from('notas_fiscais')
                    ->whereColumn('notas_fiscais.venda_id', 'vendas.id')
                    ->whereNull('notas_fiscais.deleted_at')
                    ->whereIn('notas_fiscais.status', $status)
                    ->when($tipo, fn ($q2) => $q2->where('notas_fiscais.tipo', $tipo));
            };
        };

        return match ($filtro) {
            'com_nota' => $query->whereExists($notas(self::STATUS_NOTA_VALE)),
            'nfce', 'nfe', 'nfse' => $query->whereExists($notas(self::STATUS_NOTA_VALE, $filtro)),
            // Sem nota = recibo: nenhuma nota que vale nem tentativa recusada/pendente (essa é a opção "problema").
            // As opções não se repetem, igual às linhas do quadro "Por documento fiscal".
            'sem_nota' => $query->whereNotExists($notas(self::STATUS_NOTA_VALE))
                ->whereNotExists($notas(self::STATUS_NOTA_PROBLEMA)),
            'problema' => $query->whereNotExists($notas(self::STATUS_NOTA_VALE))
                ->whereExists($notas(self::STATUS_NOTA_PROBLEMA)),
            default => $query,
        };
    }

    /**
     * Documento fiscal de cada venda (10/12/2026), pela mesma regra do scopeDoFiscal:
     * [venda_id => ['situacao' => nfce|nfe|nfse|sem_nota|problema, 'texto' => 'NFC-e 123']].
     * Venda sem entrada no resultado = sem nota nenhuma.
     */
    public static function documentosFiscais(iterable $vendaIds): array
    {
        $rotulos = ['nfce' => 'NFC-e', 'nfe' => 'NF-e', 'nfse' => 'NFS-e'];
        $docs = [];
        foreach (collect($vendaIds)->chunk(2000) as $lote) {
            $notas = \Illuminate\Support\Facades\DB::table('notas_fiscais')
                ->whereIn('venda_id', $lote->all())
                ->whereNull('deleted_at')
                ->whereIn('status', array_merge(self::STATUS_NOTA_VALE, self::STATUS_NOTA_PROBLEMA))
                ->orderBy('id')
                ->get(['venda_id', 'tipo', 'numero', 'serie', 'status']);
            foreach ($notas as $n) {
                $vale = in_array($n->status, self::STATUS_NOTA_VALE, true);
                $atual = $docs[$n->venda_id] ?? null;
                if ($vale) {
                    $texto = ($rotulos[$n->tipo] ?? strtoupper($n->tipo)) . ($n->numero ? ' ' . $n->numero : '');
                    // Mais de uma nota que vale (raro): mostra todas
                    $docs[$n->venda_id] = $atual && $atual['situacao'] !== 'problema'
                        ? ['situacao' => $atual['situacao'], 'texto' => $atual['texto'] . ' + ' . $texto]
                        : ['situacao' => $n->tipo, 'texto' => $texto];
                } elseif (! $atual) {
                    $docs[$n->venda_id] = ['situacao' => 'problema', 'texto' => 'Recusada/pendente'];
                }
            }
        }

        return $docs;
    }

    /** Chave de ORIGENS desta venda (mesma regra do scopeDaOrigem). */
    public function origemChave(): string
    {
        if ($this->tipo === 'importada') {
            return 'importada';
        }

        return match ($this->canal) {
            CanalVenda::Whatsapp => 'whatsapp',
            CanalVenda::Online => 'online',
            default => 'loja',
        };
    }

    /** Tipos gravados em `vendas.tipo` (06/11/2026: `online` não é tipo, é canal). */
    public const TIPOS_LABELS = [
        'pdv'       => 'PDV',
        'pedido'    => 'Pedido',
        'balcao'    => 'Balcão',
        'importada' => 'Importada (histórico)',
    ];

    use HasFactory, SoftDeletes, BelongsToEmpresa, BelongsToUnidade, AuditableModel;

    protected $auditFields = ['status', 'total', 'cliente_id', 'vendedor_id', 'cancelamento_motivo', 'cancelada_em', 'cancelada_por'];

    protected $fillable = [
        'empresa_id',
        'unidade_id',
        'cliente_id',
        'cpf_cnpj_nota',
        'vendedor_id',
        'caixa_id',
        'pedido_id',
        'numero',
        'subtotal',
        'desconto_percentual',
        'desconto_valor',
        'total',
        'forma_pagamento',
        'pagamento_detalhes',
        'troco',
        'status',
        // Cancelamento (01/12/2026): quem, quando e por quê
        'cancelada_em',
        'cancelada_por',
        'cancelamento_motivo',
        'tipo',
        'canal',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusVenda::class,
            'cancelada_em' => 'datetime',
            'canal' => CanalVenda::class,
            'pagamento_detalhes' => 'array',
            'subtotal' => 'decimal:2',
            'desconto_valor' => 'decimal:2',
            'total' => 'decimal:2',
            'troco' => 'decimal:2',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    public function caixa(): BelongsTo
    {
        return $this->belongsTo(Caixa::class);
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function itens(): HasMany
    {
        return $this->hasMany(VendaItem::class);
    }

    public function devolucoes(): HasMany
    {
        return $this->hasMany(Devolucao::class);
    }

    /** Quem cancelou a venda (01/12/2026). */
    public function canceladaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelada_por');
    }

    public function comissoes(): HasMany
    {
        return $this->hasMany(Comissao::class);
    }

    public function notasFiscais(): HasMany
    {
        return $this->hasMany(NotaFiscal::class);
    }

    public function contasReceber(): HasMany
    {
        return $this->hasMany(ContaReceber::class);
    }

    public function valeUsos(): HasMany
    {
        return $this->hasMany(ValeUso::class);
    }

    /** Valor já devolvido/trocado desta venda (devoluções não canceladas). */
    public function getTotalDevolvidoAttribute(): float
    {
        return round((float) $this->devolucoes
            ->where('status', '!=', 'cancelada')
            ->sum('valor_estornado'), 2);
    }

    /* ------------------------------------------------------------------ */
    /*  Acessores                                                          */
    /* ------------------------------------------------------------------ */

    /**
     * Juros de parcelamento cobrado do cliente, somado das formas de pagamento.
     *
     * Não é coluna: sai do JSON `pagamento_detalhes`, onde o PDV grava
     * `juros_valor` por pagamento. É o vOutro (outras despesas acessórias) da
     * nota — o `FiscalPayloadBuilder` lê este acessor para fechar a conta
     * `total = produtos − desconto + outras despesas` que a SEFAZ valida.
     */
    /**
     * Frete cobrado na venda (10/11/2026). Não é coluna: vem do pedido
     * faturado (`pedidos.frete_valor`, taxa de entrega do orçamento/pedido),
     * que o faturamento soma no `total` da venda sem virar item. Sem isso a
     * nota saía com itens = R$ 766,90 e total = R$ 776,90 e a SEFAZ rejeitava
     * ("Total da NF difere do somatório", DK venda 448734).
     *
     * Só devolve o frete quando o total da venda de fato o contém — venda cujo
     * total não bate com produtos − desconto + outras + frete fica com 0 e a
     * conta da nota segue como antes.
     */
    public function getValorFreteAttribute(): float
    {
        if (! $this->pedido_id) {
            return 0.0;
        }
        $frete = round((float) ($this->pedido?->frete_valor ?? 0), 2);
        if ($frete <= 0) {
            return 0.0;
        }
        $semFrete = (float) $this->subtotal - (float) $this->desconto_valor + $this->outras_despesas;

        return abs(round($semFrete + $frete, 2) - round((float) $this->total, 2)) < 0.01 ? $frete : 0.0;
    }

    public function getOutrasDespesasAttribute(): float
    {
        if (! is_array($this->pagamento_detalhes)) {
            return 0.0;
        }

        // Dois acréscimos moram aqui: o juros do parcelamento (02/09) e o
        // acréscimo do cartão cobrado por parte (04/09, regra `por_parte`).
        // Os dois seguem o mesmo caminho — vOutro na NFC-e, linha no cupom —
        // e podem coexistir na mesma venda parcelada.
        return round(array_sum(array_map(
            fn ($pg) => (float) ($pg['juros_valor'] ?? 0)
                      + (float) ($pg['acrescimo_forma_valor'] ?? 0),
            $this->pagamento_detalhes
        )), 2);
    }
}
