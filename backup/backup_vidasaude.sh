#!/bin/sh
# =====================================================================
# VidaSaúde - Backup para servidor Linux (NF010)
# Mesmo objetivo do backup_vidasaude.bat, usando o cron do Linux.
#
# Para agendar a cada 2 horas, rode "crontab -e" e adicione a linha:
#   0 */2 * * * /caminho/do/projeto/backup/backup_vidasaude.sh
# =====================================================================

DESTINO="/var/backups/vidasaude"
BANCO="vidasaude"
USUARIO="root"
DATAHORA=$(date +%Y-%m-%d_%H-%M)

mkdir -p "$DESTINO/$DATAHORA"

if mysqldump -u "$USUARIO" --single-transaction --routines --databases "$BANCO" > "$DESTINO/$DATAHORA/vidasaude.sql" 2>> "$DESTINO/erros.log"; then
    echo "$DATAHORA - Backup concluido" >> "$DESTINO/backup.log"
else
    echo "$DATAHORA - FALHA no backup" >> "$DESTINO/backup.log"
fi
