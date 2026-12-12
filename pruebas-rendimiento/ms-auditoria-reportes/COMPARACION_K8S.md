# Pruebas de rendimiento en Kubernetes · comparación antes / después

- Fecha: 2026-12-11 00:45
- **Antes** (`resultados-k8s-antes/`): gateway 1 proceso PHP, 1 réplica, sin HPA; ms-reportes límite 0,5 CPU
- **Después** (`resultados-k8s-final/`): gateway 4 procesos PHP + HPA (1–4); ms-reportes límite 1,5 CPU + HPA (2–5)
- Cumplen su meta: **15 de 15** antes → **15 de 15** después
- Variación promedio del p95: **+10.0 %** (negativo = más rápido)
- Variación promedio de peticiones/s: **+8.0 %** (positivo = más capacidad)
- Mayor reducción del p95: **P10** (Estrés: dashboard sin pausa, 50 usuarios): 1500 ms → 1300 ms (-13.3 %)

| Prueba | Descripción | Usuarios | p95 antes (ms) | p95 después (ms) | Δ p95 | Pet/s antes | Pet/s después | Δ pet/s | % error antes | % error después | Resultado antes | Resultado después |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P01 | Línea base: health de ms-reportes (incluye ping a BD) | 10 | 29 | 32 | +10.3 % | 9.5 | 9.7 | +2.1 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P02 | Existencias paginadas | 20 | 49 | 62 | +26.5 % | 19.3 | 18.4 | -4.7 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P03 | Existencias filtradas por estado | 20 | 50 | 54 | +8.0 % | 19.2 | 18.4 | -4.2 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P04 | Existencias con búsqueda por texto (LIKE) | 20 | 47 | 65 | +38.3 % | 19 | 18.2 | -4.2 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P05 | Valorización agrupada por producto | 20 | 53 | 57 | +7.5 % | 18.9 | 19.1 | +1.1 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P06 | Valorización agrupada por bodega | 20 | 39 | 45 | +15.4 % | 18.7 | 18.8 | +0.5 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P07 | Rotación de productos en un rango de días | 20 | 75 | 86 | +14.7 % | 18.6 | 18.2 | -2.2 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P08 | Productos en quiebre de stock | 20 | 41 | 49 | +19.5 % | 18.7 | 19 | +1.6 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P09 | Dashboard (varias consultas agregadas) | 20 | 140 | 140 | +0.0 % | 18.3 | 17.8 | -2.7 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P10 | Estrés: dashboard sin pausa, 50 usuarios | 50 | 1500 | 1300 | -13.3 % | 34.8 | 81.5 | +134.2 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P11 | Línea base: health de ms-auditoria (incluye ping a BD) | 10 | 29 | 29 | +0.0 % | 9.7 | 9.9 | +2.1 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P12 | Auditoría: listado paginado | 20 | 53 | 52 | -1.9 % | 18.6 | 19 | +2.2 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P13 | Auditoría: filtros por producto, tipo y usuario | 20 | 47 | 42 | -10.6 % | 18.8 | 18.7 | -0.5 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P14 | Carga mixta reportes + auditoría, 30 usuarios | 30 | 84 | 100 | +19.0 % | 27.5 | 26.2 | -4.7 % | 0.0 | 0.52 | CUMPLE | CUMPLE |
| P15 | Resistencia: carga mixta sostenida 2 min, 40 usuarios | 40 | 94 | 110 | +17.0 % | 37.3 | 37.1 | -0.5 % | 0.0 | 0.0 | CUMPLE | CUMPLE |

Detalle de cada corrida: `resultados-k8s-antes/RESULTADOS.md` y `resultados-k8s-final/RESULTADOS.md`.
