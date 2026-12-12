# Papiers · Sistema de inventario con microservicios

Proyecto de **Ingeniería de Software II** (Unal). Papiers gestiona catálogo, inventario, compras, notificaciones,
auditoría y reportes de una papelería. Cada área es un microservicio independiente, con su propia base de datos.
Todos se exponen únicamente a través de un **API Gateway**.

📁 Documentación del proyecto (diagramas, entregas): [Google Drive](https://drive.google.com/drive/folders/1DMCePx0SKPAbNWL8jT4J1vI1lHc_dZb1?usp=sharing)

---

## Arquitectura

```mermaid
flowchart LR
    C[Cliente<br/>Thunder Client · Locust · navegador] -->|"http://localhost:8000/api"| GW[API Gateway<br/>Laravel]

    subgraph Red interna de Docker
        GW --> ID[ms-identity]
        GW --> CA[ms-catalog]
        GW --> IN[ms-inventory]
        GW --> PU[ms-purchase]
        GW --> NO[ms-notifications]
        GW --> AU[ms-auditoria<br/>Flask]
        GW --> RE[ms-reportes<br/>Flask]

        PU -. REST .-> CA

        CA -- eventos --> MQ{{RabbitMQ<br/>exchange papiers.eventos}}
        IN -- eventos --> MQ
        PU -- eventos --> MQ
        MQ --> AUW[ms-auditoria-worker]
        MQ --> REW[ms-reportes-worker]
        AUW --> AUDB[(BD auditoría)]
        REW --> REDB[(BD reportes)]
        AU --> AUDB
        RE --> REDB
    end
```

- **Un solo punto de entrada:** solo el gateway publica un puerto (`8000`). Los microservicios no son alcanzables desde fuera de Docker.
- **Base de datos por servicio:** cada microservicio tiene su propio MySQL.
- **Comunicación síncrona (REST):** ms-purchase consulta a ms-catalog para validar productos antes de crear una orden, y ms-catalog a ms-purchase para validar el proveedor de un producto.
- **Comunicación asíncrona (RabbitMQ):** ms-catalog, ms-inventory y ms-purchase publican eventos en el exchange `papiers.eventos`. ms-auditoria y ms-reportes los consumen con workers propios.

## Microservicios

| Servicio | Tecnología | Responsabilidad | Rutas en el gateway |
|---|---|---|---|
| **API Gateway** | Laravel (PHP 8.4) | Punto único de entrada; enruta hacia cada servicio | `/api/*` |
| **ms-identity** | Laravel | Usuarios, roles y login con JWT | `/auth/login`, `/users`, `/roles` |
| **ms-catalog** | Laravel | Categorías y productos | `/categories`, `/products` |
| **ms-inventory** | Laravel | Stock, mínimo y máximo, reposición sugerida, bodegas y movimientos (entradas, salidas, ajustes, traslados) | `/inventory`, `/movements`, `/warehouses` |
| **ms-purchase** | Laravel | Proveedores y órdenes de compra | `/suppliers`, `/purchase-orders` |
| **ms-notifications** | Laravel | Registro y estado de notificaciones | `/notifications` |
| **ms-auditoria** | Flask (Python 3.12) | Bitácora inmutable de operaciones (sin PUT ni DELETE) | `/auditoria` |
| **ms-reportes** | Flask (Python 3.12) | Reportes de solo lectura construidos a partir de eventos | `/reportes/*` |

### Eventos (RabbitMQ)

| Evento | Publica | Routing key | Consume |
|---|---|---|---|
| `ProductoActualizado` | ms-catalog (crear, editar, desactivar) | `catalogo.producto.actualizado` | ms-reportes |
| `EstadoStockCambiado` | ms-inventory (registro, cambio de mínimo) | `inventario.estado_stock.cambiado` | ms-reportes |
| `MovimientoRegistrado` | ms-inventory (cada movimiento confirmado) | `inventario.movimiento.registrado` | ms-reportes, ms-auditoria |
| `OrdenCompraRegistrada` | ms-purchase (crear, enviar, cancelar una orden) | `compras.orden.registrada` | ms-auditoria |

Los consumidores usan confirmación manual (ACK), son idempotentes (un evento repetido no se duplica) y envían los mensajes
que no se pueden procesar a una cola de errores (DLQ).

## Requisitos

- Docker y Docker Compose (desarrollo local)
- Kubernetes (Docker Desktop, minikube o kind) y `kubectl` (despliegue, ver [Despliegue en Kubernetes](#despliegue-en-kubernetes))
- Python 3.10 o superior (solo para las pruebas de rendimiento)

## Puesta en marcha (desarrollo local con Docker Compose)

```bash
git clone https://github.com/macaaa9/ProyectoSoftwareII.git
cd ProyectoSoftwareII

# 1. Solo la primera vez: claves locales en .env (en Windows, desde Git Bash)
printf 'JWT_SECRET=%s\nAPP_KEY=base64:%s\n' "$(openssl rand -hex 32)" "$(openssl rand -base64 32)" > .env

# 2. Construir y levantar todo
docker compose up -d --build

# 3. Solo la primera vez: dependencias de los servicios Laravel
for s in identity catalog inventory notifications purchase gateway; do
  docker compose run --rm --no-deps $s composer install --no-interaction
done
docker compose restart identity catalog inventory notifications purchase gateway

# 4. Solo la primera vez: tablas y usuario administrador
for s in identity catalog inventory notifications purchase; do
  docker compose exec $s php artisan migrate --force
done
docker compose exec identity php artisan db:seed

# 5. Comprobar
curl http://localhost:8000/api/reportes/health
curl http://localhost:8000/api/auditoria/health
```

Para apagar sin perder datos: `docker compose down`. Con `docker compose down -v` se borran también las bases de datos.

### Puertos

| Puerto | Servicio | Uso |
|---|---|---|
| **8000** | API Gateway | Único acceso a los microservicios: `http://localhost:8000/api` |
| 15672 | RabbitMQ (consola) | `http://localhost:15672` · usuario `papiers` / `papiers123` |
| 8500 | Consul | `http://localhost:8500/ui` |

Los microservicios **no** publican puertos. Por ejemplo, `http://localhost:8007` (ms-reportes) debe rechazar la conexión.

## Despliegue en Kubernetes

Kubernetes es el entorno de despliegue del proyecto. Docker Compose (sección anterior) se usa solo para el desarrollo local.
Los manifiestos están en [`k8s/`](k8s/) y todo se despliega en el namespace `papiers`.

### Qué se despliega

| Manifiesto | Recursos | Para qué |
|---|---|---|
| `00-namespace.yaml` | Namespace | Aísla todo el sistema en `papiers` |
| `01-config-comun.yaml` | ConfigMap `laravel-comun`, Secret `laravel-secretos` | Variables comunes de los servicios Laravel: `APP_KEY`, `JWT_SECRET`, RabbitMQ y logs a `stderr` |
| `infra-dev.yaml` | StatefulSet + Service `mysql`, Deployments + Services `rabbitmq` y `consul` | MySQL con un volumen persistente (PVC) y un esquema y usuario propios por servicio. También el broker de eventos y el descubrimiento de servicios |
| `gateway.yaml` | Deployment + Service **NodePort 30000** | API Gateway: la **única** entrada a los microservicios |
| `frontend.yaml` | Deployment + Service **NodePort 30006** | Página web. Pide todos los datos al gateway |
| `identity.yaml`, `catalog.yaml`, `inventory.yaml`, `notifications.yaml` | Secret + Deployment + Service ClusterIP | Microservicios Laravel |
| `mailpit.yaml` | Deployment + Service ClusterIP + NetworkPolicy | Buzón de correo de pruebas |
| `purchase.yaml` | ConfigMap, Secret, PVC, StatefulSet `mysql-purchase`, Deployment + Service | ms-purchase con su propia instancia de MySQL |
| `ms-auditoria.yaml`, `ms-reportes.yaml` | ConfigMap, Secret, Deployment API (2 réplicas), Deployment worker, Service, NetworkPolicy | Servicios Flask, su consumidor de RabbitMQ y la regla de red: solo el gateway y Consul pueden llamarlos |
| `hpa.yaml` | 3 HorizontalPodAutoscaler | Escalado automático por CPU de `gateway` (1–4), `inventory` (1–3) y `ms-reportes` (2–5) |

Cada contenedor declara `requests`/`limits` de CPU y memoria y tiene sondas `readiness`/`liveness`.
Las credenciales están en Secrets. Son credenciales de desarrollo del proyecto de aula, no de producción.

### Requisitos

- Un clúster local. Puede ser **Docker Desktop** con Kubernetes activado (Settings → Kubernetes → Enable), **minikube** o **kind**.
- `kubectl` y Docker.
- **metrics-server**, que el HPA necesita para medir la CPU:

```bash
# minikube
minikube addons enable metrics-server

# Docker Desktop o kind (en Windows, desde Git Bash)
kubectl apply -f https://github.com/kubernetes-sigs/metrics-server/releases/latest/download/components.yaml
kubectl -n kube-system patch deployment metrics-server --type=json \
  -p '[{"op":"add","path":"/spec/template/spec/containers/0/args/-","value":"--kubelet-insecure-tls"}]'

kubectl top nodes   # unos 60 s después debe mostrar el consumo de CPU
```

### Despliegue con un comando

```bash
bash scripts/k8s-desplegar.sh            # construye las imágenes, aplica k8s/, espera, migra y crea el administrador
bash scripts/k8s-desplegar.sh --sin-build  # lo mismo, sin reconstruir las imágenes
```

El script detecta si el clúster es minikube o kind y les carga las imágenes. En Docker Desktop no hace falta, porque comparte las imágenes con Docker.

### Paso a paso (lo que hace el script)

```bash
# 1. Construir una imagen por microservicio
docker build -t papiers/frontend:1.0      frontend
docker build -t papiers/gateway:1.0       gateway
docker build -t papiers/identity:1.0      services/ms-identity
docker build -t papiers/catalog:1.0       services/ms-catalog
docker build -t papiers/inventory:1.0     services/ms-inventory
docker build -t papiers/purchase:1.0      services/ms-purchase
docker build -t papiers/notifications:1.0 services/ms-notifications
docker build -t papiers/ms-auditoria:1.0  services/ms-auditoria
docker build -t papiers/ms-reportes:1.0   services/ms-reportes
#    Solo en minikube: minikube image load papiers/<servicio>:1.0  (por cada imagen)

# 2. Aplicar los manifiestos
kubectl apply -f k8s/00-namespace.yaml
kubectl apply -f k8s/

# 3. Bitácora inalterable: tabla, triggers y permisos de solo INSERT y SELECT
kubectl -n papiers rollout status statefulset/mysql
kubectl -n papiers exec -i mysql-0 -- sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot' \
  < services/ms-auditoria/sql/schema.sql

# 4. Esperar a que todo esté listo
kubectl -n papiers get pods -w            # todos en Running y READY 1/1

# 5. Solo la primera vez: tablas y usuario administrador
kubectl -n papiers exec deploy/identity      -- php artisan migrate --force
kubectl -n papiers exec deploy/catalog       -- php artisan migrate --force
kubectl -n papiers exec deploy/inventory     -- php artisan migrate --force
kubectl -n papiers exec deploy/purchase      -- php artisan migrate --force
kubectl -n papiers exec deploy/notifications -- php artisan migrate --force
kubectl -n papiers exec deploy/identity      -- php artisan db:seed --force
```

Las tablas de ms-reportes se crean solas al arrancar (`AUTO_CREATE_TABLES=true`). La de ms-auditoria la crea `schema.sql`:
el usuario de la aplicación solo puede insertar y consultar, y unos triggers rechazan cualquier `UPDATE` o `DELETE` (RNF18).

### Acceso

Desde fuera del clúster solo se llega a la página web y al gateway. Los microservicios no se publican:

| Clúster | Página web | URL del API |
|---|---|---|
| Docker Desktop | `http://localhost:30006` | `http://localhost:30000/api` |
| minikube | `minikube service frontend -n papiers --url` | `minikube service gateway -n papiers --url` y se agrega `/api` |
| Cualquiera | `kubectl -n papiers port-forward svc/frontend 8006:8000` → `http://localhost:8006` | `kubectl -n papiers port-forward svc/gateway 8000:8000` → `http://localhost:8000/api` |

```bash
curl http://localhost:30000/api/reportes/health
curl http://localhost:30000/api/auditoria/health
```

Usuario administrador: `admin@papiers.test` / `Admin12345!`.

> `port-forward` envía todo el tráfico a **un solo pod**. Para las pruebas de carga y para ver el escalado se usa el NodePort,
> que reparte las peticiones entre todas las réplicas.

### Escalado

```bash
# Manual: escalar un servicio sin tocar los demás
kubectl -n papiers scale deployment/inventory --replicas=3

# Automático (HPA): dejar esto abierto mientras corre la prueba de estrés de Locust
kubectl -n papiers get hpa -w
kubectl -n papiers get pods -l app=gateway -w
```

Para correr las pruebas de rendimiento contra Kubernetes basta con cambiar el destino:

```bash
GATEWAY_URL=http://localhost:30000/api python ejecutar.py --entorno "Kubernetes · Docker Desktop · <equipo>"
```

Con la prueba de estrés (P15, 50 usuarios sin pausa), el gateway supera el 60 % de CPU y el HPA agrega réplicas (máximo 4).
Cuando termina la carga, vuelve a 1 después de la ventana de estabilización (60 s).

### Observabilidad y operación

```bash
kubectl -n papiers get pods,svc,hpa                    # estado general
kubectl -n papiers logs deploy/gateway -f              # logs de un servicio (Laravel escribe en stderr)
kubectl -n papiers logs deploy/ms-reportes-worker -f   # eventos que consume el worker
kubectl -n papiers top pods                            # CPU y memoria por pod
kubectl -n papiers describe pod <pod>                  # eventos si un pod no arranca
kubectl -n papiers port-forward svc/rabbitmq 15672     # consola de RabbitMQ en http://localhost:15672
kubectl delete namespace papiers                       # borrar todo, incluidos los volúmenes
```

> Las NetworkPolicy solo se aplican si el plugin de red del clúster las soporta. Por ejemplo, Calico: `minikube start --cni=calico`.
> En un clúster sin ese soporte se crean, pero no bloquean el tráfico.

## Frontend web

Aplicación Laravel + Bootstrap (`frontend/`) que consume **solo el API Gateway**, con el JWT del usuario:

| Pantalla | Datos | Requerimiento |
|---|---|---|
| Login, recuperación y cambio de contraseña | `/auth/*` (ms-identity) | RF08 |
| Dashboard | Valor del inventario, unidades, % de quiebre, semáforo de stock, mayor rotación (`/reportes/dashboard`) y catálogo | RF14, RF09 |
| Productos | Listado con búsqueda por nombre o código (`/products?q=`), semáforo de stock y cantidad a reponer, con filtro por categoría, proveedor y estado (`/inventory?status=`) | RF01, RF12, RF15, RF18 |
| Reposición | Agotados o con stock bajo y cantidad sugerida: stock máximo − stock actual (`/inventory/replenishment`) | RF16, RF17, RF20 |
| Existencias | Stock por producto y bodega, filtro por estado y bodega (`/reportes/existencias`) | RF04, RF05 |
| Bodegas | Crear, editar, desactivar y ver su stock (`/warehouses`). Los traslados se hacen en la ficha del producto (`/inventory/{id}/transfers`) | RF04, RF05 |
| Órdenes de compra | Crear (también con lo sugerido en Reposición), enviar, recibir mercancía completa o por partes y devolver al proveedor (`/purchase-orders`) | RF06, RF13 |
| Proveedores | Buscar, crear, editar, dar de baja y asociar productos (`/suppliers`, `/products?supplier_id=`) | RF03 |
| Kardex | Quién, cuándo y qué movimiento se hizo (`/auditoria`) | RF10 |

Si el token expira, el frontend cierra la sesión y vuelve al login.

En Kubernetes se despliega con el resto del sistema (`k8s/frontend.yaml`, ver [Acceso](#acceso)). Las sesiones se guardan en el pod: si se reemplaza, hay que volver a entrar.

Para desarrollar, sin reconstruir la imagen en cada cambio:

```bash
bash scripts/frontend-demo.sh          # con el gateway de minikube → http://127.0.0.1:8006
API_GATEWAY_URL=http://127.0.0.1:8000 bash scripts/frontend-demo.sh   # con docker compose
```

El script usa Docker para compilar los estilos (Node) y servir la aplicación (PHP 8.4), así que no hace falta instalarlos.


### Administración desde el frontend

Con el rol **Administrator** el frontend permite gestionar, sin usar `curl`:

- **Productos**: crear (con stock inicial opcional), editar, desactivar/reactivar y ver la ficha con su saldo y últimos movimientos.
- **Inventario por producto**: registrar entradas, salidas, ajustes y devoluciones de clientes (queda el usuario en el Kardex) y definir el stock mínimo y el máximo.
- **Bodegas**: crear, editar y desactivar las que están vacías. La principal no se puede desactivar: por ella entran las compras y salen las devoluciones a proveedor.
- **Categorías**: crear, editar, asignar categoría padre (sin formar ciclos) y eliminar las que no tienen productos ni subcategorías.
- **Usuarios**: crear, cambiar nombre, correo, rol o contraseña, inactivar o reactivar, y eliminar (no a uno mismo). Un usuario inactivo no puede iniciar sesión. Siempre debe quedar al menos un administrador activo.
- **Roles**: crear, editar y eliminar. `Administrator` y `Seller` no se renombran ni se eliminan, porque el gateway decide los permisos por el nombre; un rol nuevo tiene los mismos permisos que `Seller`.

El rol **Seller** puede consultar el catálogo y registrar movimientos de stock y traslados entre bodegas; no ve las acciones de administración y el gateway se las rechaza con 403.
Para cargar un catálogo realista de demostración: `python3 scripts/sembrar-catalogo-demo.py --gateway "$(minikube service gateway -n papiers --url)"`.

## Autenticación y autorización

El API Gateway valida el JWT de **todas** las peticiones antes de reenviarlas (`gateway/app/Http/Middleware/JwtMiddleware.php`):

| Ruta | Requiere |
|---|---|
| `POST /api/auth/login` | nada (emite el token) |
| `/api/docs`, `/api/<servicio>/docs`, `/api/<servicio>/openapi.yaml`, `/api/reportes/health`, `/api/auditoria/health` | nada (documentación y salud) |
| `/api/users`, `/api/roles` | token con rol **Administrator** (otro rol → 403) |
| Crear, editar o borrar productos, categorías, proveedores, órdenes de compra, altas y parámetros de inventario, y notificaciones | token con rol **Administrator** (otro rol → 403) |
| Consultas (`GET`), `POST /api/inventory/{id}/movements`, `POST /api/inventory/check-availability` y `PATCH /api/notifications/{id}/read` | token válido de cualquier rol |

Se comprueba con `bash scripts/probar-jwt.sh` y con `php artisan test` en `gateway/`.

Sin token, o con un token inválido o expirado, el gateway responde **401** y la petición no llega al microservicio.
El token lo firma ms-identity (HS256) y el gateway lo verifica con el mismo `JWT_SECRET` (Secret `laravel-secretos` en Kubernetes).
Con un token válido, el gateway reenvía al microservicio `X-User-Id` y `X-User-Role`.
Tras 5 contraseñas incorrectas seguidas con el mismo correo, el login responde **429** durante un minuto.

## Documentación de la API

Cada microservicio publica su documento OpenAPI y su página Swagger. El índice está en `/api/docs` del gateway y enlaza las siete:
`identity`, `catalog`, `inventory`, `purchase`, `notifications`, `auditoria` y `reportes` (por ejemplo, `/api/catalog/docs`).

Para probar una operación: ejecutar `POST /auth/login` en `/api/identity/docs`, copiar el `access_token` y pegarlo en **Authorize**.
Swagger se carga de Internet (unpkg.com); sin conexión se puede leer `/api/<servicio>/openapi.yaml`.

En los servicios Laravel, `php artisan test` falla si se agrega una ruta y no se documenta en `resources/docs/openapi.yaml`.

## Ejemplo de flujo completo

```bash
G=http://localhost:8000/api          # en Kubernetes: $(minikube service gateway -n papiers --url)/api

# 1. Iniciar sesion: todas las rutas, salvo el login y la salud de los servicios, exigen el JWT
TOKEN=$(curl -s -X POST $G/auth/login -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"email":"admin@papiers.test","password":"Admin12345!"}' | python3 -c 'import sys,json;print(json.load(sys.stdin)["access_token"])')
H=(-H "Content-Type: application/json" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN")

# 2. Producto, inventario y una venta
curl -s "${H[@]}" -X POST $G/categories -d '{"name":"Papelería"}'
curl -s "${H[@]}" -X POST $G/products   -d '{"code":"P-0001","name":"Cuaderno argollado","category_id":1,"unit":"und","price":4500}'
curl -s "${H[@]}" -X POST $G/inventory  -d '{"product_id":1,"quantity":50,"minimum_stock":10,"maximum_stock":100}'
curl -s "${H[@]}" -X POST $G/inventory/1/movements -d '{"type":"exit","quantity":45,"description":"Venta mostrador"}'

# Unos segundos después, el evento ya llegó por RabbitMQ:
curl -s "${H[@]}" "$G/reportes/existencias?producto=1"   # cantidad 5, estado stock_bajo
curl -s "${H[@]}" "$G/auditoria?producto=1"              # MOVIMIENTO_SALIDA, 50 → 5
```

### Sesión y contraseñas

| Operación | Ruta | Requiere |
|---|---|---|
| Cerrar sesión: anula ese token | `POST /api/auth/logout` | token |
| Cambiar la contraseña propia: cierra las demás sesiones y devuelve un token nuevo | `PUT /api/auth/password` | token y la contraseña actual |
| Pedir un código por correo | `POST /api/auth/forgot-password` | nada; responde igual exista o no el correo |
| Elegir otra contraseña con el código | `POST /api/auth/reset-password` | el código: un solo uso, 30 minutos, 5 intentos |

El gateway pregunta a ms-identity si la sesión sigue vigente: siempre antes de una escritura y, en las consultas, como máximo cada 5 segundos (`SESSION_CHECK_TTL`). Inactivar o eliminar a un usuario, o cambiar su rol o su contraseña, cierra sus sesiones. Si ms-identity no responde, las consultas siguen funcionando y las escrituras reciben 503.

El código lo genera ms-identity y lo envía ms-notifications. Los correos llegan a **Mailpit**, un buzón de pruebas: ninguno sale del equipo.

```bash
kubectl -n papiers port-forward svc/mailpit 8025:8025   # Kubernetes → http://127.0.0.1:8025
# Con docker compose el buzón ya está en http://127.0.0.1:8025
```

Para usar un servidor real se cambian las variables `MAIL_*` de ms-notifications (`k8s/notifications.yaml`); la clave debe ir en un Secret creado a mano, no en Git.

### Recepciones y devoluciones

| Operación | Ruta | Efecto en el stock | Quién |
|---|---|---|---|
| Recibir mercancía de una orden enviada | `POST /api/purchase-orders/{id}/receipts` | Suma | Administrator |
| Devolver al proveedor (hasta lo recibido menos lo ya devuelto) | `POST /api/purchase-orders/{id}/returns` | Resta | Administrator |
| Devolución de un cliente (motivo obligatorio) | `POST /api/inventory/{id}/movements` con `"type":"customer_return"` | Suma | Cualquier rol |

ms-purchase guarda la operación como pendiente y la confirma con ms-inventory (`POST /inventory/operations`), que la aplica completa o no la aplica. Si ms-inventory no responde, queda pendiente y se reintenta con `POST /api/purchase-orders/{id}/confirm-pending`; el `operation_id` evita mover el stock dos veces. Cada movimiento llega al Kardex con su motivo, referencia (`OC-n`) y usuario, y las devoluciones a proveedor no cuentan como ventas en la rotación.

## Pruebas

### Pruebas unitarias y de contrato (servicios Flask)

```bash
cd services/ms-reportes   # o services/ms-auditoria
pip install -r requirements-dev.txt
pytest -q
```

Incluyen pruebas de contrato que verifican que los servicios Flask procesan los eventos con el formato exacto que publica Laravel.

### Pruebas de rendimiento (Locust)

15 pruebas sobre ms-reportes y ms-auditoria, todas a través del gateway: línea base, carga normal, estrés, carga mixta y resistencia.

```bash
pip install pika locust

# Datos de prueba: 200 productos y 5000 movimientos, enviados por RabbitMQ
python scripts/publicar_eventos_demo.py --url amqp://papiers:papiers123@localhost:5672/%2F \
  --productos 200 --bodegas 2 --movimientos 5000

cd pruebas-rendimiento/ms-auditoria-reportes
python ejecutar.py                            # las 15 en modo automático (~10 min)
locust -f locustfile.py --class-picker        # modo manual: http://localhost:8089
```

**Resultados finales en Kubernetes (a través del gateway): 15 de 15 pruebas cumplen su meta.**
Análisis completo, con la comparación antes/después y el diagnóstico, en
[`COMPARACION_K8S.md`](pruebas-rendimiento/ms-auditoria-reportes/COMPARACION_K8S.md). La mejora está en la carga alta (P10);
con carga normal el p95 subió en promedio un 10 %, siempre dentro de la meta.

| Prueba de estrés P10 (50 usuarios sin pausa) | Antes | Final |
|---|---|---|
| Peticiones/s | 34,8 | **81,5 (+134 %)** |
| p95 | 1500 ms | **1300 ms** |

Se encontraron y corrigieron dos cuellos de botella:

1. **El gateway atendía una petición a la vez** (`php artisan serve`). Ahora usa 4 procesos PHP por pod
   (`PHP_CLI_SERVER_WORKERS=4`) y escala con HPA.
2. **ms-reportes quedaba frenado por su límite de 0,5 CPU** (*throttling* en el 69–81 % de las ventanas de CPU,
   medido en `cpu.stat`). El límite subió a 1,5 CPU.

Los resultados anteriores con docker compose siguen en
[`resultados/RESULTADOS.md`](pruebas-rendimiento/ms-auditoria-reportes/resultados/RESULTADOS.md).

### Pruebas manuales (Thunder Client / Postman)

Colecciones con más de 50 peticiones organizadas por servicio, incluidos casos de error esperados (400, 405, 422).
Se importan en Thunder Client desde **Collections → Import → Postman**.

## Estructura del repositorio

```
├── docker-compose.yml          # Entorno de desarrollo local
├── frontend/                   # Página web (Laravel + Bootstrap)
├── gateway/                    # API Gateway (Laravel)
├── services/
│   ├── ms-identity/            # Laravel
│   ├── ms-catalog/             # Laravel · publica ProductoActualizado
│   ├── ms-inventory/           # Laravel · publica MovimientoRegistrado y EstadoStockCambiado
│   ├── ms-purchase/            # Laravel · consulta a ms-catalog por REST
│   ├── ms-notifications/       # Laravel
│   ├── ms-auditoria/           # Flask · API + worker de RabbitMQ
│   └── ms-reportes/            # Flask · API + worker de RabbitMQ
├── pruebas-rendimiento/        # Pruebas Locust y resultados
├── scripts/                    # Despliegue en Kubernetes y generador de eventos de prueba
└── k8s/                        # Manifiestos de Kubernetes (despliegue oficial, con HPA)
```

## Equipo

| Integrante | Responsabilidad principal |
|---|---|
| Angelica Castaño | API Gateway, ms-identity, ms-catalog, ms-inventory, ms-purchase, ms-notifications |
| Arley Bolivar | ms-auditoria, ms-reportes, mensajería con RabbitMQ y pruebas de rendimiento |
