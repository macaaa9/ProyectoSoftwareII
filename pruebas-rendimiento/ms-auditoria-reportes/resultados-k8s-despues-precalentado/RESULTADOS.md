# Pruebas en Kubernetes · gateway 4 procesos PHP x 4 réplicas, ms-reportes 4 réplicas, precalentado

- Fecha: 2026-12-11 00:12
- Destino: API Gateway (http://192.168.49.2:30000/api)
- Entorno: minikube (4 CPU, 6 GB) · gateway 4x4 procesos, ms-reportes 4 réplicas fijas, sin HPA
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **4 de 5 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P01 | Línea base: health de ms-reportes (incluye ping a BD) | 10 | 30 | 288 | 9.9 | 20 | 19.0 | 26.0 | 37.0 | 44 | 0.0 | 300 | 1 | CUMPLE |
| P03 | Existencias filtradas por estado | 20 | 30 | 537 | 18.5 | 30 | 29.0 | 44.0 | 63.0 | 94 | 0.0 | 500 | 1 | CUMPLE |
| P10 | Estrés: dashboard sin pausa, 50 usuarios | 50 | 30 | 967 | 33.3 | 1339 | 1100.0 | 3300.0 | 4300.0 | 5571 | 0.0 | 2000 | 5 | NO CUMPLE |
| P14 | Carga mixta reportes + auditoría, 30 usuarios | 30 | 45 | 1201 | 27.3 | 55 | 36.0 | 130.0 | 230.0 | 752 | 0.0 | 800 | 1 | CUMPLE |
| P15 | Resistencia: carga mixta sostenida 2 min, 40 usuarios | 40 | 120 | 4358 | 36.5 | 63 | 38.0 | 170.0 | 330.0 | 694 | 0.0 | 1000 | 1 | CUMPLE |

Detalle por endpoint: `resultados-k8s-despues-precalentado/Pxx_stats.csv`; fallos: `resultados-k8s-despues-precalentado/Pxx_failures.csv`.
