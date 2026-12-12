#!/usr/bin/env bash
# Vacia los datos de negocio de Papiers en Kubernetes y carga un catalogo realista.
#
# SE BORRA (de forma irreversible):
#   catalogo (productos, categorias), inventario (saldos y movimientos), compras (proveedores y ordenes),
#   notificaciones, reportes (ms-reportes) y la bitacora de auditoria (ms-auditoria).
# SE CONSERVA:
#   usuarios y roles (ms-identity), incluido admin@papiers.test.
#
# Uso:
#   bash scripts/reiniciar-datos-demo.sh --simular      # solo muestra que tablas vaciaria, no borra nada
#   bash scripts/reiniciar-datos-demo.sh                # pide confirmacion, vacia y carga el catalogo
#   bash scripts/reiniciar-datos-demo.sh --solo-limpiar # vacia y no carga el catalogo
#   bash scripts/reiniciar-datos-demo.sh --si           # sin pregunta (para uso en scripts)
set -euo pipefail

NS="${NAMESPACE:-papiers}"
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
SIMULAR=0; SOLO_LIMPIAR=0; SI=0
for a in "$@"; do
  case "$a" in
    --simular) SIMULAR=1 ;;
    --solo-limpiar) SOLO_LIMPIAR=1 ;;
    --si) SI=1 ;;
    -h|--help) sed -n '2,16p' "$0"; exit 0 ;;
    *) echo "Opcion desconocida: $a"; exit 1 ;;
  esac
done

paso() { printf '\n==> %s\n' "$*"; }

# Tablas que NO se tocan (infraestructura de Laravel y cuentas de acceso)
EXCLUIR="'migrations','cache','cache_locks','jobs','job_batches','failed_jobs','sessions','users','password_reset_tokens','personal_access_tokens'"

mysql_en() { # $1 = pod ; el resto = argumentos de mysql
  local pod="$1"; shift
  kubectl -n "$NS" exec -i "$pod" -- mysql -h127.0.0.1 -uroot -proot "$@" 2> >(grep -v -i 'password on the command line' >&2)
}

vaciar() { # $1 = pod ; $2.. = bases de datos
  local pod="$1"; shift
  local lista; lista=$(printf "'%s'," "$@"); lista="${lista%,}"
  local sql; sql="$(mysql_en "$pod" -N -B -e "SELECT CONCAT('TRUNCATE TABLE \`',table_schema,'\`.\`',table_name,'\`;') FROM information_schema.tables WHERE table_type='BASE TABLE' AND table_schema IN ($lista) AND table_name NOT IN ($EXCLUIR) ORDER BY table_schema, table_name;")"
  if [[ -z "$sql" ]]; then echo "  (sin tablas que vaciar en: $*)"; return; fi
  echo "$sql" | sed 's/^TRUNCATE TABLE /  - /; s/;$//'
  if [[ $SIMULAR -eq 0 ]]; then
    { echo "SET FOREIGN_KEY_CHECKS=0;"; echo "$sql"; echo "SET FOREIGN_KEY_CHECKS=1;"; } | mysql_en "$pod"
  fi
}

paso "Comprobando el cluster"
kubectl -n "$NS" get pod mysql-0 mysql-purchase-0 >/dev/null || { echo "No se encuentran los pods de MySQL en el namespace '$NS'. ¿Esta desplegado Kubernetes?"; exit 1; }

if [[ $SIMULAR -eq 0 && $SI -eq 0 ]]; then
  cat <<AVISO

Se van a BORRAR los datos de negocio (catalogo, inventario, compras, notificaciones, reportes y auditoria).
Se conservan los usuarios y roles. Esta accion no se puede deshacer.
AVISO
  read -r -p "Escribe BORRAR para continuar: " resp
  [[ "$resp" == "BORRAR" ]] || { echo "Cancelado. No se borro nada."; exit 1; }
fi

[[ $SIMULAR -eq 1 ]] && paso "SIMULACION: tablas que se vaciarian (no se borra nada)" || paso "Vaciando tablas"
echo "mysql (catalogo, inventario, notificaciones, auditoria, reportes):"
vaciar mysql-0 papiers_catalog papiers_inventory papiers_notifications db_auditoria db_reportes
echo "mysql-purchase (compras):"
vaciar mysql-purchase-0 papiers_purchase

if [[ $SIMULAR -eq 1 ]]; then
  echo; echo "Simulacion terminada: no se modifico nada."; exit 0
fi

echo; echo "Datos vaciados. Usuarios y roles intactos."

if [[ $SOLO_LIMPIAR -eq 1 ]]; then exit 0; fi

paso "Cargando el catalogo"
GATEWAY="$(minikube service gateway -n "$NS" --url | head -n 1)"
python3 "$RAIZ/scripts/sembrar-catalogo-demo.py" --gateway "$GATEWAY"

cat <<FIN

Listo. ms-reportes y ms-auditoria se actualizan con los eventos de RabbitMQ; si el dashboard
aun sale vacio, espera unos segundos y recarga.
FIN
