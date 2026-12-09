# Plataforma de Reseñas y Apoyo Académico Estudiantil

Proyecto final de **Aplicaciones Distribuidas** (NRC 36882, ESPE) — Caiza, Freire, Medina.

Los estudiantes consultan y califican a profesores y materias, comentan y reaccionan a las
reseñas, comparten material de estudio (PDF, JPG, PNG) y guardan favoritos. Un administrador
mantiene el catálogo y modera el contenido reportado. Las fichas se actualizan en tiempo real.

| Documento | Ubicación |
|---|---|
| Especificación de requisitos (IEEE 830) | `docs/ers/` |
| Informe técnico | `docs/informe/` |
| Resultados de pruebas y de carga | `docs/informe/resultados/` |

## Arquitectura

Cuatro nodos (contenedores Docker) que comparten el código:

| Nodo | Qué hace | Puerto |
|---|---|---|
| `db` | PostgreSQL 17: datos, restricciones, transacciones | interno |
| `app` | Laravel 13 (PHP 8.4): páginas Blade y API JSON `/api` | 8000 |
| `reverb` | Servidor WebSocket (Laravel Reverb) | 8080 |
| `scheduler` | Tareas periódicas: purga de JWT revocados | — |

Un quinto servicio, `assets`, compila Tailwind y JavaScript con Vite y termina.

- **Autenticación con JWT** (HS256, `firebase/php-jwt`). El navegador recibe el token en una
  cookie `HttpOnly`. La API lo recibe en `Authorization: Bearer`. El servidor no guarda sesiones:
  verifica la firma, las fechas y que el `jti` no esté revocado (logout).
- **Capa de servicios** (`app/Services`): toda regla de negocio vive ahí. Los controladores
  web y los de la API reutilizan los mismos servicios.
- **Transacciones ACID** con bloqueo de filas (`lockForUpdate`). El promedio y el total de
  reseñas se recalculan dentro de la misma transacción que modifica la reseña.
- **Excepciones propias** (`app/Exceptions`, base `PlataformaException`) y **logs**
  estructurados en los canales `autenticacion`, `publicaciones` y `moderacion` (`storage/logs`).
- **Tiempo real**: canales públicos `profesor.{id}` y `materia.{id}`. Si el nodo `reverb` cae,
  la operación se completa igual y se registra la falla parcial.

## Puesta en marcha

Requisitos: Docker con Docker Compose.

```bash
cp .env.example .env
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan jwt:secreto
docker compose run --rm assets                      # compila CSS/JS (public/build)
docker compose up -d db app reverb scheduler
docker compose exec app php artisan migrate --seed  # tablas + datos de ejemplo
```

Abrir <http://localhost:8000>. El estado de los nodos se ve en <http://localhost:8000/estado>.

> Si el puerto 8000 del equipo está ocupado, crea un `compose.override.yml` con
> `services: { app: { ports: !override ["8010:8000"] } }`, o usa uno propio con
> `COMPOSE_FILE=docker-compose.yml:ruta/override.yml`.

### Cuentas de ejemplo

Todas usan la contraseña `password`.

| Rol | Correo |
|---|---|
| Administrador | `admin@apoyo.test` |
| Estudiante (con historial y favoritos) | `estudiante@apoyo.test` |
| Otros estudiantes | `mateo.r@apoyo.test`, `valeria_g@apoyo.test`, `camila.v@apoyo.test`, … |

Para volver a los datos iniciales: `docker compose exec app php artisan migrate:fresh --seed`.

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
docker compose exec app php artisan test                   # 43 pruebas de integración (PostgreSQL)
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
routes/            web.php, api.php, console.php (tareas programadas)
scripts/           Prueba de carga
tests/Feature/     Pruebas de integración
```
