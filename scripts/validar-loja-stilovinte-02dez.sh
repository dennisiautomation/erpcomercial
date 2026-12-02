#!/bin/bash
# Validação da loja online da STILO VINTE (02/12/2026) — ✅/❌ por cenário.
# Lojas físicas no site (mapa, retirada por unidade com o estoque da unidade) + modelo exclusivo "stilovinte".
#
# Roda os testes da pasta indicada num MySQL + pgvector DESCARTÁVEIS (containers próprios, rede própria,
# nunca produção nem homologação). Serve de "antes" (PASTA = cópia da main com o arquivo de teste) e de "depois".
#
# Uso:  scripts/validar-loja-stilovinte-02dez.sh                      # esta pasta, só os testes desta entrega
#       FILTRO="tests/Feature/App/Loja" scripts/validar-loja-stilovinte-02dez.sh   # todos os da loja online
#       FILTRO="" scripts/validar-loja-stilovinte-02dez.sh            # a suíte inteira
#       PASTA=/caminho/da/copia scripts/validar-loja-stilovinte-02dez.sh
# Ao terminar: docker rm -f erp-teste-stilo-mysql erp-teste-stilo-vector
PASTA=${PASTA:-$(cd "$(dirname "$0")/.." && pwd)}
IMAGEM=${IMAGEM:-erp-com-app:latest}
VENDOR=${VENDOR:-/home/ubuntu/apps/erp-main-teste/vendor}   # a imagem de produção não traz o phpunit
FILTRO=${FILTRO-tests/Feature/App/LojaRetiradaUnidadeTest.php}
LOG=${LOG:-/tmp/validar-loja-stilovinte.log}
M=erp-teste-stilo-mysql

if ! docker ps --format '{{.Names}}' | grep -qx $M; then
  docker run -d --rm --name $M --tmpfs /var/lib/mysql:rw,size=1500m \
    -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=erp_comercial_test -e MYSQL_USER=erp_user -e MYSQL_PASSWORD=erp_password \
    mysql:8.0 --innodb-use-native-aio=0 >/dev/null
  docker run -d --rm --name erp-teste-stilo-vector --network container:$M \
    -e POSTGRES_USER=agente -e POSTGRES_DB=agente_busca -e POSTGRES_PASSWORD=postgres pgvector/pgvector:pg16 >/dev/null
  for i in $(seq 1 60); do docker exec $M mysqladmin -uerp_user -perp_password ping 2>/dev/null | grep -q alive && break; sleep 2; done
fi

docker run --rm --network container:$M -v "$PASTA":/src:ro -v "$VENDOR":/vendor:ro \
  -e PHPUNIT_ARGS="$FILTRO" --entrypoint "" "$IMAGEM" bash -c '
  set -e; mkdir -p /w && cp -a /src/. /w/ && cp -a /vendor /w/vendor && cd /w && rm -f bootstrap/cache/*.php
  export DB_HOST=127.0.0.1 VECTOR_DB_HOST=127.0.0.1 VECTOR_DB_PASSWORD=postgres APP_KEY=base64:$(head -c32 /dev/urandom|base64)
  [ -f .env ] || cp .env.example .env 2>/dev/null || touch .env
  php -d memory_limit=1G vendor/bin/phpunit --testdox --colors=never $PHPUNIT_ARGS 2>&1' > "$LOG"

grep -E '^ *(✔|✘|⚠|↩)' "$LOG" | sed -E 's/^ *✔/✅/; s/^ *(✘|⚠|↩)/❌/'
ok=$(grep -cE '^ *✔' "$LOG"); ruim=$(grep -cE '^ *(✘|⚠|↩)' "$LOG")
echo "----"
echo "$ok ✅ / $ruim ❌   (pasta: $PASTA · registro completo: $LOG)"
grep -E '^(Tests:|OK )' "$LOG" | tail -1
[ "$ruim" -eq 0 ] && [ "$ok" -gt 0 ]
