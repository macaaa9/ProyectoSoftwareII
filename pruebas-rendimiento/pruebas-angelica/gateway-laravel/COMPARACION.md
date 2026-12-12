# Pruebas de rendimiento en Docker Compose · comparación antes / después

- Fecha: 2026-12-11 23:57
- **Antes** (`resultados-antes/`): 1 proceso
- **Después** (`resultados-despues/`): 4 procesos en gateway e identity
- Cumplen su meta: **3 de 4** antes → **4 de 4** después
- Variación promedio del p95: **-32.3 %** (negativo = más rápido)
- Variación promedio de peticiones/s: **+50.8 %** (positivo = más capacidad)
- Mayor reducción del p95: **P02** (Login (bcrypt + emisión de JWT)): 1700 ms → 320 ms (-81.2 %)

| Prueba | Descripción | Usuarios | p95 antes (ms) | p95 después (ms) | Δ p95 | Pet/s antes | Pet/s después | Δ pet/s | % error antes | % error después | Resultado antes | Resultado después |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| P01 | Línea base: GET /categories a través del gateway | 10 | 32 | 30 | -6.2 % | 9.8 | 9.8 | +0.0 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P02 | Login (bcrypt + emisión de JWT) | 10 | 1700 | 320 | -81.2 % | 4.2 | 8.1 | +92.9 % | 0.0 | 0.0 | NO CUMPLE | CUMPLE |
| P13 | Crear orden de compra (REST ms-purchase → ms-catalog) | 10 | 100 | 100 | +0.0 % | 9.6 | 9.5 | -1.0 % | 0.0 | 0.0 | CUMPLE | CUMPLE |
| P15 | Estrés: carga mixta sin pausa, 50 usuarios | 50 | 1100 | 640 | -41.8 % | 55.3 | 116.8 | +111.2 % | 0.0 | 0.0 | CUMPLE | CUMPLE |

Detalle de cada corrida: `resultados-antes/RESULTADOS.md` y `resultados-despues/RESULTADOS.md`.

> Corrida "después" parcial: solo se repitieron P02 P15 P01 P13 por falta de tiempo. Las otras pruebas no tienen medición con 4 procesos.

## Análisis

- **Por qué el login (P02) es la prueba más lenta:** bcrypt está hecho para gastar CPU en cada verificación de
  contraseña. Con 1 proceso, ms-identity atiende un login a la vez y los demás usuarios esperan en cola. Por eso
  no cumplía: p95 de 1700 ms frente a una meta de 1000 ms.
- **Qué mejoró con 4 procesos:** el login bajó a 320 ms (-81,2 %) y ahora cumple; atiende 8,1 peticiones/s en vez
  de 4,2. En estrés (P15) el p95 bajó de 1100 a 640 ms y la capacidad pasó de 55,3 a 116,8 peticiones/s, porque
  el gateway deja de ser una fila única.
- **Qué no cambió:** P01 (32 → 30 ms) y P13 (100 → 100 ms). Con 10 usuarios que hacen pausas casi no hay cola,
  así que más procesos no aceleran cada petición. Además, ms-catalog y ms-purchase siguen con 1 proceso.
- **Límites de la medición:** hay una sola corrida por configuración, en un equipo donde también corría minikube.
  Con 4 procesos solo se midieron P01, P02, P13 y P15; de las otras 11 no se puede afirmar si mejoraron.
