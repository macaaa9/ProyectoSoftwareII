"""Contrato con el publicador Laravel de ms-inventory (app/Services/EventPublisher.php)."""
import json

from app.models import RegistroAuditoria
from app.servicio import procesar_mensaje


def test_movimiento_desde_ms_inventory_queda_auditado(app):
    cuerpo = json.dumps({
        "evento_id": "laravel-mov-15",
        "tipo": "MovimientoRegistrado",
        "servicio_origen": "ms-inventory",
        "fecha": "2026-11-22T15:00:00Z",
        "datos": {"movimiento_id": 15, "producto_id": 7, "bodega_id": 1, "tipo": "salida", "cantidad": 25,
                  "cantidad_anterior": 30, "cantidad_nueva": 5, "estado": "stock_bajo", "motivo": "Venta",
                  "referencia": None, "usuario_id": 3},
    })
    assert procesar_mensaje(cuerpo, "inventario.movimiento.registrado") == 1
    r = RegistroAuditoria.query.one()
    assert (r.servicio_origen, r.tipo_operacion, r.cantidad_anterior, r.cantidad_modificada, r.usuario_id) == \
        ("ms-inventory", "MOVIMIENTO_SALIDA", 30, 25, 3)
    assert r.referencia == "MOV-15"
    # Reentrega del mismo mensaje: no se duplica
    assert procesar_mensaje(cuerpo, "inventario.movimiento.registrado") == 0


def test_devoluciones_y_recepciones_se_distinguen_en_la_auditoria(app):
    for i, tipo in enumerate(("devolucion_cliente", "devolucion_proveedor", "recepcion_mercancia")):
        assert procesar_mensaje(json.dumps({
            "evento_id": f"laravel-dev-{i}", "tipo": "MovimientoRegistrado", "servicio_origen": "ms-inventory",
            "fecha": "2026-12-11T15:00:00Z",
            "datos": {"movimiento_id": i, "producto_id": 7, "bodega_id": 1, "tipo": tipo, "cantidad": 2,
                      "cantidad_anterior": 10, "cantidad_nueva": 12, "estado": "disponible", "motivo": "Defectuoso",
                      "referencia": "OC-4", "usuario_id": 3},
        }), "inventario.movimiento.registrado") == 1
    filas = RegistroAuditoria.query.order_by(RegistroAuditoria.id).all()
    assert [f.tipo_operacion for f in filas] == \
        ["MOVIMIENTO_DEVOLUCION_CLIENTE", "MOVIMIENTO_DEVOLUCION_PROVEEDOR", "MOVIMIENTO_RECEPCION_MERCANCIA"]
    assert {(f.motivo, f.referencia, f.usuario_id) for f in filas} == {("Defectuoso", "OC-4", 3)}
