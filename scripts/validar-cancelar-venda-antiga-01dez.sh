#!/bin/bash
# Validação do "cancelar venda antiga sem abrir caixa" (01/12/2026) — ✅/❌ por cenário.
#
# Roda tests/Feature/App/CancelarVendaAntigaTest.php da pasta indicada num banco de
# teste descartável (nunca produção nem homologação) e imprime uma linha por cenário.
# Serve de "antes" (PASTA = cópia da main com o arquivo de teste) e de "depois".
#
# Uso:  scripts/validar-cancelar-venda-antiga-01dez.sh            # esta pasta
#       PASTA=/caminho/da/copia scripts/validar-cancelar-venda-antiga-01dez.sh
#
# Precisa de: um MySQL de teste na rede $REDE atendendo por $DB_HOST (banco
# erp_comercial_test, usuário erp_user/erp_password), um pgvector de teste atendendo por
# $VECTOR_HOST (banco agente_busca, usuário agente/teste) e uma pasta vendor com o phpunit
# (a imagem de produção não traz) — por padrão a da worktree da cafeteria, mesmo composer.lock.
PASTA=${PASTA:-$(cd "$(dirname "$0")/.." && pwd)}
REDE=${REDE:-erp-cafeteria-homolog_cafnet}
IMAGEM=${IMAGEM:-erp-caf-app:latest}
VENDOR=${VENDOR:-/home/ubuntu/apps/erp-cafeteria/vendor}
DB_HOST=${DB_HOST:-mysql-cancelar}
VECTOR_HOST=${VECTOR_HOST:-vector-cancelar}   # pgvector descartável (as migrations criam a busca de produtos nele)
FILTRO=${FILTRO:-tests/Feature/App/CancelarVendaAntigaTest.php}

saida=$(docker run --rm --user 1000:1000 --network "$REDE" \
  -v "$PASTA":/var/www -v "$VENDOR":/var/www/vendor:ro -w /var/www \
  -e DB_HOST="$DB_HOST" -e DB_DATABASE=erp_comercial_test -e DB_USERNAME=erp_user -e DB_PASSWORD=erp_password \
  -e VECTOR_DB_HOST="$VECTOR_HOST" -e VECTOR_DB_DATABASE=agente_busca -e VECTOR_DB_USERNAME=agente -e VECTOR_DB_PASSWORD=teste \
  -e APP_KEY='base64:dGVzdGUtY2FuY2VsYXItdmVuZGEtYW50aWdhLTAxZHo=' \
  --entrypoint "" "$IMAGEM" php vendor/bin/phpunit --testdox --colors=never $FILTRO 2>&1)

echo "$saida" | grep -E '^ *(✔|✘|⚠|↩)' | sed -E 's/^ *✔/✅/; s/^ *(✘|⚠|↩)/❌/'
ok=$(echo "$saida" | grep -cE '^ *✔')
ruim=$(echo "$saida" | grep -cE '^ *(✘|⚠|↩)')
echo "----"
echo "$ok ✅ / $ruim ❌   (pasta: $PASTA)"
if [ "${DETALHE:-0}" = "1" ] || [ $((ok + ruim)) -eq 0 ]; then echo "$saida" | tail -80; fi
[ "$ruim" -eq 0 ] && [ "$ok" -gt 0 ]
