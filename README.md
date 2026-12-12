# php-ddd-base

Repo base para proyectos **PHP 8.2 + Slim 4 + DDD liviano** (Domain / Application / Infrastructure) con **MySQL** como base de datos, pensado para usarse con **OpenCode** y para **forkear** en cada proyecto nuevo.

OpenCode **no lee `CLAUDE.md`**: lee **`AGENTS.md`**. Por eso las convenciones genéricas viven en `AGENTS.md`, y lo específico de cada proyecto vive en `proyect.md`.

> **Sin preguntas de arranque.** La base es 100% genérica: no pide ni necesita el nombre del proyecto (usa `{Root}` y `{Modulo}` como placeholders). Al abrir un fork, OpenCode carga `AGENTS.md` + `proyect.md` en silencio.

## Qué contiene

| Archivo | Rol | ¿Se edita por proyecto? |
| --- | --- | --- |
| `AGENTS.md` | Convenciones genéricas del stack (arquitectura, DI, rutas, migraciones, tests, deploy). | No (o casi nunca; los cambios se comparten a todos los forks). |
| `proyect.md` | Documentación específica: módulos, decisiones propias, deploy, gotchas. | **Sí**, en cada fork. |
| `opencode.jsonc` | Le dice a OpenCode que cargue `proyect.md` además de `AGENTS.md`. | No. |
| `README.md` | Este documento. | No. |
| `.gitignore` | Ignora `vendor/`, `.env`, `storage/*.sqlite` (legacy), builds, `public/media/subjects/*`, etc. | No. |
| `composer.json` | Dependencias (Slim 4, PHP-DI 6, Phinx, lcobucci/jwt, Pest). | No. |
| `public/` | Entry point de Slim, sitio, SPA del panel compilada, assets y archivos subidos. | No. |
| `frontend/` | Fuente de la SPA del panel (Vue 3 + Element Plus). Compila a `public/`. | **Sí**. |
| `src/Apps/` | API (`Auth`, `User`, `Page`, `Inquiry`, `Career`, `Ai`) y sitio. | No. |
| `database/migrations/` | BD, tabla `users` (lista para Google), páginas, contactos, carreras con años de cursada, materias (con icono e imagen de portada), archivos de materias, secciones, notas, recordatorios, calificaciones con imágenes y cola de tareas IA. | No. |

### Regla de oro

- **`AGENTS.md`** = cómo se construye *cualquier* proyecto de este stack. Estable.
- **`proyect.md`** = qué es *este* proyecto y qué hizo distinto. Se completa al crear el fork. Si una decisión de `proyect.md` contradice a `AGENTS.md`, gana `proyect.md` (se carga después).

## Cómo lo carga OpenCode

1. `~/.config/opencode/AGENTS.md` (global, si existe): aplica a todos los proyectos.
2. `<proyecto>/AGENTS.md`: se carga solo.
3. `<proyecto>/opencode.jsonc` → `"instructions": ["proyect.md"]`: carga la doc del proyecto.
4. `AGENTS.md` anidados en subcarpetas: se cargan cuando el agente lee esa zona.

## Correr el MVP (local)

Requisitos: PHP 8.2 (`config.platform.php = 8.2.0` en `composer.json`), Composer, un servidor MySQL 5.7+/8.x y las extensiones `pdo_mysql`, `mbstring`, `openssl`. Verificado con PHP 8.2.36 + MySQL 8.0.46.

Sin servidor MySQL, el desarrollo local puede usar SQLite con `DB_DRIVER=sqlite` en `.env` (las migraciones de esa base viven en `database/sqlite_migrations/`; el archivo default es `storage/database.sqlite`). MySQL sigue siendo el motor por defecto y el de producción.

```powershell
cd C:\Users\German\Documents\mis-apuntes
composer install
Copy-Item .env.example .env      # configurá DB_* y generá un JWT_SECRET de 64 hex
vendor/bin/phinx migrate         # crea la BD, el esquema y las semillas

cd frontend
npm install
npm install-scripts approve esbuild   # necesario con npm 12 (bloquea el postinstall)
npm run build                          # genera ../public/index.html + ../public/assets/
cd ..

php -d upload_max_filesize=100M -d post_max_size=105M -S localhost:9980 -t public dev-router.php
```

El `-d upload_max_filesize=100M -d post_max_size=105M` es necesario para probar la subida de **audios** en local: el `php.ini` de esta máquina limita a 2 MB / 8 MB. Sin los flags, un MP3/M4A de una clase real (decenas de MB) no llega a PHP y la API responde 422 `A file is required.` (ver Gotchas en `proyect.md`).

El `dev-router.php` es sólo para desarrollo: agrega `Cache-Control: no-store` a HTML, JS y CSS para que cada `npm run build` se vea sin Ctrl+F5, y mantiene el fallback de la SPA y el pass-through de `/api` y `/site`. Apache/producción no lo usa: ahí manda `public/.htaccess`.

La SPA ya está compilada en la raíz de `public/` (`index.html` + `assets/`). Recompilala con `npm run build` cada vez que cambies `frontend/src/`. El sitio público sigue en `/site`; no edites `public/index.html` a mano porque el build lo pisa.

