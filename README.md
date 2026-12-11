# Plataforma de Reseñas y Apoyo Académico Estudiantil

Proyecto final de **Aplicaciones Distribuidas** (NRC 36882, ESPE) — Caiza, Frias, Medina.

Los estudiantes consultan y califican a profesores y materias, comentan y reaccionan a las
reseñas, comparten material de estudio (PDF, JPG, PNG) y guardan favoritos. Un administrador
mantiene el catálogo y modera el contenido reportado. Las fichas se actualizan en tiempo real.

| Documento | Ubicación |
|---|---|
| Especificación de requisitos (IEEE 830) | `docs/ers/` |
| Informe técnico | `docs/informe/` |
| Resultados de pruebas y de carga | `docs/informe/resultados/` |

## Arquitectura de la aplicación distribuida

Docker Compose conecta cuatro nodos por una red interna. Laravel recibe la solicitud, consulta o
actualiza PostgreSQL y, cuando corresponde, avisa al navegador a través de Reverb.

| Nodo | Qué hace | Puerto |
|---|---|---|
| `db` | PostgreSQL 17: datos, restricciones, transacciones | interno |
| `app` | Laravel 13 (PHP 8.4): páginas Blade y API JSON `/api` | `127.0.0.1:8000` |
| `reverb` | Servidor WebSocket (Laravel Reverb) | `127.0.0.1:8080` |
| `scheduler` | Tareas periódicas: purga de JWT revocados | — |

Un quinto servicio, `assets`, compila Tailwind y JavaScript con Vite y termina.

### Relación con los dos ZIP de la asignatura

| Material de clase | Aplicación en el proyecto |
|---|---|
| **Clase 1 — Sistemas distribuidos** y **Clase 2 — Distribuidos** | Separación de procesos, comunicación entre nodos por red y manejo de fallos parciales. `/estado` comprueba que Laravel puede consultar PostgreSQL. |
| **Clase 3 — Base de datos** y **Estado en un servidor** | PostgreSQL conserva catálogo, cuentas, reseñas y mensajes entre solicitudes. Las migraciones definen las relaciones y restricciones. Docker conserva la base en el volumen `pgdata`. |
| **Guía JWT Subastas** | Laravel valida el JWT firmado en cada solicitud protegida. El navegador usa una cookie `HttpOnly` y la API usa `Authorization: Bearer`. Al cerrar sesión se revoca el token. `scheduler` purga las revocaciones expiradas cada hora. |
| **Servicios SOLID** | `app/Services` concentra reglas como publicar una reseña, enviar un mensaje o resolver un reporte. Los controladores reciben la solicitud y delegan esas operaciones. |
| **Web Socket** y **Web Socket parte 2** | Reverb difunde cambios del catálogo en canales públicos y avisa de mensajes en un canal privado autorizado para los participantes. Si Reverb cae, PostgreSQL conserva el mensaje y el navegador recupera el historial por HTTP. |
| **Excepciones propias, Logs y ACID** | Las operaciones validan reglas y registran fallos en `storage/logs`. PostgreSQL guarda las reseñas junto con sus promedios en una transacción. El chat guarda el mensaje antes de emitir el aviso y retira el GIF si falla el guardado en la base. |

## Mensajes y GIF

La mensajería amplía la ERS v1.0. Inicia sesión y abre **Mensajes** para buscar a alguien por nombre,
o selecciona **Chatear** en la reseña identificada o el recurso de otra persona. Cada publicación abre
una conversación con su propio enlace de origen. Puedes enviar texto, un GIF de hasta 10 MB o ambos.
Los adjuntos de reseñas y recursos mantienen los formatos de RF-10 y RNF-06.

## Despliegue local con Docker Compose

Necesitas Docker Desktop iniciado o Docker Engine con Compose. Ejecuta los comandos desde la
carpeta raíz, donde está `docker-compose.yml`. Copia la configuración con
`Copy-Item .env.example .env` en PowerShell o con `cp .env.example .env` en Bash. Haz esta copia solo en una
instalación nueva para conservar las claves existentes.

```bash
docker compose build app reverb scheduler
docker compose run --rm --no-deps app composer install --no-interaction
docker compose run --rm --no-deps app php artisan key:generate
docker compose run --rm --no-deps app php artisan jwt:secreto
docker compose run --rm assets
docker compose up -d db app reverb scheduler
docker compose exec app php artisan migrate --force
```

