# 3.4 – Arquitecturas reactivas y de eventos (laboratorio)

**Estudiante:** Yeiker Lopez · IS-803 Integración e Implementación de Software · 8vo "A" · ULEAM
Réplica del laboratorio de la guía del Grupo 02, aplicada a la tienda del proyecto de aula: **solicitudes de atención al cliente**.

Cuando se crea una solicitud, el productor guarda el registro y publica el evento de dominio **`SolicitudCreada`**. Dos suscriptores reaccionan de forma independiente:

| Suscriptor | Reacción (verificable) |
|---|---|
| `RegistrarAuditoria` | Escribe una fila en `auditoria_eventos` |
| `NotificarResponsable` | Registra una **notificación simulada** al responsable de la categoría (tabla `notificaciones`; no envía correos reales) |

![Flujo](docs/flujo-eventos.png)

## Cómo está hecho

| Paso de la guía | Implementación |
|---|---|
| 01. Evento con `solicitud_id`, fecha y `correlation_id` | [app/Events/SolicitudCreada.php](app/Events/SolicitudCreada.php) |
| 02. Dos listeners | [app/Listeners/RegistrarAuditoria.php](app/Listeners/RegistrarAuditoria.php) y [app/Listeners/NotificarResponsable.php](app/Listeners/NotificarResponsable.php) |
| 03. Registro de listeners (Laravel 12) | Descubrimiento automático de `app/Listeners` por el tipo del parámetro de `handle()`; se comprueba con `php artisan event:list` |
| 04. `POST /api/solicitudes` valida el asunto y publica solo tras guardar | [SolicitudController](app/Http/Controllers/SolicitudController.php): publica dentro de la transacción y el evento implementa `ShouldDispatchAfterCommit`, así que solo se entrega si la solicitud quedó guardada |
| 05. Dos solicitudes y verificación por registros | `storage/logs/eventos.log` (cada línea con su `correlation_id`) y `GET /api/solicitudes/{id}` |
| 06. Opcional: listeners en cola | Ambos implementan `ShouldQueue`; con `QUEUE_CONNECTION=database` los ejecuta `php artisan queue:work` |

## Síncrono frente a cola

El mismo código se ejecuta de dos formas según `QUEUE_CONNECTION` en `.env`:

| | `sync` | `database` |
|---|---|---|
| ¿Quién ejecuta los suscriptores? | El mismo proceso que atiende la petición | El worker `php artisan queue:work` (otro proceso) |
| Respuesta al cliente | Después de que reaccionan los dos | Inmediata (`201`); las reacciones vienen después |
| Si un suscriptor falla | El cliente recibe `500` aunque la solicitud ya se guardó, y la otra reacción puede no ejecutarse | Solo ese trabajo falla: 3 intentos y luego `failed_jobs`; la otra reacción se completa |

Cada fila de auditoría y de notificación guarda `ejecutado_por` (`sync` o `database`) y `proceso` (PID): así se ve quién y dónde reaccionó.

## Caso de fallo y recuperación

La categoría `reclamos` no tiene responsable asignado (a propósito):

```bash
# 1. Con el worker encendido, crear una solicitud de reclamos → 201
# 2. La auditoría se registra; la notificación falla 3 veces y queda en failed_jobs
php artisan queue:failed
# 3. Corregir y reintentar
php artisan responsables:asignar reclamos reclamos@tienda.test
php artisan queue:retry all
```

## Ejecución

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed            # responsables de soporte y devoluciones (reclamos queda sin responsable)

php artisan serve --host=127.0.0.1 --port=8000
# Solo en modo cola (QUEUE_CONNECTION=database), en otra terminal:
php artisan queue:work
```

Para cambiar de modo, edite `QUEUE_CONNECTION` en `.env` (`sync` o `database`). Si el worker está encendido, reinícielo.

| Método | Ruta | Respuesta |
|---|---|---|
| POST | `/api/solicitudes` | `201` con la solicitud, el evento publicado y el modo de las reacciones; `422` si falta el asunto |
| GET | `/api/solicitudes/{id}` | La solicitud y el estado de cada reacción (ejecutada, pendiente o fallida) |

```json
{ "asunto": "No puedo ver el estado de mi pedido", "descripcion": "Pedido 1001", "categoria": "soporte" }
```

`categoria` es opcional (`soporte`, `devoluciones` o `reclamos`; por defecto `soporte`). La cabecera `X-Correlation-ID` se conserva o se genera.

Postman: [postman/Laboratorio_Eventos_Solicitudes.postman_collection.json](postman/Laboratorio_Eventos_Solicitudes.postman_collection.json) (6 peticiones con pruebas; funciona en los dos modos).

## Pruebas automáticas

```bash
php artisan test   # 10 pruebas
```

Cubren:
- el evento y sus datos;
- el 422 sin publicar;
- el registro de los dos suscriptores;
- el modo síncrono;
- el modo cola, con el worker real (`queue:work`);
- que no se publica si la transacción se revierte;
- que la falla queda aislada en cola y se recupera con `queue:retry`;
- el 500 en modo síncrono;
- la correlación en el log.

## Nota para Windows con Avast

Avast puede poner en cuarentena `vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php` al ejecutar `php artisan serve`; entonces cualquier ruta devuelve un error de PHP. Agregue una excepción para esta carpeta y restaure el archivo desde la cuarentena (o con `composer install`).
