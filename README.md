# Sistema de control de asistencia – Escuela Primaria Teodoro R. Guerrero

Aplicación local y académica: **Laravel 12** con interfaz **Blade** (MVC clásico, Bootstrap 5, `public/css/estilos.css` y `public/js/funciones.js`) + **MySQL/MariaDB**. La API JSON (`/api/*`) se mantiene.
Datos de demostración 100 % ficticios.

> **Frontend Angular retirado.** `frontend/` y `public/ng/` se conservan solo como referencia: ya no se sirven (se quitó el fallback de la SPA en `routes/web.php`; `SpaController` y `resources/views/spa.blade.php` quedan sin uso y pueden borrarse). La interfaz vigente son las vistas Blade.

## Requisitos
PHP ≥ 8.2 (probado con 8.4, extensiones `gd`, `mbstring`, `pdo_mysql`, `zip`), Composer 2, MySQL/MariaDB. Bootstrap se sirve localmente desde public/vendor/bootstrap/.

## Instalación
```powershell
composer install
copy .env.example .env ; php artisan key:generate
# Base de datos: DB_HOST=127.0.0.1, DB_PORT=3307 (MariaDB de XAMPP) o 3306, DB_DATABASE=asistencia_teodoro, DB_USERNAME=root
php artisan db:seed            # idempotente: catálogos + datos de demostración
php artisan serve              # http://127.0.0.1:8000 → /login
```
Las tablas **no** se crean con migraciones. Para una instalación nueva, ejecute una sola vez `database/sql/asistencia_teodoro.sql` (SQL exacto de referencia). Nunca se usan `migrate:fresh`, `DROP` ni `TRUNCATE`.
Sesión/caché en `file`, cola `sync`, zona horaria `America/Mexico_City`.


## Credenciales de demostración (solo local)
| Usuario | Contraseña | Rol |
|---|---|---|
| admin | Admin2026! | administrador |
| maestro1 | Maestro2026! | maestro (3.° A, Aula 1) |
| maestro2 | Maestro2026! | maestro (5.° A, Aula 2) |

Ciclo 2026-2027: 2026-08-31 a 2027-07-15, 16 alumnos ficticios (CURP con prefijo `ZZZX`), asistencias y justificaciones variadas en días laborables.

## Estructura MVC
- `routes/web.php`: rutas web Blade (`Route::resource` por módulo; catálogos y altas solo `rol:administrador`, consulta/pase/justificaciones/reportes para ambos roles) y la API `/api/*` (`auth` + `activo` + `rol`).
- `app/Http/Controllers/Web`: un controlador web por módulo (Usuario, Maestro, Ciclo, Grado, Grupo, Turno, Aula, Motivo, DiaNoLaborable, Tutor, Alumno, Inscripcion, Asistencia, Justificacion, Reporte, Auth). **No duplican reglas**: `WebController::llamar()` invoca los controladores de negocio existentes (validación, permisos por grupo, capacidad, calendario, transacciones) y traduce su JSON a vistas, redirecciones y mensajes flash. Los módulos de catálogo comparten `ModuloController` (configuración de columnas y campos).
- `resources/views`: `layouts/app.blade.php`, `dashboard.blade.php`, `auth/login`, `partials/` (`crud-index`, `crud-form`, `errores`), y por módulo `usuarios|maestros|ciclos|grados|grupos|turnos|aulas|tutores|alumnos|dias-no-laborables|motivos|inscripciones|justificaciones/{index,create,edit}.blade.php` (+ `grupos/show`), `asistencias/pase`, `historial/index`, `reportes/index` y `pdf`, `errors/{403,404,419}`.
- `public/css/estilos.css` y `public/js/funciones.js` (confirmación de formularios `data-confirm`, alertas, y pase de lista con `fetch` JSON + `X-CSRF-TOKEN`).
- `app/Models`: 15 modelos Eloquent (`$table`, `$primaryKey`, `$timestamps=false`, relaciones con claves explícitas). `Usuario` es autenticable con `Contrasena`.
- `app/Http/Controllers`: un controlador por módulo (Auth, Usuario, Maestro, Ciclo, Grado, Grupo, Alumno, Tutor, Inscripcion, Asistencia, Justificacion, DiaNoLaborable, MotivoJustificacion, Turno, Aula, Reportes, Spa). `RespondeJson` unifica las respuestas.
- `app/Http/Middleware`: `EnsureUsuarioActivo` (cuenta activa en cada petición), `EnsureRol`.
- `app/Http/Requests`: validación (inscripción, lote de asistencia, justificación).
- `app/Services`: `CalendarioEscolar` (fines de semana, días no laborables, ciclo) y `ReporteService` (totales y porcentajes).
- `bootstrap/app.php`: errores siempre en JSON (401, 403, 404, 419, 422, 500) sin trazas.
- `config/asistencia.php`: umbral de faltas recurrentes (`ASISTENCIA_UMBRAL_FALTAS`, por defecto 3).
- `database/seeders`: `CatalogosSeeder`, `DemoSeeder` (usan `firstOrCreate`; no fijan IDs).
- `frontend/` y `public/ng/`: Angular retirado (solo referencia, no se sirve).

