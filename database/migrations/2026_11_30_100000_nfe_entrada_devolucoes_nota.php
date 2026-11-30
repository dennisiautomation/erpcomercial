<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NF-e de devolução de compra (30/11/2026): a devolução ao fornecedor aponta para a
 * nota que o ERP emitiu para ela (a última tentativa; rejeitada pode ser reenviada).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nfe_entrada_devolucoes', function (Blueprint $table) {
            $table->foreignId('nota_fiscal_id')->nullable()->after('documento')
                ->constrained('notas_fiscais')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('nfe_entrada_devolucoes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nota_fiscal_id');
        });
    }
};
