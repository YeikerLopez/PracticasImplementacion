# 4.1 – Arquitecturas de ejecución y aislamiento de procesos (laboratorio)

**Estudiante:** Yeiker Lopez · IS-803 Integración e Implementación de Software · 8vo "A" · ULEAM
Réplica del laboratorio de la guía del Grupo 03: **contenerizar una API Laravel con `GET /api/health` y arrancarla desde Docker**.

![Flujo](docs/flujo-docker.png)

## Cómo está hecho

| Paso de la guía | Implementación |
|---|---|
| 01. La API funciona fuera del contenedor y `GET /api/health` devuelve `{"status":"ok"}` | [SaludController](app/Http/Controllers/SaludController.php). Responde `200 {"status":"ok"}` o `503` con el motivo (faltan variables o base de datos) |
| 02. `Dockerfile` con `php:8.3-cli`, extensiones y el código | [Dockerfile](Dockerfile): se instala `pcntl`, para que el servidor atienda `docker stop` y Ctrl+C siendo el proceso 1. `pdo_sqlite` y `mbstring` ya vienen en la imagen |
| 03. `composer install --no-dev` en una etapa apropiada | Etapa `composer:2` del mismo Dockerfile (multi-etapa). A la imagen final solo llega `vendor/` sin paquetes de desarrollo. El `vendor/` local no entra ([.dockerignore](.dockerignore)) |
| 04. Puerto 8000 y `php artisan serve --host=0.0.0.0 --port=8000` | [docker/iniciar.sh](docker/iniciar.sh): aplica las migraciones y ejecuta el servidor. Es solo de **laboratorio**; en producción se usa Nginx + PHP-FPM, FrankenPHP u Octane |
| 05. `docker build` y `docker run --env-file .env.docker` | Comandos de abajo. `.env.docker` sale de [.env.docker.example](.env.docker.example) y **no se sube** |
| 06. `curl` a health, reinicio, variables, persistencia y aislamiento | `GET /api/entorno` muestra dónde corre el proceso. `POST /api/visitas` escribe en la base para probar la persistencia |

## Ejecución

**1. Fuera del contenedor** (PHP 8.2+ y Composer):

```bash
composer install
cp .env.example .env
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
curl http://localhost:8000/api/health          # {"status":"ok"}
```

Detenga ese servidor (Ctrl+C) antes de usar Docker: los dos usan el puerto 8000.

**2. Con Docker** (Docker Desktop encendido):

```bash
cp .env.docker.example .env.docker
php artisan key:generate --show                # copie la clave en APP_KEY de .env.docker
docker build -t is803-api:v1 .
docker images is803-api
docker run --rm -p 8000:8000 --env-file .env.docker is803-api:v1
curl http://localhost:8000/api/health          # en otra terminal
curl http://localhost:8000/api/entorno
```

**3. Dos instancias de la misma imagen** (consigna del docente: puertos distintos, detener una):

```bash
docker run --rm -d --name is803-api-1 -p 8001:8000 --env-file .env.docker -e INSTANCIA=api-1 is803-api:v1
docker run --rm -d --name is803-api-2 -p 8002:8000 --env-file .env.docker -e INSTANCIA=api-2 is803-api:v1
docker ps --filter name=is803-api
curl http://localhost:8001/api/health          # 200 {"status":"ok"}
curl http://localhost:8002/api/health          # 200 {"status":"ok"}
curl http://localhost:8001/api/entorno         # "instancia":"api-1" y su hostname (ID del contenedor)
curl http://localhost:8002/api/entorno         # "instancia":"api-2" y otro hostname
docker stop is803-api-1
curl http://localhost:8001/api/health          # ya no responde (curl: error 7)
curl http://localhost:8002/api/health          # sigue respondiendo 200
docker stop is803-api-2
```

En PowerShell use `curl.exe`, porque `curl` es un alias de `Invoke-WebRequest`.

**4. Persistencia** (opcional; la base SQLite en un volumen, fuera del contenedor):

```bash
docker run --rm -d --name is803-api -p 8000:8000 --env-file .env.docker -v is803-datos:/app/database/datos is803-api:v1
curl -X POST http://localhost:8000/api/visitas
docker stop is803-api                          # con --rm el contenedor se elimina; el volumen queda
```

Si vuelve a ejecutar el mismo `docker run` con `-v`, el contenedor nuevo ve las visitas anteriores. Sin `-v` empieza en 0.

## Variables, persistencia y aislamiento

- **Variables:** la imagen no contiene `.env`. La configuración (por ejemplo `APP_KEY`) llega con `--env-file` al ejecutar. Sin ella, `/api/health` responde `503`.
- **Persistencia:** lo que el contenedor escribe se pierde al eliminarlo. Los datos van en un volumen (`-v`), nunca dentro de la imagen.
- **Aislamiento:** el contenedor tiene su propio sistema (Linux, PHP 8.3), su hostname, sus procesos (`php artisan serve` es el PID 1) y su usuario (`www-data`). Solo se comunica con el equipo por el puerto publicado (`-p 8000:8000`).

## Casos de fallo comprobados

| Caso | Resultado |
|---|---|
| `docker run` sin `--env-file` | `/api/health` → `503 {"status":"error","fallos":[…APP_KEY…, …base de datos…]}` |
| El puerto 8000 ya está ocupado | `Bind for 0.0.0.0:8000 failed: port is already allocated` (código 125): Docker no crea el contenedor |

## Pruebas

```bash
php artisan test   # 6 pruebas
```

Cubren:
- `health` con `200 {"status":"ok"}`;
- `health` con `503` sin `APP_KEY` y sin base de datos;
- `entorno`;
- las visitas;
- que el `Dockerfile` cumpla la guía y que `.dockerignore` deje fuera `.env`, `vendor` y los datos.

Postman: [postman/Practica_4.1_API_Docker.postman_collection.json](postman/Practica_4.1_API_Docker.postman_collection.json) (3 peticiones).

## Nota para Windows con Avast

Avast puede poner en cuarentena `vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php` al ejecutar `php artisan serve` fuera del contenedor. Si pasa, agregue una excepción para la carpeta y restaure el archivo (o ejecute `composer install`).
