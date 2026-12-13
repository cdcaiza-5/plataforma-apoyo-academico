# Plataforma de Reseñas y Apoyo Académico Estudiantil

Proyecto de **Aplicaciones Distribuidas** (NRC 36882, ESPE) de Caiza, Frias y Medina. Los estudiantes consultan experiencias sobre profesores y materias, comparten recursos de estudio y conversan en privado.

## Funcionalidades actuales

### Autenticación y roles

- Los visitantes pueden consultar el catálogo, las reseñas y los recursos públicos.
- El registro envía un código de seis dígitos por correo. La cuenta se crea después de verificarlo. El código vence en 10 minutos y admite hasta cinco intentos.
- El inicio de sesión usa JWT en una cookie `HttpOnly` para la web y un token Bearer para la API. El cierre de sesión revoca el token.
- Las cuentas de estudiante ven la tarjeta **Primeros pasos** junto al buscador del inicio: escribir la primera reseña, reaccionar o comentar, guardar un favorito y poner una foto de perfil. Cada paso se marca solo con la actividad de la cuenta. La tarjeta desaparece al completarlos o al cerrarla con la ×, y no se muestra a administración ni a cuentas bloqueadas.
- En **Mi cuenta** se puede cambiar el nombre de usuario, la foto de perfil (JPG, PNG o WebP de hasta 2 MB) y la contraseña. El menú de cuenta también incluye el historial y los favoritos. La cuenta de administración no se obtiene con el registro: se crea en el servidor con `php artisan admin:crear`.

### Catálogo y publicaciones

