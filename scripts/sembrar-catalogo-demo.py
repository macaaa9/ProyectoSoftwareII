#!/usr/bin/env python3
"""
Carga un catalogo realista de papeleria (categorias, productos, compras iniciales y ventas)
a traves del API Gateway, para que el demo no dependa de los datos de las pruebas de carga.

Es idempotente: si una categoria o un producto ya existe, lo omite. La unica excepcion es el stock
maximo: si un producto del catalogo no lo tiene, se lo asigna (nunca cambia uno ya definido).

Uso:
  python3 scripts/sembrar-catalogo-demo.py --gateway "$(minikube service gateway -n papiers --url)"
  python3 scripts/sembrar-catalogo-demo.py --gateway http://127.0.0.1:8000 --ocultar-carga

  --ocultar-carga   desactiva (no borra) los productos de la categoria "Pruebas de carga";
                    se pueden reactivar desde Productos > Inactivos.

Solo usa la libreria estandar de Python.
"""
import argparse
import time
import json
import sys
import urllib.error
import urllib.parse
import urllib.request

CATEGORIAS = [
    "Cuadernos y libretas", "Escritura y dibujo", "Papel y cartulina", "Carpetas y archivo",
    "Arte y manualidades", "Útiles escolares", "Oficina",
]

# codigo, nombre, categoria, unidad, precio (COP, aproximado), stock final, stock minimo, unidades vendidas
# El stock final deja el inventario con algunos productos en stock bajo y otros agotados.
PRODUCTOS = [
    ("CU-001", "Cuaderno Norma cuadriculado 100 hojas", "Cuadernos y libretas", "Unidad", 7500, 85, 20, 42),
    ("CU-002", "Cuaderno Norma rayado 100 hojas", "Cuadernos y libretas", "Unidad", 7500, 70, 20, 38),
    ("CU-003", "Cuaderno Norma cuadriculado 50 hojas", "Cuadernos y libretas", "Unidad", 4200, 60, 15, 25),
    ("CU-004", "Cuaderno argollado universitario 160 hojas", "Cuadernos y libretas", "Unidad", 14500, 38, 10, 17),
    ("CU-005", "Cuaderno Scribe cosido 80 hojas", "Cuadernos y libretas", "Unidad", 5900, 12, 15, 29),
    ("CU-006", "Libreta de apuntes A6 tapa dura", "Cuadernos y libretas", "Unidad", 6800, 24, 8, 6),
    ("CU-007", "Cuaderno de dibujo carta 40 hojas", "Cuadernos y libretas", "Unidad", 8900, 30, 8, 11),
    ("CU-008", "Agenda 2027 tapa dura", "Cuadernos y libretas", "Unidad", 24900, 18, 5, 3),
    ("ES-001", "Esfero Bic Cristal azul", "Escritura y dibujo", "Unidad", 1300, 260, 60, 118),
    ("ES-002", "Esfero Bic Cristal negro", "Escritura y dibujo", "Unidad", 1300, 240, 60, 96),
    ("ES-003", "Esfero Bic Cristal rojo", "Escritura y dibujo", "Unidad", 1300, 90, 30, 22),
    ("ES-004", "Lápiz Mirado No. 2", "Escritura y dibujo", "Unidad", 1100, 320, 80, 140),
    ("ES-005", "Portaminas Pentel 0.5 mm", "Escritura y dibujo", "Unidad", 9800, 20, 6, 4),
    ("ES-006", "Minas 0.5 mm HB tubo", "Escritura y dibujo", "Unidad", 3800, 35, 10, 9),
    ("ES-007", "Resaltador Stabilo Boss amarillo", "Escritura y dibujo", "Unidad", 4900, 8, 12, 21),
    ("ES-008", "Marcador Sharpie negro punta fina", "Escritura y dibujo", "Unidad", 5200, 0, 12, 15),
    ("ES-009", "Marcador borrable para tablero negro", "Escritura y dibujo", "Unidad", 3900, 40, 12, 14),
    ("ES-010", "Colores Faber-Castell x12", "Escritura y dibujo", "Caja", 15900, 44, 10, 13),
    ("ES-011", "Borrador de nata", "Escritura y dibujo", "Unidad", 900, 150, 40, 31),
    ("ES-012", "Tajalápiz metálico", "Escritura y dibujo", "Unidad", 1500, 120, 30, 18),
    ("PA-001", "Resma Reprograf carta 75 g 500 hojas", "Papel y cartulina", "Resma", 21900, 46, 10, 28),
    ("PA-002", "Resma Reprograf oficio 75 g 500 hojas", "Papel y cartulina", "Resma", 25900, 30, 8, 12),
    ("PA-003", "Cartulina blanca pliego", "Papel y cartulina", "Pliego", 1500, 150, 30, 44),
    ("PA-004", "Cartulina de colores pliego surtida", "Papel y cartulina", "Pliego", 1800, 90, 25, 20),
    ("PA-005", "Papel iris pliego surtido", "Papel y cartulina", "Pliego", 1200, 4, 20, 17),
    ("PA-006", "Papel kraft pliego", "Papel y cartulina", "Pliego", 1300, 60, 15, 8),
    ("PA-007", "Papel contact transparente por metro", "Papel y cartulina", "Metro", 5500, 25, 8, 7),
    ("PA-008", "Block de papel milimetrado", "Papel y cartulina", "Unidad", 6900, 14, 6, 3),
    ("PA-009", "Notas adhesivas Post-it 3x3 amarillas", "Papel y cartulina", "Unidad", 7900, 55, 12, 16),
    ("AR-001", "Carpeta plástica oficio con gancho", "Carpetas y archivo", "Unidad", 2900, 110, 25, 34),
    ("AR-002", "Carpeta de cartón celuguía oficio", "Carpetas y archivo", "Unidad", 1300, 200, 50, 63),
    ("AR-003", "Archivador AZ lomo ancho oficio", "Carpetas y archivo", "Unidad", 15900, 26, 6, 9),
    ("AR-004", "Sobre manila carta paquete x10", "Carpetas y archivo", "Paquete", 4800, 3, 10, 8),
    ("AR-005", "Sobre manila oficio paquete x10", "Carpetas y archivo", "Paquete", 5600, 22, 8, 6),
    ("AR-006", "Folder yute oficio", "Carpetas y archivo", "Unidad", 1100, 0, 40, 52),
    ("AR-007", "Separadores plásticos x5", "Carpetas y archivo", "Set", 3900, 40, 10, 7),
    ("AR-008", "Protectores de hojas x25", "Carpetas y archivo", "Paquete", 6500, 30, 8, 11),
    ("AM-001", "Témperas x6 colores", "Arte y manualidades", "Set", 8900, 32, 8, 12),
    ("AM-002", "Pinceles escolares set x5", "Arte y manualidades", "Set", 6800, 28, 6, 7),
    ("AM-003", "Pegante en barra Pritt 40 g", "Arte y manualidades", "Unidad", 4900, 75, 15, 33),
    ("AM-004", "Colbón pegante blanco 250 g", "Arte y manualidades", "Unidad", 6200, 40, 10, 15),
    ("AM-005", "Plastilina x12 barras", "Arte y manualidades", "Caja", 5900, 36, 8, 10),
    ("AM-006", "Escarcha surtida x6", "Arte y manualidades", "Set", 3800, 18, 8, 5),
    ("AM-007", "Silicona líquida 60 ml", "Arte y manualidades", "Unidad", 3200, 5, 10, 14),
    ("AM-008", "Foami pliego surtido", "Arte y manualidades", "Pliego", 2900, 80, 20, 24),
    ("AM-009", "Acuarelas x12", "Arte y manualidades", "Caja", 11900, 22, 6, 5),
    ("UE-001", "Tijeras escolares Maped", "Útiles escolares", "Unidad", 4900, 48, 10, 17),
    ("UE-002", "Regla plástica 30 cm", "Útiles escolares", "Unidad", 1500, 130, 30, 41),
    ("UE-003", "Juego de geometría x4 piezas", "Útiles escolares", "Set", 4200, 42, 10, 14),
    ("UE-004", "Compás escolar", "Útiles escolares", "Unidad", 6900, 15, 5, 4),
    ("UE-005", "Transportador 180 grados", "Útiles escolares", "Unidad", 1200, 0, 15, 19),
    ("UE-006", "Corrector líquido Paper Mate 7 ml", "Útiles escolares", "Unidad", 3500, 60, 15, 19),
    ("OF-001", "Grapadora estándar", "Oficina", "Unidad", 16900, 20, 5, 5),
    ("OF-002", "Ganchos para grapadora 26/6 caja x5000", "Oficina", "Caja", 3200, 34, 10, 8),
    ("OF-003", "Perforadora de 2 huecos", "Oficina", "Unidad", 18900, 11, 4, 2),
    ("OF-004", "Cinta transparente 18 mm x 30 m", "Oficina", "Unidad", 2600, 9, 12, 22),
    ("OF-005", "Cinta de enmascarar 18 mm", "Oficina", "Unidad", 3400, 45, 10, 9),
    ("OF-006", "Calculadora Casio HL-820 de escritorio", "Oficina", "Unidad", 38900, 14, 4, 3),
    ("OF-007", "Clips estándar caja x100", "Oficina", "Caja", 1900, 85, 20, 16),
    ("OF-008", "Pilas AA x2", "Oficina", "Paquete", 5500, 26, 8, 6),
]


