"""Compara dos corridas de ejecutar.py (antes y despues de una optimizacion) y escribe un informe en Markdown.

    python comparar.py resultados-k8s-antes resultados-k8s-despues
    python comparar.py resultados-k8s-antes resultados-k8s-despues --salida COMPARACION_K8S.md \
        --antes "1 proceso PHP, sin HPA" --despues "4 procesos PHP + HPA"

Lee el resumen.csv de cada carpeta. Una mejora es un p95 menor o mas peticiones por segundo.
"""
import argparse
import csv
from datetime import datetime
from pathlib import Path

AQUI = Path(__file__).resolve().parent


def leer(carpeta):
    with open(AQUI / carpeta / "resumen.csv", newline="", encoding="utf-8") as f:
        return {fila["Prueba"]: fila for fila in csv.DictReader(f)}


def cambio(antes, despues):
    """Variacion porcentual de despues respecto a antes."""
    return None if antes == 0 else round(100 * (despues - antes) / antes, 1)


def fmt(v):
    return "—" if v is None else f"{v:+.1f} %"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("antes")
    ap.add_argument("despues")
    ap.add_argument("--salida", default="COMPARACION_K8S.md")
    ap.add_argument("--antes", dest="desc_antes", default="configuracion inicial")
    ap.add_argument("--despues", dest="desc_despues", default="configuracion optimizada")
    a = ap.parse_args()

    A, D = leer(a.antes), leer(a.despues)
    ids = [p for p in A if p in D]

    filas, mejoras_p95, mejoras_rps = [], [], []
    for p in ids:
        x, y = A[p], D[p]
        p95a, p95d = float(x["p95 (ms)"]), float(y["p95 (ms)"])
        rpsa, rpsd = float(x["Peticiones/s"]), float(y["Peticiones/s"])
        c95, crps = cambio(p95a, p95d), cambio(rpsa, rpsd)
        if c95 is not None:
            mejoras_p95.append(c95)
        if crps is not None:
            mejoras_rps.append(crps)
        filas.append([p, x["Descripción"], x["Usuarios"],
                      f"{p95a:g}", f"{p95d:g}", fmt(c95),
                      f"{rpsa:g}", f"{rpsd:g}", fmt(crps),
                      x["% error"], y["% error"], x["Resultado"], y["Resultado"]])

    cumplen_a = sum(1 for p in ids if A[p]["Resultado"] == "CUMPLE")
    cumplen_d = sum(1 for p in ids if D[p]["Resultado"] == "CUMPLE")
    prom = lambda xs: round(sum(xs) / len(xs), 1) if xs else 0.0
    mayor = min(filas, key=lambda f: float(f[5].replace(" %", "")) if f[5] != "—" else 0)

    enc = ["Prueba", "Descripción", "Usuarios", "p95 antes (ms)", "p95 después (ms)", "Δ p95",
           "Pet/s antes", "Pet/s después", "Δ pet/s", "% error antes", "% error después",
           "Resultado antes", "Resultado después"]
    md = [
        "# Pruebas de rendimiento en Kubernetes · comparación antes / después",
        "",
        f"- Fecha: {datetime.now():%Y-%m-%d %H:%M}",
        f"- **Antes** (`{a.antes}/`): {a.desc_antes}",
        f"- **Después** (`{a.despues}/`): {a.desc_despues}",
        f"- Cumplen su meta: **{cumplen_a} de {len(ids)}** antes → **{cumplen_d} de {len(ids)}** después",
        f"- Variación promedio del p95: **{fmt(prom(mejoras_p95))}** (negativo = más rápido)",
        f"- Variación promedio de peticiones/s: **{fmt(prom(mejoras_rps))}** (positivo = más capacidad)",
        f"- Mayor reducción del p95: **{mayor[0]}** ({mayor[1]}): {mayor[3]} ms → {mayor[4]} ms ({mayor[5]})",
        "",
        "| " + " | ".join(enc) + " |",
        "|" + "---|" * len(enc),
    ]
    md += ["| " + " | ".join(str(c) for c in f) + " |" for f in filas]
    md += ["", f"Detalle de cada corrida: `{a.antes}/RESULTADOS.md` y `{a.despues}/RESULTADOS.md`."]
    (AQUI / a.salida).write_text("\n".join(md) + "\n", encoding="utf-8")
    print("\n".join(md))


if __name__ == "__main__":
    main()