La conexión se configura en `.env` con `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET` y `DB_COLLATION`. La primera migración crea la base vacía (y `phinx.php` se asegura de que exista antes de abrir `phinxlog`); el esquema y las semillas están en las migraciones siguientes. `php database/create_database.php` sigue disponible como atajo opcional. No es necesario editar `public/index.php` ni las definiciones de DI al cambiar de servidor: todo se resuelve desde `.env`.

Los usuarios son locales (email + password): hay **registro público** (`POST /api/auth/register`) que crea el usuario con password hasheado y devuelve un JWT (auto-login). La tabla `users` ya tiene `provider` (`local`/`google`), `google_id` único y `password_hash` nullable para que en el futuro se pueda crear un usuario que sólo se loguee con Google. Todavía **no hay flujo de Google**: el login actual rechaza usuarios sin password local.

Luego abrí:

| URL | Qué es |
| --- | --- |
| `http://localhost:9980/` | SPA: login o registro → **Mis materias** (vista principal) |
| `http://localhost:9980/login` | Login (`admin@example.com` / `admin1234`) |
| `http://localhost:9980/register` | Registro de usuarios |
| `http://localhost:9980/subjects` | Mis materias: cards con icono/imagen, nombre y docente; al tocar una abre el detalle |
| `http://localhost:9980/subjects/{slug}` | Detalle de la materia: avatar, secciones, archivos, recordatorios y calificaciones (la navegación está en el sidebar de Materias) |
| `http://localhost:9980/dashboard` | Próximos eventos, calendario semanal, carga de archivos y materias recientes (sin saludo ni cards de resumen) |
| `http://localhost:9980/careers` | ABM de carreras (secundario); en el detalle se cargan los años de cursada |
| `http://localhost:9980/config` | Configuración: pantalla con una card por ítem (Años de cursada y Carreras) y link a cada ABM |
| `http://localhost:9980/config/years` | ABM de años: tabla en escritorio y cards en móvil, con alta, edición y borrado |
| `http://localhost:9980/profile` | Preferencia de agrupamiento: elegir el año que filtra el menú de materias |
| `http://localhost:9980/site` | Sitio público: home (contenido desde el panel) |
| `http://localhost:9980/site/about` | About us |
| `http://localhost:9980/site/contact` | Contacto (guarda en `inquiries`) |
| `http://localhost:9980/api/ping` | Health check |

### Rutas de la API

| Método | Ruta | Auth |
| --- | --- | --- |
| `GET` | `/api/ping` | público |
| `POST` | `/api/auth/login` | público |
| `POST` | `/api/auth/register` | público (devuelve JWT) |
| `GET` | `/api/me` | JWT (perfil + año por defecto) |
| `PUT` | `/api/me` | JWT (guarda el año por defecto) |
| `GET` | `/api/public/pages/{slug}` | público |
| `GET` | `/api/pages` | JWT |
| `GET` | `/api/pages/{id}` | JWT |
| `POST` | `/api/pages` | JWT |
| `PUT` | `/api/pages/{id}` | JWT |
| `DELETE` | `/api/pages/{id}` | JWT |
| `POST` | `/api/inquiries` | público |
| `GET` | `/api/inquiries` | JWT |
| `GET` | `/api/careers` | JWT |
| `POST` | `/api/careers` | JWT |
| `GET` | `/api/careers/{id}` | JWT |
| `PUT` | `/api/careers/{id}` | JWT |
| `DELETE` | `/api/careers/{id}` | JWT |
| `GET` | `/api/careers/{careerId}/subjects` | JWT |
| `POST` | `/api/careers/{careerId}/subjects` | JWT |
| `GET` | `/api/careers/{careerId}/subjects/{subjectId}` | JWT |
| `PUT` | `/api/careers/{careerId}/subjects/{subjectId}` | JWT |
| `DELETE` | `/api/careers/{careerId}/subjects/{subjectId}` | JWT |
| `POST` | `/api/subjects/{subjectId}/image` | JWT (multipart, campo `image`, reemplaza la portada) |
| `DELETE` | `/api/subjects/{subjectId}/image` | JWT (quita la portada) |
| `GET` | `/api/careers/{careerId}/year-groups` | JWT |
| `POST` | `/api/careers/{careerId}/year-groups` | JWT |
| `PUT` | `/api/careers/{careerId}/year-groups/{groupId}` | JWT |
| `DELETE` | `/api/careers/{careerId}/year-groups/{groupId}` | JWT |
| `GET` | `/api/subjects/files` | JWT (todos los archivos) |
| `GET` | `/api/subjects/{subjectId}/files` | JWT |
| `POST` | `/api/subjects/{subjectId}/files` | JWT (multipart, campo `file`) |
| `DELETE` | `/api/subjects/{subjectId}/files/{fileId}` | JWT |
| `POST` | `/api/subjects/{subjectId}/files/{fileId}/ocr` | JWT |
| `POST` | `/api/subjects/{subjectId}/files/{fileId}/markdown` | JWT (encola regenerar Markdown) |
| `GET` | `/api/ai/tasks` | JWT (últimas tareas) |
| `POST` | `/api/ai/tasks/process` | JWT (procesa un lote) |
| `POST` | `/api/ai/tasks/retry` | JWT (encola una tarea por `fileId`) |
| `GET` | `/api/subjects/{subjectId}/sections` | JWT |
| `POST` | `/api/subjects/{subjectId}/sections` | JWT |
| `PUT` | `/api/subjects/{subjectId}/sections/{sectionId}` | JWT |
| `DELETE` | `/api/subjects/{subjectId}/sections/{sectionId}` | JWT |
| `GET` | `/api/subjects/{subjectId}/reminders` | JWT |
| `POST` | `/api/subjects/{subjectId}/reminders` | JWT |
| `PUT` | `/api/subjects/{subjectId}/reminders/{reminderId}` | JWT |
| `DELETE` | `/api/subjects/{subjectId}/reminders/{reminderId}` | JWT |
| `GET` | `/api/subjects/{subjectId}/grades` | JWT |
| `POST` | `/api/subjects/{subjectId}/grades` | JWT |
| `PUT` | `/api/subjects/{subjectId}/grades/{gradeId}` | JWT |
| `DELETE` | `/api/subjects/{subjectId}/grades/{gradeId}` | JWT |
| `POST` | `/api/ai/chat` | JWT (proxy hacia Ollama / Open WebUI) |