## Rutas web (Blade)
| Acceso | Rutas |
|---|---|
| Público | `GET/POST /login` |
| Admin y maestro | `GET /dashboard`, `POST /logout`, `GET /grupos`, `GET /grupos/{id}` (lista del grupo; el maestro solo el suyo), `GET /alumnos`, `GET /tutores`, `GET/POST /asistencias/pase` y `POST /asistencias/lote` (JSON), `GET /historial`, `justificaciones` (index/create/store/edit/update), `GET /justificaciones/{id}/documento`, `GET /reportes`, `GET /reportes/exportar?formato=pdf\|xlsx` |
| Solo administrador (403 al maestro) | resources de `usuarios` (+ `PUT usuarios/{id}/contrasena`), `maestros`, `ciclos`, `grados`, `turnos`, `aulas`, `motivos`, `dias-no-laborables`, `inscripciones`, y alta/edición de `grupos`, `tutores`, `alumnos` |

## Validación de formato
Servidor (`app/Support/Formato.php`, usado por controladores y Form Requests) y cliente (`data-formato` en `public/js/funciones.js`, que filtra al teclear): nombres y apellidos solo letras (con acentos, ñ, ü), espacios, apóstrofe y guion; CURP de 18 caracteres en mayúsculas; teléfono solo dígitos (7 a 15); nombres de aula, grupo, turno, ciclo y motivo con letras, números, espacio, punto y guion; descripciones y observaciones sin `<` ni `>`. Mensajes en `lang/es`; cada campo muestra su regla como ayuda.

## Despliegue en línea con Railway (guía paso a paso)
El repositorio ya incluye `railway.json` (build con Nixpacks, healthcheck `/up`, arranque con `php artisan app:instalar`). `app:instalar` es **no destructivo**: crea las tablas desde `database/sql/asistencia_teodoro.sql` solo si no existen, siembra catálogos (grados, estados, motivos) y crea el primer administrador. No usa `migrate:fresh` ni borra datos. Los datos de demostración **no** se cargan en producción.

1. Entra a <https://railway.com> → **Login with GitHub** (crea la cuenta gratis con tu GitHub) y verifica tu plan/crédito.
2. **New Project → Deploy from GitHub repo** → elige `asistencia_teodoro` (autoriza la app de Railway en GitHub si lo pide).
3. En el proyecto: **+ New → Docker Image** con `mariadb:11` (nombre del servicio `MariaDB`), variables `MARIADB_ROOT_PASSWORD`, `MARIADB_DATABASE=railway`, `MARIADB_USER=app`, `MARIADB_PASSWORD` y un **Volume** en `/var/lib/mysql`. (No uses la plantilla MySQL 9: su autenticación `caching_sha2_password` falla con el PHP de Nixpacks.)
4. Abre el servicio de la app → **Variables** y agrega:
   - `APP_ENV=production`, `APP_DEBUG=false`
   - `APP_KEY` → genera una en tu PC con `php artisan key:generate --show` y pégala (formato `base64:...`)
   - `APP_URL` → la URL pública del paso 5 (`https://...up.railway.app`)
   - `DB_CONNECTION=mysql`, `DB_HOST=${{MariaDB.RAILWAY_PRIVATE_DOMAIN}}`, `DB_PORT=3306`, `DB_DATABASE=${{MariaDB.MARIADB_DATABASE}}`, `DB_USERNAME=${{MariaDB.MARIADB_USER}}`, `DB_PASSWORD=${{MariaDB.MARIADB_PASSWORD}}`
   - `SESSION_DRIVER=file`, `CACHE_STORE=file`, `LOG_CHANNEL=stderr`, `APP_LOCALE=es`
   - `ADMIN_USUARIO` y `ADMIN_PASSWORD` (mín. 8 caracteres; elige una contraseña segura propia)
5. **Settings → Networking → Generate Domain** para obtener la URL pública y colócala en `APP_URL`.
6. Redeploy. Entra a la URL e inicia sesión con `ADMIN_USUARIO`/`ADMIN_PASSWORD`; crea los demás usuarios desde el sistema. Tras el primer arranque puedes quitar `ADMIN_PASSWORD` de las variables.
7. Los comprobantes de justificación se guardan en `storage/app/private`, que en Railway es efímero: para conservarlos añade un **Volume** montado en `/app/storage/app/private`.

HTTPS: la app confía en el proxy de Railway (`trustProxies`) y fuerza `https` en producción.