- Búsqueda de profesores y materias por nombre. Las fichas muestran promedios de calificaciones y reseñas ordenables.
- Catálogo de Software con panel lateral para combinar la búsqueda por nombre o código y el filtro de semestre. El filtro se conserva al cambiar de vista.
- Las fichas muestran qué materias se deben aprobar primero y cuáles habilita cada asignatura. Una reseña de materia puede incluir al profesor y aparecer también en su ficha.
- El catálogo inicial trae las 48 materias de la malla de Software y 104 docentes con sus áreas, tomados del [directorio público de la ESPE](https://www.espe.edu.ec/departamentos/ciencias-de-la-computacion/). Los docentes se asignan a las materias desde Administración; la carga local incluye asignaciones de ejemplo (al menos dos docentes activos por materia), marcadas «(de ejemplo)» en las fichas.
- Una reseña puede ser de un profesor, de una materia o de un profesor en una materia. Cada reseña dice solo lo que su ficha no dice: en la del profesor, «en Redes»; en la de la materia, «con» el docente; en la página de la reseña, «sobre» ambos.
- La carga local incluye reseñas de los tres tipos con docentes y materias del catálogo actual.
- Reseñas y comentarios con nombre o anónimos, y reacciones. Los comentarios con nombre muestran **En línea** a usuarios autenticados mientras su autor esté conectado. Los comentarios anónimos ocultan la identidad y el estado de conexión. Las fichas se actualizan solas por Reverb y solo muestran un aviso si la conexión falla.
- En una reseña, la puntuación de 1 a 5 estrellas es obligatoria y el texto es opcional.
- Recursos académicos y adjuntos PDF, JPG y PNG de hasta 10 MB por archivo.

### Mensajería

- Inicio de chat desde el buscador de personas o desde una reseña publicada con nombre o un recurso.
- Las conversaciones iniciadas desde una publicación muestran un enlace a ella.
- Los participantes pueden enviar texto y hasta 5 archivos PDF, JPG, PNG, WebP o GIF de 10 MB cada uno. Pueden enviarlos sin texto y ver las fotos dentro del chat. El canal WebSocket es privado.
- Desde una conversación puedes reportar mensajes recibidos y bloquear o desbloquear al contacto. Al reportar un mensaje puedes ocultarlo en tu chat (opción marcada por defecto; no se borra, sigue disponible tras **Ver**, y el autor y administración lo siguen viendo) y bloquear al contacto en el mismo paso. El bloqueo personal se aplica de inmediato a nuevos mensajes en ambos sentidos y conserva el historial.
- **Usuarios en línea** está disponible en Mensajes y en el menú de cuenta. La página visible confirma la presencia cada 30 segundos y el estado vence tras 90 segundos sin confirmación. Al cerrar sesión, se retira de inmediato la presencia de esa sesión. Si hay otra sesión activa, la cuenta sigue apareciendo.

### Administración y moderación

El panel de [Administración](http://localhost:8000/admin) permite gestionar profesores y materias, consultar usuarios y resolver reportes.

- En **Reportes** llegan las denuncias de reseñas, comentarios y mensajes privados. Cada decisión indica qué pasa con el contenido (conservarlo o retirarlo; los mensajes privados se conservan) y, si hace falta, sanciona al autor:
  - **Advertencia**: se muestra al autor durante 30 días y no limita su cuenta.
  - **Bloqueo** de 1, 7 o 30 días, o hasta que se levante. La cuenta bloqueada puede iniciar sesión y consultar, pero no publicar, comentar, reaccionar, reportar ni usar los mensajes.

  No hace falta advertir antes de bloquear: el reporte muestra el historial de sanciones del autor para decidir según la gravedad. Toda sanción lleva un motivo, que el autor ve en la plataforma junto con la fecha de fin.
- Las [Normas de la comunidad](http://localhost:8000/normas) explican qué se puede publicar, qué muestra el anonimato a administración y cómo funcionan los reportes y las sanciones. Se enlazan desde el pie de página, el formulario de reporte, el aviso de sanción y los primeros pasos.
- En los reportes de reseñas y comentarios anónimos, únicamente administración puede ver la cuenta real del autor. En un reporte de chat, administración puede consultar el mensaje reportado y sus adjuntos.
- En **Usuarios** se ven las sanciones vigentes de cada cuenta, con su motivo y su fecha de fin. Las sanciones vencen solas; **Quitar advertencia** y **Desbloquear** sirven para corregir un error y quedan en el historial.
- Los administradores pueden retirar reseñas y comentarios, y eliminar recursos académicos desde sus fichas. Las reseñas retiradas dejan de aparecer públicamente y se excluyen del promedio.

## Stack

| Componente | Tecnología |
|---|---|
| Interfaz | Blade, Tailwind CSS y JavaScript con Vite |
| Aplicación y API | Laravel 13, PHP 8.4 y JWT |
| Datos | PostgreSQL 17 con migraciones, restricciones y transacciones |
| Tiempo real | Laravel Reverb, con canales públicos para el catálogo y privados para el chat |
| Tareas programadas | Laravel Scheduler para purgar revocaciones JWT, presencias y registros pendientes expirados |
| Correo local | Mailpit recibe los códigos enviados por SMTP |
| Infraestructura | Docker Compose |

Laravel guarda el cambio en PostgreSQL antes de difundirlo por WebSocket. Si Reverb deja de responder, los datos siguen disponibles por HTTP y el fallo de difusión queda registrado. PostgreSQL conserva su contenido en el volumen `pgdata`. Los adjuntos y las fotos de perfil viven en `storage/app/private`.

## Estructura del proyecto

```text
app/                 Controladores, modelos, servicios, eventos y correo
database/            Migraciones, fábricas y datos iniciales
resources/           Vistas Blade, estilos y JavaScript
routes/              Web, API, canales y tareas programadas
tests/Feature/       Pruebas de integración
docs/                Requisitos, diagramas e informe técnico
docker-compose.yml   Servicios locales
```

## Puertos locales

| Servicio | URL o puerto |
|---|---|
| Aplicación | [localhost:8000](http://localhost:8000) (`APP_PORT`) |
| Estado de Laravel y PostgreSQL (enlazado desde el panel de administración) | [localhost:8000/estado](http://localhost:8000/estado) |
| API | [localhost:8000/api](http://localhost:8000/api) |
| Reverb | `ws://localhost:8080` (`REVERB_PUBLIC_PORT`) |
| Bandeja de correo | [localhost:8025](http://localhost:8025) (`MAILPIT_PORT`) |
| PostgreSQL y SMTP | `db:5432` y `mailpit:1025` en la red de Docker |

La aplicación se publica en el puerto `APP_PORT` de `.env`, Reverb en `REVERB_PUBLIC_PORT` y la bandeja en `MAILPIT_PORT`. Sin esas variables se usan 8000, 8080 y 8025. Todos los puertos quedan atados a `127.0.0.1`. Si uno está ocupado, elige otro libre en `.env`; con `APP_PORT`, ajusta también `APP_URL`:

```dotenv
APP_PORT=8010
APP_URL=http://localhost:8010
REVERB_PUBLIC_PORT=8081
MAILPIT_PORT=8026
```

## Datos iniciales por entorno

En una base nueva, `docker compose exec app php artisan db:seed` carga los datos según `APP_ENV`:

| Datos | Entorno local (`APP_ENV` distinto de `production`) | Producción (`APP_ENV=production`) |
|---|---|---|
| Malla de Software: 48 materias y prerrequisitos | Sí | Sí |
| 104 docentes del directorio de la ESPE | Sí, más docentes ficticios y asignaciones de ejemplo | Sí, sin asignar a materias |
| Cuentas | Usuarios iniciales con la contraseña `password` | Solo el administrador creado con `admin:crear` |
| Reseñas, recursos y reportes | Ejemplos | Ninguno |
| Correo | Mailpit | SMTP propio |

Los seeders de datos locales no se ejecutan con `APP_ENV=production`, ni siquiera cuando se invocan individualmente con `db:seed --class=...`. Para crear el administrador, ejecuta `docker compose exec app php artisan admin:crear`: pide nombre, correo y contraseña, con las mismas reglas del registro. Con `--si-falta` no hace nada si ya existe un administrador.

### Usuarios iniciales

Estas cuentas se crean verificadas en el entorno local y comparten la contraseña inicial `password`.

| Rol | Correo |
|---|---|
| Administrador y moderador | `admin@apoyo.test` |
| Estudiante con historial y favoritos | `estudiante@apoyo.test` |
| Estudiantes | `mateo.r@apoyo.test`, `valeria_g@apoyo.test`, `sebas.c@apoyo.test`, `dani.p@apoyo.test`, `camila.v@apoyo.test`, `joel.m@apoyo.test`, `ana.lu@apoyo.test`, `kevin_t@apoyo.test`, `majo.s@apoyo.test`, `andres.f@apoyo.test`, `nico.b@apoyo.test`, `sofi.e@apoyo.test` |
| Estudiantes | `lucia.m@apoyo.test`, `ivan.p@apoyo.test`, `ximena_r@apoyo.test`, `emilio.v@apoyo.test`, `renata.s@apoyo.test`, `pablo.g@apoyo.test`, `ines.c@apoyo.test`, `gabriel.t@apoyo.test` |

Si tu base local ya está inicializada, ejecuta `docker compose exec app php artisan db:seed --class=UsuariosSeeder` para agregar las cuentas faltantes sin modificar las existentes. Para probar la presencia, inicia sesión en dos perfiles de navegador distintos y deja visible una página de la plataforma en cada uno.

## Ejecución local

### Arranque en un comando

Con Docker Desktop abierto, ejecuta desde la raíz del repositorio:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\desplegar.ps1
```

En Linux o macOS funciona igual con PowerShell 7 instalado: `pwsh scripts/desplegar.ps1`.

El script prepara `.env` si falta, comprueba que los puertos estén libres, instala dependencias,
compila la interfaz, aplica migraciones y levanta la plataforma. Si un puerto está ocupado, se
detiene antes de construir y sugiere uno libre. Puedes repetir el comando para actualizar el
proyecto con los datos existentes. Reutiliza las dependencias de Composer si sus archivos de
configuración no cambiaron y usa Node local cuando es compatible. Acepta dos modos:

- `-Modo demo` (por defecto): en una base vacía carga los datos iniciales y levanta Mailpit.
- `-Modo produccion`: si falta `.env`, lo crea con `APP_ENV=production` y `APP_DEBUG=false`. En una
  base vacía carga solo la malla y los docentes, no levanta Mailpit y pide los datos del
  administrador si aún no hay uno. Avisa si `APP_URL` apunta a `localhost` o si el correo sigue
  configurado con Mailpit.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\desplegar.ps1 -Modo produccion
```

El script se detiene si el modo no coincide con el `APP_ENV` del `.env` existente.

Consulta la [guía de despliegue en PDF](docs/despliegue-en-un-comando.pdf) para ver qué hace cada
paso del modo local.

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

Si la base es nueva, puedes cargar los datos con `docker compose exec app php artisan db:seed` (ver [Datos iniciales por entorno](#datos-iniciales-por-entorno)). En producción, crea después el administrador con `docker compose exec app php artisan admin:crear`. Usa `docker compose ps` para comprobar los servicios y `docker compose logs --tail=50 app db reverb scheduler mailpit` para revisar el arranque.

Para poner al día una base local que ya está en uso, ejecuta después de migrar, en este orden:

```bash
docker compose exec app php artisan db:seed --class=MallaSoftwareSeeder
docker compose exec app php artisan db:seed --class=DocentesDemostracionSeeder
docker compose exec app php artisan db:seed --class=ResenasSeeder
```

El primero agrega la malla y los docentes del directorio; el segundo, los docentes ficticios y las
asignaciones de ejemplo; el tercero, las reseñas de ejemplo. Puedes repetirlos sin duplicar datos
y conservan las reseñas existentes. En una base de producción, ejecuta solo el primero.

Si un puerto está ocupado, cámbialo en `.env` como se indica en [Puertos locales](#puertos-locales) y vuelve a ejecutar `docker compose up -d`.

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
| `/normas` | Leer las normas de la comunidad y cómo se modera |
| `/registro`, `/registro/codigo`, `/login` | Solicitar código, confirmar registro e iniciar sesión |
| `/mensajes` | Buscar personas, consultar conversaciones, reportar mensajes y bloquear contactos |
| `/usuarios/en-linea` | Ver usuarios conectados e iniciar un chat |
| `/perfil`, `/perfil/historial`, `/perfil/favoritos` | Editar nombre y foto, gestionar la cuenta y consultar historial y favoritos |
| `/admin`, `/admin/reportes`, `/admin/usuarios` | Revisar reportes, sancionar cuentas y levantar sanciones |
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

La suite usa la base separada `plataforma_pruebas`, creada la primera vez que arranca PostgreSQL. La especificación y el informe técnico están en [docs](docs/), con los resultados de sus verificaciones en `docs/informe/resultados/`.

Para recompilar los documentos se usa `make -C docs` (pdflatex). Los diagramas PDF ya están en el repositorio y no se redibujan solos. Tras editar un `.puml`, ejecuta `make -C docs diagramas` (requiere PlantUML y rsvg-convert) y confirma el PDF junto con el `.puml`.