En las rutas de carreras, materias, secciones y años de cursada, el parámetro de la URL acepta **slug o UUID**: `/api/careers/educacion-especial` y `/api/careers/{uuid}` son equivalentes, lo mismo que `/api/subjects/{slug|uuid}/...` y `/api/careers/{slug|uuid}/year-groups/{slug|uuid}`. La SPA navega con slugs (`/subjects/{slug}`, `/subjects/{slug}/sections/{sectionSlug}`, `/careers/{slug}`), pero la API siempre devuelve el `id` junto con el `slug`. Los slugs se generan desde el nombre con transliteración (sin acentos; `Año 1` → `ano-1`), se mantienen estables al renombrar y reciben un sufijo `-2`, `-3`, … si hay colisión.

Cada materia acepta **varios horarios semanales**, el tipo de materia y los datos del docente (nombre, teléfono y un email) en el mismo payload:

```json
{
  "name": "Matemática I",
  "yearGroupId": "<uuid|slug del año, opcional>",
  "icon": "Reading",
  "kind": "promotional",
  "teacherName": "Prof. Ana López",
  "teacherPhone": "+54 11 1234-5678",
  "teacherEmail": "ana.lopez@example.com",
  "schedules": [
    { "weekday": "monday", "startTime": "07:30", "endTime": "08:10" },
    { "weekday": "friday", "startTime": "13:00", "endTime": "13:20" }
  ]
}
```

Los datos del docente son opcionales: el teléfono se normaliza con `Phone::fromInput()` y el email con `Email::fromInput()` (se guarda en minúsculas; un formato inválido responde `422`). En el formulario aparecen agrupados en la sección **Profesor/a**, con teléfono y email lado a lado en escritorio y apilados en móvil.

En el formulario los días son fijos (**lunes a viernes**) y las franjas también: `07:30–08:10`, `08:10–08:50`, `08:50–09:30`, `09:40–10:20`, `10:20–11:00`, `11:00–11:40`, `11:40–12:20`, `12:20–13:00` y `13:00–13:20`. Se marcan las celdas en que se dicta la materia: en escritorio es una matriz y en móvil una tarjeta por día. `weekday` y las horas siguen viajando como `HH:MM`; cada bloque necesita los tres campos y `endTime` debe ser mayor que `startTime` (si no, `422`). La API admite rangos arbitrarios por compatibilidad, pero la SPA sólo genera esos bloques. Al editar, la lista de `schedules` reemplaza a la anterior; mandarla vacía deja la materia sin horario. En el detalle de la carrera la SPA muestra la grilla de lunes a viernes, las tarjetas de materias, los Profesores/as y los archivos de esa materia.

**Semestre, Créditos y Carga horaria ya no se cargan ni se muestran.** El formulario no los envía, así que al crear o editar una materia quedan en `null` en la base (columnas antiguas nullable, sin migración nueva) y las vistas dejaron de mostrarlos.

`kind` es un campo nuevo e independiente de `status` (activa/inactiva): acepta `promotional` o `regular`, y el valor por defecto —también el que queda si se omite o no se reconoce— es `regular`. Viaja igual en el alta y en la edición, se guarda en la columna `subjects.kind` (migración `20261124120015_add_subject_kind`, con las filas existentes en `regular`) y se devuelve en `toArray()`. En `SubjectFormDialog.vue` se elige con un `el-radio-group` de `el-radio-button` (“Promocional” / “Regular”) a todo el ancho, y en `/subjects/{id}` se muestra como un tag junto al título.

