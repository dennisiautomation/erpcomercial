#!/bin/bash
# Acerto do passado (01/12/2026): comissão que ficou "pendente" em venda JÁ cancelada.
# Até esta entrega, cancelar a venda não mexia na comissão — ela seguia na lista "a pagar".
#
# Sem argumento só LISTA (não grava nada). Com APLICAR=1 guarda antes as linhas num arquivo
# e marca essas comissões como 'cancelada' (as já pagas não são tocadas).
#
# Uso:  scripts/acertar-comissoes-vendas-canceladas-01dez.sh                 # lista (CSV na saída)
#       APLICAR=1 scripts/acertar-comissoes-vendas-canceladas-01dez.sh       # grava
# MYSQL = container do banco (padrão: produção, erp-com-mysql). Só rodar com a ordem do Dennis.
MYSQL=${MYSQL:-erp-com-mysql}
GUARDA=${GUARDA:-$HOME/erp-backups/comissoes-vendas-canceladas-$(date +%Y%m%d-%H%M).tsv}
sql() { docker exec -i "$MYSQL" sh -c 'mysql --default-character-set=utf8mb4 -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" '"$1"' 2>/dev/null'; }

ONDE="FROM comissoes c JOIN vendas v ON v.id = c.venda_id
      WHERE v.status = 'cancelada' AND c.status = 'pendente' AND c.deleted_at IS NULL"

echo "empresa;loja;venda;data_venda;vendedor;valor_venda;percentual;comissao;comissao_id"
echo "SELECT CONCAT_WS(';', COALESCE(e.nome_fantasia, e.razao_social), u.nome, v.numero, DATE_FORMAT(v.created_at, '%d/%m/%Y'),
             COALESCE(us.name, '-'), REPLACE(c.valor_venda, '.', ','), REPLACE(c.percentual, '.', ','), REPLACE(c.valor_comissao, '.', ','), c.id)
      FROM comissoes c JOIN vendas v ON v.id = c.venda_id
      JOIN empresas e ON e.id = c.empresa_id JOIN unidades u ON u.id = v.unidade_id LEFT JOIN users us ON us.id = c.user_id
      WHERE v.status = 'cancelada' AND c.status = 'pendente' AND c.deleted_at IS NULL
      ORDER BY e.id, v.created_at;" | sql "-N -B"

echo "----" >&2
echo "SELECT CONCAT(COALESCE(e.nome_fantasia, e.razao_social), ': ', COUNT(*), ' comissões, R\$ ', REPLACE(SUM(c.valor_comissao), '.', ','))
      FROM comissoes c JOIN vendas v ON v.id = c.venda_id JOIN empresas e ON e.id = c.empresa_id
      WHERE v.status = 'cancelada' AND c.status = 'pendente' AND c.deleted_at IS NULL GROUP BY e.id;" | sql "-N -B" >&2

if [ "${APLICAR:-0}" != "1" ]; then
  echo "Nada foi gravado. Para gravar: APLICAR=1 $0" >&2
  exit 0
fi

mkdir -p "$(dirname "$GUARDA")"
echo "SELECT c.* $ONDE;" | sql "-B" > "$GUARDA" || { echo "Não consegui guardar as linhas; nada foi gravado." >&2; exit 1; }
[ -s "$GUARDA" ] || { echo "Nenhuma comissão a acertar." >&2; exit 0; }
echo "UPDATE comissoes c JOIN vendas v ON v.id = c.venda_id SET c.status = 'cancelada', c.updated_at = NOW()
      WHERE v.status = 'cancelada' AND c.status = 'pendente' AND c.deleted_at IS NULL; SELECT CONCAT(ROW_COUNT(), ' comissões marcadas como cancelada');" | sql "-N -B" >&2
echo "Linhas de antes guardadas em $GUARDA (para desfazer: voltar o status a 'pendente' pelos ids desse arquivo)." >&2
