"""Contrato con los publicadores Laravel (ms-inventory y ms-catalog, app/Services/EventPublisher.php).
Los mensajes tienen exactamente la forma que arma el PHP."""
import json
from datetime import datetime

from app.consultas import rotacion
from app.extensions import db
from app.models import ExistenciaRM, MovimientoRM, ProductoRM
from app.servicio import procesar_mensaje


def _msg(tipo, datos, origen, fecha="2026-11-22T15:00:00Z", eid="laravel-1"):
    return json.dumps({"evento_id": eid, "tipo": tipo, "servicio_origen": origen, "fecha": fecha, "datos": datos})


def test_producto_desde_ms_catalog(app):
    # Eloquent serializa decimal:2 como texto ("2500.00")
    cuerpo = _msg("ProductoActualizado", {"producto_id": 7, "codigo": "P-7", "nombre": "Cuaderno",
                                          "precio": "2500.00", "activo": True}, "ms-catalog")
    assert procesar_mensaje(cuerpo, "catalogo.producto.actualizado") == "producto"
    p = db.session.get(ProductoRM, 7)
    assert p.nombre == "Cuaderno" and str(p.precio) == "2500.00"


def test_movimiento_salida_desde_ms_inventory(app):
    procesar_mensaje(_msg("EstadoStockCambiado", {"producto_id": 7, "bodega_id": 1, "cantidad": 30,
                                                  "estado": "disponible"}, "ms-inventory",
                          fecha="2026-11-22T14:00:00Z", eid="laravel-0"), "inventario.estado_stock.cambiado")
    datos = {"movimiento_id": 15, "producto_id": 7, "bodega_id": 1, "tipo": "salida", "cantidad": 25,
             "cantidad_anterior": 30, "cantidad_nueva": 5, "estado": "stock_bajo", "motivo": "Venta",
             "referencia": None, "usuario_id": None}
    assert procesar_mensaje(_msg("MovimientoRegistrado", datos, "ms-inventory"),
                            "inventario.movimiento.registrado") == "movimiento"
    e = db.session.get(ExistenciaRM, (7, 1))
    assert e.cantidad == 5 and e.estado == "stock_bajo"
    assert db.session.query(MovimientoRM).filter_by(producto_id=7, tipo="salida").count() == 1


def test_devolucion_a_proveedor_cambia_el_stock_pero_no_es_una_venta(app):
    for i, (tipo, n, queda) in enumerate((("salida", 4, 16), ("devolucion_proveedor", 6, 10))):
        procesar_mensaje(_msg("MovimientoRegistrado", {
            "movimiento_id": i, "producto_id": 7, "bodega_id": 1, "tipo": tipo, "cantidad": n,
            "cantidad_anterior": queda + n, "cantidad_nueva": queda, "estado": "disponible", "motivo": "x",
            "referencia": "OC-4", "usuario_id": 3,
        }, "ms-inventory", fecha=f"2026-11-22T15:0{i}:00Z", eid=f"laravel-dev-{i}"), "inventario.movimiento.registrado")
    assert db.session.get(ExistenciaRM, (7, 1)).cantidad == 10
    r = rotacion(datetime(2026, 11, 1), datetime(2026, 12, 1), app.config["TIPOS_SALIDA"])
    mayor = next(v for k, v in r.items() if "mayor" in k)
    assert [(x["producto_id"], x["unidades_salida"]) for x in mayor] == [(7, 4)]


def test_traslado_de_ms_inventory_reparte_el_saldo_sin_cambiar_el_semaforo(app, client):
    procesar_mensaje(_msg("ProductoActualizado", {"producto_id": 7, "codigo": "P7", "nombre": "Cuaderno", "precio": 100, "activo": True}, "ms-catalog"))
    procesar_mensaje(_msg("MovimientoRegistrado", {
        "movimiento_id": 90, "producto_id": 7, "bodega_id": 1, "bodega_destino_id": 2, "tipo": "traslado", "cantidad": 50,
        "cantidad_anterior": 50, "cantidad_nueva": 50, "estado": "disponible", "motivo": "Bodega principal → Norte",
        "saldos": [{"bodega_id": 1, "cantidad": 0, "estado": "agotado"}, {"bodega_id": 2, "cantidad": 50, "estado": "disponible"}]}, "ms-inventory", eid="laravel-2"))
    filas = client.get("/reportes/existencias?producto=7").get_json()["datos"]
    assert {f["bodega_id"]: (f["cantidad"], f["estado"]) for f in filas} == {1: (0, "agotado"), 2: (50, "disponible")}
    d = client.get("/reportes/dashboard").get_json()
    assert d["semaforo"] == {"disponible": 1, "stock_bajo": 0, "agotado": 0} and d["unidades_totales"] == 50