Cada carrera puede definir **años de cursada** (“Año 1”, “Año 2”, …) que agrupan materias por encima de ella. El ABM vive en el detalle de carrera y usa `/api/careers/{careerId}/year-groups`; `GET /api/careers/{careerId}` también devuelve `yearGroups: [...]`. Además, **Configuración** (`/config`) es una pantalla con una card por ítem: título, descripción y un link a cada ABM. La card **Años de cursada** lleva a `/config/years`, un ABM con el mismo patrón que Carreras: tabla en escritorio, cards en móvil (carrera, año y cantidad de materias) y diálogos de alta, edición (nombre y “Mover sus materias a”) y borrado con confirmación. La card **Carreras** lleva al ABM de `/careers`. Cada materia lleva un `yearGroupId` opcional (slug o UUID, se resuelve a UUID en el controller) y se muestra con su año en la tabla y las cards del detalle de carrera. Los años son sub-entidad de la carrera: al borrar la carrera se borran, y al borrar un año sus materias quedan **sin agrupar** (FK `subjects.year_group_id` en `ON DELETE SET NULL`). Renombrar un año conserva su slug; el `PUT` acepta además `moveSubjectsTo` para mover sus materias a otro año antes de borrarlo. Los slugs son únicos por carrera y siguen la misma regla de transliteración.

El usuario elige su **agrupamiento por defecto** en `/profile` y se guarda en la base con `PUT /api/me` (`{ "defaultYearGroupId": "<uuid|slug>|null" }`). `GET /api/me` devuelve `{ "user": {...}, "defaultYearGroup": {...}|null }`; el objeto se normaliza a `null` si el año ya no existe. Login y registro devuelven `user.defaultYearGroupId`, por eso el panel vuelve a consultar `/api/me` al montar. **El filtro actúa sólo sobre el menú lateral de materias**: si hay un año elegido, el submenú muestra únicamente las materias de ese año (y oculta las que no tienen año), pero Mis materias, el dashboard, las carreras y el detalle de materia siguen mostrando todo. En el menú, el título “Materias” lleva el nombre del año activo y el perfil ofrece “Quitar filtro” para volver a ver todas. Si el año elegido no existe o no tiene materias, el submenú muestra todas para no quedar vacío.

Los archivos se suben con `multipart/form-data` en el campo `file`: PDF, Word, Excel, PowerPoint, TXT, Markdown, JPG, PNG, WebP, GIF y ZIP, hasta 10 MB, y audio MP3/M4A hasta 100 MB (en la pestaña **Audios**, con su propio reproductor global). Se guardan en `public/media/subjects/{subjectId}/{random}.{ext}` (nombre en disco generado por el storage; el UUID es el id de la fila) y se sirven públicamente desde `/media/...`; la tabla `subject_files` lleva la asociación (FK con `ON DELETE CASCADE`). **Dentro del detalle de una materia o de una sección no se pregunta la materia**: el destino ya está dado por la URL y la subida arranca apenas se elige el archivo. En el dashboard, donde no hay materia fija, se arrastra o se elige con un clic y un diálogo pide la materia (preseleccionada si hay una sola). Cuando la subida se hace desde una sección, el front manda también el campo `sectionId` y el handler agrega el vínculo con esa sección usando la tabla existente `subject_section_files`: **no hay columnas ni migraciones nuevas**, el archivo sigue siendo el mismo y puede estar en varias secciones. La sección debe pertenecer a la materia de la URL (si no, `404`). Al crear una materia pasa lo mismo con la carrera: si hay una sola, ya viene elegida; si hay varias, se puede elegir; si no hay ninguna, el formulario pide crear una desde el menú Carreras.

Las **imágenes** se procesan con OCR local (Tesseract) y el texto plano se guarda en `subject_files.ocr_text`. El resultado se muestra en el listado de archivos y se puede volver a extraer con el botón “Extraer texto”. Si Tesseract no está instalado o falla, el archivo se guarda igual con `ocrText: null` (el OCR es best-effort); un PDF devuelve `422`. En Windows el binario se configura con `TESSERACT_PATH` (por ejemplo `C:/Program Files/Tesseract-OCR/tesseract.exe`); en producción con SSH alcanza con `tesseract` y el paquete de español (`tesseract-ocr-spa`). También están `TESSERACT_LANG` (`spa` por defecto) y `TESSERACT_TIMEOUT` (30 s). Todo el panel es **mobile-first** y tiene toggle de modo claro/oscuro (se guarda en `localStorage` y respeta la preferencia del sistema la primera vez).

Al subir cualquier archivo se encola automáticamente una tarea (`ai_tasks`) para convertirlo a **Markdown**, sin bloquear la subida. La extracción de texto es best-effort: usa el OCR ya guardado, Tesseract para imágenes, lectura directa para TXT/MD, `pdftotext` para PDF y `ZipArchive` para DOCX/XLSX/PPTX. Si no se puede extraer texto (por ejemplo un PDF escaneado sin `pdftotext`), la tarea queda en `failed` con el motivo y se puede reintentar desde el botón del listado. La conversión es **determinista, no la hace la IA**: `PlainTextMarkdownConverter` conserva el 100% del texto extraído en el mismo orden (primer renglón como título `#`, preguntas como `###`, listas con su marcador y líneas quebradas unidas en párrafos), sin resumir ni omitir contenido y sin depender de que el servicio de IA responda. Antes un prompt “estructurado para estudiar” hacía que el modelo resumiera: un PDF de 23.217 caracteres quedaba en ~4.800. El chat (`AskHandler`) **sí** sigue usando la IA; el Markdown es sólo su capa de contexto. El resultado se guarda en `subject_files.ai_markdown` junto con `ai_markdown_status` (`pending`/`processing`/`done`/`failed`) y `ai_markdown_error`; el uploader muestra el estado, hace polling de la cola y permite ver o regenerar el Markdown. El Markdown se **renderiza con estilos** (`marked` + `DOMPurify` en `frontend/src/components/MarkdownView.vue`) en el uploader, la pantalla de sección y las respuestas del asistente IA: encabezados, listas, tablas, bloques de código y citas se ven como documento, no como texto de edición. La cola se procesa con `php bin/ai_markdown_worker.php [limit]` (cron, con `flock` para evitar dos ejecuciones simultáneas) o desde el panel mediante `POST /api/ai/tasks/process`. Para PDFs, configurá `PDFTOTEXT_PATH` y `PDFTOTEXT_TIMEOUT` en `.env`.

