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

echo; echo "Resultado: $PASAN pasan, $FALLAN fallan"
[[ $FALLAN -eq 0 ]]
