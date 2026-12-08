# 4.3 – Gestión de configuraciones y aprovisionamiento de entornos (laboratorio)

**Estudiante:** Yeiker Lopez · IS-803 Integración e Implementación de Software · 8vo "A" · ULEAM
Réplica del laboratorio de la guía del Grupo 05: **cinco componentes** (cliente, proxy inverso NGINX, backend Laravel, PostgreSQL y servidor de archivos) montados con `docker compose`, con el proxy como único punto de entrada.

![Arquitectura](docs/arquitectura-5-nodos.png)

## Componentes, IP y puertos

| # | Componente | Contenedor · imagen | IP | Puerto | Publicado en el anfitrión | Responsabilidad |
|---|---|---|---|---|---|---|
| 1 | Cliente | `p43-cliente` · `curlimages/curl:8.11.1` | 10.43.1.10 | — | — | Hace las peticiones de prueba |
| 2 | Proxy inverso | `p43-proxy` · `nginx:1.27-alpine` | 10.43.1.20 / 10.43.2.20 | 8080 | **Sí: `8080`** (el único) | Punto de entrada: `/api/` → backend, `/files/` → archivos |
| 3 | Backend | `p43-backend` · `p43-backend:v1` (Laravel 12, PHP 8.3) | 10.43.2.30 / 10.43.3.30 | 8000 | No | API: `/api/health`, `/api/entorno`, `/api/visitas` |
| 4 | Base de datos | `p43-db` · `postgres:16-alpine` | 10.43.3.40 | 5432 | **No** | Datos de la API (volumen `datos-pg`) |
| 5 | Servidor de archivos | `p43-archivos` · `nginx:1.27-alpine` | 10.43.2.50 | 80 | No | Archivos estáticos de `archivos/` |

| Red | Subred | Quién está | Notas |
|---|---|---|---|
| `publica` | 10.43.1.0/24 | cliente, proxy | La única con salida al anfitrión |
| `interna` | 10.43.2.0/24 | proxy, backend, archivos | `internal: true` |
| `datos` | 10.43.3.0/24 | backend, PostgreSQL | `internal: true`: solo el backend llega a la base |

**Ruta de una solicitud:** cliente → proxy `:8080` → backend `:8000` → PostgreSQL `:5432`. Además, `/files/` → servidor de archivos `:80`.

**Dependencia crítica:** el backend depende de PostgreSQL. Si la base cae, `/api/health` responde `503`. Si cae el backend, el proxy responde `504`.

## Archivos

| Archivo | Contenido |
|---|---|
| [docker-compose.yml](docker-compose.yml) | Los cinco servicios, las tres redes, IP fijas y el volumen de PostgreSQL |
| [proxy/default.conf](proxy/default.conf) | Configuración NGINX del proxy (`proxy_pass`, `X-Request-ID`, `X-Forwarded-For`) |
| [backend/](backend/) | API Laravel con su `Dockerfile` (`pdo_pgsql`) y sus pruebas |
| [archivos/](archivos/) | Lo que sirve el servidor de archivos |
| [.env.example](.env.example) | Variables de compose **sin valores reales** |

## Variables (sin credenciales en el repositorio)

`docker compose` lee `.env`, que **no se sube**. Se crea a partir de `.env.example`:

| Variable | Uso |
|---|---|
| `APP_KEY` | Clave de Laravel (`php artisan key:generate --show`, dentro de `backend/`) |
| `POSTGRES_DB`, `POSTGRES_USER` | Base y usuario de PostgreSQL; el backend los recibe como `DB_DATABASE` y `DB_USERNAME` |
| `POSTGRES_PASSWORD` | Contraseña de PostgreSQL; el backend la recibe como `DB_PASSWORD`. Nunca se muestra |

## Ejecución

```bash
cp .env.example .env              # y poner APP_KEY y una contraseña propia
docker compose up -d --build
docker compose ps
```

## Comprobaciones

```bash
docker port p43-db                                              # sin salida: 5432 no publicado
docker compose exec proxy curl -i http://backend:8000/api/health # desde el proxy, el backend responde
docker compose exec proxy nginx -t                              # configuración válida
docker compose exec proxy nginx -s reload

# Desde el cliente: permitidos (por el proxy)
docker compose exec cliente curl -i http://proxy:8080/api/health
docker compose exec cliente curl http://proxy:8080/api/entorno
docker compose exec cliente curl -i http://proxy:8080/files/manual-despliegue.txt

# Desde el cliente: restringidos (directo al backend o a la base)
docker compose exec cliente curl --max-time 3 http://backend:8000/api/health   # error 28
docker compose exec cliente curl --max-time 3 telnet://10.43.3.40:5432         # error 28

# Casos de fallo
docker compose stop backend && docker compose exec cliente curl -i http://proxy:8080/api/health   # 504
docker compose start backend
docker compose stop db && docker compose exec cliente curl -i http://proxy:8080/api/health        # 503
docker compose start db
```

En este equipo el puerto 5432 del anfitrión lo usa un PostgreSQL instalado en Windows. Por eso la restricción de la base se comprueba desde el contenedor cliente, que es el nodo cliente del entorno.

Para apagar: `docker compose down` (conserva el volumen) o `docker compose down -v` (lo borra).

## Pruebas del backend

```bash
cd backend && composer install && cp .env.example .env && php artisan key:generate && php artisan test   # 6 pruebas
```