Abre [la aplicación](http://localhost:8000) y revisa [la conexión con la base de datos](http://localhost:8000/estado).
Usa `docker compose ps` para ver los cuatro servicios y `docker compose logs --tail=50 app reverb scheduler db`
para diagnosticar el arranque. Si PostgreSQL aún está iniciando, espera a que esté listo y repite la migración.

Si el puerto 8000 está ocupado, añade un `compose.override.yml` en la raíz y cambia `APP_URL` a
`http://localhost:8010` en `.env`.

```yaml
services:
  app:
    ports: !override
      - "127.0.0.1:8010:8000"
```

### Cuentas de ejemplo

En una base local vacía, carga el catálogo y las cuentas de demostración con
`docker compose exec app php artisan db:seed`. Todas usan la contraseña `password`.

| Rol | Correo |
|---|---|
| Administrador | `admin@apoyo.test` |
| Estudiante (con historial y favoritos) | `estudiante@apoyo.test` |
| Otros estudiantes | `mateo.r@apoyo.test`, `valeria_g@apoyo.test`, `camila.v@apoyo.test`, … |

### Actualizar o detener el despliegue

Para aplicar una actualización, ejecuta `docker compose run --rm --no-deps app composer install --no-interaction`,
`docker compose run --rm assets`, `docker compose up -d --build db app reverb scheduler` y
`docker compose exec app php artisan migrate --force`. Si los servicios ya estaban en marcha, reinicia
`app`, `reverb` y `scheduler` con `docker compose restart app reverb scheduler` para recargar el código.
Usa `docker compose down` para detenerlos conservando la base y los archivos.

### Publicación en un servidor

El Compose de este repositorio usa el servidor de desarrollo de Laravel y publica los puertos solo
en el equipo local. Para un dominio público prepara un servidor web de producción que sirva
`public/`, HTTPS con proxy para WebSocket seguro, `APP_ENV=production`, `APP_DEBUG=false`,
`APP_URL` con el dominio público y claves propias para la aplicación, JWT, PostgreSQL y Reverb.
Mantén PostgreSQL en la red interna, conserva copias de la base y de `storage/app/private` y crea
cuentas con contraseñas propias. Las cuentas de demostración son para el entorno local.

## API JSON

Las mismas operaciones que la web, autenticadas con un token Bearer:

```bash
# 1. Iniciar sesión y obtener el token
TOKEN=$(curl -s -X POST http://localhost:8000/api/auth/login \
  -H 'Accept: application/json' \
  -d email=estudiante@apoyo.test -d password=password | jq -r .token)

# 2. Consultar y publicar
curl -s http://localhost:8000/api/profesores/1/resenas -H 'Accept: application/json'
curl -s -X POST http://localhost:8000/api/resenas -H "Authorization: Bearer $TOKEN" \
  -H 'Accept: application/json' \
  -d tipo=profesor -d objetivo_id=1 -d calificacion=5 \
  -d texto='Explica con mucha claridad.' -d anonima=1

# 3. Cerrar sesión (revoca el token)
curl -s -X POST http://localhost:8000/api/auth/logout -H "Authorization: Bearer $TOKEN"
```

| Método y ruta | Acceso |
|---|---|
| `POST /api/auth/registro`, `POST /api/auth/login` | público |
| `GET /api/profesores`, `/api/profesores/{id}`, `/api/profesores/{id}/resenas` | público |
| `GET /api/materias`, `/api/materias/{id}`, `/api/materias/{id}/resenas`, `/api/materias/{id}/recursos` | público |
| `GET /api/auth/yo`, `POST /api/auth/logout` | token |
| `POST /api/resenas`, `PUT/DELETE /api/resenas/{id}` | token (autor) |
| `POST /api/resenas/{id}/comentarios`, `DELETE /api/comentarios/{id}` | token |
| `PUT/DELETE /api/resenas/{id}/reaccion` | token |
| `GET /api/admin/reportes` | token de administrador |

## Pruebas

```bash
docker compose exec app php artisan test tests/Feature     # pruebas de integración (PostgreSQL)
php scripts/prueba-carga.php http://localhost:8000 20 50    # RNF-02: 20 usuarios concurrentes
docker compose exec app php artisan resenas:recalcular      # verifica la consistencia de los promedios
```

Las pruebas usan la base `plataforma_pruebas`, creada automáticamente la primera vez que arranca
`db` (`docker/postgres/01-base-pruebas.sql`).

## Estructura

```
app/
  Enums/           Rol, TipoReaccion, MotivoReporte, EstadoReporte, DecisionReporte, OrdenResenas
  Events/          Eventos difundidos por WebSocket (ShouldBroadcastNow)
  Exceptions/      PlataformaException y sus subclases
  Http/Controllers Web (Blade), Admin/ y Api/ — delgados, delegan en servicios
  Http/Requests/   Validación de formularios
  Http/Resources/  Formato JSON de la API (sin datos privados)
  Models/          Eloquent (nombres en español)
  Services/        Reglas de negocio, transacciones, JWT, archivos, difusión
database/          Migraciones (restricciones CHECK/UNIQUE), fábricas y datos de ejemplo
resources/views/   Páginas Blade y componentes
routes/            Rutas web, API, canales privados y tareas programadas
scripts/           Prueba de carga
tests/Feature/     Pruebas de integración
```
