# Diagnóstico P10 (90 s) · configuración final con HPA

- Fecha: 2026-12-11 00:19
- Destino: API Gateway (http://192.168.49.2:30000/api)
- Entorno: minikube (4 CPU, 6 GB) · gateway 4 procesos PHP + HPA
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **0 de 1 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P10 | Estrés: dashboard sin pausa, 50 usuarios | 50 | 90 | 2257 | 25.3 | 1916 | 2000.0 | 3500.0 | 3800.0 | 4387 | 0.0 | 2000 | 5 | NO CUMPLE |

Detalle por endpoint: `resultados-k8s-p10-diagnostico/Pxx_stats.csv`; fallos: `resultados-k8s-p10-diagnostico/Pxx_failures.csv`.
