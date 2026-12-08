# Prácticas de Integración e Implementación de Software (IS-803)

**Estudiante:** Yeiker Lopez · 8vo "A" · Carrera de Software · ULEAM · Período 2026-2
**Docente:** Ing. Junior José Zamora Mendoza

## Cómo está organizado

- **Una carpeta por práctica.** Cada carpeta es un proyecto Laravel independiente: entre en ella y siga su `README.md`.
- **`main` reúne todas las prácticas terminadas.** Al clonar el repositorio están todas las carpetas.
- **Cada práctica conserva su propia rama** (`practica-<carpeta>`), con el historial de cómo se desarrolló, y se unió a `main` con un *merge* al terminarla.

| Práctica | Carpeta | Rama | Qué contiene |
|---|---|---|---|
| **3.4** Arquitecturas reactivas y de eventos | [3.4-arquitecturas-reactivas](3.4-arquitecturas-reactivas/) | [practica-3.4-arquitecturas-reactivas](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-3.4-arquitecturas-reactivas) | Evento `SolicitudCreada` con dos suscriptores (auditoría y notificación simulada), en modo síncrono y en cola (`queue:work`) |
| **4.1** Arquitecturas de ejecución y aislamiento de procesos | [4.1-ejecucion-aislamiento](4.1-ejecucion-aislamiento/) | [practica-4.1-ejecucion-aislamiento](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-4.1-ejecucion-aislamiento) | API Laravel con `GET /api/health` en la imagen Docker `is803-api:v1`; dos contenedores aislados en los puertos 8001 y 8002 |
| **4.2** Estrategias de despliegue y automatización de flujos | [4.2-despliegue-automatizacion](4.2-despliegue-automatizacion/) | [practica-4.2-despliegue-automatizacion](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-4.2-despliegue-automatizacion) | Pipeline de GitHub Actions ([ci-4.2.yml](.github/workflows/ci-4.2.yml)): Composer, validación sintáctica y pruebas; fallo controlado y corrección ([ejecuciones](https://github.com/YeikerLopez/PracticasImplementacion/actions/workflows/ci-4.2.yml)) |
| **4.3** Gestión de configuraciones y aprovisionamiento de entornos | [4.3-configuracion-entornos](4.3-configuracion-entornos/) | [practica-4.3-configuracion-entornos](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-4.3-configuracion-entornos) | Cinco componentes con `docker compose`: cliente, proxy inverso NGINX (único puerto publicado), backend Laravel, PostgreSQL sin puerto publicado y servidor de archivos |
| **4.4** Estabilidad operativa (guías de los grupos 06 y 07) | [4.4-estabilidad-operativa](4.4-estabilidad-operativa/) | [practica-4.4-estabilidad-operativa](https://github.com/YeikerLopez/PracticasImplementacion/tree/practica-4.4-estabilidad-operativa) | `/api/health` (vida) y `/api/ready` (PostgreSQL) con logs por `X-Correlation-ID`; NGINX balancea entre dos instancias (8001 y 8002), caída y recuperación |

El pipeline de la 4.2 está en `.github/workflows/`, porque GitHub solo lee los workflows en la raíz. Solo se ejecuta cuando cambia la carpeta `4.2-despliegue-automatizacion` o el propio workflow; las demás prácticas no lo disparan.

Las prácticas anteriores (2.2 a 3.2) están en el repositorio del equipo, `AntonioMedranda10/proyectoIntegracion`, cada una en su rama `practica-…-yeiker-lopez`.

## Requisitos

- **Todas:** PHP 8.2 o superior, Composer y SQLite.
- **4.1:** además, Docker Desktop.
- **4.2:** GitHub Actions; se ejecuta solo al subir cambios.
- **4.3 y 4.4:** Docker Desktop (docker compose).

El repositorio no incluye archivos `.env` (tampoco `.env.docker`), credenciales, dependencias (`vendor/`), bases de datos locales ni los informes Word, que se entregan aparte.