Los **audios (MP3/M4A)** usan esa misma cola para **transcribirse a texto**: `ffmpeg` limpia la grabación (filtros `highpass`/`afftdn`/`loudnorm`) y la convierte a WAV 16 kHz mono, y `whisper.cpp` (`whisper-cli`) la pasa a texto. Todo corre en el servidor (privado, sin costo por minuto), y el resultado se guarda en el mismo `ai_markdown` con los mismos estados, así que la pestaña **Audios** muestra `Transcripción en cola`, `Transcribiendo…`, `Transcripción lista` o el error, con un botón **Transcribir / Reintentar transcripción**. Sin `ffmpeg`, `whisper-cli` o el modelo la subida no falla: la tarea queda en `failed` con el motivo y se reintenta. Variables: `FFMPEG_PATH`, `FFMPEG_FILTERS`, `WHISPER_CLI_PATH`, `WHISPER_MODEL_PATH` (default `storage/models/ggml-base.bin`), `WHISPER_LANG`, `WHISPER_THREADS`, `WHISPER_TIMEOUT`; en Docker el entrypoint instala las herramientas y baja el modelo una sola vez (ver `proyect.md`).

Los archivos **Word (`doc` y `docx`)** se convierten a **PDF** con [Gotenberg](https://gotenberg.dev/) (`POST /forms/libreoffice/convert`), que en Docker corre como el servicio `convert` (`gotenberg/gotenberg:8`) de la red interna. La conversión se intenta al subir (best-effort: si falla, el archivo se guarda igual con `201`) y de nuevo, de forma idempotente, antes de generar el Markdown; el PDF queda como artefacto derivado de la misma fila (`subject_files.pdf_path`), no como un archivo extra, y el panel lo muestra con **Ver PDF** (`GET /api/subjects/{subjectId}/files/{fileId}/pdf`). El Markdown de un Word sale de ese PDF; sin conversor, un `.docx` cae a `ZipArchive` y un `.doc` legacy falla con un mensaje claro. Variables: `DOC_TO_PDF_URL` (vacía desactiva la conversión; en Docker `http://convert:3000`) y `DOC_TO_PDF_TIMEOUT` (120 s). En desarrollo local sin Docker los Word se suben igual, pero sin PDF.

Cada materia puede tener **secciones**: un título agrupador (“Parcial 1”, “Primer semestre”) con notas propias y una lista de archivos ya subidos. El mismo archivo puede vincularse a varias secciones porque la relación es muchos a muchos (`subject_section_files`) y el archivo no se mueve ni se duplica. Las notas son sub-entidad de la sección (título opcional y contenido) y se reemplazan completas al guardar; alta y edición van en una transacción, igual que los horarios. Ejemplo de payload:

```json
{
  "title": "Parcial 1",
  "fileIds": ["26f1a1a9-b827-44a1-854a-b179d2497b59"],
  "notes": [
    { "title": "Resumen", "content": "Temas del primer parcial.", "source": "manual" },
    { "title": null, "content": "Traer ejercicios resueltos.", "source": "manual" },
    { "title": "Resumen IA", "content": "Generado con el asistente.", "source": "ai" }
  ]
}
```

`source` es opcional: acepta `manual` (valor por defecto) o `ai`. Las notas guardadas desde el asistente llevan `ai` y se muestran marcadas como “IA” en el detalle de la sección. Los `fileIds` deben existir y pertenecer a la materia de la URL (si no, `404`). En `/subjects` el listado es sólo cards con nombre y docente; al tocar una se abre `/subjects/{slug}`, que muestra el breadcrumb, el título, los detalles plegables y las pestañas con borde (`type="border-card"`) **Secciones de Estudio** / **Archivos Generales** / **Recordatorios (n)** / **Calificaciones** (el contador va en el cuerpo de la pestaña) dentro de un `el-card` (`subject-detail-card workspace-card`, `shadow="never"`; padding reducido a 12 px en móvil, la misma superficie compartida con el detalle de sección). La navegación vive en el **sidebar vertical global**: `Materias` es un submenú con todas las materias cargadas y, como último ítem fijo y resaltado, **Agregar una materia nueva** (abre el mismo formulario del botón “Nueva materia”; si no hay carreras, lleva a Carreras). Dashboard y **Configuración** quedan como ítems hermanos sin submenú: Mis carreras salió del menú, pero el ABM sigue en `/careers` y se abre desde la card **Carreras** de Configuración (que también tiene la de **Años de cursada**). Mi perfil cierra el menú. El dashboard incluye el **calendario semanal** con los horarios de todas las materias (la misma grilla del detalle de carrera; en móvil se muestra como tarjetas por día). En móvil el sidebar se abre con el botón de menú del header, en un drawer, sin desbordes horizontales.

En **Secciones de Estudio** las secciones van en **cards compactas** (grilla adaptable, una columna en móvil): muestran el título, la cantidad de notas y archivos, un menú de tres puntos con **Editar sección** y **Borrar sección**, y un botón **Ver más** en el footer que abre el detalle de la sección (`/subjects/{subjectSlug}/sections/{sectionSlug}`). La URL vieja `/subjects/{subjectSlug}/sections/{sectionSlug}/edit` redirige al detalle y abre el modal de edición. En **Archivos Generales** queda el uploader con la materia fija y el listado con descarga, borrado, OCR y Markdown estilizado.

Cada materia también tiene **recordatorios** con fecha y calificación: son eventos fechados —un examen, una charla, un parcial o una entrega de trabajo práctico— que sirven como recordatorio antes del evento y como registro de la nota después. Los tipos son fijos: `exam`, `talk`, `partial` y `homework`. La nota (`grade`, texto libre de hasta 32 caracteres: `8,5`, `Aprobado`, etc.) se permite sólo en `exam`, `partial` y `homework`; una `talk` nunca guarda nota. Ejemplo de payload:

```json
{
  "type": "partial",
  "title": "Parcial 1",
  "description": "Temas 1 a 4",
  "dueDate": "2026-12-20",
  "dueTime": "10:00",
  "grade": "8,5"
}
```

`dueDate` es obligatoria (fecha válida `YYYY-MM-DD`) y `dueTime` opcional (`HH:MM`); un tipo desconocido, una fecha inválida o una nota de más de 32 caracteres devuelven `422`, y una materia inexistente `404`. En `/subjects/{slug}` la pestaña **Recordatorios (n)** muestra las tarjetas con tipo, título, fecha y nota (más el tag “Vencido” cuando corresponde) y un resumen **Notas obtenidas** con las calificaciones cargadas. El botón **+ Nuevo recordatorio** abre el diálogo de alta y el menú de tres puntos permite **Editar recordatorio** y **Borrar recordatorio** (con confirmación). Los recordatorios son sub-entidad de `Subject` dentro del módulo `Career`, con tabla `subject_reminders` y FK `subject_id` en `ON DELETE CASCADE`: se borran junto con la materia.

Además de la nota pegada a un recordatorio, cada materia permite cargar **varias calificaciones independientes** desde la pestaña **Calificaciones**. Cada una lleva una nota en texto libre (obligatoria, hasta 32 caracteres), una fecha `YYYY-MM-DD`, una descripción opcional y una selección de imágenes ya subidas a la materia. El diálogo permite **subir nuevas imágenes** (JPG, PNG, WebP o GIF, hasta 10 MB) y/u **ocultar las existentes** con checkboxes; al guardar se crean los archivos y se vinculan a la calificación. El payload es:

```json
{
  "grade": "8,5",
  "gradedAt": "2026-12-18",
  "description": "Examen final",
  "fileIds": ["<uuid de un archivo imagen de la materia>"]
}
```

`grade` y `gradedAt` son obligatorios; una nota vacía o larga, una fecha inválida o un archivo que no es imagen devuelven `422`, y un archivo de otra materia o una calificación de otra materia devuelven `404`. Las tarjetas muestran la nota, la fecha formateada, la descripción y las miniaturas de las imágenes, con un menú de tres puntos para **Editar calificación** y **Borrar calificación** (con confirmación). Las calificaciones son sub-entidad de `Subject` en el módulo `Career`: la tabla `subject_grades` tiene FK `subject_id` en `ON DELETE CASCADE`, y `subject_grade_files` vincula imágenes con FKs en cascada a la calificación y al archivo. Las imágenes siguen viviendo en `subject_files`: borrar una calificación no borra las imágenes, sólo deshace el vínculo. Alta y edición van en una transacción (`TransactionManagerInterface`) y reemplazan la lista completa de `fileIds`.

Cada materia tiene además un **color libre en hexadecimal** (`#RGB` o `#RRGGBB`, default `#409EFF`) que se elige en el formulario con un selector y un campo de texto. El dominio lo normaliza a minúsculas y rechaza otros formatos con `422`; se guarda en `subjects.color` (migración `20261126130000_add_color_to_subjects`) y se expone como `color` en el JSON de la materia. El color se aplica como franja y punto en las cards de materias, el detalle y los eventos, y como borde izquierdo en el menú lateral de materias y en los bloques del horario semanal. Al editar sin enviar `color` se conserva el anterior.

Cada materia también tiene una **identidad visual** con un icono (`icon`) y **una sola imagen de portada**. El formulario ofrece un `el-select` buscable con los **293 iconos registrados** en `@element-plus/icons-vue` (catálogo en `frontend/src/utils/subjectIcons.js`) y guarda el nombre del componente, por ejemplo `School`, no el SVG. El backend mantiene `icon` como texto libre de hasta 32 caracteres por compatibilidad: `Subject::normalizeIcon()` valida y responde `422` si se excede; al editar, enviar `icon: ""` lo limpia y omitir la clave lo conserva. Los emojis guardados antes siguen funcionando en cards y detalle: `SubjectAvatar.vue` dibuja los nombres del catálogo con `<el-icon>` y cualquier otro valor como texto. La imagen se sube aparte, con `multipart/form-data` en el campo `image`, en `POST /api/subjects/{subjectId}/image` (reemplaza la anterior) y se quita con `DELETE /api/subjects/{subjectId}/image`. Acepta JPG, PNG, WebP y GIF de hasta 10 MB con MIME validado en el servidor: si el archivo no es imagen se guarda, se detecta, se borra y devuelve `422`. Vive en `public/media/subjects/{subjectId}/...`, se guarda en `subjects.image_path` (migración `20261127130000_add_subject_icon_and_image`) y se expone como `imageUrl` en el JSON. `SubjectAvatar.vue` muestra la imagen con el icono como badge, sólo el icono, o `📚` por defecto, en cards (medium) y detalle (large). En el submenú de materias, `AppMenu.vue` muestra directamente el icono elegido y, si la materia no tiene uno del catálogo, usa `CaretRight` (sin emoji ni portada). El formulario genera una vista previa antes de guardar y, si falla la subida de la imagen, permite reintentar sin duplicar la materia.

El dashboard ya no muestra el saludo ni las cards de **Materias / Materias activas / Carreras**: arranca con **Próximos eventos**, que lista los recordatorios de todas las materias con fecha en los próximos **5 días hábiles** (lunes a viernes, hoy incluido, sin feriados), ordenados por fecha y hora. Debajo siguen el calendario semanal, la carga de archivos y **Materias recientes**. El front calcula el rango y filtra los recordatorios con los endpoints existentes (`GET /api/subjects/{subjectId}/reminders`): no hay un endpoint nuevo de eventos.

La creación (`/subjects/{subjectId}/sections/new`) es un formulario mínimo con el título; al guardar se navega al detalle de la sección. Ese detalle **no tiene campos de edición inline**: muestra los tabs con borde **Archivos**, **Notas** y **Asistente IA**, dentro de una card (`section-form-card workspace-card`, `shadow="never"`) que ocupa todo el ancho disponible y usa la misma superficie que el detalle de materia. El toolbar con “Volver a la materia”, el título y los botones **Editar sección** / **Borrar sección** va dentro de esa card. El botón “Editar sección” abre un modal sólo con el título; “Borrar sección” pide confirmación.

En **Archivos**, el uploader muestra únicamente la zona de carga: el archivo se guarda en la materia y se vincula a la sección. El botón **Asociar archivo a la sección** abre un modal con **todos** los archivos ya cargados en esa materia, con checkboxes para elegir varios a la vez; los que ya pertenecen a la sección aparecen seleccionados. Debajo del uploader se listan los archivos asociados a la sección, con **Ver original** para imágenes/PDF, **Ver Markdown** cuando existe (en un modal con el Markdown renderizado) y **Quitar de la sección** (desvincula el archivo, no lo borra de la materia). **Ver original** abre el contenido en un modal al **90% de la pantalla** (imagen con `<img>` o PDF con `<iframe>`, según el MIME), con botones **Cerrar**, **Compartir** (usa `navigator.share`, fallback a copiar el enlace al portapapeles y luego a un prompt) y **Descargar** (enlace con `download` y el nombre original). Asociar y desvincular usan el mismo `PUT` de sección con la lista completa de `fileIds`, sin cambios en la API.

En **Notas** hay un listado con **+ Nueva nota** donde cada nota muestra **sólo el título**; si no tiene título, se usa como título la primera línea del contenido (sin marcadores Markdown y recortada). Al tocar una nota se abre un modal de lectura al **90% de la pantalla** que renderiza el contenido completo como Markdown (`MarkdownView`, el mismo visor sanitizado del resto del panel), con los botones **Editar**, **Borrar** y **Cerrar**; **Editar** convierte ese modal en un formulario de tamaño normal con `MarkdownEditor.vue`: el contenido se escribe como Markdown con una barra de botones estilo WhatsApp (negrita, cursiva, tachado, monoespacio, enlace, lista, lista numerada y cita) que aplica el formato al texto seleccionado, y un switch **Editar / Vista previa** para ver el resultado renderizado antes de guardar. **Borrar** pide confirmación antes de eliminar. La creación y el borrado de notas usan el mismo endpoint de actualización de sección (que reemplaza la lista completa), sin cambios en la API. Cada nota viaja con `source`: `manual` para las escritas a mano y `ai` para las guardadas desde el asistente; las de IA se identifican con el prefijo “IA · ” en el listado y con una etiqueta “Generada por IA” en el modal.

El asistente IA ya no es un botón flotante global: vive en el cuarto tab del detalle de sección (`SubjectAiPanel.vue`), por lo que siempre sabe la materia y la sección abierta. Usa el store `frontend/src/stores/ai.js`: sugerencias (“Resumir unidad”, “Generar preguntas de parcial”, “Mapa conceptual”, “Explicar concepto”, “Crear Flashcards”), historial, estado “Pensando…”, errores y respuestas en Markdown. El contexto que envía es el mismo de antes: materia, sección seleccionada, todas las secciones y notas, y el Markdown de todos los archivos. Cada respuesta tiene un botón **Guardar como nota IA**: agrega la respuesta al array `notes` de esa sección con `source: 'ai'` mediante el `PUT` de sección (sin endpoint nuevo). El historial se limpia al cambiar de sección para no mezclar contextos.

El front llama a `POST /api/ai/chat` con `{ "subjectId": "<uuid|slug>|null", "sectionId": "<uuid|slug>|null", "question": "..." }` y recibe `{ "reply": "..." }` (respuesta completa, sin streaming). El módulo `Ai` del backend hace de proxy: arma un prompt en español con el nombre de la materia, la sección seleccionada (si viene `sectionId`), **todas** las secciones y notas y el **Markdown de todos los archivos** que lo tienen (el texto OCR queda como fallback para los que no), y lo envía al modelo configurado. Los archivos vinculados a la sección seleccionada se marcan como “en la sección seleccionada”. Hay topes de seguridad amplios (200.000 caracteres de contexto, 20.000 por nota y 50.000 por Markdown) que en uso normal no se alcanzan. El cliente descarta los bloques `<think>…</think>` que algunos modelos (como `lfm2.5`) devuelven antes de la respuesta visible. No hay CORS ni URL del servicio expuesta al navegador, y la ruta está protegida con JWT. Errores: `422` si falta la pregunta, `404` si la materia o la sección no existen (o la sección no pertenece a la materia) y `502` si el servicio de IA no responde o está mal configurado.

La configuración va en `.env`: `AI_PROVIDER` (`ollama` o `openwebui`), `OLLAMA_BASE_URL`, `OPENWEBUI_BASE_URL`, `AI_API_KEY`, `AI_MODEL` (por defecto `lfm2.5:8b-a1b-q8_0`) y `AI_TIMEOUT` (120 s). Con `ollama` se llama a `{OLLAMA_BASE_URL}/api/chat` sin credenciales; con `openwebui` se usa `{OPENWEBUI_BASE_URL}/api/v1/chat/completions` y hace falta `AI_API_KEY`. En este proyecto la URL configurada es `OLLAMA_BASE_URL=http://serverlocal.local:11434` (responde `/api/tags` y lista `lfm2.5:8b-a1b-q8_0`). Si el backend PHP corre en un container del mismo Docker, también sirve `http://ollama:11434` —el nombre del servicio—; si corre en el host, `http://127.0.0.1:11434`. Ojo: `https://ia.gibanez.com.ar/` sirve **Open WebUI** en el puerto 8080 (respondió `405` en `/api/chat` y `401` en la API compatible), no el Ollama del puerto 11434; para usar ese dominio habría que pasar a `AI_PROVIDER=openwebui` y cargar una API key.


Tests: `vendor/bin/pest`.

## Crear un proyecto desde esta base

### Opción A — Fork en GitHub (recomendada)

1. Subí esta base una vez (ver abajo).
2. En GitHub, **Fork** del repo (o *Use this template*).
3. Cloná el fork con el nombre del proyecto nuevo:

   ```powershell
   git clone https://github.com/<tu-usuario>/php-ddd-base.git mi-proyecto
   cd mi-proyecto
   ```

4. Completá `proyect.md` (nombre, módulos, deploy, etc.).
5. Arrancá el backend según el checklist de `AGENTS.md`.
6. `git remote rename origin upstream` si querés mantener el fork enlazado a la base.

### Opción B — Copia local

```powershell
Copy-Item -Recurse C:\Users\German\Documents\php-ddd-base C:\xampp\htdocs\mi-proyecto
Remove-Item C:\xampp\htdocs\mi-proyecto\.git -Recurse -Force -ErrorAction SilentlyContinue
cd C:\xampp\htdocs\mi-proyecto
git init
```

Después completá `proyect.md` y seguí el checklist de `AGENTS.md`.

## Subir esta base a git (una sola vez)

```powershell
cd C:\Users\German\Documents\php-ddd-base
git init
git add .
git commit -m "Base PHP 8.2 + Slim 4 + DDD + MySQL (convenciones y estructura)"
git branch -M main
git remote add origin https://github.com/<tu-usuario>/php-ddd-base.git
git push -u origin main
```

En GitHub conviene marcarlo como **Template repository** (Settings → Template repository) para que aparezca el botón *Use this template* además del fork.

## Migrar un proyecto que ya existe

1. `AGENTS.md` genérico: copialo o referencialo desde `opencode.jsonc` (`"instructions": ["~/Documents/php-ddd-base/AGENTS.md"]`).
2. La doc propia del proyecto (antes `CLAUDE.md`): renombrala a `proyect.md` y agregala a `instructions`.
3. Cualquier archivo que se llamara `CLAUDE*.md`: renombralo (OpenCode no los lee).
