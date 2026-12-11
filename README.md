# Plataforma de Reseñas y Apoyo Académico Estudiantil

Proyecto de **Aplicaciones Distribuidas** (NRC 36882, ESPE) de Caiza, Frias y Medina. Los estudiantes consultan experiencias sobre profesores y materias, comparten recursos de estudio y conversan en privado.

## Funcionalidades actuales

### Autenticación y roles

- Los visitantes pueden consultar el catálogo, las reseñas y los recursos públicos.
- El registro envía un código de seis dígitos por correo. La cuenta se crea después de verificarlo. El código vence en 10 minutos y admite hasta cinco intentos.
- El inicio de sesión usa JWT en una cookie `HttpOnly` para la web y un token Bearer para la API. El cierre de sesión revoca el token.
- El estudiante administra su perfil, historial y favoritos. El rol de administrador se asigna desde el servidor.

### Catálogo y publicaciones

- Búsqueda de profesores y materias por nombre. Las fichas muestran promedios de calificaciones y reseñas ordenables.
- Catálogo de Software con panel lateral para combinar la búsqueda por nombre o código y el filtro de semestre. El filtro se conserva al cambiar de vista.
- Las fichas muestran qué materias se deben aprobar primero y cuáles habilita cada asignatura. Una reseña de materia puede incluir al profesor y aparecer también en su ficha.
- Cada materia del catálogo inicial tiene al menos dos docentes activos. Los nombres y áreas de Computación provienen del [directorio público de la ESPE](https://www.espe.edu.ec/departamentos/ciencias-de-la-computacion/). Las asociaciones marcadas como referencia son para el catálogo de demostración.
- Las reseñas se identifican como **Solo profesor**, **Solo materia** o **Profesor en una materia**.
- La base de demostración incluye los tres tipos con docentes y materias del catálogo actual. Los ejemplos llevan la etiqueta **Reseña de demostración**.
- Reseñas identificadas o anónimas, comentarios y reacciones.
- Recursos académicos y adjuntos PDF, JPG y PNG de hasta 10 MB por archivo.

### Mensajería

- Inicio de chat desde el buscador de personas o desde una reseña publicada con nombre o un recurso.
- Las conversaciones iniciadas desde una publicación muestran un enlace a ella.
- Los participantes pueden enviar texto y GIF de hasta 10 MB. El canal WebSocket del chat es privado.

### Administración y moderación

El panel de [Administración](http://localhost:8000/admin) permite gestionar profesores y materias y resolver reportes. El administrador también puede retirar reseñas y comentarios ajenos y eliminar recursos académicos desde sus fichas. Las reseñas retiradas dejan de aparecer públicamente y se excluyen del promedio.

## Stack

| Componente | Tecnología |
|---|---|
| Interfaz | Blade, Tailwind CSS y JavaScript con Vite |
| Aplicación y API | Laravel 13, PHP 8.4 y JWT |
| Datos | PostgreSQL 17 con migraciones, restricciones y transacciones |
| Tiempo real | Laravel Reverb, con canales públicos para el catálogo y privados para el chat |
| Tareas programadas | Laravel Scheduler para purgar revocaciones JWT y registros pendientes expirados |
| Correo local | Mailpit recibe los códigos enviados por SMTP |
| Infraestructura | Docker Compose |

Laravel guarda el cambio en PostgreSQL antes de difundirlo por WebSocket. Si Reverb deja de responder, los datos siguen disponibles por HTTP y el fallo de difusión queda registrado. PostgreSQL conserva su contenido en el volumen `pgdata`. Los adjuntos viven en `storage/app/private`.

## Estructura del proyecto

```text
app/                 Controladores, modelos, servicios, eventos y correo
database/            Migraciones, fábricas y datos de demostración
resources/           Vistas Blade, estilos y JavaScript
routes/              Web, API, canales y tareas programadas
tests/Feature/       Pruebas de integración
docs/                Requisitos, diagramas e informe técnico
docker-compose.yml   Servicios locales
```

## Puertos locales

| Servicio | URL o puerto |
|---|---|
| Aplicación | [localhost:8000](http://localhost:8000) |
| Estado de Laravel y PostgreSQL | [localhost:8000/estado](http://localhost:8000/estado) |
| API | [localhost:8000/api](http://localhost:8000/api) |
| Reverb | `ws://localhost:8080` |
| Bandeja de correo | [localhost:8025](http://localhost:8025) |
| PostgreSQL y SMTP | `db:5432` y `mailpit:1025` en la red de Docker |

## Credenciales locales

En una base nueva, `docker compose exec app php artisan db:seed` carga las cuentas, profesores, materias, reseñas, recursos y reportes de demostración. Estas cuentas ya vienen verificadas y todas usan la contraseña `password`.

| Rol | Correo |
|---|---|
| Administrador y moderador | `admin@apoyo.test` |
| Estudiante con historial y favoritos | `estudiante@apoyo.test` |
| Estudiantes para probar chat | `mateo.r@apoyo.test`, `valeria_g@apoyo.test`, `camila.v@apoyo.test` |

## Ejecución local

### Arranque en un comando (Windows)

Con Docker Desktop abierto, ejecuta desde la raíz del repositorio:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\desplegar.ps1
```

El script prepara `.env` si falta, instala dependencias, compila la interfaz, aplica migraciones y
levanta la plataforma. En una base local vacía carga los datos de demostración. Puedes repetir el
comando para actualizar el proyecto con los datos existentes. Reutiliza las dependencias de Composer
si sus archivos de configuración no cambiaron y usa Node local cuando es compatible.

Consulta la [guía de despliegue en PDF](docs/despliegue-en-un-comando.pdf) para ver qué hace cada paso.

### Arranque manual

#### 1. Preparar el entorno

Inicia Docker Desktop o Docker Engine con Compose. Desde la raíz del proyecto, crea `.env` con `Copy-Item .env.example .env` en PowerShell o con `cp .env.example .env` en Bash. Si ya existe, conserva sus claves.

```bash
docker compose build app reverb scheduler
docker compose run --rm --no-deps app composer install --no-interaction
docker compose run --rm --no-deps app php artisan key:generate
docker compose run --rm --no-deps app php artisan jwt:secreto
docker compose run --rm assets
```

#### 2. Levantar los servicios

```bash
docker compose up -d db app reverb scheduler mailpit
docker compose exec app php artisan migrate --force
```

Si la base es nueva, puedes cargar los datos con `docker compose exec app php artisan db:seed`. Usa `docker compose ps` para comprobar los servicios y `docker compose logs --tail=50 app db reverb scheduler mailpit` para revisar el arranque.

Para incorporar la malla en una instalación con datos previos, ejecuta `docker compose exec app php artisan db:seed --class=MallaSoftwareSeeder` después de migrar.

Para agregar las reseñas nuevas a una base de demostración que ya está en uso, ejecuta
`docker compose exec app php artisan db:seed --class=ResenasSeeder`. Puedes repetirlo sin duplicar
ejemplos y conserva las reseñas existentes.

Si el puerto 8000 está ocupado, cambia `APP_URL` a `http://localhost:8010` en `.env` y crea este `compose.override.yml`:

```yaml
services:
  app:
    ports: !override
      - "127.0.0.1:8010:8000"
```

#### 3. Probar el correo de registro

Abre [Crear cuenta](http://localhost:8000/registro), escribe un correo de prueba y copia el código desde la [bandeja local](http://localhost:8025). Mailpit recibe el mensaje dentro de Docker. Para una instalación existente, verifica estas variables en `.env` y reinicia `app`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

### Actualizar o detener

Instala las dependencias con `docker compose run --rm --no-deps app composer install --no-interaction` y recompila con `docker compose run --rm assets`. Luego ejecuta `docker compose up -d --build db app reverb scheduler mailpit`, aplica `docker compose exec app php artisan migrate --force` y reinicia `app`, `reverb` y `scheduler` para recargar el código. `docker compose down` detiene los servicios y conserva los datos.

### Publicar en un servidor

El Compose local publica los puertos en la interfaz local y usa el servidor de desarrollo de Laravel. Para un dominio público, sirve `public/` con un servidor de producción y HTTPS, configura el proxy para WebSocket seguro y usa `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con tu dominio y secretos propios. Usa SMTP con un remitente autorizado para entregar correos reales. Mantén PostgreSQL en la red interna y respalda su base y `storage/app/private`.

## Rutas principales

| Ruta | Operación |
|---|---|
| `/profesores`, `/materias`, `/buscar` | Consultar el catálogo |
| `/materias/semestres`, `/malla-software` | Explorar el plan por semestre y abrir el PDF original |
| `/registro`, `/registro/codigo`, `/login` | Solicitar código, confirmar registro e iniciar sesión |
| `/mensajes` | Buscar personas y consultar conversaciones |
| `/perfil`, `/perfil/historial`, `/perfil/favoritos` | Consultar información de la cuenta |
| `/admin`, `/admin/reportes` | Administración y moderación |
| `POST /api/auth/registro` | Solicitar un código. Devuelve `202` y `registro_id` |
| `POST /api/auth/registro/codigo` | Enviar `registro_id` y `codigo` como texto. Devuelve `201` con JWT |
| `POST /api/auth/login`, `GET /api/auth/yo`, `POST /api/auth/logout` | Iniciar, consultar o cerrar sesión en la API |
| `GET /api/profesores/{id}/resenas`, `GET /api/materias/{id}/recursos` | Leer reseñas o recursos |
| `POST /api/resenas`, `PUT /api/resenas/{id}`, `DELETE /api/resenas/{id}` | Gestionar reseñas propias con JWT |

## Pruebas

```bash
docker compose exec app php artisan test tests/Feature
php scripts/prueba-carga.php http://localhost:8000 20 50
```

La suite usa la base separada `plataforma_pruebas`, creada la primera vez que arranca PostgreSQL. La especificación y el informe técnico están en [docs](docs/).
