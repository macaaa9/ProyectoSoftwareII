# P10 con medición de throttling

- Fecha: 2026-12-11 00:27
- Destino: API Gateway (http://192.168.49.2:30000/api)
- Entorno: minikube · configuración final con HPA
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **0 de 1 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P10 | Estrés: dashboard sin pausa, 50 usuarios | 50 | 30 | 494 | 17.1 | 2542 | 2700.0 | 3700.0 | 4100.0 | 4224 | 0.0 | 2000 | 5 | NO CUMPLE |

Detalle por endpoint: `resultados-k8s-p10-throttling/Pxx_stats.csv`; fallos: `resultados-k8s-p10-throttling/Pxx_failures.csv`.
