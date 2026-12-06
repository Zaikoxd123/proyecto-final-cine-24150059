#!/bin/bash
# Respaldo de cine_db con mysqldump.
# Uso: bash sql/06_backup.sh
# Si mysqldump no esta en el PATH:  MYSQLDUMP="/ruta/a/mysqldump" bash sql/06_backup.sh

set -e

DIR="$(cd "$(dirname "$0")/.." && pwd)"
CNF="$DIR/config/mysql-backup.cnf"
DESTINO="$DIR/backups"
MYSQLDUMP="${MYSQLDUMP:-mysqldump}"
ARCHIVO="$DESTINO/cine_db_$(date +%Y%m%d_%H%M%S).sql"

mkdir -p "$DESTINO"

if ! "$MYSQLDUMP" --defaults-extra-file="$CNF" \
    --single-transaction --routines --triggers --events --no-tablespaces \
    --databases cine_db > "$ARCHIVO"; then
    rm -f "$ARCHIVO"
    echo "ERROR: no se pudo generar el respaldo."
    exit 1
fi

# Conserva solo los respaldos de los ultimos 7 dias
find "$DESTINO" -name 'cine_db_*.sql' -mtime +7 -delete

echo "Respaldo creado: $ARCHIVO"
