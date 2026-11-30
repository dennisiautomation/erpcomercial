<?php

namespace App\Models;

use App\Traits\BelongsToEmpresa;
use App\Traits\BelongsToUnidade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Devolução de compra ao fornecedor (24/11/2026) — ver EntradaNFe\DevolucaoCompraService. */
class NFeEntradaDevolucao extends Model
{
    use BelongsToEmpresa, BelongsToUnidade;

    protected $table = 'nfe_entrada_devolucoes';

    protected $fillable = [
        'empresa_id',
        'unidade_id',
        'nfe_entrada_id',
        'numero',
        'motivo',
        'documento',
        'nota_fiscal_id',
        'valor_total',
        'valor_abatido',
        'credito_fornecedor',
        'contas_ajustadas',
        'user_id',
        'estornada_em',
        'estornada_por',
        'estorno_motivo',
    ];

    protected function casts(): array
    {
        return [
            'valor_total'        => 'decimal:2',
            'valor_abatido'      => 'decimal:2',
            'credito_fornecedor' => 'decimal:2',
            'contas_ajustadas'   => 'array',
            'estornada_em'       => 'datetime',
        ];
    }

    public function entrada(): BelongsTo
    {
        return $this->belongsTo(NFeEntrada::class, 'nfe_entrada_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(NFeEntradaDevolucaoItem::class, 'devolucao_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estornador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'estornada_por');
    }

    /** NF-e de devolução emitida pelo ERP (30/11/2026) — a última tentativa. */
    public function notaFiscal(): BelongsTo
    {
        return $this->belongsTo(NotaFiscal::class)->withoutGlobalScopes();
    }

    /** Nota que segura o estorno: autorizada ou ainda na SEFAZ. Rejeitada/cancelada não segura. */
    public function notaViva(): ?NotaFiscal
    {
        $nota = $this->notaFiscal;

        return $nota && in_array($nota->status?->value, ['autorizada', 'pendente', 'contingencia'], true) ? $nota : null;
    }

    /**
     * Devolução de compra de cada nota fiscal, por QUALQUER tentativa de emissão (a recusada
     * também): a referência da nota é "nfedev-{id da devolução}-…". Chave = id da nota.
     * Vem com a entrada (número, fornecedor) para as telas de notas fiscais.
     *
     * @param  iterable<NotaFiscal>  $notas
     * @return \Illuminate\Support\Collection<int,self>
     */
    public static function dasNotas(iterable $notas): \Illuminate\Support\Collection
    {
        $porNota = [];
        $empresa = [];
        foreach ($notas as $n) {
            if (preg_match('/^nfedev-(\d+)-/', (string) $n->focus_ref, $m)) {
                $porNota[$n->id] = (int) $m[1];
                $empresa[$n->id] = (int) $n->empresa_id;
            }
        }
        if ($porNota === []) {
            return collect();
        }
        $devs = static::withoutGlobalScopes()->whereIn('id', array_unique($porNota))
            ->with(['entrada' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'numero', 'nome_emitente', 'cnpj_emitente')])
            ->get()->keyBy('id');

        return collect($porNota)
            ->map(fn ($devId) => $devs->get($devId))
            ->filter(fn ($d, $notaId) => $d && (int) $d->empresa_id === $empresa[$notaId]);
    }

    public function estornada(): bool
    {
        return $this->estornada_em !== null;
    }
}
