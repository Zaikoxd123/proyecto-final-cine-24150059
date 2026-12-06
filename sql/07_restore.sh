#!/bin/bash
# Restaura cine_db desde un respaldo de backups/.
# Uso: bash sql/07_restore.sh                      (usa el respaldo mas reciente)
#      bash sql/07_restore.sh backups/archivo.sql  (usa el archivo indicado)
# Si mysql no esta en el PATH:  MYSQL="/ruta/a/mysql" bash sql/07_restore.sh

set -e

DIR="$(cd "$(dirname "$0")/.." && pwd)"
CNF="$DIR/config/mysql-backup.cnf"
MYSQL="${MYSQL:-mysql}"
ARCHIVO="${1:-$(ls -t "$DIR"/backups/cine_db_*.sql 2>/dev/null | head -n 1)}"

if [ -z "$ARCHIVO" ] || [ ! -f "$ARCHIVO" ]; then
    echo "ERROR: no se encontro ningun respaldo para restaurar."
    exit 1
fi

echo "Respaldo a restaurar: $ARCHIVO"
read -r -p "Esto reemplaza la base cine_db actual. Continuar? (s/N) " RESPUESTA
if [ "$RESPUESTA" != "s" ] && [ "$RESPUESTA" != "S" ]; then
    echo "Restauracion cancelada."
    exit 0
fi

"$MYSQL" --defaults-extra-file="$CNF" < "$ARCHIVO"

# Los usuarios, roles y permisos no viajan en el respaldo de la base: se recrean
"$MYSQL" --defaults-extra-file="$CNF" < "$DIR/sql/03_users_roles.sql"
"$MYSQL" --defaults-extra-file="$CNF" < "$DIR/sql/05_procedures.sql"

echo "Restauracion completada."
