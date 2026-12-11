# Plataforma de Reseñas y Apoyo Académico Estudiantil

Proyecto de **Aplicaciones Distribuidas** (NRC 36882, ESPE) de Caiza, Frias y Medina. Los estudiantes consultan experiencias sobre profesores y materias, comparten recursos de estudio y conversan en privado.

## Funcionalidades actuales

### Autenticación y roles

- Los visitantes pueden consultar el catálogo, las reseñas y los recursos públicos.
- El registro envía un código de seis dígitos por correo. La cuenta se crea después de verificarlo. El código vence en 10 minutos y admite hasta cinco intentos.
- El inicio de sesión usa JWT en una cookie `HttpOnly` para la web y un token Bearer para la API. El cierre de sesión revoca el token.
- El estudiante administra su perfil, historial y favoritos. La cuenta de administración no se obtiene con el registro: se crea en el servidor con `php artisan admin:crear`.

### Catálogo y publicaciones

- Búsqueda de profesores y materias por nombre. Las fichas muestran promedios de calificaciones y reseñas ordenables.
- Catálogo de Software con panel lateral para combinar la búsqueda por nombre o código y el filtro de semestre. El filtro se conserva al cambiar de vista.
- Las fichas muestran qué materias se deben aprobar primero y cuáles habilita cada asignatura. Una reseña de materia puede incluir al profesor y aparecer también en su ficha.
- El catálogo inicial trae las 48 materias de la malla de Software y 104 docentes con sus áreas, tomados del [directorio público de la ESPE](https://www.espe.edu.ec/departamentos/ciencias-de-la-computacion/). Los docentes se asignan a las materias desde Administración; solo los datos de demostración traen asignaciones hechas (al menos dos docentes activos por materia, marcadas como referencia).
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

La aplicación se publica en el puerto `APP_PORT` de `.env` (8000 si no está definido). Todos los puertos quedan atados a `127.0.0.1`.

## Datos de demostración y de producción

En una base nueva, `docker compose exec app php artisan db:seed` carga los datos según `APP_ENV`:

| Datos | Demostración (`APP_ENV` distinto de `production`) | Producción (`APP_ENV=production`) |
|---|---|---|
| Malla de Software: 48 materias y prerrequisitos | Sí | Sí |
| 104 docentes del directorio de la ESPE | Sí, más docentes ficticios y asignaciones de referencia | Sí, sin asignar a materias |
| Cuentas | Cuentas de prueba con la contraseña `password` | Solo el administrador creado con `admin:crear` |
| Reseñas, recursos y reportes | Ejemplos etiquetados | Ninguno |
| Correo | Mailpit | SMTP propio |

Los seeders de demostración se niegan a correr con `APP_ENV=production`, incluso con `db:seed --class=...`. Para crear el administrador, ejecuta `docker compose exec app php artisan admin:crear`: pide nombre, correo y contraseña, con las mismas reglas del registro. Con `--si-falta` no hace nada si ya existe un administrador.

### Credenciales de demostración

Estas cuentas ya vienen verificadas y todas usan la contraseña `password`.

| Rol | Correo |
|---|---|
| Administrador y moderador | `admin@apoyo.test` |
| Estudiante con historial y favoritos | `estudiante@apoyo.test` |
| Estudiantes para probar chat | `mateo.r@apoyo.test`, `valeria_g@apoyo.test`, `camila.v@apoyo.test` |

## Ejecución local

### Arranque en un comando

Con Docker Desktop abierto, ejecuta desde la raíz del repositorio:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\desplegar.ps1
```

En Linux o macOS funciona igual con PowerShell 7 instalado: `pwsh scripts/desplegar.ps1`.

El script prepara `.env` si falta, instala dependencias, compila la interfaz, aplica migraciones y
levanta la plataforma. Puedes repetir el comando para actualizar el proyecto con los datos
existentes. Reutiliza las dependencias de Composer si sus archivos de configuración no cambiaron y
usa Node local cuando es compatible. Acepta dos modos:

- `-Modo demo` (por defecto): en una base vacía carga los datos de demostración y levanta Mailpit.
- `-Modo produccion`: si falta `.env`, lo crea con `APP_ENV=production` y `APP_DEBUG=false`. En una
  base vacía carga solo la malla y los docentes, no levanta Mailpit y pide los datos del
  administrador si aún no hay uno. Avisa si `APP_URL` apunta a `localhost` o si el correo sigue
  configurado con Mailpit.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\desplegar.ps1 -Modo produccion
```

El script se detiene si el modo no coincide con el `APP_ENV` del `.env` existente.

Consulta la [guía de despliegue en PDF](docs/despliegue-en-un-comando.pdf) para ver qué hace cada
paso del modo de demostración.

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

Si la base es nueva, puedes cargar los datos con `docker compose exec app php artisan db:seed` (ver [Datos de demostración y de producción](#datos-de-demostración-y-de-producción)). En producción, crea después el administrador con `docker compose exec app php artisan admin:crear`. Usa `docker compose ps` para comprobar los servicios y `docker compose logs --tail=50 app db reverb scheduler mailpit` para revisar el arranque.

Para poner al día una base de demostración que ya está en uso, ejecuta después de migrar, en este orden:

```bash
docker compose exec app php artisan db:seed --class=MallaSoftwareSeeder
docker compose exec app php artisan db:seed --class=DocentesDemostracionSeeder
docker compose exec app php artisan db:seed --class=ResenasSeeder
```

El primero agrega la malla y los docentes del directorio; el segundo, los docentes ficticios y las
asignaciones de referencia; el tercero, las reseñas de ejemplo. Puedes repetirlos sin duplicar datos
y conservan las reseñas existentes. En una base de producción, ejecuta solo el primero.

Si el puerto 8000 está ocupado, elige otro en `.env` y ajusta `APP_URL` a la par:

```dotenv
APP_PORT=8010
APP_URL=http://localhost:8010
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

`desplegar.ps1 -Modo produccion` deja la base con datos reales y un administrador propio, pero el Compose sigue publicando los puertos solo en la interfaz local y usa el servidor de desarrollo de Laravel. Para un dominio público, sirve `public/` con un servidor de producción y HTTPS, configura el proxy para WebSocket seguro y usa `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con tu dominio y secretos propios. Usa SMTP con un remitente autorizado para entregar correos reales. Mantén PostgreSQL en la red interna y respalda su base y `storage/app/private`.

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
