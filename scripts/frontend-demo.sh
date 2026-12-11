#!/usr/bin/env bash
# Levanta el frontend web (Laravel + Bootstrap) en http://127.0.0.1:8006 conectado al API Gateway.
# No requiere PHP ni Node en el equipo: usa Docker (imagen node:22 para los estilos y la del gateway para PHP 8.4).
#
#   bash scripts/frontend-demo.sh                                  # gateway de minikube
#   API_GATEWAY_URL=http://127.0.0.1:8000 bash scripts/frontend-demo.sh   # gateway de docker compose
#
# Se detiene con Ctrl+C.
set -euo pipefail

cd "$(dirname "$0")/../frontend"
FRONT=$(pwd)
USUARIO="$(id -u):$(id -g)"
IMAGEN_PHP=${IMAGEN_PHP:-papiers/gateway:1.0}
PUERTO=${PUERTO:-8006}
GATEWAY=${API_GATEWAY_URL:-$(minikube service gateway -n papiers --url)}

paso() { echo; echo "==> $*"; }

# 1. Estilos y JavaScript (Bootstrap) compilados con Vite
if [[ ! -f public/build/manifest.json ]]; then
  paso "Compilando estilos (npm install + vite build)"
  docker run --rm --user "$USUARIO" -e HOME=/tmp -v "$FRONT":/app -w /app node:22 \
    sh -c "npm install --no-audit --no-fund && npm run build"
fi

# 2. Dependencias de PHP
if [[ ! -f vendor/autoload.php ]]; then
  paso "Instalando dependencias de PHP (composer install)"
  docker run --rm --user "$USUARIO" -e HOME=/tmp -e COMPOSER_HOME=/tmp -v "$FRONT":/var/www -w /var/www \
    "$IMAGEN_PHP" composer install --no-interaction --prefer-dist
fi

mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache

# 3. Servidor. Sesiones y cache en archivos: el frontend no necesita base de datos propia.
paso "Frontend en http://127.0.0.1:$PUERTO  (gateway: $GATEWAY)"
exec docker run --rm -it --name papiers-frontend --network host --user "$USUARIO" \
  -v "$FRONT":/var/www -w /var/www \
  -e APP_KEY="base64:$(head -c 32 /dev/urandom | base64)" \
  -e APP_ENV=local -e APP_DEBUG=true -e APP_URL="http://127.0.0.1:$PUERTO" \
  -e API_GATEWAY_URL="$GATEWAY" \
  -e SESSION_DRIVER=file -e CACHE_STORE=file -e QUEUE_CONNECTION=sync -e DB_CONNECTION=sqlite \
  -e LOG_CHANNEL=stderr \
  "$IMAGEN_PHP" php artisan serve --host=127.0.0.1 --port="$PUERTO" --no-reload