## Seguridad
Login por `Usuario` + contraseña (hash de Laravel, `Contrasena` oculta), regenera sesión, 5 intentos/min, logout por POST (invalida sesión y regenera token). CSRF activo: formularios con `@csrf` y `meta csrf-token` para `fetch` (`X-CSRF-TOKEN`); un POST sin token responde 419 (página de error en web, JSON en `/api`). Permisos validados en servidor (maestro solo ve su grupo; otro grupo → 404/403). Comprobantes en disco privado, descarga autorizada, PDF/JPG/PNG ≤ 5 MB.

## Endpoints (prefijo `/api`)
Formato: éxito `{"correcto":true,"mensaje":"...","datos":{}}`, error `{"correcto":false,"mensaje":"...","errores":{}}`.
| Recurso | Rutas |
|---|---|
| Sesión | `POST login`, `POST logout`, `GET usuario-actual` |
| Catálogos (lectura todos; escritura admin) | `grados`, `estados`, `motivos-justificacion`, `turnos`, `aulas`, `ciclos`, `dias-no-laborables`: GET/POST/PUT/DELETE |
| Admin | `usuarios` (+ `PUT usuarios/{id}/contrasena`), `maestros`, `tutores`, `alumnos`, `inscripciones` |
| Grupos | `GET grupos`, `GET grupos/{id}`, `GET grupos/{id}/alumnos` (admin: alta/edición) |
| Asistencia | `GET asistencias` (historial con filtros), `GET asistencias/pase?idGrupos&fecha`, `POST asistencias/lote` |
| Justificaciones | `GET/POST justificaciones`, `PUT justificaciones/{id}` (multipart con `_method=PUT`), `GET justificaciones/{id}/documento` |
| Reportes | `GET reportes`, `GET reportes/exportar?formato=pdf|xlsx`, `GET dashboard` |

Códigos: 200/201, 401, 403, 404, 409 (duplicado, capacidad, confirmación requerida), 419, 422.

## Ejemplo de petición AJAX/JSON: guardar el pase de lista
1. `public/js/funciones.js` (`iniciarPaseLista`, vista `asistencias/pase.blade.php`) arma `{idGrupos, fecha, registros:[{idInscripciones, estado, observacion}]}`.
2. `fetch('/asistencias/lote')` envía JSON con `X-CSRF-TOKEN` y la cookie de sesión (la misma lógica responde en `POST /api/asistencias/lote`).
3. `AsistenciaLoteRequest` valida; `AsistenciaController::guardarLote` comprueba permisos, calendario y estado del alumno, y guarda todo en una transacción (`updateOrCreate` por inscripción y fecha; no duplica).
4. Responde JSON y la tabla se actualiza sin recargar. Se ve en DevTools → Network (XHR).
Si se cambia una asistencia ya justificada, el servidor responde 409 `requiere_confirmacion`; la interfaz pide confirmar y reenvía con `confirmar_cambio_justificada`.

## Pruebas ejecutadas
- `php artisan test` → 20 pruebas, 111 aserciones (14 de la API + 6 de `tests/Feature/WebInterfazTest.php`: login/logout web, 403 del maestro en módulos admin, CRUD web de aulas con validación, pase de lista + justificación, reportes con PDF/XLSX, grupo ajeno). Base separada `asistencia_teodoro_test`; `TestCase` se niega a correr si la base no termina en `_test`; usa transacciones, nunca `RefreshDatabase`). Cubren login/logout, cuenta inactiva, permisos entre grupos, pase de lista sin duplicados, calendario, alumno inactivo, justificaciones, CRUD y duplicados, capacidad, último administrador, reportes y 404 JSON.
- `php artisan db:seed` ejecutado dos veces: sin duplicados.
- Recorrido con Playwright (Chromium headless) sobre `php artisan serve`: login inválido/válido, las 16 pantallas index y sus create (admin) con 200, CRUD de aulas (validación, alta, edición, baja con confirmación), reportes en pantalla + descarga PDF y XLSX, maestro1 con 403 en `/usuarios` e `/inscripciones`, pase de lista por `fetch` (HTTP 200, 8 creados), recarga con estado persistido, justificación con comprobante PDF, descarga del comprobante, historial y reporte. Los datos de prueba se eliminaron.
- Prueba manual anterior con curl: `/api` JSON, POST sin token → 419, reporte JSON, PDF y XLSX 200.
- No se probó 419 en PHPUnit (Laravel desactiva CSRF en pruebas); se verificó en vivo.

## Dificultades y soluciones
- El puerto 3306 tenía un MySQL 5.5 inaccesible; se usó MariaDB de XAMPP en 3307 (`DB_PORT` configurable) y se creó allí la base con el SQL de referencia.
- Extensión `gd` desactivada en PHP: se habilitó en `php.ini` para PDF.
- Blade: no mezclar `@php(...)` en línea con bloques `@php ... @endphp` en el mismo archivo (el compilador los confunde); se usa la forma de bloque en esos casos.
- Los controladores web llaman a los de negocio con una petición GET interna para listados y con la petición actual para formularios, de modo que las reglas no se duplican.
- Rotación de maestro-grupo, materias, calificaciones y portal de tutores quedan fuera de alcance por diseño.

