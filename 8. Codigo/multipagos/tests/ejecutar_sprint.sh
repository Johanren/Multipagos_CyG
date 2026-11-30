#!/usr/bin/env bash
# Ejecución oficial de pruebas de un sprint, con evidencias.
#   bash tests/ejecutar_sprint.sh 1 "/c/xampp/htdocs/harol_soft/5. Pruebas unitarias/Sprint 1/evidencias"
# Corre: unitarias, integración/seguridad, concurrencia y carga (con volumen sintético
# que se retira al final). Solo DEV/UAT.
set -u
SPRINT="${1:-1}"
DEST="${2:-storage/evidencias_sprint$SPRINT}"
PHP="${PHP:-/c/xampp/php/php.exe}"
cd "$(dirname "$0")/.."
mkdir -p "$DEST"
limpio() { sed 's/\x1b\[[0-9;]*m//g'; }
{
  echo "EJECUCIÓN OFICIAL DE PRUEBAS · SPRINT $SPRINT · Multipagos C&G"
  echo "Fecha: $(date '+%d/%m/%Y %H:%M:%S %z')"
  echo "Equipo: $(uname -s) · $("$PHP" -r 'echo "PHP ", PHP_VERSION, " ", php_uname("s"), " ", php_uname("r");')"
  echo "Base de datos: $(/c/xampp/mysql/bin/mysql -uroot -N -e 'select version()' 2>/dev/null)"
  echo "Servidor web: $(/c/xampp/apache/bin/httpd.exe -v 2>/dev/null | head -1)"
  echo "Código: rama $(git rev-parse --abbrev-ref HEAD 2>/dev/null) · último commit $(git log -1 --format='%h %ci' 2>/dev/null) · cambios sin confirmar: $(git status --porcelain 2>/dev/null | wc -l) archivos"
  echo "Versión de la aplicación: $("$PHP" -r 'require "app/bootstrap.php"; echo config("app.version");')"
} > "$DEST/00_entorno.txt"

PRUEBAS_JSON="$DEST/01_unitarias.json" "$PHP" tests/unitarias.php 2>&1 | limpio > "$DEST/01_unitarias.txt"
PRUEBAS_JSON="$DEST/02_integracion.json" "$PHP" tests/integracion.php 2>&1 | limpio > "$DEST/02_integracion.txt"
"$PHP" tests/carga/concurrencia_sku.php --procesos=24 --por=40 2>&1 | limpio > "$DEST/03_concurrencia_sku.txt"
if [ "$SPRINT" = "1" ]; then
  "$PHP" tests/carga/sembrar_volumen.php --productos=5000 --bitacora=300000 --usuarios=300 2>&1 | limpio > "$DEST/04_volumen.txt"
  "$PHP" tests/carga/carga.php --usuarios=30 --solicitudes=2000 2>&1 | limpio > "$DEST/05_carga.txt"
  "$PHP" tests/carga/limpiar_volumen.php --dejar=1000 2>&1 | grep -v -E '^(Table|.*status|.*note|.*optimize)' | limpio > "$DEST/06_limpieza.txt"
  NLOG=07
else
  # Sprint 2 en adelante: concurrencia del inventario, volumen de operaciones y carga de registros
  "$PHP" tests/carga/concurrencia_ventas.php --vendedores=24 --intentos=15 --stock=200 --entradas=6 2>&1 | limpio > "$DEST/04_concurrencia_ventas.txt"
  "$PHP" tests/carga/sembrar_volumen.php --productos=5000 --bitacora=300000 --usuarios=300 --operaciones=200000 2>&1 | limpio > "$DEST/05_volumen.txt"
  "$PHP" tests/carga/carga.php --usuarios=30 --solicitudes=2000 2>&1 | limpio > "$DEST/06_carga_consultas.txt"
  "$PHP" tests/carga/carga_operaciones.php --sesiones=20 --operaciones=800 2>&1 | limpio > "$DEST/07_carga_operaciones.txt"
  "$PHP" tests/carga/limpiar_volumen.php --dejar=1000 2>&1 | grep -v -E '^(Table|.*status|.*note|.*optimize)' | limpio > "$DEST/08_limpieza.txt"
  NLOG=09
fi
"$PHP" tests/qa_usuarios.php --desactivar > /dev/null 2>&1
LOG="storage/logs/app-$(date +%Y-%m-%d).log"
{ echo "Errores registrados por la aplicación durante la ejecución:"; [ -s "$LOG" ] && cat "$LOG" || echo "(ninguno)"; } > "$DEST/${NLOG}_log_errores.txt"
grep -h "Resultado\|CUMPLE\|Rendimiento\|Latencia\|Errores:" "$DEST"/0*.txt
