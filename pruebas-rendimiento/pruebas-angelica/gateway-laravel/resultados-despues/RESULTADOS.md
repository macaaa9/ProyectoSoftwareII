# Pruebas de rendimiento · API Gateway y microservicios Laravel

- Fecha: 2026-12-11 23:57
- Destino: API Gateway (http://localhost:8000/api)
- Entorno: Docker Compose, i5-1135G7, 16 GB, 4 procesos (corrida parcial)
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **4 de 4 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P01 | Línea base: GET /categories a través del gateway | 10 | 30 | 285 | 9.8 | 18 | 16.0 | 30.0 | 51.0 | 69 | 0.0 | 300 | 1 | CUMPLE |
| P02 | Login (bcrypt + emisión de JWT) | 10 | 30 | 235 | 8.1 | 262 | 250.0 | 320.0 | 520.0 | 752 | 0.0 | 1000 | 1 | CUMPLE |
| P13 | Crear orden de compra (REST ms-purchase → ms-catalog) | 10 | 30 | 275 | 9.5 | 60 | 52.0 | 100.0 | 140.0 | 198 | 0.0 | 1500 | 1 | CUMPLE |
| P15 | Estrés: carga mixta sin pausa, 50 usuarios | 50 | 30 | 3394 | 116.8 | 394 | 380.0 | 640.0 | 760.0 | 894 | 0.0 | 3000 | 5 | CUMPLE |

Detalle por endpoint: `resultados-despues/Pxx_stats.csv`; fallos: `resultados-despues/Pxx_failures.csv`.
