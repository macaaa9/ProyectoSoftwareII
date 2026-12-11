# Pruebas de rendimiento en Kubernetes · DESPUÉS (gateway 4 procesos PHP + HPA)

- Fecha: 2026-12-11 00:01
- Destino: API Gateway (http://192.168.49.2:30000/api)
- Entorno: minikube (4 CPU, 6 GB) · Lenovo IdeaPad 5 14ITL05 · gateway 4 procesos PHP, límite 1 CPU, HPA 1–4 réplicas
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **14 de 15 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P01 | Línea base: health de ms-reportes (incluye ping a BD) | 10 | 30 | 263 | 9.1 | 81 | 19.0 | 27.0 | 2100.0 | 2127 | 0.0 | 300 | 1 | CUMPLE |
| P02 | Existencias paginadas | 20 | 30 | 542 | 18.7 | 35 | 33.0 | 55.0 | 99.0 | 153 | 0.0 | 500 | 1 | CUMPLE |
| P03 | Existencias filtradas por estado | 20 | 30 | 527 | 18.2 | 64 | 32.0 | 68.0 | 1200.0 | 1605 | 0.0 | 500 | 1 | CUMPLE |
| P04 | Existencias con búsqueda por texto (LIKE) | 20 | 30 | 531 | 18.3 | 37 | 33.0 | 59.0 | 110.0 | 179 | 0.0 | 500 | 1 | CUMPLE |
| P05 | Valorización agrupada por producto | 20 | 30 | 544 | 18.8 | 39 | 35.0 | 58.0 | 120.0 | 233 | 0.0 | 800 | 1 | CUMPLE |
| P06 | Valorización agrupada por bodega | 20 | 30 | 544 | 18.8 | 29 | 27.0 | 44.0 | 55.0 | 65 | 0.0 | 500 | 1 | CUMPLE |
| P07 | Rotación de productos en un rango de días | 20 | 30 | 534 | 18.4 | 60 | 54.0 | 120.0 | 150.0 | 238 | 0.0 | 800 | 1 | CUMPLE |
| P08 | Productos en quiebre de stock | 20 | 30 | 532 | 18.3 | 32 | 31.0 | 47.0 | 59.0 | 93 | 0.0 | 500 | 1 | CUMPLE |
| P09 | Dashboard (varias consultas agregadas) | 20 | 30 | 513 | 17.7 | 98 | 82.0 | 200.0 | 280.0 | 335 | 0.0 | 800 | 1 | CUMPLE |
| P10 | Estrés: dashboard sin pausa, 50 usuarios | 50 | 30 | 1508 | 51.9 | 880 | 770.0 | 2100.0 | 2800.0 | 3398 | 0.0 | 2000 | 5 | NO CUMPLE |
| P11 | Línea base: health de ms-auditoria (incluye ping a BD) | 10 | 30 | 283 | 9.8 | 20 | 19.0 | 32.0 | 44.0 | 52 | 0.0 | 300 | 1 | CUMPLE |
| P12 | Auditoría: listado paginado | 20 | 30 | 534 | 18.4 | 39 | 37.0 | 60.0 | 100.0 | 217 | 0.0 | 500 | 1 | CUMPLE |
| P13 | Auditoría: filtros por producto, tipo y usuario | 20 | 30 | 541 | 18.7 | 30 | 29.0 | 45.0 | 58.0 | 63 | 0.0 | 500 | 1 | CUMPLE |
| P14 | Carga mixta reportes + auditoría, 30 usuarios | 30 | 45 | 1187 | 26.9 | 54 | 36.0 | 130.0 | 210.0 | 611 | 0.0 | 800 | 1 | CUMPLE |
| P15 | Resistencia: carga mixta sostenida 2 min, 40 usuarios | 40 | 120 | 4333 | 36.3 | 65 | 41.0 | 160.0 | 320.0 | 1515 | 0.0 | 1000 | 1 | CUMPLE |

Detalle por endpoint: `resultados-k8s-despues/Pxx_stats.csv`; fallos: `resultados-k8s-despues/Pxx_failures.csv`.
