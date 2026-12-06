#!/usr/bin/env bash
# Salud: servicio activo + proceso vivo. (El ping RakNet UDP se agrega al validar el motor.)
systemctl is-active --quiet argentinacraft && echo "OK: argentinacraft activo" || { echo "FALLA: argentinacraft caído"; exit 1; }
