# Pruebas de rendimiento en Kubernetes · ANTES (gateway 1 proceso PHP, sin HPA)

- Fecha: 2026-12-10 23:13
- Destino: API Gateway (http://192.168.49.2:30000/api)
- Entorno: minikube (4 CPU, 6 GB) · Lenovo IdeaPad 5 14ITL05 · gateway 1 réplica, 1 proceso PHP, sin HPA
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **15 de 15 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P01 | Línea base: health de ms-reportes (incluye ping a BD) | 10 | 30 | 273 | 9.5 | 18 | 17.0 | 29.0 | 44.0 | 50 | 0.0 | 300 | 1 | CUMPLE |
| P02 | Existencias paginadas | 20 | 30 | 558 | 19.3 | 28 | 28.0 | 49.0 | 66.0 | 92 | 0.0 | 500 | 1 | CUMPLE |
| P03 | Existencias filtradas por estado | 20 | 30 | 557 | 19.2 | 26 | 24.0 | 50.0 | 68.0 | 98 | 0.0 | 500 | 1 | CUMPLE |
| P04 | Existencias con búsqueda por texto (LIKE) | 20 | 30 | 549 | 19.0 | 27 | 26.0 | 47.0 | 68.0 | 85 | 0.0 | 500 | 1 | CUMPLE |
| P05 | Valorización agrupada por producto | 20 | 30 | 548 | 18.9 | 29 | 28.0 | 53.0 | 76.0 | 102 | 0.0 | 800 | 1 | CUMPLE |
| P06 | Valorización agrupada por bodega | 20 | 30 | 544 | 18.7 | 24 | 23.0 | 39.0 | 62.0 | 74 | 0.0 | 500 | 1 | CUMPLE |
| P07 | Rotación de productos en un rango de días | 20 | 30 | 539 | 18.6 | 40 | 36.0 | 75.0 | 100.0 | 136 | 0.0 | 800 | 1 | CUMPLE |
| P08 | Productos en quiebre de stock | 20 | 30 | 543 | 18.7 | 25 | 24.0 | 41.0 | 68.0 | 79 | 0.0 | 500 | 1 | CUMPLE |
| P09 | Dashboard (varias consultas agregadas) | 20 | 30 | 530 | 18.3 | 66 | 57.0 | 140.0 | 190.0 | 203 | 0.0 | 800 | 1 | CUMPLE |
| P10 | Estrés: dashboard sin pausa, 50 usuarios | 50 | 30 | 1011 | 34.8 | 1298 | 1400.0 | 1500.0 | 1600.0 | 1638 | 0.0 | 2000 | 5 | CUMPLE |
| P11 | Línea base: health de ms-auditoria (incluye ping a BD) | 10 | 30 | 282 | 9.7 | 35 | 17.0 | 29.0 | 1000.0 | 1020 | 0.0 | 300 | 1 | CUMPLE |
| P12 | Auditoría: listado paginado | 20 | 30 | 539 | 18.6 | 31 | 30.0 | 53.0 | 79.0 | 102 | 0.0 | 500 | 1 | CUMPLE |
| P13 | Auditoría: filtros por producto, tipo y usuario | 20 | 30 | 546 | 18.8 | 26 | 24.0 | 47.0 | 70.0 | 80 | 0.0 | 500 | 1 | CUMPLE |
| P14 | Carga mixta reportes + auditoría, 30 usuarios | 30 | 45 | 1211 | 27.5 | 40 | 34.0 | 84.0 | 130.0 | 163 | 0.0 | 800 | 1 | CUMPLE |
| P15 | Resistencia: carga mixta sostenida 2 min, 40 usuarios | 40 | 120 | 4439 | 37.3 | 44 | 39.0 | 94.0 | 120.0 | 168 | 0.0 | 1000 | 1 | CUMPLE |

Detalle por endpoint: `resultados-k8s-antes/Pxx_stats.csv`; fallos: `resultados-k8s-antes/Pxx_failures.csv`.