def maximo_para(minimo):
    return minimo * 5


def completar_maximo(api, pid, minimo):
    """Asigna el stock maximo a un producto que no lo tiene. Devuelve True si lo cambio."""
    estado, r = api.call("GET", f"inventory/{pid}")
    if estado != 200 or r["data"].get("maximum_stock") is not None:
        return False
    estado, r = api.call("PUT", f"inventory/{pid}", {"maximum_stock": maximo_para(minimo)})
    if estado != 200:
        print(f"  ! producto {pid}: maximo no asignado ({estado}) {r.get('message', '')}")
    return estado == 200


def trozos(total, partes=3):
    """Reparte las ventas en varios movimientos para que el Kardex se vea natural."""
    if total <= 3:
        return [total] if total else []
    a = max(1, round(total * 0.5))
    b = max(1, round(total * 0.3))
    resto = total - a - b
    return [x for x in (a, b, resto) if x > 0][:partes]


class Api:
    def __init__(self, base, token=None, pausa=0.0):
        self.base = base.rstrip("/") + "/api"
        self.token = token
        self.pausa = pausa

    def call(self, method, path, datos=None):
        req = urllib.request.Request(
            f"{self.base}/{path.lstrip('/')}",
            data=json.dumps(datos).encode() if datos is not None else None,
            method=method,
            headers={"Accept": "application/json", "Content-Type": "application/json"},
        )
        if self.token:
            req.add_header("Authorization", f"Bearer {self.token}")
        if method != "GET" and self.pausa:
            time.sleep(self.pausa)
        try:
            with urllib.request.urlopen(req, timeout=20) as r:
                cuerpo = r.read().decode()
                return r.status, (json.loads(cuerpo) if cuerpo else {})
        except urllib.error.HTTPError as e:
            cuerpo = e.read().decode()
            try:
                return e.code, json.loads(cuerpo)
            except ValueError:
                return e.code, {"message": cuerpo}


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--gateway", required=True, help="URL base del gateway, sin /api (ej. http://192.168.49.2:30000)")
    ap.add_argument("--email", default="admin@papiers.test")
    ap.add_argument("--password", default="Admin12345!")
    ap.add_argument("--ocultar-carga", action="store_true", help='desactiva los productos de la categoria "Pruebas de carga"')
    ap.add_argument("--pausa", type=float, default=0.4, help="segundos entre escrituras")
    a = ap.parse_args()

    api = Api(a.gateway, pausa=a.pausa)
    estado, r = api.call("POST", "auth/login", {"email": a.email, "password": a.password})
    if estado != 200 or "access_token" not in r:
        sys.exit(f"No se pudo iniciar sesion ({estado}): {r.get('message', r)}")
    api.token = r["access_token"]
    print("Sesion iniciada.")

    # Categorias
    estado, existentes = api.call("GET", "categories")
    ids = {c["name"]: c["id"] for c in existentes} if estado == 200 else {}
    for nombre in CATEGORIAS:
        if nombre in ids:
            continue
        estado, r = api.call("POST", "categories", {"name": nombre})
        if estado == 201:
            ids[nombre] = r["id"]
            print(f"  + categoria {nombre}")
        else:
            sys.exit(f"No se pudo crear la categoria {nombre} ({estado}): {r}")

    # Productos, inventario (entrada inicial) y ventas
    creados = omitidos = completados = 0
    for codigo, nombre, cat, unidad, precio, final, minimo, vendidas in PRODUCTOS:
        estado, r = api.call("GET", "products?" + urllib.parse.urlencode({"q": codigo, "active": 1, "per_page": 5}))
        existente = next((p for p in r.get("data", []) if p.get("code") == codigo), None) if estado == 200 else None
        if existente:
            omitidos += 1
            completados += completar_maximo(api, existente["id"], minimo)
            continue
        estado, p = api.call("POST", "products", {"code": codigo, "name": nombre, "category_id": ids[cat], "unit": unidad, "price": precio})
        if estado != 201:
            print(f"  ! {codigo}: no se pudo crear ({estado}) {p.get('message', '')}")
            continue
        creados += 1
        pid = p["id"]
        letra = "ABCDEFG"[CATEGORIAS.index(cat) % 7]
        estado, r = api.call("POST", "inventory", {"product_id": pid, "quantity": 0, "minimum_stock": minimo, "maximum_stock": maximo_para(minimo), "location": f"Estante {letra}-{pid % 6 + 1}"})
        if estado != 201:
            print(f"  ! {codigo}: inventario no registrado ({estado}) {r.get('message', '')}")
            continue
        compras = final + vendidas  # lo que entro al inventario antes de las ventas
        if compras:
            estado, r = api.call("POST", f"inventory/{pid}/movements", {"type": "entry", "quantity": compras, "description": "Compra a proveedor"})
            if estado != 200:
                print(f"  ! {codigo}: entrada no registrada ({estado}) {r.get('message', '')}")
                continue
        for n in trozos(vendidas):
            estado, r = api.call("POST", f"inventory/{pid}/movements", {"type": "exit", "quantity": n, "description": "Venta mostrador"})
            if estado != 200:
                print(f"  ! {codigo}: venta no registrada ({estado}) {r.get('message', '')}")
        print(f"  + {codigo} {nombre} (stock {final})")

    print(f"Productos creados: {creados}; ya existian: {omitidos}; maximos asignados a existentes: {completados}.")

    if a.ocultar_carga:
        cat = ids.get("Pruebas de carga")
        if not cat:
            print("No existe la categoria 'Pruebas de carga'; nada que ocultar.")
        else:
            ocultos = 0
            while True:
                estado, r = api.call("GET", f"products?category_id={cat}&active=1&per_page=100")
                lote = r.get("data", []) if estado == 200 else []
                if not lote:
                    break
                for p in lote:
                    api.call("DELETE", f"products/{p['id']}")
                    ocultos += 1
            print(f"Productos de 'Pruebas de carga' desactivados: {ocultos} (reactivables desde Productos > Inactivos).")

    print("Esperando a que ms-reportes procese los eventos...")
    esperado = len(PRODUCTOS)
    total = 0
    for _ in range(12):
        time.sleep(3)
        estado, r = api.call("GET", "reportes/existencias?por_pagina=1")
        total = r.get("paginacion", {}).get("total", 0) if estado == 200 else 0
        if total >= esperado:
            break
    if total >= esperado:
        print(f"Verificado: ms-reportes tiene {total} existencias (esperadas {esperado}).")
    else:
        print(f"ATENCION: ms-reportes tiene {total} existencias y se esperaban {esperado}. Se perdieron eventos: vacia y vuelve a cargar con --pausa 1.")
    print("Listo.")


if __name__ == "__main__":
    main()
