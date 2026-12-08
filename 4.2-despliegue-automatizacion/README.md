# 4.2 – Estrategias de despliegue y automatización de flujos (laboratorio)

**Estudiante:** Yeiker Lopez · IS-803 Integración e Implementación de Software · 8vo "A" · ULEAM
Réplica del laboratorio de la guía del Grupo 04: **un pipeline de CI en GitHub Actions** que instala las dependencias de la API Laravel (la misma de la práctica 4.1), valida la sintaxis y ejecuta las pruebas en cada cambio.

![Pipeline](docs/pipeline-ci.png)

## El pipeline

Archivo: [`.github/workflows/ci-4.2.yml`](../.github/workflows/ci-4.2.yml). Está en la raíz del repositorio porque GitHub solo lee los workflows de `.github/workflows`.

| Elemento | Configuración |
|---|---|
| Disparadores | `push` y `pull_request`, solo si cambian esta carpeta o el propio workflow (`paths`) |
| Máquina | `ubuntu-latest`, con `working-directory: 4.2-despliegue-automatizacion` |
| Pasos | checkout → PHP 8.3 (`shivammathur/setup-php`) → `composer validate --strict` → `composer install` → `php -l` a todos los `.php` → `cp .env.example .env` + `php artisan key:generate` → `php artisan test` |
| Secretos | Ninguno. El `.env` se crea en el runner a partir de `.env.example` y la `APP_KEY` se genera ahí; el repositorio no contiene `.env` ni claves |

Resultados en la pestaña **Actions** del repositorio (workflow "CI Laravel 4.2").

## Pruebas

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan test     # 5 pruebas
```

| Archivo | Qué comprueba |
|---|---|
| [tests/Feature/SaludTest.php](tests/Feature/SaludTest.php) | `GET /api/health`: `200 {"status":"ok"}` exacto; `503` sin `APP_KEY` y sin base de datos |
| [tests/Feature/EntornoTest.php](tests/Feature/EntornoTest.php) | `GET /api/entorno` y `POST /api/visitas` |

## Fallo controlado y corrección

| Commit | Cambio | Resultado del pipeline |
|---|---|---|
| 1 | Pipeline y pruebas | ✅ verde |
| 2 | `SaludController` responde `{"estado":"ok"}` en vez de `{"status":"ok"}` | ❌ rojo: falla `SaludTest › health responde 200 con status ok` |
| 3 | Se restaura la clave `status` del contrato | ✅ verde |
