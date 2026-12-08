# 4.4 – Estabilidad operativa (laboratorio)

**Estudiante:** Yeiker Lopez · IS-803 Integración e Implementación de Software · 8vo "A" · ULEAM
Une las guías de los grupos 06 y 07 en un mismo entorno de `docker compose`:

- **Grupo 06, monitoreo y observabilidad:** `/api/health` (vida) y `/api/ready` (PostgreSQL), y un registro de cada operación con su `X-Correlation-ID`.
- **Grupo 07, resiliencia y escalabilidad:** NGINX reparte las solicitudes entre dos instancias de la misma API (puertos 8001 y 8002); se detiene una y luego se restaura.

![Estabilidad operativa](docs/estabilidad-operativa.png)

## Componentes

| Servicio | Contenedor | IP | Puerto en el anfitrión | Función |
|---|---|---|---|---|
| `proxy` | `p44-proxy` (`nginx:1.27-alpine`) | 10.44.0.10 | **8080** | Balanceo round robin entre `api-1` y `api-2`; registra cid, instancia, código y tiempo |
| `api-1` | `p44-api-1` (`p44-api:v1`) | 10.44.0.21 | **8001** | API Laravel, `INSTANCE_ID=api-1`; aplica las migraciones |
| `api-2` | `p44-api-2` (la misma imagen) | 10.44.0.22 | **8002** | API Laravel, `INSTANCE_ID=api-2` |
| `db` | `p44-db` (`postgres:16-alpine`) | 10.44.0.30 | — (no publicado) | Base de datos de laboratorio |

## Endpoints

| Ruta | Tipo de prueba | Respuesta |
|---|---|---|
| `GET /api/health` | **Vida**: el proceso responde. No consulta dependencias | `200 {"status":"up","instance_id":"api-1"}` |
| `GET /api/ready` | **Dependencias**: `SELECT 1` en PostgreSQL | `200 {"ready":true,…}` o `503 {"ready":false,…}`, sin datos internos |
| `POST /api/visitas` | Operación no idempotente (cada llamada crea una fila) | `201` |

Cada respuesta lleva `X-Correlation-ID` (se respeta el que envía el cliente o se genera uno) y `X-Instance-ID`.

Cada operación queda en `storage/logs/operaciones.log` de la instancia que la atendió:

```
[2026-12-07 23:30:48.924] INFO GET /api/ready → 503 {"instancia":"api-2","ms":1825.2} {"correlation_id":"g6-durante-ready-1"}
```

El proxy registra la misma solicitud con su `cid`, la instancia (`upstream`), el código y el tiempo (`docker compose logs proxy`).

## Decisiones de configuración

- **`proxy/default.conf`:**
  - `upstream` con `max_fails=1 fail_timeout=5s`;
  - `proxy_connect_timeout 2s`;
  - reintento limitado: `proxy_next_upstream error timeout` y `proxy_next_upstream_tries 2`, es decir, otra instancia y una sola vez.
- **Conexión a PostgreSQL:** tiene `connect_timeout` de 2 s (`DB_CONNECT_TIMEOUT`, mediante `PDO::ATTR_TIMEOUT`). Además, `db` se resuelve por `/etc/hosts` (`extra_hosts`). Así, con la base caída, `/api/ready` responde `503` en unos 2 s en lugar de quedarse esperando.
- **IP fijas:** al restaurar una instancia, NGINX la encuentra en la misma dirección.

## Ejecución

```bash
cp .env.example .env            # poner APP_KEY (php artisan key:generate --show en api/) y una contraseña propia
docker compose up -d --build
docker compose ps
```

## Comprobaciones

```bash
# Grupo 06: antes, durante y después de detener PostgreSQL (3 llamadas de cada una)
curl -s -H "X-Correlation-ID: g6-antes-ready-1" -w " -> %{http_code} %{time_total}s\n" http://localhost:8080/api/ready
docker compose stop db          # durante: health 200, ready 503
docker compose start db         # después: 200 y 200
docker compose logs proxy | grep g6-durante-ready-1
docker compose exec api-1 grep g6-durante-ready-1 storage/logs/operaciones.log

# Grupo 07: balanceo, caída y recuperación (10 solicitudes en cada escenario)
docker compose exec proxy nginx -t
curl -s http://localhost:8080/api/health          # repetir 10 veces: instance_id alterna
docker compose stop api-1                         # solo responde api-2
docker compose start api-1                        # vuelven las dos
```

En PowerShell use `curl.exe`.

## Pruebas de la API

```bash
cd api && composer install && cp .env.example .env && php artisan key:generate && php artisan test   # 6 pruebas
```
