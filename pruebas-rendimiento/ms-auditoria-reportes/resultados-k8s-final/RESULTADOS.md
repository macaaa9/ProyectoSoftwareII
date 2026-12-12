# Pruebas de rendimiento en Kubernetes · FINAL (gateway 4 procesos PHP + HPA, ms-reportes límite 1,5 CPU)

- Fecha: 2026-12-11 00:45
- Destino: API Gateway (http://192.168.49.2:30000/api)
- Entorno: minikube (4 CPU, 6 GB) · Lenovo IdeaPad 5 14ITL05 · configuración final de k8s/
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **15 de 15 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P01 | Línea base: health de ms-reportes (incluye ping a BD) | 10 | 30 | 281 | 9.7 | 21 | 19.0 | 32.0 | 41.0 | 61 | 0.0 | 300 | 1 | CUMPLE |
| P02 | Existencias paginadas | 20 | 30 | 533 | 18.4 | 39 | 35.0 | 62.0 | 100.0 | 159 | 0.0 | 500 | 1 | CUMPLE |
| P03 | Existencias filtradas por estado | 20 | 30 | 534 | 18.4 | 34 | 32.0 | 54.0 | 77.0 | 125 | 0.0 | 500 | 1 | CUMPLE |
| P04 | Existencias con búsqueda por texto (LIKE) | 20 | 30 | 529 | 18.2 | 58 | 34.0 | 65.0 | 990.0 | 1345 | 0.0 | 500 | 1 | CUMPLE |
| P05 | Valorización agrupada por producto | 20 | 30 | 553 | 19.1 | 38 | 37.0 | 57.0 | 96.0 | 130 | 0.0 | 800 | 1 | CUMPLE |
| P06 | Valorización agrupada por bodega | 20 | 30 | 543 | 18.8 | 30 | 28.0 | 45.0 | 62.0 | 92 | 0.0 | 500 | 1 | CUMPLE |
| P07 | Rotación de productos en un rango de días | 20 | 30 | 527 | 18.2 | 57 | 53.0 | 86.0 | 120.0 | 151 | 0.0 | 800 | 1 | CUMPLE |
| P08 | Productos en quiebre de stock | 20 | 30 | 551 | 19.0 | 33 | 31.0 | 49.0 | 58.0 | 83 | 0.0 | 500 | 1 | CUMPLE |
| P09 | Dashboard (varias consultas agregadas) | 20 | 30 | 518 | 17.8 | 90 | 88.0 | 140.0 | 180.0 | 310 | 0.0 | 800 | 1 | CUMPLE |
| P10 | Estrés: dashboard sin pausa, 50 usuarios | 50 | 30 | 2365 | 81.5 | 563 | 490.0 | 1300.0 | 1700.0 | 2641 | 0.0 | 2000 | 5 | CUMPLE |
| P11 | Línea base: health de ms-auditoria (incluye ping a BD) | 10 | 30 | 287 | 9.9 | 20 | 19.0 | 29.0 | 41.0 | 46 | 0.0 | 300 | 1 | CUMPLE |
| P12 | Auditoría: listado paginado | 20 | 30 | 548 | 19.0 | 39 | 36.0 | 52.0 | 110.0 | 194 | 0.0 | 500 | 1 | CUMPLE |
| P13 | Auditoría: filtros por producto, tipo y usuario | 20 | 30 | 543 | 18.7 | 29 | 28.0 | 42.0 | 58.0 | 75 | 0.0 | 500 | 1 | CUMPLE |
| P14 | Carga mixta reportes + auditoría, 30 usuarios | 30 | 45 | 1153 | 26.2 | 50 | 35.0 | 100.0 | 130.0 | 1067 | 0.52 | 800 | 1 | CUMPLE |
| P15 | Resistencia: carga mixta sostenida 2 min, 40 usuarios | 40 | 120 | 4425 | 37.1 | 52 | 37.0 | 110.0 | 130.0 | 215 | 0.0 | 1000 | 1 | CUMPLE |

Detalle por endpoint: `resultados-k8s-final/Pxx_stats.csv`; fallos: `resultados-k8s-final/Pxx_failures.csv`.
