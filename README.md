# Prácticas de Integración e Implementación de Software (IS-803)

**Estudiante:** Yeiker Lopez · 8vo "A" · Carrera de Software · ULEAM · Período 2026-2
**Docente:** Ing. Junior José Zamora Mendoza

Cada práctica tiene **su propia carpeta y su propia rama** (`practica-<carpeta>`). La carpeta contiene el código, el `README.md` con las instrucciones para reproducirla, la colección de Postman y el diagrama. La rama `main` guarda este índice.

| Tema | Rama | Carpeta | Contenido |
|---|---|---|---|
| 3.4 Arquitecturas reactivas y de eventos | [practica-3.4-arquitecturas-reactivas](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-3.4-arquitecturas-reactivas) | [3.4-arquitecturas-reactivas](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-3.4-arquitecturas-reactivas/3.4-arquitecturas-reactivas) | Evento `SolicitudCreada` con dos suscriptores (auditoría y notificación simulada), en modo síncrono y en cola (`queue:work`) |
| 4.1 Arquitecturas de ejecución y aislamiento de procesos | [practica-4.1-ejecucion-aislamiento](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-4.1-ejecucion-aislamiento) | [4.1-ejecucion-aislamiento](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-4.1-ejecucion-aislamiento/4.1-ejecucion-aislamiento) | API Laravel con `GET /api/health` en la imagen Docker `is803-api:v1`: dos contenedores aislados en puertos distintos |
| 4.2 Estrategias de despliegue y automatización de flujos | [practica-4.2-despliegue-automatizacion](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-4.2-despliegue-automatizacion) | [4.2-despliegue-automatizacion](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-4.2-despliegue-automatizacion/4.2-despliegue-automatizacion) | Pipeline de GitHub Actions ([ci-4.2.yml](https://github.com/YeikerLopez/PracticasImplementacion/blob/practica-4.2-despliegue-automatizacion/.github/workflows/ci-4.2.yml)): Composer, validación sintáctica y pruebas de la API; fallo controlado y corrección |

La 3.4 también está en `main`, porque fue la primera práctica de este repositorio.

Las prácticas anteriores (2.2 a 3.2) están en el repositorio del equipo, `AntonioMedranda10/proyectoIntegracion`, cada una en su rama `practica-…-yeiker-lopez`.

## Requisitos generales

PHP 8.2, Composer, SQLite y Postman. La 4.1 necesita además Docker Desktop. Cada carpeta indica si necesita algo más.

El repositorio no incluye archivos `.env` (tampoco `.env.docker`), credenciales, dependencias (`vendor/`) ni los informes Word: estos se entregan aparte.
