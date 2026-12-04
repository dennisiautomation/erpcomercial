<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Promoção: cartão "Sem desconto" (04/12/2026, Pedro/STILO + decisão do Dennis). `cartao_tipo = 'normal'`:
 * a promoção baixa só o à vista e o cartão fica no preço normal do produto (débito e crédito de cada um).
 * "Regra da loja" (null) não muda — a DONA DOURO usa assim nas promoções de dezembro.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE promocao_itens MODIFY cartao_tipo ENUM('preco','percentual','normal') NULL");
    }

    public function down(): void
    {
        // Item "Sem desconto" volta para "Regra da loja" antes de tirar o valor do enum
        DB::table('promocao_itens')->where('cartao_tipo', 'normal')->update(['cartao_tipo' => null, 'cartao_valor' => null]);
        DB::statement("ALTER TABLE promocao_itens MODIFY cartao_tipo ENUM('preco','percentual') NULL");
    }
};
