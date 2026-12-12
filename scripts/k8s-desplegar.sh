#!/usr/bin/env bash
# Despliegue completo de Papiers en Kubernetes.
# Funciona con Docker Desktop (Kubernetes activado), minikube o kind.
# En Windows se ejecuta desde Git Bash:  bash scripts/k8s-desplegar.sh
#
# Opciones:
#   --sin-build   no vuelve a construir las imagenes (usa las que ya existen)
set -euo pipefail

cd "$(dirname "$0")/.."
NS=papiers
VERSION=1.0

# servicio -> carpeta con su Dockerfile
declare -A CARPETAS=(
  [frontend]=frontend
  [gateway]=gateway
  [identity]=services/ms-identity
  [catalog]=services/ms-catalog
  [inventory]=services/ms-inventory
  [purchase]=services/ms-purchase
  [notifications]=services/ms-notifications
  [ms-auditoria]=services/ms-auditoria
  [ms-reportes]=services/ms-reportes
)
LARAVEL_CON_BD=(identity catalog inventory purchase notifications)

paso() { echo; echo "==> $*"; }

CONTEXTO=$(kubectl config current-context)
paso "Cluster actual: $CONTEXTO"

# 1. Imagenes
if [[ "${1:-}" != "--sin-build" ]]; then
  for svc in "${!CARPETAS[@]}"; do
    paso "Construyendo papiers/$svc:$VERSION"
    docker build -t "papiers/$svc:$VERSION" "${CARPETAS[$svc]}"
  done
fi

# Docker Desktop comparte las imagenes con Kubernetes; minikube y kind necesitan cargarlas
case "$CONTEXTO" in
  minikube)
    for svc in "${!CARPETAS[@]}"; do
      paso "Cargando papiers/$svc:$VERSION en minikube"
      minikube image load "papiers/$svc:$VERSION"
    done ;;
  kind-*)
    for svc in "${!CARPETAS[@]}"; do
      paso "Cargando papiers/$svc:$VERSION en kind"
      kind load docker-image "papiers/$svc:$VERSION" --name "${CONTEXTO#kind-}"
    done ;;
esac

# 2. Manifiestos
paso "Aplicando manifiestos de k8s/"
kubectl apply -f k8s/00-namespace.yaml
kubectl apply -f k8s/

# 3. Infraestructura lista
paso "Esperando MySQL y RabbitMQ (la primera vez tarda 1-2 minutos)"
kubectl -n "$NS" rollout status statefulset/mysql --timeout=300s
kubectl -n "$NS" rollout status statefulset/mysql-purchase --timeout=300s
kubectl -n "$NS" rollout status deployment/rabbitmq --timeout=300s

# Bitacora inalterable (RNF18): tabla, triggers y permisos de solo INSERT y SELECT. Idempotente, no borra datos.
paso "Esquema inmutable de ms-auditoria"
kubectl -n "$NS" exec -i mysql-0 -- sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot --default-character-set=utf8mb4' \
  < services/ms-auditoria/sql/schema.sql

# Las imagenes nuevas llevan la misma etiqueta: sin reiniciar, los pods seguirian con el codigo anterior
if [[ "${1:-}" != "--sin-build" ]]; then
  paso "Reiniciando los pods con las imagenes nuevas"
  kubectl -n "$NS" rollout restart deployment "${!CARPETAS[@]}" ms-auditoria-worker ms-reportes-worker
fi

# 4. Microservicios listos
for d in frontend gateway identity catalog inventory purchase mailpit notifications ms-auditoria ms-auditoria-worker ms-reportes ms-reportes-worker; do
  kubectl -n "$NS" rollout status "deployment/$d" --timeout=300s
done

# 5. Tablas y usuario administrador (idempotente: se puede repetir)
for svc in "${LARAVEL_CON_BD[@]}"; do
  paso "Migraciones de $svc"
  kubectl -n "$NS" exec "deployment/$svc" -- php artisan migrate --force
done
paso "Usuario administrador (identity)"
kubectl -n "$NS" exec deployment/identity -- php artisan db:seed --force

# 6. Resumen
paso "Estado del despliegue"
kubectl -n "$NS" get pods,svc,hpa

cat <<EOF

Listo. Pagina web (NodePort 30006), con admin@papiers.test / Admin12345!:
  Docker Desktop : http://localhost:30006
  minikube       : minikube service frontend -n $NS --url
  cualquiera     : kubectl -n $NS port-forward svc/frontend 8006:8000   ->  http://localhost:8006

API Gateway (NodePort 30000), unica entrada a los microservicios:
  Docker Desktop : http://localhost:30000/api
  minikube       : minikube service gateway -n $NS --url
  cualquiera     : kubectl -n $NS port-forward svc/gateway 8000:8000   ->  http://localhost:8000/api

Prueba rapida:
  curl http://localhost:30000/api/reportes/health
EOF
