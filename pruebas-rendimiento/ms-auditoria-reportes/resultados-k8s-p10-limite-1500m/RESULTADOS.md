# P10 · ms-reportes con límite de 1,5 CPU

- Fecha: 2026-12-11 00:29
- Destino: API Gateway (http://192.168.49.2:30000/api)
- Entorno: minikube · configuración final con HPA · ms-reportes limit 1500m
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **1 de 1 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P10 | Estrés: dashboard sin pausa, 50 usuarios | 50 | 30 | 2669 | 91.9 | 500 | 510.0 | 740.0 | 800.0 | 909 | 0.0 | 2000 | 5 | CUMPLE |

Detalle por endpoint: `resultados-k8s-p10-limite-1500m/Pxx_stats.csv`; fallos: `resultados-k8s-p10-limite-1500m/Pxx_failures.csv`.
