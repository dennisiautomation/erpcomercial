<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Razão social própria da loja (07/12/2026, MISS MERLINDA).
 *
 * Um grupo pode ter lojas em CNPJs de donos diferentes dentro da mesma empresa do ERP
 * (ex.: MARDEANE C DA SILVA e M F S SANTOS COMERCIO LTDA na MISS MERLINDA). A nota e a
 * empresa na Focus precisam sair com a razão social do CNPJ da loja. Vazio = usa a da empresa.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('unidades', 'razao_social')) {
            Schema::table('unidades', function (Blueprint $table) {
                $table->string('razao_social', 255)->nullable()->after('cnpj');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('unidades', 'razao_social')) {
            Schema::table('unidades', function (Blueprint $table) {
                $table->dropColumn('razao_social');
            });
        }
    }
};
