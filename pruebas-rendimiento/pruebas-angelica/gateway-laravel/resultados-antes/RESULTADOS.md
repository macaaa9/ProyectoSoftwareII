# Pruebas de rendimiento · API Gateway y microservicios Laravel

- Fecha: 2026-12-11 23:55
- Destino: API Gateway (http://localhost:8000/api)
- Entorno: Docker Compose, i5-1135G7, 16 GB, 1 proceso
- Herramienta: Locust (headless), una prueba a la vez
- Resultado: **14 de 15 pruebas cumplen su meta**

| Prueba | Descripción | Usuarios | Duración (s) | Peticiones | Peticiones/s | Promedio (ms) | p50 (ms) | p95 (ms) | p99 (ms) | Máx (ms) | % error | Meta p95 (ms) | Meta % error | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P01 | Línea base: GET /categories a través del gateway | 10 | 30 | 285 | 9.8 | 18 | 14.0 | 32.0 | 48.0 | 59 | 0.0 | 300 | 1 | CUMPLE |
| P02 | Login (bcrypt + emisión de JWT) | 10 | 30 | 122 | 4.2 | 1313 | 1400.0 | 1700.0 | 1800.0 | 1785 | 0.0 | 1000 | 1 | NO CUMPLE |
| P03 | Listado de usuarios con su rol | 20 | 30 | 556 | 19.2 | 19 | 15.0 | 34.0 | 54.0 | 60 | 0.0 | 500 | 1 | CUMPLE |
| P04 | Productos paginados | 20 | 30 | 559 | 19.3 | 22 | 18.0 | 38.0 | 73.0 | 91 | 0.0 | 500 | 1 | CUMPLE |
| P05 | Búsqueda de productos por texto (LIKE) | 20 | 30 | 541 | 18.7 | 22 | 17.0 | 39.0 | 67.0 | 74 | 0.0 | 500 | 1 | CUMPLE |
| P06 | Detalle de producto por id | 20 | 30 | 549 | 18.9 | 19 | 16.0 | 35.0 | 51.0 | 63 | 0.0 | 500 | 1 | CUMPLE |
| P07 | Escritura: crear producto (+ evento RabbitMQ) | 10 | 30 | 277 | 9.5 | 40 | 33.0 | 73.0 | 140.0 | 168 | 0.0 | 1000 | 1 | CUMPLE |
| P08 | Listado completo de inventario | 20 | 30 | 547 | 18.9 | 36 | 29.0 | 78.0 | 110.0 | 137 | 0.0 | 800 | 1 | CUMPLE |
| P09 | Productos con stock bajo | 20 | 30 | 556 | 19.2 | 21 | 16.0 | 38.0 | 56.0 | 74 | 0.0 | 500 | 1 | CUMPLE |
| P10 | Verificar disponibilidad de 3 productos | 20 | 30 | 543 | 18.7 | 31 | 25.0 | 60.0 | 90.0 | 114 | 0.0 | 500 | 1 | CUMPLE |
| P11 | Escritura transaccional: movimientos de stock (+ evento) | 10 | 30 | 281 | 9.7 | 44 | 35.0 | 77.0 | 170.0 | 188 | 0.0 | 1000 | 1 | CUMPLE |
| P12 | Listado de órdenes de compra | 20 | 30 | 550 | 19.0 | 21 | 17.0 | 39.0 | 70.0 | 83 | 0.0 | 500 | 1 | CUMPLE |
| P13 | Crear orden de compra (REST ms-purchase → ms-catalog) | 10 | 30 | 278 | 9.6 | 54 | 43.0 | 100.0 | 160.0 | 197 | 0.0 | 1500 | 1 | CUMPLE |
| P14 | Carga mixta catálogo + inventario + compras, 30 usuarios | 30 | 60 | 1664 | 28.2 | 30 | 24.0 | 69.0 | 89.0 | 121 | 0.0 | 1000 | 1 | CUMPLE |
| P15 | Estrés: carga mixta sin pausa, 50 usuarios | 50 | 30 | 1605 | 55.3 | 826 | 870.0 | 1100.0 | 1100.0 | 1090 | 0.0 | 3000 | 5 | CUMPLE |

Detalle por endpoint: `resultados-antes/Pxx_stats.csv`; fallos: `resultados-antes/Pxx_failures.csv`.
