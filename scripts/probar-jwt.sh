#!/usr/bin/env bash
# Comprueba la autenticacion y autorizacion del API Gateway (JwtMiddleware).
#   bash scripts/probar-jwt.sh                                   # usa minikube para hallar la URL
#   GATEWAY_URL=http://localhost:8000/api bash scripts/probar-jwt.sh
set -uo pipefail

G=${GATEWAY_URL:-$(minikube service gateway -n papiers --url 2>/dev/null)/api}
J='Content-Type: application/json'
A='Accept: application/json'
PASAN=0; FALLAN=0

codigo() { curl -s -o /dev/null -w "%{http_code}" "$@"; }
campo() { python3 -c "import sys,json; print(json.load(sys.stdin)$1)" 2>/dev/null; }
verificar() {  # descripcion, codigo esperado, codigo obtenido
  if [[ "$3" == "$2" ]]; then echo "PASA   $1 -> $3"; PASAN=$((PASAN+1))
  else echo "FALLA  $1 -> $3 (se esperaba $2)"; FALLAN=$((FALLAN+1)); fi
}

echo "Gateway: $G"; echo

verificar "Sin token: GET /products"                  401 "$(codigo -H "$A" "$G/products")"
verificar "Token falso: GET /products"                401 "$(codigo -H "$A" -H "Authorization: Bearer abc.def.ghi" "$G/products")"
verificar "Salud publica: GET /reportes/health"       200 "$(codigo -H "$A" "$G/reportes/health")"

ADMIN=$(curl -s -X POST "$G/auth/login" -H "$J" -H "$A" \
  -d '{"email":"admin@papiers.test","password":"Admin12345!"}' | campo '["access_token"]')
verificar "Login del administrador"                   ok "$([[ -n "$ADMIN" ]] && echo ok || echo sin-token)"

verificar "Administrador: GET /products"              200 "$(codigo -H "$A" -H "Authorization: Bearer $ADMIN" "$G/products")"
verificar "Administrador: GET /users"                 200 "$(codigo -H "$A" -H "Authorization: Bearer $ADMIN" "$G/users")"

# Usuario con rol Seller (se crea la primera vez; si ya existe, solo se inicia sesion)
ROL=$(curl -s -H "$A" -H "Authorization: Bearer $ADMIN" "$G/roles" \
  | python3 -c "import sys,json; d=json.load(sys.stdin); d=d.get('data',d) if isinstance(d,dict) else d; print(next(r['id'] for r in d if r['name']=='Seller'))" 2>/dev/null)
curl -s -o /dev/null -X POST "$G/users" -H "$J" -H "$A" -H "Authorization: Bearer $ADMIN" \
  -d "{\"name\":\"Vendedor Demo\",\"email\":\"vendedor@papiers.test\",\"password\":\"Vendedor123!\",\"role_id\":${ROL:-2}}"
SELLER=$(curl -s -X POST "$G/auth/login" -H "$J" -H "$A" \
  -d '{"email":"vendedor@papiers.test","password":"Vendedor123!"}' | campo '["access_token"]')

verificar "Seller: GET /products"                     200 "$(codigo -H "$A" -H "Authorization: Bearer $SELLER" "$G/products")"
verificar "Seller: GET /users (solo Administrator)"   403 "$(codigo -H "$A" -H "Authorization: Bearer $SELLER" "$G/users")"

# Seller no puede escribir en lo administrativo. Los ids no existen y los cuerpos van vacios:
# si el permiso fallara, el microservicio responderia 404 o 422 y no se guardaria nada.
NADIE=999999999
escribir() { codigo -X "$2" -H "$J" -H "$A" -H "Authorization: Bearer $1" -d '{}' "$G/$3"; }
for r in "PUT users/$NADIE" "DELETE users/$NADIE" "POST roles" "PUT roles/$NADIE" "DELETE roles/$NADIE" \
         "POST products" "PUT products/$NADIE" "DELETE products/$NADIE" "POST categories" "PUT categories/$NADIE" "DELETE categories/$NADIE" \
         "POST suppliers" "DELETE suppliers/$NADIE" "POST purchase-orders" "PATCH purchase-orders/$NADIE/status" \
         "POST purchase-orders/$NADIE/receipts" "POST purchase-orders/$NADIE/returns" "POST inventory/operations" \
         "POST inventory" "PUT inventory/$NADIE" "POST notifications"; do
  read -r m ruta <<< "$r"
  verificar "Seller: $m /$ruta"                       403 "$(escribir "$SELLER" "$m" "$ruta")"
done
verificar "Seller: movimiento de stock (permitido; cuerpo vacio)"  422 "$(escribir "$SELLER" POST "inventory/$NADIE/movements")"
verificar "Administrador: GET /roles/1"                 200 "$(codigo -H "Authorization: Bearer $ADMIN" -H "$A" "$G/roles/1")"
verificar "Administrador: POST /roles (permitido; cuerpo vacio)"    422 "$(escribir "$ADMIN" POST roles)"
verificar "Administrador: POST /products (permitido; cuerpo vacio)" 422 "$(escribir "$ADMIN" POST products)"

# Contrasenas y cierre de sesion (RF08). Cuerpos vacios: no se cambia ni se envia nada
verificar "Seller: PUT /auth/password (cuerpo vacio)"   422 "$(escribir "$SELLER" PUT auth/password)"
verificar "Sin token: POST /auth/forgot-password (cuerpo vacio)" 422 "$(codigo -X POST -H "$J" -H "$A" -d '{}' "$G/auth/forgot-password")"
verificar "Sin token: POST /auth/reset-password (cuerpo vacio)"  422 "$(codigo -X POST -H "$J" -H "$A" -d '{}' "$G/auth/reset-password")"
verificar "El envio de correos no es publico"           404 "$(escribir "$ADMIN" POST emails/password-reset)"
verificar "Seller: POST /auth/logout"                   200 "$(escribir "$SELLER" POST auth/logout)"
verificar "Seller: el mismo token despues de salir"     401 "$(codigo -H "$A" -H "Authorization: Bearer $SELLER" "$G/products")"
verificar "Administrador: su sesion sigue abierta"      200 "$(codigo -H "$A" -H "Authorization: Bearer $ADMIN" "$G/products")"

echo; echo "Resultado: $PASAN pasan, $FALLAN fallan"
[[ $FALLAN -eq 0 ]]
