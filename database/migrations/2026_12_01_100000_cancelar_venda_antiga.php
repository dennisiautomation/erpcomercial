<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cancelar venda antiga sem abrir caixa (01/12/2026). Só acrescenta colunas.
 *
 * - vendas: quem cancelou, quando e por quê (antes só a auditoria sabia quem/quando,
 *   e o motivo não era pedido).
 * - movimentacoes_caixa.apos_fechamento: o estorno lançado no caixa do dia da venda
 *   DEPOIS de ele fechado. Abate do total vendido daquele caixa, mas fica fora da
 *   conta da gaveta — o fechamento contado no dia não muda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendas', function (Blueprint $table) {
            $table->timestamp('cancelada_em')->nullable()->after('status');
            // Sem chave estrangeira de propósito: criar a FK copiaria a tabela inteira (288 mil vendas em
            // produção) com a loja vendendo. Só coluna = ALTER instantâneo. O vínculo é o Venda::canceladaPor().
            $table->unsignedBigInteger('cancelada_por')->nullable()->after('cancelada_em');
            $table->string('cancelamento_motivo', 500)->nullable()->after('cancelada_por');
        });

        Schema::table('movimentacoes_caixa', function (Blueprint $table) {
            $table->boolean('apos_fechamento')->default(false)->after('descricao');
        });
    }

    public function down(): void
    {
        // Sem a marca, o estorno feito depois do fechamento voltaria a entrar na conta
        // da gaveta de um caixa já conferido — não desfaz se houver algum lançado.
        if (\Illuminate\Support\Facades\DB::table('movimentacoes_caixa')->where('apos_fechamento', true)->exists()) {
            throw new \RuntimeException('Há cancelamentos lançados depois do fechamento do caixa; desfazer esta migration mudaria caixas já fechados.');
        }

        Schema::table('movimentacoes_caixa', function (Blueprint $table) {
            $table->dropColumn('apos_fechamento');
        });

        Schema::table('vendas', function (Blueprint $table) {
            $table->dropColumn(['cancelada_em', 'cancelada_por', 'cancelamento_motivo']);
        });
    }
};
