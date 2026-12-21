# 🛡️ Arzen

Sistema web para **gestión de armamento**, **dotación (chalecos)**, **asignaciones operativas**, **transferencias**, **documentación**, **trazabilidad** y **auditoría**, con foco en operación diaria (dashboard, mapa, alertas) y control de acceso por rol/nivel. La UI autenticada se organiza en **módulos** (sidebar) y **vistas** (pestañas).

> ✅ Este `README.md` está generado a partir del análisis del codebase (Laravel 10, Reverb, policies, controllers y `.env.example`).

---

## 📌 Alcance funcional

- ✅ **Armas**: alta/edición; **ficha de detalle** en dos columnas (`xl`): bloque unificado **Datos del arma** (características / permiso / titular en lectura), **Notas** con altura fija y scroll, **Documentos** sin recorte artificial, columna **Operación** (destino en filas horizontales + asignación/custodia); fotos en franja inferior; fotos (técnicas y permiso; en móvil **Tomar foto** o **Elegir de galería**; reverso autenticado según plantillas globales **porte** / **tenencia**; rutas autenticadas con `exists` y fallback si falta el archivo en disco), documentos (descarga del **permiso** como PDF frente + reverso), **listado con filtros por encabezado** (tipo Excel, globales sobre todas las operativas) y **exportación XLSX** con filas coloreadas por completitud de fotos + hoja leyenda; inventario; **historial cronológico de notas** en la ficha (asignaciones, novedades, documentos, transferencias, actualización de datos y fotos desde Revista armas).
- ✅ **Asignaciones**:
  - **Operativa** (arma ↔ cliente/responsable)
  - **Interna** (arma ↔ puesto y/o trabajador; ubicación en mapa prioriza puesto si existe; la columna de destino en el listado refleja principalmente al trabajador cuando hay trabajador activo)
- ✅ **Transferencias**: lenguaje visual compacto (`pf`/`wd`) con **cifras por estado**, barra de búsqueda y estados, lista agrupada en *Esperan tu respuesta* / *En curso*, **actualización en vivo** (canal `transfers.updates`), ayuda lateral y modales unificados; consultas y permisos en `TransferListService`, creación en `WeaponTransferRequestService` (munición/proveedores opcionales en el envío; aceptación; **cancelación** con restauración cuando aplica); con transferencia **pendiente**, la ficha del arma muestra un **aviso** (usuario normal: mensaje genérico; **ADMIN**: quién **envió** y quién **debe aceptar**); botón **Historial** (modal con carga diferida y paginada por `GET /transfers/history`, filtro por estado y *Cargar más*).
- ✅ **Clientes / Instalaciones / Trabajadores / Usuarios** (la sede se opera en su ficha: puestos, personas y armas; el archivo de cliente, instalación y puesto deja la fila visible; rol **ALMACEN** solo entra a Chalecos). Al crear un cliente **no** se crea una instalación automática: las instalaciones se agregan después, de forma opcional.
- ✅ **Cargas masivas**: validación previa, preview, ejecución por chunks y trazabilidad por lote para **armas** y **clientes**; solo **ADMIN**; descarga de plantillas Excel (hojas `Datos` + `Instructivo`); en **Cargas masivas**, el ADMIN también gestiona las plantillas globales de reverso autenticado (porte y tenencia) usadas en el PDF y en la ficha.
- ✅ **Chalecos** (`/vests`): módulo paralelo al inventario de armas (tablas y rutas propias); listado con **KPIs clicables** (barra de acento superior + hint contextual por categoría) y **filas de tabla coloreadas** con la misma semaforización (verde / ámbar / naranja / rojo); ficha compacta (datos + asignación en dos columnas, misma altura); formularios **create/edit pro** con comboboxes buscables (cliente, trabajador, puesto), **responsable dispositivo** derivado del cliente (o auto para responsable N1); **4 fotos** con editor pro en ficha/editar (clic, arrastrar, pegar, Cropper, JSON sin recarga) y pickers embebidos al **crear**; **import masivo** en `/subir-chalecos` con modal de subida (drag & drop, pegar, XHR), **descarga de plantilla** (`resources/templates/Chalecos.xlsx` + hoja `Instructivo`) y **validación en preview** de cliente, puesto y trabajador (cédula); columna **Cargo** alineada a los roles de `Worker`; rol **ALMACEN** (administrador exclusivo del módulo, inventario global, login directo a `/vests`).
- ✅ **Dashboard**: fila de **6 KPIs** (Total, No operativas, En inventario, Incautadas en trámite, Vencidos, Por vencer), gráficos y estado “as of”.
- ✅ **Alertas documentales** (`/alerts/documents`): tarjetas vencidos / por vencer / sin alertas; filtro **multi-mes** con panel de checkboxes (varios meses y años); modales con **filtros por columna** tipo Excel (multi-selección en encabezado); exportación `.docx` y vista previa PDF con nombre `Revalidacion_{mes}_{año}`.
- ✅ **Revista armas** (`/revista-armas`): **usuario de campo** (`users.account_kind = field`) con correo, zona, responsable y ventana de días del mes (por defecto 1–5); el staff **envía armas a campo** en una tabla (cliente, puesto o trabajador, tipo, serie, marca) y solo **revisa** las fotos (no captura); el campo toma **cinco** fotos (incluye impronta) en su sesión; **Actualizar** promueve el staging y **Rechazar** lo borra.
- ✅ **Mapa**: geocodificación y visualización operativa de **armas**; pestaña del módulo **Armamento**; solo inventario operativo (sin novedad bloqueante ni custodia en taller / para mantenimiento).
- ✅ **Auditoría**: registro de cambios y acciones críticas; etiquetas legibles en español vía `resources/lang/es/audit.php`.
- ✅ **Realtime (Broadcasting)**: Laravel Reverb + Echo (WebSockets) para sincronización en tiempo real.
- ✅ **Notificaciones**: campana en la barra superior, junto al tema claro/oscuro, con **solo no leídas** y contador; **Historial de notificaciones** en el pie del sidebar (leídas y no leídas, mismo modal con `?history=1`); textos con actor y contexto (arma, cliente, puesto, etc.).
- ✅ **Cuenta en el sidebar**: en el pie, **Idioma** (icono y lista de idiomas, se abre hacia arriba), **Historial de notificaciones**, el **nombre** del usuario (abre el perfil) y **Cerrar sesión**. En una sesión de soporte WCodex el nombre/perfil no se muestra; quedan idioma, notificaciones y cerrar sesión.
- ✅ **Soporte centralizado en WCodex**: Arzen ya no administra licencia ni marca blanca, ni ofrece login de soporte. El superadministrador entra desde el panel WCodex con un token firmado. Ver **§14.2**.
- ✅ **Reportes — Novedades operativas** (`/reports/weapon-incidents`): lenguaje `pf`/`wd` con cifras por estado, layout PC a viewport (toolbar / tabla 60% / gráficos 40%), lista con scroll interno, caso bajo demanda; ficha con **Actividad | Documentos** al 50/50 y scroll interno, panel **Acción** (Seguimiento | Cierre), soportes hasta **50 MB** (sin duplicar al guardar), vista previa PDF/imagen en modal centrado, alta con **una sola nota**, gráficos ECharts y sync en vivo (`IncidentChanged`). Solo tipos reportables (**hurtada**, **perdida**, **incautada**, **dar de baja**).
- ✅ **Reportes — Custodia y taller** (`/reports/weapon-custody`): armas en puestos de armerillo, armerillo para mantenimiento o armero por responsable.
- ✅ **Custodia en ficha del arma**: **Enviar a mi armerillo** y **Para mantenimiento** eligen un armerillo ya creado en una sede (el segundo marca `for_maintenance` y sale de operación). **Enviar a armero** elige un proveedor tipo Armero y exige descripción. Al mover custodia se cierran novedades legadas abiertas (`en_mantenimiento`, `para_mantenimiento`, `en_armerillo`) y el listado muestra **Estado** alineado con la custodia (`WeaponListStatusResolver`).
- ✅ **Formatos** (`/formatos`): descargas (relación para revista FO-OP-03, armas, clientes, trabajadores y chalecos). **Cargas masivas** solo sube. Los formatos de carga descargados aquí son los mismos que Cargas masivas acepta. **Relación para revista** usa las mismas 17 columnas que Revista armas → Excel con datos: filtros visibles, responsable y cédula del trabajador, NOMBRE PUESTO nunca vacío, fecha o sin fecha. La plantilla de clientes no trae accesos ni supervisión; el tipo de estructura es opcional y, si el nombre no existe, se crea. Pestaña **Formatos** en **Plataforma**.
- ✅ **Mi empresa**: datos legales, **ubicación con mapa** (sede principal), ciudad para la carta, logo, membrete en Word y prefijo de códigos internos. La propia empresa existe también como **cliente** (`clients.is_own_company`, `OwnCompanyClientService`) con instalaciones, puestos, armerillo y trabajadores. Ver **§14.1**.
- ✅ **Estructura operativa**: **Cliente → Instalación → Puesto**. Crear un cliente guarda solo el cliente; la instalación se crea después en **Instalaciones**. En **Clientes**, la columna **Instalaciones** muestra el conteo real. El puesto se crea en la ficha de la instalación con solo el nombre; Personas y Armas se agregan en la tarjeta, con buscadores alineados al botón **Agregar**. Archivar un puesto suelta personas y armas de ese puesto y deja la tarjeta visible. Archivar un cliente no lo borra: la fila queda en el listado. La empresa propia no se archiva.
- ✅ **Ajustes**: Usuarios, Cargos, Tipos de vinculación, Tipos de contrato, Tipos de estructura, Marcas, Calibres y Tipos de novedad. Las **marcas** del catálogo sirven para armas y para proveedores de caja; los **calibres**, para armas y munición. Ver «Matriz de permisos por módulo».
- ✅ **Proveedores** (`/proveedores`, Plataforma): alta, edición, archivo y eliminación solo si no tiene movimientos. Tipo armero u otro, datos de contacto, mapa y responsables. El historial registra lo enviado y lo recibido. Independiente: el **stock de proveedores** del armerillo (marca + tipo de arma) vive en la caja y se audita en el historial de la instalación.
- ✅ **Compatibilidad con Zentra**: el Excel de clientes y el de empleados que exporta Zentra se suben en Cargas masivas sin modificarlos.
- ✅ **Ayuda en pantalla**: botón **Ayuda** en el borde derecho (`x-side-help`) en Inicio, Armas, Revista, Mapa, Transferencias, Asignaciones, Reportes, Alertas, Chalecos, Clientes, Instalaciones, Puestos, Trabajadores, Proveedores, Cargas masivas, Formatos y Mi empresa. El panel documenta el comportamiento actual de cada vista.
- ✅ **Shell de navegación**: sidebar con **Armamento**, **Dotación**, **Plataforma** y **Mi empresa**; pestañas del módulo activo en la barra superior; el sidebar se oculta con el botón lateral (`localStorage`). **Mapa** vive en Armamento. **Cargas masivas** abre `/subir-armas` (ADMIN) o `/subir-chalecos` (quien solo importa chalecos). Árbol filtrado por rol en `App\Support\Navigation\ModuleNavBuilder`.
- ✅ **Kit UI global** (`sj-ui-*` y kit compacto `pf`/`wd` en `resources/css/app.css`): interfaz unificada en listados, formularios, reportes, cargas masivas, auth guest, dashboard y detalle de armas/chalecos. Encabezado liviano (`header-compact`), controles de 26 px (`--pf-ctl-h`), buscador `pf-search`, botones `pf-btn` y modales `pf-modal`. Las confirmaciones del sistema usan `#arzen-confirm` con ese mismo kit. El armerillo sigue el tema claro u oscuro activo. Tras cambios en `app.css`: `npm run build`.
- ✅ **Tipografía unificada** (tokens `.sj-type-*` / `--sj-type-*` en `app.css`): eyebrow, título de página, subtítulo, sección, cuerpo, meta y KPI (números con peso **600**); los encabezados `sj-section-header__*` y héroes/KPIs del dashboard consumen los mismos tamaños fijos (sin `clamp` en títulos de página). Jerarquía única en todas las vistas: título de página 22px/600 → sección 15px/600 (`sj-type-section`, `sj-form-section__title`) → etiqueta de campo 13px/500 (`sj-ui-field__label`, sin mayúsculas) → meta 12px → eyebrow 11px en mayúsculas. Escala `--sj-fs-*` (11–24px) espejada en `tailwind.config.js`. Controles compactos: `--sj-ui-control-height` 36px (`-sm` 32px, `-xs` 28px). La prueba `tests/Unit/ViewTypographyConsistencyTest.php` falla si un `h1–h4` usa tamaños/pesos Tailwind sueltos o si un campo usa bordes grises en lugar de `sj-ui-field__control`.

---

## 🧱 Stack y requisitos técnicos

### ✅ Backend

| Componente | Versión / Uso |
|---|---|
| **PHP** | **8.2+** recomendado para entorno local (Laragon). En `composer.json`: `php: ^8.1`. |
| **Laravel** | `^10.10` |
| **Auth** | Laravel Breeze + sesiones web |
| **API tokens** | Laravel Sanctum |
| **Realtime** | Laravel Reverb `^1.10` (servidor WebSocket) |
| **Docs** | `phpoffice/phpword` para `.docx`, `phpoffice/phpspreadsheet` para `.xlsx`, `dompdf/dompdf` |
| **HTTP** | `guzzlehttp/guzzle` |

### ✅ Frontend

| Componente | Versión / Uso |
|---|---|
| **Vite** | `^5` |
| **Tailwind** | `^3` + `@tailwindcss/forms` |
| **Alpine.js** | UI reactividad |
| **Axios** | HTTP desde frontend |
| **Google Maps** | Mapa híbrido y geocodificación en el navegador (`GOOGLE_MAPS_API_KEY`) |
| **Echo** | `laravel-echo` + `pusher-js` (cliente) apuntando a Reverb |

### 🧰 Entorno local recomendado

- 🪟 **Windows + Laragon** (Apache + MySQL + PHP 8.2.x)
- 🟦 **Node.js 18+** (en Laragon suele existir como `C:\laragon\bin\nodejs\node-v18\`)

---

## 🚀 Instalación y puesta en marcha (paso a paso)

> ⚠️ En ambientes con datos reales: **PROHIBIDO** `migrate:fresh` / `db:seed` u operaciones destructivas.

### 1) Clonar e instalar dependencias (PHP)

```bash
git clone <repo-url>
cd Arzen
composer install
```

> En Laragon use **PHP 8.2+** al ejecutar Composer (`phpoffice/phpspreadsheet`, Laravel Reverb). Si `composer install` falla por versión de PHP, active PHP 8.2 en Laragon o invoque explícitamente `C:\laragon\bin\php\php-8.2.x\php.exe` con `composer.phar install`.

### 2) Configurar `.env`

1. Copia `.env.example` a `.env`.
2. Ajusta, como mínimo:
   - `APP_URL=http://127.0.0.1` en local (Laravel toma el host real de cada petición en `APP_ENV=local`; no fije la IP de la red)
   - `DB_*`
   - `SANCTUM_STATEFUL_DOMAINS` (debe incluir el host/IP por el que acceden los navegadores)
   - Reverb: `REVERB_*` y `VITE_REVERB_*`

```bash
copy .env.example .env
php artisan key:generate
```

### 3) Migraciones (no destructivas)

```bash
php artisan migrate
```

En **producción** (`APP_ENV=production`): `php artisan migrate --force`. Antes, **respaldo de la BD** y **`git pull`** en el servidor para que los archivos en `database/migrations/` coincidan con el repo.

**Migraciones unificadas (octubre 2026):** cada tabla se crea en **una sola migración** con todas sus columnas, índices y llaves foráneas finales (34 archivos). Se eliminaron las migraciones que alteraban tablas existentes (`add_*`, `fix_*`, rol `ALMACEN` vía `ALTER ... ENUM`, FK de `permit_authenticated_file_id`, etc.) y los parches propios de MySQL; por eso la suite de pruebas corre en SQLite. Orden relevante: `positions` va antes de `users` (FK directa), `user_module_grants` después de `users`, `installations` después de `clients` y antes de `posts`, y `vests` antes de `weapon_import_rows`.

> Una base creada con las migraciones anteriores **no** se actualiza con `migrate`: requiere instalación limpia (`migrate:fresh --seed`) o migrar los datos aparte. Instalaciones nuevas: `php artisan migrate --seed`.

### 4) Instalar y compilar frontend

```bash
npm install
npm run build
```

**Dos flujos de compilación (Vite):**

| Comando | Config | Variables `VITE_*` | Salida |
|--------|--------|--------------------|--------|
| `npm run build` | `vite.config.js`, modo `localbuild` | `.env`, `.env.local`, opcional `.env.localbuild` (no lee `.env.production` en la raíz) | `public/build/` (desarrollo y LAN con Reverb) |
| `npm run build:deploy` | `vite.hosting.config.js` | **`build_hosting/.env.production`** (crear según sección final de `.env.example`) | **`build_hosting/build/`** |

En **hosting compartido** (p. ej. Pusher): compile en su PC con `npm run build:deploy` y suba **todo el contenido** de `build_hosting/build/` dentro de **`public/build/`** del servidor (no sobrescriba otros archivos del proyecto salvo el manifest y los assets de Vite).

> 🧩 Si `npm` no está en PATH, usa la terminal integrada de Laragon o exporta la ruta a Node antes de compilar.
>
> En Windows (Laragon), puedes invocar `npm` directo así:
>
> ```bash
> C:\laragon\bin\nodejs\node-v18\npm.cmd run build:deploy
> ```

### 5) Levantar Reverb (WebSockets)

En una **terminal aparte** (el proceso debe seguir en ejecución mientras usas la app):

```bash
php artisan reverb:start
```

Atajos definidos en el proyecto:

```bash
npm run reverb
```

```bash
composer reverb
```

> En **Windows**, el puerto **8080** suele estar reservado (Hyper-V/WSL). El `.env.example` usa **6001** para `REVERB_PORT` / `REVERB_SERVER_PORT`. Abra ese puerto en el firewall si hay clientes en LAN.

---

## 🧭 Arquitectura de carpetas

| Ruta | Propósito |
|---|---|
| `app/Http/Controllers` | Casos de uso (CRUD, asignaciones, transferencias, reportes) |
| `app/Models` | Dominio / Eloquent (Weapon, Vest, Client, `Worker::roleLabels()` para cargos de trabajador, Assignments, Transfers, etc.) |
| `app/Policies` | Autorización por rol/alcance (`WeaponPolicy`, `VestPolicy`, `ClientPolicy`, etc.) |
| `app/Services` | Lógica de negocio (métricas, importaciones, documentos, geocoding) |
| `app/Support` | Helpers de dominio (p. ej. comprobación de coordenadas para mapa) |
| `app/Events` | Eventos broadcast (Realtime) |
| `resources/views` | UI (Blade) + componentes |
| `resources/js` | Bootstrap (Echo), dashboard, sincronización realtime |
| `routes/web.php` | Rutas web (auth + módulos) |
| `routes/channels.php` | Canales de broadcasting |
| `config/broadcasting.php` + `config/reverb.php` | Configuración broadcasting + Reverb |
| `database/migrations` | Esquema de datos |
| `storage/` | Archivos y cachés (con `.gitignore`) |

---

## 🧑‍⚖️ Roles y permisos (según lógica actual del código)

> Modelo: `app/Models/User.php`  
> Políticas: `app/Policies/*`

### 👥 Roles (`users.role`)

- 🟦 **ADMIN**
  - Acceso total.
  - Gestión de cartera (asignación cliente ↔ responsable).
  - Administración de entidades operativas, reportes y alertas.

- 🟩 **RESPONSABLE**
  - Alcance restringido a su **cartera** (`user_clients`) y a armas bajo su responsabilidad activa.
  - Capacidades condicionadas por nivel.

- 🟨 **AUDITOR**
  - Consulta (inventario/reportes/alertas), sin administración operativa.

- 🟧 **ALMACEN**
  - Acceso **exclusivo al módulo Chalecos** (`/vests`, `/subir-chalecos`): inventario global (todos los clientes), alta, edición, fotos e importación Excel.
  - Sin acceso a dashboard, armas, clientes, reportes ni demás módulos (middleware `RestrictAlmacenToVestModule`).
  - Tras login redirige a `/vests` (`RouteServiceProvider::homeFor()`). Solo un **ADMIN** puede crear usuarios con este rol.
  - Rol y **cargo** (`positions`) son campos independientes; los cargos los crea cada empresa en **Ajustes → Cargos** (mismo catálogo para usuarios y trabajadores).

### 🧩 Matriz de permisos por módulo (octubre 2026, igual que Zentra)

- Tabla `user_module_grants` (`user_id`, `module`, `level` = `view` | `manage`). Catálogo de módulos y permisos por defecto de cada rol en `App\Support\Access\ModuleAccess`.
- **Nada / Ver / Gestionar** por módulo: Inicio, Armas, Revista, Mapa, Transferencias, Asignaciones, Reportes, Alertas, Chalecos, Clientes e instalaciones, Puestos, Trabajadores, Cargas masivas, Formatos, Mi empresa, Ajustes y Usuarios.
- El **súper administrador** (`ADMIN`) tiene acceso total y no usa matriz. Si un usuario no tiene matriz guardada, rige la del rol (`ModuleAccess::defaultsForRole`); el formulario de usuario siempre guarda la matriz completa.
- Aplicación: middleware `module:<clave>` (`EnsureModuleAccess`) en cada grupo de rutas — *Ver* permite GET; *Gestionar* además POST/PUT/PATCH/DELETE y las pantallas `.create` / `.edit`. El menú (`ModuleNavBuilder`) oculta los módulos en *Nada*.
- **Los antiguos niveles de responsabilidad se eliminaron** (`responsibility_levels`): *nivel 1* equivale a **Armas: Gestionar** y *nivel 2* a **Armas: Ver** (`User::responsibilityLevelNumber()` se deriva de la matriz). Las menciones a "nivel 1/2" de este documento se leen así.
- Solo un súper administrador crea o edita a otro súper administrador. La cartera de clientes (`user_clients`) se edita en el mismo formulario del usuario (**Ajustes → Usuarios**).

### 🔐 Reglas clave (extracto)

- `WeaponPolicy`
  - `viewAny`: ADMIN / RESPONSABLE / AUDITOR
  - `view`:
    - ADMIN: ✅
    - RESPONSABLE: ✅ solo si es responsable activo del arma
    - AUDITOR: ✅
  - `assignToClient`: **solo ADMIN** (súper administrador). Entre responsables se usa Transferencias; la asignación interna (puesto/trabajador) la hace quien tenga el cliente y el arma en su cartera, o el ADMIN.
  - `update` (información del arma, edición general): solo ADMIN
  - `updatePhotos` (fotos técnicas + foto del permiso):
    - ADMIN: ✅
    - RESPONSABLE Nivel 1: ✅ solo si es responsable activo del arma
    - RESPONSABLE Nivel 2 / AUDITOR: ❌
  - `delete`: **siempre false** (borrado físico deshabilitado)

- `ClientPolicy`
  - `view` para RESPONSABLE: solo si el cliente está en su cartera (`user_clients`)
  - `update`: ADMIN, o RESPONSABLE **nivel 1** con el cliente en su cartera (misma regla que edición de puestos en cartera)
  - `create` / `delete`: solo ADMIN

- `VestPolicy`
  - `viewAny`: ADMIN / RESPONSABLE / AUDITOR / **ALMACEN**
  - `view`: ADMIN, AUDITOR y **ALMACEN** global; RESPONSABLE solo si el cliente del chaleco está en su cartera
  - `create` / `import`: ADMIN, **ALMACEN** o RESPONSABLE **nivel 1**
  - `update` / `updatePhotos`: ADMIN, **ALMACEN**, o RESPONSABLE **nivel 1** con chaleco en cartera
  - `delete`: **siempre false**

---

## 📡 Realtime (Reverb + Broadcasting)

### Componentes

- 🧠 Backend: `laravel/reverb` + broadcasting driver `reverb`
- 🖥️ Frontend: `resources/js/bootstrap.js` inicializa Echo con `VITE_REVERB_*`. Si `VITE_REVERB_HOST` es `127.0.0.1` o `localhost`, se usa `window.location.hostname` para que el WebSocket apunte al mismo host con el que se carga la app (útil en LAN con IP).
- 🔐 Auth de canales: endpoint `/broadcasting/auth` (rutas de broadcasting)
- 🎚️ Interruptor global: `broadcasting.enabled` / `BROADCAST_ENABLED` (en `DomainBroadcastEvent::broadcastWhen()`). Con `BROADCAST_ENABLED=false` no se intenta publicar por socket (evita `BroadcastException` si Reverb no está disponible). Con `BROADCAST_CONNECTION=log` el driver escribe en log en lugar de Reverb.

### Canales (definidos en `routes/channels.php`)

- `dashboard.updates`
- `weapons.updates`
- `assignments.updates`
- `clients.updates`
- `transfers.updates`
- `alerts.updates`
- `incidents.updates`
- `import-batches.updates`
- `users.updates`
- `workers.updates`
- `maps.updates`
- `posts.updates`
- `vests.updates`

> **Nota:** la autorización de estos canales está configurada como `true` (cualquier usuario autenticado puede suscribirse). Si los eventos broadcast llevan **datos operativos sensibles**, conviene **acotar por rol o alcance** en `routes/channels.php` y revisar los payloads en `app/Events`. En despliegues muy exigentes, trátelo como deuda de seguridad conocida.

---

## 🧾 Variables de entorno (tabla basada en `.env.example`)

### 🌍 App

| Variable | Ejemplo | Descripción |
|---|---|---|
| `APP_NAME` | `Arzen` | Nombre de la app |
| `APP_ENV` | `local` | Entorno |
| `APP_KEY` | `base64:...` | Clave app |
| `APP_DEBUG` | `true` | Debug |
| `APP_URL` | `http://127.0.0.1` | Fallback en local; con `APP_ENV=local` la app usa el host de la petición (IP o hostname LAN) |

### 🗄️ Base de datos

| Variable | Ejemplo | Descripción |
|---|---|---|
| `DB_CONNECTION` | `mysql` | Driver |
| `DB_HOST` | `127.0.0.1` | Host |
| `DB_PORT` | `3306` | Puerto |
| `DB_DATABASE` | `arzen` | BD |
| `DB_USERNAME` | `root` | Usuario |
| `DB_PASSWORD` | `` | Password |

### 🔊 Broadcasting / Reverb

| Variable | Ejemplo | Descripción |
|---|---|---|
| `BROADCAST_CONNECTION` | `reverb` | Conexión de broadcasting por defecto (`reverb`, `log`, `null`, …) |
| `BROADCAST_ENABLED` | `true` | Si es `false`, los eventos que extienden `DomainBroadcastEvent` no se publican (no llama a Reverb/Pusher) |
| `REVERB_APP_ID` | `arzen` | App ID (Reverb) |
| `REVERB_APP_KEY` | `arzen-key` | App Key |
| `REVERB_APP_SECRET` | `arzen-secret` | App Secret |
| `REVERB_HOST` | `127.0.0.1` | En LAN el frontend usa `window.location.hostname` si es `127.0.0.1`/`localhost` (ver `bootstrap.js`) |
| `REVERB_PORT` | `6001` | Puerto cliente (WS); en Windows a veces `8080` no es usable |
| `REVERB_SCHEME` | `http` | `http` / `https` |
| `REVERB_SERVER_HOST` | `0.0.0.0` | Bind del proceso `reverb:start` |
| `REVERB_SERVER_PORT` | `6001` | Puerto donde escucha Reverb (igual que `REVERB_PORT` salvo proxies) |

### ⚡ Vite (variables expuestas al frontend)

| Variable | Ejemplo | Descripción |
|---|---|---|
| `VITE_APP_NAME` | `${APP_NAME}` | Nombre app en frontend |
| `VITE_REVERB_APP_KEY` | `${REVERB_APP_KEY}` | Key para Echo |
| `VITE_REVERB_HOST` | `${REVERB_HOST}` | Host WS para Echo |
| `VITE_REVERB_PORT` | `${REVERB_PORT}` | Puerto WS |
| `VITE_REVERB_SCHEME` | `${REVERB_SCHEME}` | Esquema WS |

### 🧠 Sesión / Sanctum

| Variable | Ejemplo | Descripción |
|---|---|---|
| `SESSION_LIFETIME` | `30` | Minutos de **inactividad** (sin peticiones al servidor) antes de que la sesión deje de ser válida; cada petición renueva el temporizador. Ajustable en `.env`. |
| `SESSION_DRIVER` | `file` | Driver de almacenamiento de sesión (`file`, `database`, `redis`, …). |
| `SESSION_DOMAIN` | *(vacío)* | Dominio de cookie si aplica |
| `SANCTUM_STATEFUL_DOMAINS` | *(vacío)* | Hosts/ips stateful (si se usa por IP/red, incluirlos) |

### 🔐 Sesión expirada y rutas protegidas

- Si el usuario **no está autenticado** (incluye sesión caducada por inactividad según `SESSION_LIFETIME`) y accede a una ruta **web** protegida, Laravel redirige a **`/`** (vista **welcome**), no a `/login`.
- Peticiones que el framework interpreta como **JSON** (`Accept: application/json`, etc.): **401** sin redirección HTML.
- **Token CSRF inválido** (p. ej. formulario abierto tras caducar la sesión): redirección a **`/`** con mensaje flash; se guarda la URL previa para **`intended()`** después de iniciar sesión (`app/Exceptions/Handler.php`).

---

## 🧾 Módulos, paquetes y facturación (estado real del codebase)

Tras escanear `app/`, `database/` y `resources/views/` **no se encontró** implementación de:
- multiempresa (“company admin” / tenant),
- paquetes/planes,
- facturación/subscripciones/invoices.

Lo que **sí existe** hoy es control de acceso por:
- roles (`ADMIN`, `RESPONSABLE`, `AUDITOR`, `ALMACEN`),
- nivel de responsabilidad,
- policies por módulo (weapons/clients/posts/workers/incidents),
- cartera de clientes (`user_clients`) para restringir alcance.

---

## 🧪 Tests y calidad

```bash
php artisan test
```

Formato de código:

```bash
./vendor/bin/pint
```

### Seguridad y operación (resumen de revisión interna)

Las rutas operativas viven bajo `auth`; imports y usuarios exigen **ADMIN** por middleware. Puntos a vigilar en evolución del proyecto:

- **Broadcasting (canales):** ver bloque **Realtime** arriba; suscripción permisiva + payload de eventos.
- **Geocodificación:** la resuelve el navegador con la API de Google Maps. La clave va en `GOOGLE_MAPS_API_KEY` y debe estar restringida a los sitios desde los que se abre Arzen.

No sustituye una auditoría externa ni pentest; documenta decisiones conocidas del codebase.

---

## 🧯 Troubleshooting rápido

- 🧩 **No conecta Reverb** / `BroadcastException` (p. ej. HTML en el mensaje):
  - que **`php artisan reverb:start`** (o `npm run reverb`) esté corriendo sin cortar la salida con pipes
  - `REVERB_HOST` / `APP_URL` / cómo abres el sitio en el navegador (misma IP o hostname)
  - puerto **`REVERB_SERVER_PORT`** abierto en firewall (p. ej. `6001`)
  - mientras depuras backend sin socket: `BROADCAST_ENABLED=false` o `BROADCAST_CONNECTION=log`
- 🧱 **Cambiaste `VITE_*` y no se refleja**: ejecuta `npm run build` (local) o `npm run build:deploy` (artefacto para hosting) o `npm run dev`.
- ✉️ **No llega el correo de bienvenida o de credenciales**:
  - Al **crear** un usuario (plataforma o campo) Arzen envía `UserAccessCredentialsMail`: enlace de la página, usuario (correo) y contraseña temporal. Si el SMTP falla, el alta se conserva y la contraseña sigue en pantalla.
  - **Enviar credenciales por correo**, en la ficha, genera otra contraseña temporal y vuelve a enviar el acceso.
  - El host `mailpit` en `.env` suele **no resolver** fuera de Docker; en Laragon/Windows use `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025` y deje `MAIL_USERNAME` / `MAIL_PASSWORD` vacíos si usa Mailpit **sin** autenticación.
  - Si el error indica **conexión rechazada a `127.0.0.1:1025`**, no hay ningún servicio SMTP escuchando: arranque [Mailpit](https://github.com/axllent/mailpit) (u otro capture SMTP en ese puerto) o cambie a SMTP real de su proveedor.
  - **Sin servidor local:** use `MAIL_MAILER=log` y revise `storage/logs/laravel.log` (el mensaje se registra, no sale a Internet).
  - El fallo queda en `storage/logs/laravel.log`. No deje `APP_DEBUG=true` en producción con datos reales.
- 🗺️ **Mapa / selector de ubicación**: Google Maps (híbrido y calles, con el control nativo del mapa). La clave es `GOOGLE_MAPS_API_KEY`. Tras tocar `map.js` o `location-picker.js`, vuelva a compilar y refresque sin caché. El globo del mapa de armas limita la tabla a unas 5 filas visibles.
- 🎨 **Tema claro y oscuro**: el interruptor está en la barra superior y en el login. La preferencia queda en el navegador (`arzen-theme`). El acento es aguamarina mate en los dos modos.
- 🎨 **Parpadeo muy breve al cambiar de vista o al usar menús:** suele ser la **hidratación de Alpine.js** después de cargar el bundle de Vite (`resources/js/app.js`); existe `[x-cloak]` global en `resources/css/app.css` y los modales lo usan. Una red lenta o recarga completa de página amplía la ventana. No suele indicar error de Blade ni fuga de código al usuario final.

Tipos de arma permitidos en validacion actual:

- `Escopeta`
- `Pistola`
- `Revolver`
- `Subametralladora`

Marca y calibre salen de los catálogos `weapon_brands` y `weapon_calibers` (Ajustes). El arma ya no tiene `ownership_type`; el titular queda en `ownership_entity`.

### 5.1.1 Centro de cargas masivas

Controlador: `app/Http/Controllers/WeaponImportController.php`  
Servicios: `app/Services/WeaponImportService.php`, `app/Services/WeaponImportSpreadsheetReader.php`

El modulo se expone como **Cargas masivas** (`/subir-armas`) con dos vistas principales:

- indice de lotes ejecutados;
- detalle del lote con previsualizacion, ejecucion y cancelacion.

Flujos operativos implementados:

- **Armas** (`WeaponImportBatch::TYPE_WEAPON`): crea o actualiza registros en `weapons` por `serial_number`.
- **Clientes** (`WeaponImportBatch::TYPE_CLIENT`): crea o actualiza registros base en `clients` por `nit`; no modifica `contact_name`, `email` ni `department` en actualizaciones.

Acceso:

- Modulo exclusivo para **ADMIN** (middleware en `WeaponImportController`). En el shell, la pestaña **Cargas masivas** del módulo **Plataforma** abre este centro (`/subir-armas`); no es un desplegable de subítems.
- **RESPONSABLE** y demas roles no acceden al centro ni a las descargas de plantilla.

**Tipos de lote soportados hoy**

| `type` | Módulo UI | Ruta base |
|--------|-----------|-----------|
| `weapon` | Subir armas | `/weapon-imports` |
| `client` | (reservado en esquema) | — |
| `vest` | Subir chalecos | `/subir-chalecos` |

El import de **chalecos** reutiliza las tablas `weapon_import_batches` / `weapon_import_rows` (con `vest_id` en filas) pero tiene controlador, vistas y rutas propias (`vest-imports.*`). Ver **§5.17**.

Flujo actual de armas:
- Permite cargar archivos `.xlsx`, `.csv` y `.txt`.
- El usuario sube el archivo desde modal:
  - arrastrar,
  - pegar desde portapapeles,
  - seleccionar desde el equipo.
- El sistema crea un lote en estado `draft` y muestra vista previa antes de aplicar cambios.
- Si el usuario cancela la carga antes de ejecutar:
  - el lote pendiente se elimina,
  - el archivo importado se elimina,
  - la pantalla vuelve a estado limpio para iniciar una nueva carga.
- Cada fila se clasifica en:
  - `create`
  - `update`
  - `no_change`
  - `error`
- Si existe al menos una fila con error, el lote no puede ejecutarse.
- Si no hay errores, el usuario puede ejecutar el lote y aplicar cambios sobre `weapons`.
- Durante la subida del archivo, la interfaz muestra progreso de carga.
- Durante la ejecucion del lote, la interfaz muestra:
  - porcentaje,
  - filas procesadas,
  - correctas,
  - fallidas,
  - estado del lote,
  - estimado de tiempo restante.
- El modulo conserva historial de lotes ejecutados y solo mantiene un borrador activo durante la revision.
- La vista principal del modulo se mantiene limpia mientras el lote siga pendiente:
  - la validacion detallada se revisa solo en el modal,
  - el resultado detallado solo aparece en el `index` despues de ejecutar.

**Plantillas Excel para cargas masivas**

- Solo **ADMIN**, desde el encabezado del centro de cargas (`weapon-imports.index`).
- Botones **Descargar formato armas** y **Descargar formato clientes**.
- Cada descarga genera un `.xlsx` con dos hojas:
  - `Datos`: encabezados oficiales del importador y filas vacias para diligenciar.
  - `Instructivo`: columnas, obligatoriedad, formato y notas de negocio.
- Rutas:
  - `weapon-imports.templates.weapon` (`GET /subir-armas/plantillas/armas`)
  - `weapon-imports.templates.client` (`GET /subir-armas/plantillas/clientes`)
- Servicio: `app/Services/Imports/ImportTemplateExporter.php` (usa `app/Support/SimpleSpreadsheetExporter.php`).
- Los encabezados se derivan de `WeaponImportProcessor::templateHeaders()` / `templateInstructions()` y `ClientImportProcessor::templateHeaders()` / `templateInstructions()`.
- Archivos generados: `formato-carga-armas.xlsx`, `formato-carga-clientes.xlsx`.
- Pruebas: `tests/Unit/ImportTemplateExporterTest.php`.

**Plantillas de reverso autenticado (permiso)**

- Solo **ADMIN**, desde el listado del centro de cargas (`weapon-imports.index`).
- Modal por tipo **porte** / **tenencia**: subida de imagen con recorte (cropper); se persisten en `permit_authenticated_templates` (una fila por tipo) y en `files`; disco `local`, carpeta `storage/app/permit-authenticated-templates/`.
- Ruta de actualización: `weapon-imports.permit-authenticated.update` (`POST /weapon-imports/permit-authenticated/{porte|tenencia}`).
- Las mismas plantillas alimentan la **descarga del permiso en PDF** (véase §5.8) y la tarjeta de reverso en la ficha del arma cuando el tipo de permiso coincide.

Estados operativos del lote:

- `draft`
- `processing`
- `executed`
- `failed`

Reglas de negocio:

- La llave principal de comparacion es `serial_number`.
- Si la serie no existe:
  - crea el arma.
- Si la serie existe y hay cambios:
  - actualiza solo los campos importables.
- Si la serie existe y no hay diferencias:
  - marca la fila como `no_change`.
- Si faltan columnas o hay datos invalidos:
  - marca la fila como `error`.

Columnas soportadas:

- `TIPO DE ARMA`
- `MARCA ARMA`
- `No. SERIE`
- `CALIBRE`
- `CAPACIDAD`
- `TIPO PERMISO`
- `No. PERMISO`
- `FECHA VENCIMIENTO SALVOCONDUCTO`

Normalizaciones incluidas:

- Tipos de arma:
  - `ESCOPETA` -> `Escopeta`
  - `PISTOLA` -> `Pistola`
  - `Revolver` -> `Revolver`
  - `SUBAMETRALLADORA` -> `Subametralladora`
  - `UZI` -> `Subametralladora`
- Tipos de permiso:
  - `PORTE` -> `porte`
  - `TENENCIA` -> `tenencia`
- Fechas:
  - soporta fechas comunes de Excel (`d/m/Y`, `Y-m-d`, serial numerico Excel).

Campos que actualmente se crean o actualizan por importacion:

- `weapon_type`
- `brand`
- `serial_number`
- `caliber`
- `capacity`
- `permit_type`
- `permit_number`
- `permit_expires_at`

Campos excluidos por ahora:

- foto del permiso
- cantidad de municion
- cantidad de proveedor

Flujo actual de clientes:

- Mismo ciclo de lote (`draft` → preview → `processing` → `executed` / `failed`) que armas.
- Modal **Subir clientes** con `type=client` en el preview.
- La llave principal de comparacion es el **número de documento** (`nit`).
- Si no existe: crea el cliente **con su instalación principal**. Si existe y hay cambios: actualiza. Si coincide: `no_change`.
- **Formato compatible con Zentra** (`App\Support\Imports\ZentraClientSchema`): mismas columnas del Excel de clientes de Zentra — `Tipo de cliente`, `Nombre comercial`, `Razón social`, `Tipo documento`, `Número documento`, `Email`, `Teléfono`, `Representante`, `Email representante`, `Tipo de estructura`, `Dirección`, `Ciudad`, `Departamento`, `Accesos`, `Supervisión`. Las columnas propias de Zentra (estructura, accesos, supervisión) se ignoran. Obligatorias: `Nombre comercial` y `Número documento`.
- Sigue aceptando la plantilla anterior de Arzen (`NIT./CC`, `RAZON SOCIAL`, `NOMBRE REP. LEGAL`, `DIRECCION PRINCIPAL`, `CIUDAD`).
- En Zentra: **Clientes → Exportar** descarga los clientes registrados en ese mismo formato; el archivo se sube aquí sin modificarlo.

Flujo de trabajadores (`type=worker`, `WorkerImportProcessor`):

- Lee la **plantilla de empleados de Zentra** (o la de Arzen, que es un subconjunto con los mismos encabezados): `Tipo Documento de Identidad`, `Nro. Documento de Identidad`, `Ap. Paterno`, `Ap. Materno`, `Nombres`, `Razón Social Cliente Final`, `Instalaciones`, `Puesto`, `Cargo`. Las columnas de nómina (EPS, ARL, contrato…) se ignoran.
- El cliente debe existir (por nombre comercial o razón social). Si la instalación o el puesto no existen, se crean (la instalación con la ubicación del cliente); el cargo se crea en Ajustes si falta.
- Llave: documento dentro del cliente. Un documento de otro cliente es error. Cada cambio de puesto queda en el historial del trabajador.
- En Zentra: **Empleados → Exportar** descarga los empleados activos con su cliente, instalación y puesto.
- Los clientes creados por carga masiva pueden quedar sin coordenadas hasta completar ubicacion en la ficha del cliente (bloquea asignacion interna solo-trabajador en mapa; ver §5.3).

Notas de ampliacion:

- `WeaponImportBatch::TYPE_WEAPON`, `WeaponImportBatch::TYPE_CLIENT` y `WeaponImportBatch::TYPE_VEST` definen la tipología del lote.
- `weapon_import_rows.client_id` asocia filas de lotes de clientes al registro comparado.
- `weapon_import_rows.vest_id` enlaza filas de lotes `vest` con el chaleco creado o actualizado.
- La UI y las rutas vigentes de armas y clientes siguen centradas en `weapon-imports.*`; chalecos en `vest-imports.*`.

### 5.2 Asignacion a cliente (destino operativo)

Controlador: `app/Http/Controllers/WeaponClientAssignmentController.php`  
Servicio: `app/Services/WeaponAssignmentService.php`

Reglas:

- Solo una asignacion activa por arma.
- Si existe activa, se cierra (`end_at`, `is_active = null`) y se crea nueva.
- Si cambia cliente, limpia asignaciones internas activas (puesto/trabajador).
- Para RESPONSABLE no admin:
  - Solo clientes de su cartera.
- Para ADMIN:
  - Se selecciona responsable del cliente destino.

### 5.3 Asignacion interna (puesto y/o trabajador)

Controlador: `app/Http/Controllers/WeaponInternalAssignmentController.php`  
Utilidad: `app/Support/MapCoordinates.php` (comprueba latitud/longitud numericas antes de cerrar la asignacion)

Reglas:

- Requiere destino operativo activo (cliente asignado).
- Debe indicarse al menos uno: `post_id` y/o `worker_id`.
  - Si se intenta enviar vacio, el formulario muestra el error `Primero debes agregar puesto o trabajador.` (inline) y conserva los datos ingresados; no se lanza una excepcion HTTP.
  - **Solo puesto** o **puesto + trabajador**: en el mapa la coordenada se toma del **puesto** (si hay puesto activo).
  - **Solo trabajador**: en el mapa la coordenada se toma del **cliente** del trabajador.
- Pueden coexistir **un** registro activo en `weapon_post_assignments` y **un** registro activo en `weapon_worker_assignments` para la misma arma (p. ej. trabajador como titular operativo y puesto para ubicacion).
- Antes de guardar, si la ubicacion que usaria el mapa **no esta definida**:
  - con puesto seleccionado: el **puesto** debe tener latitud y longitud; si no, se muestra un **modal** centrado con mensaje, boton **Asignar ubicacion** (edicion del puesto) y **Cancelar** (flash `internal_assignment_location_modal`).
  - solo trabajador: el **cliente** del trabajador debe tener coordenadas; si no, mismo modal apuntando a la edicion del **cliente** (clientes de carga masiva sin coordenadas quedan bloqueados hasta completar ubicacion).
- Si ya existe asignacion interna activa y no se marca reemplazo, muestra advertencia (confirmacion en UI + `replace`).
- Para RESPONSABLE:
  - Debe ser nivel 1 y responsable activo del arma.
  - Debe pertenecer a su cartera.
  - Si es trabajador, debe estar a su cargo.
- Permite retiro manual de asignacion interna activa (cierra puesto y trabajador activos).
- Auditoria: ademas de `internal_assigned_post` y `internal_assigned_worker`, existe `internal_assigned_worker_and_post` cuando se guardan ambos.

Listado de armas (`resources/views/weapons/partials/index_rows.blade.php`):

- Columna **Estado**: resuelta por `App\Support\WeaponListStatusResolver` — combina **contexto operativo** (novedad bloqueante → custodia → novedad legada → documento manual → Asignada/Sin destino) con **alerta de revalidación** (`WeaponDocumentAlert`) cuando aplica. Texto compuesto, p. ej. `Armerillo — 348 días vencido. Fuera de servicio` o `Sin destino — …`. El **color de fila** y el punto usan la **severidad más alta** (vencido / por vencer gana sobre Armerillo o Asignada). Misma regla en listado y exportación XLSX/CSV.
- Columna **Puesto o trabajador**: si hay trabajador activo, muestra el **nombre** del trabajador (tambien cuando hay puesto combinado); si solo hay puesto, el nombre del puesto.
- Columna **Cedula**: documento del trabajador activo, o `-` si no hay trabajador.
- **Barra superior compacta** (`weapons/index`, slot `header`): buscador, chip `X de Y resultados`, `X seleccionadas`, selector de inventario (**Operativas** / **Todas** / **No operativas**), acciones **Ver**, **Editar**, **Exportar**, **Nueva arma**.
- **Filtros por columna** en encabezado de tabla (estilo Excel): multi-selección, cascada vía `GET /weapons/filter-options`, aplicados en backend sobre todo el universo filtrado (no solo la página visible). Parámetros: `q`, `inventory_scope`, `col[clave][]`.
- **Pie de tabla**: botón **Limpiar filtros de columna** (izquierda) y paginación numérica (derecha), sin texto «Showing 1 to 50 of N results» (`resources/views/pagination/without-summary.blade.php`).
- El bloque superior legado de filtros (`Inventario`, `Tipo`, `Cliente`, `Responsable`, `Destino`, `Fecha`) se retiró para evitar doble lógica.
- **Exportación** (misma página): modales **Exportar filtrado** y **Exportar selección** con preview y formatos xlsx/csv; respeta `inventory_scope`, buscador y filtros de columna como el listado; ver **§5.3.0**.

### 5.3.0 Exportación del listado (XLSX / CSV)

Rutas: `GET /weapons/export`, `POST /weapons/export-selected`, `GET /weapons/export-preview`  
Controlador: `WeaponController` (generador XLSX propio vía `ZipArchive`, sin PhpSpreadsheet).

**Formatos**

| Formato | Hojas | Colores de fila |
|---------|-------|-----------------|
| **XLSX** | **Armamento** (datos) + **Criterios de color** (leyenda) | Sí, según fotos en ficha |
| **CSV** | Una tabla de datos | No |

**Semáforo en la hoja Armamento** (solo fondo de fila; no se agregan columnas de conteo ni estado):

| Color de fila | Condición |
|---------------|-----------|
| Sin color | 0 fotos, 1–3 fotos, o falta alguna de las **4 base** (`lado_derecho`, `lado_izquierdo`, `canon_disparador_marca`, `serie`) |
| **Naranja** | Las 4 fotos base |
| **Amarillo** | 4 base + foto **`impronta`** (`weapon_photos`) |
| **Verde** | 4 base + impronta + **permiso del arma** (`weapons.permit_file_id`) |

La hoja **Criterios de color** repite los mismos tonos con columnas *Muestra* / *Significado* para que quien descarga el archivo entienda el código sin revisar arma por arma.

**Notas**

- La columna **Impronta** del Excel sigue siendo el campo operativo `imprint_month` (recibida/pendiente), no la foto de impronta; el amarillo/verde usan la foto `impronta` de la galería.
- La exportación carga `photos` y `permitFile` (`exportRelationships()`) para evaluar el color sin N+1.
- Clase: `app/Support/WeaponPhotoExportHighlight.php`. Tests: `tests/Unit/WeaponPhotoExportHighlightTest.php`.

**Filtros globales del listado y exportación**

| Elemento | Comportamiento |
|----------|----------------|
| Buscador (`q`) | Filtra en backend por cliente, responsable, serie, marca, permiso, etc. |
| Inventario (`inventory_scope`) | Por defecto `operational` (**en inventario**, `Weapon::inInventory()`); `non_operational` (**fuera**, `outsideInventory()`); `all` sin filtro. Misma regla que los KPIs del dashboard (no confundir con `operationalInventory()` del mapa). **Exportar filtrado** y **export-preview** aplican siempre este alcance (no se sustituye por `all` si no hay más filtros). |
| Columnas (`col[cliente][]`, …) | Multi-select por columna; AND entre columnas; cascada al abrir popover. |
| Ruta opciones | `GET /weapons/filter-options?target=cliente` (y demás claves). |
| Exportación sin alcance | Solo con `inventory_scope=all` y sin `q` ni `col[...]` se muestra aviso de exportar todo el inventario del rol. |

**Despliegue:** tras cambios en `weapons/index` o JS del listado, `npm run build` (local) o `npm run build:deploy` (hosting).

### 5.3.1 Custodia y taller (puestos especiales)

Vista: `resources/views/weapons/partials/assignment_custody.blade.php` (bloque dentro de **Asignación interna** en `weapons/show`).  
Controlador: `app/Http/Controllers/WeaponCustodyController.php`  
Servicios: `ResponsibleCustodyPostService`, `WeaponCustodyService`, `WeaponLegacyCustodyIncidentService`  
Soporte: `PostCustodyRole`, `LegacyCustodyIncidentTypeCode`, `WeaponListStatusResolver`  
Listado/export: `resources/views/weapons/partials/index_rows.blade.php`, `WeaponController::weaponExportRow()`  
Textos: `resources/lang/es/weapons.php` (notas de cierre automático de novedades legadas)

**Separación de conceptos**

| Concepto | Dónde vive | Inventario operativo | Reporte novedades |
|----------|------------|----------------------|-------------------|
| Hurto, pérdida, incautación, baja | `weapon_incidents` (`is_reportable = 1`) | No (bloqueante) | Sí |
| En mantenimiento / para mantenimiento / en armerillo (legado) | Historial de incidentes antiguos | — | No (solo notas en ficha) |
| Armerillo de la sede | Puesto `custody_role = armerillo` sin `for_maintenance` | **Sí** (custodia sana) | No |
| Para mantenimiento en el mismo armerillo | `weapon_post_assignments.for_maintenance` | No | No |
| Armerillo — Para mantenimiento (legado) | Puesto `armerillo_para_mantenimiento` | No | No |
| Armero | Proveedor `type = armero` y puesto oculto `custody_role = armero` por cliente | No | No |

**Acciones en ficha** (requieren destino operativo activo; respetan transferencia pendiente):

| Acción | Ruta | Efecto |
|--------|------|--------|
| Enviar a mi armerillo | `POST weapons/{weapon}/custody/armerillo` | Exige `post_id` de un armerillo existente. Cierra la asignación interna, devuelve munición y proveedores tipados a esa caja y deja el arma operativa. Cierra novedades legadas abiertas. **Estado**: *Armerillo*. |
| Para mantenimiento | `POST weapons/{weapon}/custody/para-mantenimiento` | El mismo armerillo, con `for_maintenance = true`. Fuera de operación. Los proveedores tipados del arma pasan a la caja destino. |
| Enviar a armero | `POST weapons/{weapon}/custody/armero` | Exige `supplier_id` y `description`. Usa un puesto oculto del proveedor para el cliente del arma. La munición sigue en el arma. |

**Reglas técnicas**

- **Responsable de custodia válido:** usuario asignado en el destino operativo del arma que sea **RESPONSABLE nivel 1** con ese cliente en cartera (`user_clients`), **o** **ADMIN** con ese cliente en cartera. Un ADMIN sin cartera para el cliente no puede operar armerillo/armero aunque figure como responsable en la ficha.
- Quien ejecuta la acción: cualquier **ADMIN**, o el mismo responsable válido (incluido ADMIN con cartera en su propia ficha). Permiso `manageCustody` en `WeaponPolicy`: un RESPONSABLE nivel 2, o un nivel 1 que no es el responsable del destino, no ve los botones y recibe 403.
- El armerillo se crea en la ficha de la instalación (`POST installations/{installation}/armerillos`). No se genera uno automático al enviar el arma.
- **Para mantenimiento** no crea otro puesto: marca la asignación. Los puestos legados `armerillo_para_mantenimiento` siguen contando como no operativos.
- El armero es un **proveedor** (`suppliers`, tipo `armero`) asignado a responsables (`supplier_user`). Al enviar, `SupplierService` crea o reutiliza un puesto `armero` por proveedor y cliente, con las coordenadas del proveedor (`posts.supplier_id`). Un puesto de armero con `supplier_id` no hereda la latitud de la instalación.
- Al cerrar asignación interna previa se usa `is_active = null` (igual que `WeaponInternalAssignmentController`), no `0`, para no violar el índice único `(weapon_id, is_active)` en `weapon_post_assignments`.
- El desplegable de puestos en asignación interna **excluye** armerillo y armerillo para mantenimiento (`Post::scopeSelectableForInternalAssignment`); los armeros sí pueden elegirse manualmente si aplica.
- UI del botón **Para mantenimiento**: texto homónimo, fondo dorado en `.sj-custody-maint-btn`; recuadro con `border border-amber-200 bg-amber-50` (estilos embebidos en la vista, no requieren recompilar CSS para el color del botón).

**Inventario y mapa:** `Weapon::scopeOperationalInventory()` excluye novedades bloqueantes, `for_maintenance`, puestos `armerillo_para_mantenimiento` y `armero`. Un armerillo sin esa marca cuenta como operativo.

**Sincronización Estado ↔ custodia (listado y exportación)**

Antes, una novedad legada abierta (p. ej. *En Mantenimiento*) podía seguir mostrándose en la columna **Estado** aunque el arma ya estuviera en *Armerillo Cali* en **Puesto o trabajador**. Ahora:

1. **Al mover custodia** (`WeaponCustodyService`), `WeaponLegacyCustodyIncidentService` cierra en la misma transacción las novedades legadas abiertas con resultado `administrative_closure` (cierre administrativo sin bloqueo operativo) y nota en expediente.
2. **Al pintar el listado**, `WeaponListStatusResolver::for()` compone contexto operativo + alerta de revalidación (texto `Contexto — alerta`; color de fila según la severidad más alta).
3. **Exportación XLSX/CSV** usa el mismo resolver en la columna Estado; la columna de novedad del export ignora tipos legados si ya no aplican.

> 🧩 **Despliegue:** solo PHP, Blade y lang — **no** requiere `npm run build` ni subir `public/build/`.

**Reporte:** `GET /reports/weapon-custody` — listado de armas con puesto de custodia activo.

**Limpieza de datos históricos** (armas ya en custodia antes del fix):

```bash
php artisan weapons:close-stale-legacy-custody-incidents --dry-run
php artisan weapons:close-stale-legacy-custody-incidents
```

Tests: `tests/Feature/WeaponCustodyTest.php` (incl. cierre de legado al enviar a armerillo), `tests/Feature/WeaponOperationalInventoryTest.php` (mapa + reporte).

### 5.4 Transferencias

Controlador: `app/Http/Controllers/WeaponTransferController.php`

Estados:

- `pending`
- `accepted`
- `rejected`
- `cancelled` (cancelación por remitente, destinatario o admin; restaura destino previo si aplica)

Flujo:

- Solicitud masiva (`bulkStore`) de una o varias armas.
- Al solicitar (opcional por lote): **munición** (líneas reservadas en `weapon_transfer_ammunitions`) y/o **proveedores** de caja o del arma; si no se marcan los interruptores, el envío es solo el arma. Los totales quedan en `weapon_transfers.ammo_count` / `provider_count`. Al **aceptar** en un armerillo, el stock entra a esa caja; si el destino no es armerillo, la munición/proveedores tipados del arma viajan con la asignación.
- Al solicitar: **no** se retira el destino operativo ni la asignación interna; el arma **sigue asignada** al responsable y cliente actuales hasta que el destinatario **acepte** (o se cancele la transferencia).
- Mientras exista una transferencia **pendiente** para un arma, no se puede cambiar su destino operativo, ni su asignación interna, ni iniciar otra transferencia; el administrador ve en el mensaje **quién envió** y **quién debe aceptar**.
- **Listado e inventario** (`weapons.index`, exportaciones): la columna **Cliente** y el **Responsable** usan la asignación activa si existe; si no (p. ej. datos previos a no retirar al solicitar), se muestran **`from_client_id` / `from_user_id`** de la transferencia **pendiente** para no dejar el arma como “Sin destino” en pantalla.
- Aceptacion:
  - El usuario que acepta solo puede asignar **clientes de su cartera** (y el sistema valida en backend que el `client_id` pertenezca a la cartera del destinatario).
  - En el modal, **Puestos** y **Trabajadores** solo se muestran luego de seleccionar cliente y se filtran por ese cliente.
  - Para RESPONSABLE: los **trabajadores** visibles/seleccionables son solo los que tiene a cargo.
  - Si hay error de validacion/alcance, no se muestra pantalla de excepcion: se redirige a `transfers.index` con una alerta y opciones para reintentar la seleccion o cancelar.
  - Asigna nuevo cliente responsable.
  - Opcionalmente asigna **puesto y/o trabajador** (puede elegir ambos; el mapa prioriza el puesto cuando hay puesto). La validacion de coordenadas del puesto o del cliente (solo trabajador) es la misma que en la asignacion interna desde el detalle del arma.
- **Cancelación** (`transfers.cancel`): remitente, destinatario o administrador pueden cancelar una pendiente; **no** altera el destino si la asignación sigue activa (flujo actual). Si la transferencia es antigua y el arma quedó sin cliente (migración de comportamiento previo), se intenta **restaurar** desde `from_client_id` / `from_user_id`. La confirmación en pantalla es un **modal** (`resources/views/transfers/index.blade.php`, `cancel-transfer`), no el cuadro nativo del navegador; en la tabla, **Aceptar** y **Cancelar** usan estilos tipo botón (contraste alto) para lectura clara.
- Rechazo: la ruta `transfers.reject` fue sustituida por cancelación unificada (`cancelled`); registros antiguos pueden seguir en estado `rejected`.

### 5.5 Clientes

Controlador: `app/Http/Controllers/ClientController.php`

- Listado y detalle: RESPONSABLE ve solo clientes de su cartera.
- Alta y borrado: solo ADMIN (`ClientPolicy`).
- Edicion: ADMIN o RESPONSABLE **nivel 1** para clientes que estan en su cartera (politica `ClientPolicy::update`).
- Geocodificacion automatica por direccion/ciudad/departamento.
- Opcion de coordenadas manuales desde mapa (`coords_source = map`).
- Si la ubicacion se selecciona en mapa:
  - completa latitud y longitud,
  - intenta completar direccion, barrio, municipio y departamento.
- Si luego el usuario corrige solo la direccion o barrio:
  - conserva la ubicacion tomada del mapa.
- Si el usuario diligencia manualmente direccion, barrio, municipio y departamento:
  - el sistema intenta calcular latitud y longitud antes de guardar.
- No permite borrar cliente con armas activas asignadas.
- El alta (`ClientController::store`) crea solo el cliente. No genera instalación principal ni puesto. Las instalaciones se agregan después desde **Instalaciones**.

### 5.6 Puestos

Controlador: `app/Http/Controllers/PostController.php`

- Campos de custodia (migración `2026_05_20_100001`): `custody_role` (`armerillo` | `armerillo_para_mantenimiento` | `armero` | `null` para puestos operativos normales) y `owner_responsible_user_id` (responsable dueño del puesto de custodia/taller).
- Los puestos de custodia se generan desde la ficha del arma (`WeaponCustodyController`); el CRUD manual de puestos sigue siendo para puestos operativos.
- CRUD operativo con **archivo** en lugar de borrado físico (`archived_at`), y **reactivación**.
- **Historial** (`post_histories`): entrada en el alta; en cada edición, **nota de cambio obligatoria** que se registra en el historial (además del campo notas del puesto).
- UI: listado con filtro de estado (activos/archivados); acción **Historial** (modal).
- `index` para ADMIN/RESPONSABLE/AUDITOR según política.
- Crear/editar/archivar: según `PostPolicy` (admin y responsable nivel 1 en ámbito de cartera donde aplique).
- Geocodificacion equivalente a clientes.
- Si la ubicacion se selecciona en mapa:
  - completa latitud y longitud,
  - conserva la ubicacion si luego solo se corrige la direccion.
- Si el usuario diligencia manualmente direccion, municipio y departamento:
  - el sistema intenta calcular latitud y longitud antes de guardar.
- Filtros por cliente y texto (una fila horizontal).
- **Total global** en la misma fila de filtros (`Total: N puestos`): cuenta todos los puestos del ámbito del usuario (activos + archivados), sin depender de los filtros del formulario. JSON AJAX (`PostChanged`): `total_global` para actualizar el contador vía `realtime-posts-workers-sync.js`.

### 5.7 Trabajadores

Controlador: `app/Http/Controllers/WorkerController.php`

- CRUD con **archivo** / **reactivación** (no eliminación física); al archivar se cierran asignaciones internas activas arma–trabajador.
- **Historial** (`worker_histories`): misma regla que puestos (registro inicial + nota obligatoria en cada edición).
- **Responsable nivel 1 (no admin)**: puede gestionar trabajadores solo para **clientes de su cartera**; al crear/editar el **responsable queda fijo en su usuario**. El filtro **Responsable** en el listado se oculta para ese rol.
- Listado: filtros en una sola fila horizontal; **total global** de trabajadores en esa fila (misma regla que puestos; `total_global` en JSON AJAX). Evento `WorkerChanged` en canal `workers.updates` cuando broadcasting está activo.
- Roles de trabajador (campo `workers.role`, validado en alta/edición): `ESCOLTA`, `SUPERVISOR`, `GUARDA`, `MOTORIZADO`, `GUARDA_INFRAESTRUCTURA`. Etiquetas en español para formularios y listados: `Worker::roleLabels()` (constant `ROLE_*` en el modelo).

### 5.8 Documentos de arma

Controlador: `app/Http/Controllers/WeaponDocumentController.php`

- Carga de archivo al disco `local`.
- Registro en `files` y `weapon_documents`.
- Descarga por ruta protegida.
- Si es documento de renovacion, se regenera al descargar.
- Eliminacion de documento + archivo fisico.
- **Visibilidad y descarga del documento de Revalidación (`is_renewal = true`)**: solo ADMIN.
  - La fila de **Revalidación** se oculta de la tabla de documentos para responsables y auditores.
  - El endpoint `weapons.documents.download` valida `is_renewal` y aborta con `403` si el usuario no es ADMIN, aun cuando intente entrar por la URL directa.
  - Los responsables y auditores siguen viendo y descargando el documento de **Permiso** y los demás documentos manuales.

**Descarga del permiso como PDF**

- Si el documento está marcado como permiso (`is_permit`), la descarga genera un **PDF** (`WeaponDocumentService::buildPermitPdf`, vista Blade `resources/views/weapons/permit-pdf.blade.php`, Dompdf) en lugar de devolver el archivo subido tal cual.
- Debe existir **foto de permiso** del arma (`permit_file_id`), tipo de permiso del arma **porte** o **tenencia**, y la **plantilla de reverso** correspondiente en `permit_authenticated_templates`; si falta el reverso cargado, la descarga responde con error controlado.
- Contenido: **frente** (imagen del permiso del arma) + **reverso** (plantilla global del mismo tipo). Medidas por cara: **8,56 cm × 5,4 cm**, una hoja carta vertical.
- Nombre del archivo entregado: `Permiso_Porte_<serie>.pdf` o `Permiso_Tenencia_<serie>.pdf` (serie sanitizada; si no hay serie, `sin-serie`).

Observaciones permitidas en carga documental:

- `En Armerillo`
- `En Mantenimiento`
- `Para Mantenimiento`
- `Hurtada`
- `Perdida`
- `Dar de Baja`

Estados permitidos:

- `Sin novedad`
- `En proceso`

### 5.9 Fotos de arma

Controlador: `app/Http/Controllers/WeaponPhotoController.php`

- Carga y reemplazo por tipo de foto.
- Al actualizar o reemplazar, crea el nuevo `files` y asigna `weapon_photos.file_id` **antes** de borrar el archivo anterior (la FK `weapon_photos.file_id → files` usa `cascadeOnDelete`: borrar el `files` viejo primero eliminaba la fila de la foto).
- Al eliminar (`destroy`), borra primero la fila `weapon_photos` y después el archivo.
- Sincroniza renovacion despues de cambios.
- **Autorización por `WeaponPolicy::updatePhotos`**: ADMIN siempre puede; RESPONSABLE Nivel 1 puede subir/reemplazar/eliminar fotos solo en armas donde es responsable activo. La edición de la información del arma (`update`) sigue siendo exclusiva del ADMIN.
- **API JSON sin recargar página** (`WeaponPhotoSlotPayload`): `POST weapons.photos.store`, `PATCH weapons.photos.update`, `DELETE weapons.photos.destroy` y `PATCH weapons.permit.update` devuelven `{ ok, slot }` cuando el cliente envía `Accept: application/json`. El módulo `resources/js/weapon-photo-editor.js` actualiza cada casilla en el DOM (`applySlotToCard`) sin `location.reload()`.
- **Recortar o mover** (ficha, modo edición): modal de acciones → Cropper → **Guardar** vía `PATCH weapons.photos.update`. Mismo orden seguro en servidor; en cliente: JPEG redimensionado (máx. 1920 px), toast verde **«Imagen guardada»**, botón **Guardando…**, errores en modal propio (no `alert` del navegador).
- La actualización de la **foto del permiso** (`WeaponController::updatePermitPhoto`) usa la misma policy `updatePhotos` y el mismo payload JSON de slot.
- **Toggle modo edición** (ficha): interruptor compacto `.sj-toggle--photo-mode` en `resources/views/weapons/partials/photos.blade.php` — **desmarcado** = solo lectura (pista rosa suave, borde/halo rojo tipo neón, texto **Editar**); **marcado** = edición activa (pista verde suave, borde/halo verde neón, texto **Guardar**). Semántica estándar: `checked` ↔ edición activa. Al desmarcar se valida cropper pendiente o subida en curso; al salir de la página con edición activa o cambios sin guardar, modal **Guardar cambios** / **Salir sin guardar** / **Cancelar** (`#weapon-photo-confirm-modal`). Estilos embebidos en el partial; lógica en Vite (`resources/js/weapon-photo-editor.js`, entrada en `vite.config.js` y `vite.hosting.config.js`).
- **Eliminar foto** (solo en modo edición): el enlace **Eliminar** se oculta fuera de edición; el proxy de pegado (`sj-paste-proxy`) queda dentro de `.weapon-photo-surface-wrap` (solo la miniatura) para no tapar el pie de la tarjeta. La confirmación usa el mismo `#weapon-photo-confirm-modal` del sistema (**Eliminar foto** / **¿Eliminar foto?** / **Cancelar** + **Eliminar**), no el diálogo nativo del navegador.
- **Móvil (cámara + galería):** al subir o cambiar una imagen (ficha del arma `resources/views/weapons/partials/photos.blade.php` y formulario crear/editar `form.blade.php`), se muestra un modal **Agregar imagen** con **Tomar foto** (`input` con `capture="environment"`) y **Elegir de galería** (`accept="image/*"` sin `capture`). Tras elegir, el flujo sigue con el editor Cropper y la subida por AJAX o formulario. En escritorio se mantienen arrastrar y pegar. Requiere **HTTPS** en producción para usar la cámara desde el navegador.
- **Editor de imagen en móvil:** el modal **Editar imagen** (`#image_editor_modal`) limita la altura al viewport (`max-h` con `100dvh`), reduce la zona de recorte en pantallas pequeñas (clase `.sj-image-editor-canvas`, ~42dvh) y apila el pie: controles de giro/arriba y fila fija **Cancelar** / **Guardar** (`min-h-11`) con margen para `safe-area-inset-bottom`, para que el botón **Guardar** no quede fuera de pantalla.

Descripciones tecnicas soportadas (`WeaponPhoto::DESCRIPTIONS`):

- `lado_derecho`
- `lado_izquierdo`
- `canon_disparador_marca`
- `serie`
- `impronta`

El **permiso** del arma no es un `WeaponPhoto`: se guarda en `permit_file_id` y cuenta para el **verde** en la exportación XLSX (§5.3.0).

### 5.9.0 Ficha de detalle del arma (`weapons/show`) — layout (diciembre 2026)

Vista: `resources/views/weapons/show.blade.php` y partials en `resources/views/weapons/partials/show/`.

**Encabezado de página**

- Slot `header-compact` en `<x-app-layout>` (`AppLayout::$headerCompact`): padding reducido (`.sj-page-header--compact`, shell `py-2.5`) solo en esta pantalla; código/serie del arma + **Editar** / **Volver al listado**.

**Cuerpo (grid `xl:grid-cols-2`, `items-stretch`)**

Dos columnas solo desde breakpoint **`xl` (≥ 1280px)**. Por debajo, apilado a una columna.

| Columna izquierda | Columna derecha (ADMIN / RESPONSABLE) |
|-------------------|--------------------------------------|
| **Datos del arma** — un solo card (`datos.blade.php`): bloques **Características**, **Permiso** y **Titular** en `dl` de lectura (chips de tipo/estado; sin inputs falsos). La empresa es propietaria; el responsable operativo vive en **Destino**. | **Operación** — un card: **Destino operativo** + **Asignación y custodia** |
| **Notas** — historial; contenedor **altura fija 18rem** + scroll interno | Destino: cliente/responsable actuales en fila; formulario en grid (`sm:grid-cols-2`): cambiar cliente + responsable nuevo; observaciones + **Actualizar destino** en la misma fila |
| **Documentos** — subida + tabla completa (`documents` con `embedded => true`; sin `max-height` que recorte filas en desktop) | Custodia (`assignment_custody`: armerillo / para mantenimiento / armero) + asignación interna (`assignment_internal`) cuando aplica |

**Fotos (ancho completo debajo del grid)**

- Partial `photos` con `compact => true`: cabecera ligera + **7 casillas** (5 técnicas + permiso frente + permiso autenticado). En `md`/`sm` el grid se compacta; en `xl` sigue la fila ancha. CSS: `.sj-weapon-detail-photos` en `app.css`.
- Rutas de imagen: `weapons.photos.show`, `weapons.permit-photo`, `authenticated-permit` — responden 404 solo si no hay archivo o **no existe en disco**; `onerror` en la ficha muestra placeholder «Sin imagen».

**Combobox de asignación (destino operativo + asignación interna + custodia)**

Módulo: `resources/js/assignment-combobox.js` (inicializado desde `app.js` en `[data-assignment-combobox]`).

| Campo | Vista | Búsqueda |
|-------|-------|----------|
| Cliente | `assignment_client` | Nombre del cliente; badge «Actual» en la opción seleccionada |
| Puesto / Trabajador | `assignment_internal` | Nombre/dirección; nombre/cédula/rol (remoto cuando aplica) |
| Armerillo / Armero | `assignment_custody` | Remoto (`armerillos.search`) o lista de proveedores tipo Armero |

Patrón: `<select class="hidden">` conserva IDs para el POST; input `role="combobox"`; panel `role="listbox"`. Evento `assignment-combobox:change` (p. ej. sincronizar responsable en destino). Los botones de custodia solo se muestran si el **responsable del destino** puede operar custodia para ese cliente (nivel 1 o ADMIN **con cartera**); ver §5.4 / `custodyCanOperate`.

**Archivos clave**

- `resources/views/weapons/partials/show/datos.blade.php` (unifica características + permiso + titular)
- `resources/views/weapons/partials/show/notes.blade.php`
- `resources/views/weapons/partials/documents.blade.php` (`$embedded`)
- `resources/views/weapons/partials/photos.blade.php` (`$compact`)
- `resources/views/weapons/partials/assignment_client.blade.php`, `assignment_custody.blade.php`, `assignment_internal.blade.php`
- `resources/js/assignment-combobox.js`
- CSS: `.sj-weapon-detail-facts`, `.sj-weapon-detail-ops`, `.sj-weapon-detail-dl`, `.sj-weapon-detail-notes` en `app.css`

Tras cambios en `app.css` o JS de la ficha, recompilar Vite (`npm run build` local / `npm run build:deploy` hosting).

### 5.9.1 Historial de notas (ficha del arma)

La tarjeta **Notas** en `weapons/show` (`resources/views/weapons/partials/history-panel.blade.php`) muestra un **historial cronológico append-only** (`weapon_histories`), no el texto único de `weapons.notes` como panel principal.

| Componente | Ubicación |
|------------|-----------|
| Tabla | `weapon_histories` — migración `2026_05_19_180000_create_weapon_histories_table.php` |
| Modelo | `App\Models\WeaponHistory` — tipos: `created`, `note`, `update`, `destination`, `internal`, `incident`, `transfer`, `document`, `photos` |
| Servicio | `App\Services\WeaponHistoryService` |
| Relación | `Weapon::histories()` |
| Vista | `history-panel` dentro de `.sj-weapon-detail-notes` — **altura fija 18rem**, scroll vertical en `.sj-weapon-detail-notes__list` cuando el historial supera el alto. **Documentos** debajo sin clip de filas en desktop. |

**Qué genera entradas automáticamente**

- Alta del arma (`recordCreated`) y edición de datos (`recordWeaponUpdate`: resumen de cambios en campos rastreados + texto del textarea **Notas** si tiene contenido).
- Asignación / retiro de **destino operativo** (incluye `reason` del formulario).
- Asignación / retiro de **asignación interna** (observaciones, puesto, trabajador).
- **Novedades** operativas (alta, seguimiento, cierre, reapertura).
- Carga de **documentos** manuales.
- **Transferencias** (solicitud, aceptación, cancelación).
- Aprobación de fotos en **Revista armas** (`recordRevistaPhotosApproved`: fecha, cantidad de fotos, usuario de campo).

Si no hay filas en `weapon_histories` pero sí texto en `weapons.notes` heredado, el panel muestra una **nota heredada**; si no hay nada, el estado vacío con mensaje explicativo.

`WeaponController::show` carga `histories` y `histories.user`. El partial también hace `load` si la relación no venía eager-loaded (evita panel vacío por omisión de carga).

Tests: `tests/Feature/WeaponHistoryTest.php`, `RevistaArmasTest::test_approve_staging_photos_records_weapon_history`.

> La auditoría técnica (`audit_logs`) sigue existiendo; el panel **Notas** de la ficha no la sustituye.

### 5.10 Mapa operativo

Controlador: `app/Http/Controllers/MapController.php`  
Frontend: `resources/js/map.js`

- Vista `/mapa` para ADMIN/RESPONSABLE/AUDITOR.
- Endpoint JSON `/mapa/armas`.
- Solo armas en **inventario operativo** (`operationalInventory`): sin novedad bloqueante (`operationalBlockers`) y sin puesto activo `armerillo_para_mantenimiento` o `armero`. **Armerillo** (`armerillo`) sí es operativo.
- Coordenadas priorizadas por:
  1. Puesto activo.
  2. Cliente del trabajador activo.
  3. Cliente activo.
- Un marcador por ubicación. Si hay varias armas en el mismo punto, el globo muestra la cantidad y la lista.
- Buscador por serie/cliente.
- Icono personalizado:
  - `public/images/map/Icono_Ubicacion.png`

### 5.11 Geocoding y reverse geocoding

Lo hace el navegador con Google Maps (`resources/js/location-picker.js` y `resources/js/google-maps.js`).

- Al escribir dirección, municipio y departamento, el formulario guarda latitud y longitud.
- El selector del mapa busca en Colombia, marca el punto y completa dirección, barrio, municipio y departamento.
- Si Google no reconoce la dirección, se puede guardar sin coordenadas o elegir el punto en el mapa.
- La clave se configura en `GOOGLE_MAPS_API_KEY`.

### 5.12 Carteras de responsables

Controlador: `app/Http/Controllers/ResponsiblePortfolioController.php`

- ADMIN asigna clientes a responsables (`user_clients`).
- Impide quitar cliente si hay armas activas con ese responsable.
- Transferencia de cartera entre responsables.
- Al transferir cartera:
  - mueve pivote cartera.
  - actualiza `responsible_user_id` en asignaciones activas.

### 5.13 Reportes y alertas

Controlador: `app/Http/Controllers/ReportController.php` (auditoría: etiquetas de entidad/acción en `resources/lang/es/audit.php`)  
Controlador: `app/Http/Controllers/AlertsController.php`

Reportes:

- Armas por cliente.
- Armas sin destino.
- Historial por arma (asignaciones + documentos).
- Auditoria filtrable por rango (30/90 dias) y modulo.
- **Novedades operativas** (`WeaponIncidentReportController`, `WeaponIncidentReportService`, `WeaponIncidentController`, `WeaponIncidentService`): solo `incident_types.is_reportable` (hurtada, perdida, incautada, dar de baja). Los tipos legados en mantenimiento/armerillo permanecen en historial de la ficha pero no entran en KPIs, gráficos ni alta nueva.
  - **UI**: viewport PC (toolbar / tabla ~60% / gráficos ~40%); caso AJAX (`reports.weapon-incidents.case`); ficha con pastillas de estado, columna izquierda **Actividad | Documentos** (50/50 + scroll) y **Acción del caso** (Seguimiento | Cierre).
  - **Alta**: un campo **Nota**; el listado deriva `observation` como resumen. Soportes `attachments[]` (PDF/Word/imagen, **máx. 50 MB** c/u, hasta 10).
  - **Adjuntos**: se normalizan una sola vez (sin duplicar el mismo archivo en seguimiento/cierre). El reporte inicial reutiliza la URL de preview del incidente; Documentos no lista dos veces el adjunto del reporte.
  - **Preview**: modal centrado (`#incident-preview-modal`); si falla la carga, mensaje en UI (no HTML 404 en el iframe).
  - **Assets**: `resources/js/reports-incidents.js`, `reports-incidents-charts.js`, estilos `.ni-*` en `app.css`. Tras cambios JS/CSS: `npm run build` / `npm run build:deploy`.
  - **Ayuda**: `resources/views/reports/weapon-incidents/partials/help.blade.php`.
- **Custodia y taller** (`WeaponCustodyReportController`, `WeaponCustodyReportService`, `/reports/weapon-custody`): KPIs y tabla por `custody_role` (armerillo, para mantenimiento, armero).
- **Novedades — tipos no reportables:** `en_mantenimiento`, `para_mantenimiento`, `en_armerillo` permanecen en BD y en historial (`weapon_histories` / expediente); no se pueden crear por HTTP; el gráfico de incidencias del dashboard solo cuenta tipos reportables.
- Ver **§5.3.1** para rutas `weapons.custody.*` y reglas operativas.

Alertas:

- Rutas: `GET alerts/documents`, `POST alerts/documents/preview`, `POST alerts/documents/download` (`alerts.documents*`).
- Soporte: `app/Support/AlertDocumentPeriod.php` (validación `months[]`, filtro OR por `valid_until`, etiqueta de períodos y nombre de archivo).
- Vista general por tarjetas (conteo de **armas revalidables** únicas; excluye hurtada, perdida, dar de baja e **incautación definitiva**; **incautada en trámite sí cuenta**):
  - Documentos vencidos
  - Documentos por vencer
  - Armas sin alertas
- Filtro por uno o varios meses calendario (pueden ser de años distintos):
  - botón **Meses** abre un panel con navegación de **año** y **12 checkboxes** (Ene–Dic); **Limpiar** quita la selección; **Filtrar** aplica (`months[]=YYYY-MM` en query)
  - compatibilidad con URL antigua `?month=YYYY-MM` (se normaliza a `months[]`)
  - sin meses seleccionados: muestra todo el sistema
  - con meses seleccionados: documentos de revalidación cuyo `valid_until` cae en **cualquiera** de esos meses
- Nombre de archivo al descargar o previsualizar (solo nombre; el contenido del Word/PDF no incluye el filtro):
  - formato: `Revalidacion_{mes_español}_{año}.docx` / `.pdf` (ej. `Revalidacion_mayo_2025.docx`)
  - un mes en filtro: ese mes
  - varios meses: el período **más cercano a la fecha actual** (empate: el más reciente)
  - sin filtro: mes y año actuales
- Cada tarjeta abre un modal con detalle seleccionable.
- El detalle permite:
  - buscar en todas las columnas,
  - seleccionar armas individuales,
  - seleccionar todo lo visible,
  - ver la relacion consolidada en PDF antes de descargar,
  - descargar la relacion filtrada en `.docx`.
- Cada modal (vencidos, por vencer y sin alertas) incluye:
  - un contador dinamico `N armas en la lista` que reacciona a la busqueda y a los filtros,
  - un toggle `Excluir armas no revalidables` que oculta hurtada / perdida / baja / incautación definitiva y las retira de la seleccion, vista previa y descarga (misma regla que el KPI del dashboard).
  - **Filtros por columna (estilo Excel)** en el encabezado de la tabla (Cliente, Tipo, Serie, Vence, Estado, Observación): botón ▼ por columna, lista con checkboxes (multi-selección), buscador interno, **Seleccionar todo** / **Limpiar** y **Aplicar**; icono activo cuando hay filtro; botón **Limpiar filtros de columna** en la barra del modal; listas en **cascada** (al filtrar una columna, las demás solo muestran valores compatibles). Se combinan en AND con la búsqueda global y el toggle de no revalidables.
  - JS: `resources/js/alerts-documents-modal.js` (carga diferida desde `app.js` solo en `[data-alerts-page]`); vista parcial `resources/views/alerts/partials/modal-table-head.blade.php`; filas con `data-col-*` por columna.
  - Textos de UI en `resources/lang/es/alerts.php` (evita cadenas sueltas en Blade con riesgo de encoding).
  - Tras cambios en JS/CSS de alertas: `npm run build` (local) o `npm run build:deploy` (hosting) y subir `build_hosting/build/` → `public/build/`.
- La ventana de alerta preventiva opera sobre 120 dias.

### 5.14 Revista armas (fotos en campo)

El campo usa una cuenta `users.account_kind = field`. El staff solo revisa.

| Actor | Requisito | Rutas |
|--------|-----------|--------|
| **Staff** | `ADMIN` o `RESPONSABLE` nivel 1 con Revista | `/revista-armas` |
| **Campo** | Cuenta activa y día del mes entre `field_day_start` y `field_day_end` (por defecto 1–5) | `/revista-armas/ingreso`, `/revista-armas/mis-armas` |

- Alta en **Usuarios**: correo, zona, `field_owner_id`, uso compartido (`field_user_responsibles`) y ventana de días. Sesión de campo: `revista_field_user_id`.
- **Enviar a campo** asigna armas en `field_user_weapons`. La búsqueda lista cliente, puesto o trabajador, tipo, serie y marca.
- El staff no incluye el kit de cámara. **Actualizar** promueve el staging a `weapon_photos`. **Rechazar** borra el staging de ese usuario y arma.
- El campo toma cinco fotos: `lado_derecho`, `lado_izquierdo`, `canon_disparador_marca`, `serie`, `impronta` (`WeaponPhoto::DESCRIPTIONS`). La cámara vive solo en la vista de campo.
- Migración: `2026_11_06_120000_field_users_for_revista.php`. Tests: `tests/Feature/RevistaArmasTest.php`.

**Programador, entrega, aceptación e informes** (migración `2026_12_07_000001_revista_programador_entregas_informes.php`, tests `RevistaWorkflowTest`):

- **Programador** (botones Frecuencia y Calendario en Usuarios; modal con frecuencia mensual o cada N meses, rango de días y calendario para el primer día de inicio; `users.field_period_months` 1–12, `field_period_start` = fecha exacta de inicio, antes de la cual el campo no puede subir fotos): el campo solo sube fotos en los meses que le tocan (`App\Support\FieldAccessSchedule`) y dentro del rango de días.
- **Listado** `/revista-armas`: búsqueda, filtros (estado, usuario de campo, impronta), Excel FO-OP-03 vacío o con datos (selección o filtro) y aceptación masiva.
- **Revistas recibidas** `/revista-armas/entrega`: staff sube el PDF de la revista por usuario de campo y periodo (`revista_deliveries`) y ve la lista de chequeo. El periodo lo marca el programador de cada usuario (no siempre es mensual). El PDF **no** marca la impronta.
- **Impronta**: la columna se marca solo al aceptar la foto de impronta del campo (`WeaponPhotoStagingService::approve`); ya no hay marcado manual.
- **Impronta vigente** (`weapons.imprint_valid_until`): al aceptar, la impronta vale hasta el último mes del ciclo del programador (`FieldAccessSchedule::cycleEndMonth`), no solo el mes de aceptación.
- **Aviso de habilitación** (migración `2026_12_08_000001_revista_avisos_y_vigencia_impronta.php`): `RevistaAccessNotifier` envía `RevistaWindowMail` al responsable de los clientes (y al responsable a cargo) y al usuario de campo, con usuario, contraseña y rango de fechas. Se dispara con `php artisan revista:notify-windows` (programado a diario 06:00 en `Kernel`; requiere `* * * * * php artisan schedule:run`), con respaldo diario al abrir Revista armas, y se reenvía al ampliar el rango en Usuarios. La contraseña del usuario de campo se guarda cifrada (`users.field_access_secret`).
- **Responsable de campo**: puede ser un usuario activo de plataforma con rol Responsable o Administrador.
- **Ayuda lateral**: componente `x-side-help`, botón **Ayuda** en el borde derecho, a toda la altura de la pantalla. Cubre ficha y listado de armas, Revista armas y el resto de módulos compactos.
- **Informes** `/revista-armas/informes`: al aceptar se genera (`RevistaReportService`) un PDF y un Word con membrete, puesto, trabajador y cinco fotos en fila, cuatro armas por hoja (`revista_reports`).
- **Membrete** (`App\Services\Documents\LetterheadBranding`): copia el .docx de la empresa respetando primera página distinta; si falla, usa las imágenes del membrete y, como último recurso, un membrete de texto. Las imágenes no soportadas (SVG/WebP corruptos) se normalizan o se sustituyen por un recuadro vacío (`DocumentImageNormalizer`) en lugar de provocar un error 500.

### 5.14.1 Armerillo en la instalación

En la ficha de la sede, **Agregar armerillo** crea un puesto `custody_role = armerillo` de esa instalación. Se dibuja como caja fuerte: la puerta abre con la chapa o la manija y los compartimentos son listas para asignar, para mantenimiento, munición y proveedores. **Editar** y **Archivar** quedan a la derecha. No cuenta como puesto de campo. Al archivar con material, se reubica a otro armerillo visible según el rol (`ArmerilloArchiveGuard`). La caja, los estantes y el modal de munición usan los tokens del tema claro u oscuro (`--sj-field-bg`, `--sj-ui-surface-border`, `--sj-ink`); el dibujo SVG se repinta al cambiar `data-theme`.

**Munición** (`ammunition_stocks`: marca, calibre, lote opcional y cantidad). **Crear** y **Dar de baja** escriben `ammunition_movements` y el historial de la instalación (`InstallationAudit` / `installation_post_movement`: «Entró/Salió munición en …»). Al asignar un arma, el modal descuenta líneas (`weapon_ammunition_lines`); el calibre debe coincidir (espacios normalizados, p. ej. `9 MM` ≡ `9MM`). Al enviar el arma a un armerillo, esas líneas vuelven al stock de esa caja.

**Proveedores de caja** (`provider_stocks`: marca + tipo de arma + cantidad; servicio `ProviderStockService`). **Crear** y **Dar de baja** en el armerillo, la asignación interna (`weapon_provider_lines`), las transferencias entre cajas y los movimientos al reubicar/aceptar escriben el mismo historial de la instalación («Entró/Salió proveedores en …»). El conteo en la asignación (`provider_count`) refleja la suma tipada activa.

Las marcas del catálogo se usan para armas y para proveedores de caja; los calibres, para armas y munición. `ResolvesCatalogName` normaliza nombres al resolver.

**Proveedores (módulo Plataforma)** (`SupplierController`): armeros y otros. Solo el tipo armero asignado al responsable sale en **Enviar a armero**. La descripción es obligatoria. El historial (`supplier_movements`) es del taller/proveedor, distinto del stock tipado del armerillo. Eliminar está bloqueado si ya hay movimientos o armas asignadas.

Migraciones: `2026_11_07_090000_ammunition_stock_and_suppliers.php`, `2026_12_06_*` (transfer ammunition, provider stocks, for_maintenance). Tests: `AmmunitionAndSupplierTest`, `SharedCatalogAndProviderStockTest`, `WeaponTransferAmmunitionTest`, `WeaponMaintenanceCustodyTest`, `ArmerilloArchiveAndCentralTest`, `WeaponCustodyTest`.

### 5.15 Dashboard operativo

Controlador: `app/Http/Controllers/DashboardController.php`  
Servicio: `app/Services/DashboardMetricsService.php`

El dashboard principal ya no es una pantalla de accesos rapidos. Ahora muestra informacion real del sistema:

- **Fila de KPIs** (una banda; scroll horizontal bajo 1280px, 6 columnas desde 1280px; estilos `.sj-dashboard-kpis--row-six`):
  - **Total**: inventario visible para el rol.
  - **No operativas**: armas fuera del inventario — hurtada, perdida, **incautación definitiva** o dar de baja (`Weapon::outsideInventory()` / `isExcludedFromRevalidationDocuments()`). Enlace al listado con `inventory_scope=non_operational`.
  - **En inventario**: total − no operativas (la **incautación en trámite** cuenta aquí). Enlace al listado con `inventory_scope=operational` (etiqueta UI **Operativas**).
  - **Incautadas**: armas con novedad **Incautada** abierta o en proceso (en trámite).
  - **Vencidos** / **Por vencer**: documentos de revalidación (`is_renewal`), solo armas revalidables; por vencer incluye preventiva + próximo a vencer (ventana 120 días).
  - Cada tarjeta enlaza al módulo correspondiente (armas, reporte de novedades, alertas) cuando el rol lo permite.
- **Meta** en cabecera (chips): clientes, puestos, trabajadores, **transferencias pendientes**.
- Graficos operativos:
  - armas por responsable
  - estado documental
  - renovaciones por mes
  - incidencias activas
  - estados del flujo de transferencias
  - distribucion interna (Solo puesto / Solo trabajador / Puesto y trabajador / Sin asignacion interna; conteos mutuamente excluyentes)

Comportamiento relevante:
- El dashboard se refresca automaticamente sin recargar la pagina.
- Eventos de dominio (armas, asignaciones, transferencias, documentos, novedades) se emiten via Laravel Reverb y el frontend escucha con Laravel Echo para sincronizar vistas sin recargar.
- Grafico **Incidencias activas** (dashboard): solo tipos con `incident_types.is_reportable` (excluye mantenimiento, para mantenimiento y en armerillo).
- El grafico **`Renovaciones por mes`** (panel Planeacion):
  - cuenta solo documentos de **armas revalidables** (excluye hurtada, perdida, dar de baja e **incautacion definitiva**; **incautada en tramite** si entra, en segmento aparte),
  - agrupa por mes de `valid_until` del documento de revalidacion (`is_renewal`),
  - **barras apiladas** por estado de alerta **a la fecha de consulta** (`WeaponDocumentAlert`, misma logica que el donut **Riesgo documental**):
    - **Vigente** (>120 dias) — verde
    - **Preventiva** (91–120 dias) — ambar
    - **Por vencer** (1–90 dias) — naranja
    - **Vencido** — rojo
  - segmento adicional **Incautacion en tramite** (granate): armas con incautacion abierta o en proceso (unica novedad bloqueante que sigue en planeacion); prioriza sobre el estado de alerta del documento,
  - altura de cada mes proporcional al total del mes frente al mes maximo del anio (sin pisos minimos que distorsionen meses pequenos),
  - etiqueta **dentro** del segmento si hay espacio; **pildora encima** si el segmento o el mes es muy bajo,
  - base gris del stack y linea de apoyo bajo cada columna (estilo columna),
  - colores aplicados por clase CSS y respaldo inline en `dashboard.js` (`renewalBarStyle`); compatibilidad con respuestas cacheadas que aun traigan `sin_novedad` (se suma a **vigente**),
  - filtra por anio; por defecto el anio actual si existe en los datos; el selector solo lista anios con documentos,
  - servicio: `DashboardMetricsService`; vista `dashboard.blade.php` + `resources/js/dashboard.js` + estilos en `resources/css/app.css` (`.sj-panel--renewal-chart`).
  - Tras cambios en JS/CSS: `npm run build` (local) o `npm run build:deploy` (hosting) y subir `build_hosting/build/` → `public/build/`.
- El alcance de los datos respeta el rol del usuario:
  - `ADMIN` y `AUDITOR` ven alcance global.
  - `RESPONSABLE` ve solo su operacion.

### 5.16 Formatos operativos

Controlador: `app/Http/Controllers/FormatController.php`  
Servicios: `app/Services/Formats/MonthlyWeaponReviewQueryService.php`, `MonthlyWeaponReviewRowMapper.php`, `MonthlyWeaponReviewSpreadsheetExporter.php`

Vista: `resources/views/formats/index.blade.php` — grid de tarjetas (1 col móvil, 2 en `md`, 4 en `xl`); header solo con título (sin subtítulo ni acciones sueltas).

**Revista mensual de armamento (FO-OP-03)**

Plantilla oficial: `resources/templates/Revista_mensual_armamento.xlsx`. El exportador **copia la plantilla** y solo rellena mes (`Q2`), paginación (`Q4`) y filas de datos (`A7:Q26`, 20 por hoja). Dependencia: `phpoffice/phpspreadsheet` (instalar con `composer install` usando **PHP 8.2+**).

Acceso: **ADMIN**, **RESPONSABLE** y **AUDITOR** (`WeaponPolicy::viewAny`).

- **Descargar vacío**: plantilla con encabezado oficial, 20 filas numeradas y pie de diligenciamiento.
- **Con relación de armas**: modal con tabla paginada (Cliente, Puesto, Responsable, Serie), filtros tipo Excel en encabezados (`col[cliente][]`, etc.), búsqueda general, inventario, destino y vencimiento. Checkbox por fila; **Seleccionar visibles** / **Limpiar selección**. Solo se exportan las armas marcadas (`weapon_ids[]`). Pie fijo con paginación y **Generar Excel**; solo el cuerpo de la tabla hace scroll (`x-modal` con `:bodyScroll="false"`).
- Descarga con nombre **`FO-OP-03 Revista mensual de armamento.xlsx`** (vacío o con armas).
- En el Excel, columnas **Responsable** (`D`) y **Cédula** (`E`) corresponden al **trabajador portador** (`activeWorkerAssignment`); si el arma está solo en **puesto**, esas columnas quedan vacías. La columna **Puesto** (`B`) usa `activePostAssignment`. El modal de selección sigue mostrando el responsable de cartera para filtrar.
- Cada hoja Excel = **1 formulario carta horizontal** con **20 filas fijas**; si hay más armas seleccionadas, se agregan hojas adicionales (`Página X de Y`).
- Vista previa JSON (`POST`): `formatos.revista-mensual.vista-previa` (`count`, `pages`, `rows_per_page`).

**Carga masiva de chalecos (plantilla Excel)**

- Tarjeta en `/formatos` y botón **Descargar formato** en `/subir-chalecos` (header).
- Ruta: `GET /subir-chalecos/plantilla` → `vest-imports.templates.vest`.
- Servicio: `App\Services\Imports\VestImportTemplateExporter` — copia `resources/templates/Chalecos.xlsx` y agrega hoja **`Instructivo`** vía `SimpleSpreadsheetExporter::appendInstructionSheet()` (sin PhpSpreadsheet).
- Acceso: `VestPolicy::import` (ADMIN y RESPONSABLE N1).
- Archivo descargado: `formato-carga-chalecos.xlsx`.
- Columna **Cargo** del Excel debe coincidir con los roles de `Worker::roleLabels()` (Escolta, Supervisor, Guarda, Motorizado, Guarda de infraestructura); el import valida contra `VestImportProcessor::WORKER_ROLE_MAP`.

Tests: `tests/Unit/MonthlyWeaponReviewRowMapperTest.php`, `MonthlyWeaponReviewSpreadsheetExporterTest.php`, `MonthlyWeaponReviewQueryServiceTest.php`, `tests/Feature/FormatControllerTest.php`, `ImportTemplateExporterTest` (plantilla chalecos), `VestImportValidationTest` (descarga plantilla).

> 🧩 **Despliegue:** revista mensual requiere `composer install` (PhpSpreadsheet). La plantilla de chalecos no. La vista Formatos no requiere `npm run build` salvo cambios en assets.

Rutas:

- `formatos.index` (`GET /formatos`)
- `formatos.revista-mensual.vacio`
- `formatos.revista-mensual.armas` (`GET`, tabla paginada JSON)
- `formatos.revista-mensual.column-options` (`GET`, opciones cascada por columna)
- `formatos.revista-mensual.vista-previa` (`POST`)
- `formatos.revista-mensual.descargar` (`POST`, requiere `weapon_ids[]`)
- `vest-imports.templates.vest` (`GET /subir-chalecos/plantilla`, plantilla Excel chalecos)

### 5.17 Módulo Chalecos

Módulo de inventario de **chalecos balísticos**, diseñado en paralelo a armas (no mezcla datos en `weapons`). En el shell: módulo **Dotación** → pestaña **Chalecos**. La pestaña **Cargas masivas** (Plataforma) lleva a `/subir-chalecos` cuando el usuario no es ADMIN pero sí puede importar chalecos.

#### Acceso y políticas

| Acción | ADMIN | ALMACEN | RESPONSABLE N1 | RESPONSABLE N2 | AUDITOR |
|--------|-------|---------|----------------|----------------|---------|
| Ver listado / ficha | ✅ | ✅ (global) | ✅ (cartera) | ✅ (cartera) | ✅ |
| Crear / editar chaleco | ✅ | ✅ (global) | ✅ (cartera) | ❌ | ❌ |
| Subir / reemplazar fotos | ✅ | ✅ (global) | ✅ (cartera) | ❌ | ❌ |
| Import masivo Excel | ✅ | ✅ | ✅ | ❌ | ❌ |
| Eliminar chaleco | ❌ | ❌ | ❌ | ❌ | ❌ |
| Resto del sistema | ✅ | ❌ (solo Chalecos + perfil) | según cartera | según cartera | consulta |

Política: `app/Policies/VestPolicy.php`. Alcance por cartera vía `Vest::scopeForUserPortfolio()` y `user_clients` (ADMIN, AUDITOR y **ALMACEN** ven inventario global en Chalecos). Middleware de aislamiento: `app/Http/Middleware/RestrictAlmacenToVestModule.php` (grupo `web`).

#### Rutas principales

| Ruta | Nombre | Descripción |
|------|--------|-------------|
| `GET /vests` | `vests.index` | Listado, filtros y KPIs |
| `GET /vests/form-options` | `vests.form-options` | JSON trabajadores/puestos por `client_id` (formulario) |
| `GET /vests/create` | `vests.create` | Alta manual |
| `POST /vests` | `vests.store` | Guardar chaleco |
| `GET /vests/{vest}` | `vests.show` | Ficha de detalle |
| `GET /vests/{vest}/edit` | `vests.edit` | Edición |
| `PUT/PATCH /vests/{vest}` | `vests.update` | Actualizar |
| `POST /vests/{vest}/photos` | `vests.photos.store` | Subir o reemplazar foto por slot |
| `PATCH /vests/{vest}/photos/{photo}` | `vests.photos.update` | Reemplazo vía API (JSON) |
| `DELETE /vests/{vest}/photos/{photo}` | `vests.photos.destroy` | Eliminar foto |
| `GET /subir-chalecos` | `vest-imports.index` | Centro de cargas (historial) |
| `GET /subir-chalecos/plantilla` | `vest-imports.templates.vest` | Descargar plantilla Excel (`Chalecos.xlsx` + `Instructivo`) |
| `POST /subir-chalecos/preview` | `vest-imports.preview` | Validar Excel y crear lote `draft` |
| `GET /subir-chalecos/{batch}` | `vest-imports.show` | Detalle / preview del lote |
| `POST /subir-chalecos/{batch}/execute/start` | `vest-imports.start` | Iniciar ejecución (JSON) |
| `POST /subir-chalecos/{batch}/execute/process` | `vest-imports.process` | Procesar chunk (JSON) |
| `GET /subir-chalecos/{batch}/execute/status` | `vest-imports.status` | Estado de progreso (JSON) |
| `POST /subir-chalecos/{batch}/execute` | `vest-imports.execute` | Ejecutar lote (formulario clásico) |
| `POST /subir-chalecos/{batch}/discard` | `vest-imports.discard` | Cancelar borrador |

Controladores: `VestController`, `VestPhotoController`, `VestImportController`.  
Servicios: `VestQueryService`, `VestPhotoService`, `Imports\VestImportProcessor` (inyectado en `WeaponImportService`), `Imports\VestImportTemplateExporter`.  
Soporte: `App\Support\VestAlert`, `App\Support\VestPhotoSlotPayload`, `App\Support\SimpleSpreadsheetExporter` (hoja `Instructivo` en plantilla).

#### Modelo de datos

Tablas (migraciones `2026_07_03_000001` … `000003`):

- **`vests`**: `client_id`, `worker_id`, `post_id`, `serial_number` (**único**), `brand`, `batch`, `size`, `manufactured_at`, `expires_at`, `device_responsible`, `notes`.
- **`vest_photos`**: `vest_id`, `file_id`, `description` (único por chaleco y slot).
- **`weapon_import_rows.vest_id`**: trazabilidad fila ↔ chaleco en lotes `type = vest`.

Modelos: `App\Models\Vest`, `App\Models\VestPhoto`.  
Evento broadcast: `App\Events\VestChanged` → canal `vests.updates`.

#### Listado e indicadores (KPIs)

Vista: `resources/views/vests/index.blade.php`.  
Servicio: `VestQueryService::kpiCards()` (conteo + hint) y `App\Support\VestAlert` (estado por fila).

Tarjetas clicables filtran la tabla con `?alert=`. Cada tarjeta muestra el **conteo** y un **hint** contextual (p. ej. «Faltan X días para vencer» en críticos/preventivos, «Vencidos hace X días» en vencidos). La barra de acento superior usa `border-top` integrado al borde de la tarjeta (clases `.sj-ui-kpi--{blue,green,amber,orange,red,slate}`).

| Clave | Significado | Regla (días hasta `expires_at`) | Hint (resumen) |
|-------|-------------|----------------------------------|----------------|
| `all` | Todos | Sin filtro de alerta | Inventario total |
| `vigent` | Vigentes | > 365 | Más de 1 año para vencer |
| `preventive` | Preventivos | 180 – 365 | Faltan X días (el más próximo) o «Entre 6 y 12 meses» si vacío |
| `critical` | Críticos | 0 – 179 | Faltan X días (el más urgente) |
| `expired` | Vencidos | < 0 | Vencidos hace X días (el más reciente) |
| `unassigned` | Sin asignar | Sin `worker_id` | Sin trabajador asignado / Todos asignados |

**Semaforización en tabla** (`VestAlert::forVest()`): fondos `bg-*-200` alineados a las tarjetas KPI (misma familia de color que armas en alertas documentales):

| Estado | Fila | Tarjeta KPI |
|--------|------|-------------|
| Vigente | `bg-green-200` | Verde |
| Preventivo | `bg-amber-200` | Ámbar |
| Crítico | `bg-orange-200` | Naranja |
| Vencido | `bg-red-200` | Rojo |
| Sin fecha | `bg-slate-200` | Neutro |

Filtros adicionales: búsqueda (`q`), cliente, puesto, marca, asignación.

#### Kit UI (`sj-ui-*`) — sistema global

Estilos reutilizables en `resources/css/app.css` (variables `--sj-ui-*`: fondo translúcido, borde y glow tipo neón alineado a tablas/KPIs). Referencia de implementación: módulo **Chalecos**; extendido al resto de módulos operativos (julio 2026).

| Clase / patrón | Uso |
|----------------|-----|
| `.sj-section-header` + `__main` / `__title` / `__subtitle` / `__actions` | Encabezado de página (barra azul izquierda) |
| `.sj-page-shell` / `.sj-page-shell--wide` | Contenedor principal (max 1440px / 1680px) |
| `.sj-ui-card` | Paneles y cards de contenido |
| `.sj-ui-card--link` | Cards clicables (reportes, historial de lotes) |
| `.sj-ui-card--dashed` | Empty state |
| `.sj-ui-kpi` + `.sj-ui-kpi--{blue,green,amber,orange,red,slate}` | KPIs clicables (barra `border-top` 3px + número/hint) — listado chalecos, alertas documentales |
| `.sj-kpi-card` + tonos `--{slate,blue,amber,...}` | KPIs del **dashboard** (misma semántica visual que `.sj-ui-kpi`) |
| `.sj-ui-filter-bar` + `.sj-ui-field` | Barra de filtros (label uppercase + control 2.5rem) |
| `.sj-ui-btn` + `--ghost` / `--primary` / `--sm` / `--xs` / `--block` / `--danger` | Botones; también en `<x-primary-button>`, `<x-secondary-button>`, `<x-danger-button>` |
| `.sj-ui-link` + `--muted` / `--warn` / `--success` / `--danger` | Acciones en celdas de tabla (editar, archivar, historial) |
| `.sj-panel` | Paneles del dashboard (superficie alineada al kit) |
| `.sj-weapon-detail-section.sj-ui-card` | Secciones de la ficha de arma |

**Módulos con kit UI aplicado (no exhaustivo):** Chalecos (`vests/*`, `vest-imports/*`), armas (`weapons/index|create|edit|show`), clientes/puestos/trabajadores/usuarios (CRUD + listados), transferencias, carteras, mapa, formatos, reportes y alertas, cargas masivas (`weapon-imports/*`), revista armas, auth guest (login, contraseña obligatoria), perfil.

Tras modificar `app.css` o vistas con clases nuevas: compilar frontend (ver abajo).

#### Compilación frontend (kit UI / assets Vite)

En Laragon (Windows), desde la raíz del proyecto:

```bash
C:\laragon\bin\nodejs\node-v18\npm.cmd run build
```

Equivalente si `npm` está en PATH:

```bash
npm run build
```

Salida: `public/build/` (CSS principal `app-*.css`). Refrescar el navegador con **Ctrl+F5** tras compilar.

Para hosting compartido: `npm run build:deploy` y subir `build_hosting/build/` → `public/build/` (ver §4 y §16).

#### Ficha y formulario

- **Show** (`vests/show`): dos tarjetas a **igual altura** (`lg:items-stretch`) — **Datos del chaleco** (6 campos en grid 2×3) y **Asignación** (cliente ancho completo; trabajador/cédula y puesto/responsable en 2 columnas); badge de alerta en header; **responsable dispositivo** vía `Vest::displayDeviceResponsible()` (columna guardada o responsable del cliente en cartera); partial de fotos pro debajo.
- **Create** (`vests/create`): formulario plano en `vests/partials/form.blade.php` (`sj-ui-field`, `x-input-error`); **comboboxes** buscables (`assignment-combobox.js`) para cliente, trabajador y puesto; al cambiar cliente → `GET vests.form-options` recarga trabajador/puesto; **responsable dispositivo** solo lectura (responsable N1: nombre del usuario; ADMIN: derivado del cliente; modal si el cliente no tiene responsable); sección **Fotografías** opcional en `vests/partials/form-photos.blade.php` (4 slots, clic/arrastrar/pegar, preview local, `multipart` en el mismo `POST`); JS: `resources/js/vest-form.js`, `resources/js/vest-form-photos.js`.
- **Edit** (`vests/edit`): mismo formulario de datos; **debajo**, card separada con editor pro de fotos (`vests/partials/photos` + `weapon-photo-editor.js` scoped por `[data-photo-slot-editor]`).
- Validación: `serial_number` obligatorio y **único**; `client_id` en cartera (responsable N1); trabajador/puesto deben pertenecer al cliente; `device_responsible` resuelto en servidor (no editable manualmente por ADMIN).

#### Fotos

Servicio: `App\Services\VestPhotoService` (alta/reemplazo transaccional compartido por formulario de creación y API).  
Payload JSON: `App\Support\VestPhotoSlotPayload` → `{ ok, slot }` para actualizar la UI sin recarga.

Controlador: `VestPhotoController` (mismo patrón seguro que armas: asignar nuevo `file_id` antes de borrar el archivo anterior).  
Editor frontend: reutiliza `resources/js/weapon-photo-editor.js` (inicializa también `[data-photo-slot-editor]`); modales compartidos en `resources/views/partials/photo-slot-editor-assets.blade.php`.

| Contexto | UX |
|----------|-----|
| **Crear** | 4 pickers embebidos en el form (`photos[]` indexados por orden de `VestPhoto::DESCRIPTIONS`); preview local; persistencia en `VestController::store` vía `VestPhotoService::storeIndexedPhotos`. |
| **Editar / ficha** | Toggle **Editar**; clic / arrastrar / pegar por slot; modal cámara o galería; **Cropper** (recortar, girar); subida/borrado vía `fetch` + JSON; contador `x/4` en vivo. |

Slots fijos (`VestPhoto::DESCRIPTIONS`):

| `description` | Etiqueta UI |
|---------------|-------------|
| `vista_completa_1` | Vista completa 1 |
| `vista_completa_2` | Vista completa 2 |
| `placa_serie_1` | Placa / serie 1 |
| `placa_serie_2` | Placa / serie 2 |

Almacenamiento: `storage/app/public/vests/{vest_id}/photos/` (disco `public`).

Rutas API de fotos (con `Accept: application/json`): `POST vests.photos.store`, `PATCH vests.photos.update`, `DELETE vests.photos.destroy`.

#### Import masivo (`/subir-chalecos`)

Procesador: `app/Services/Imports/VestImportProcessor.php`.  
Reutiliza el flujo de lotes de armas (`WeaponImportService`: preview, chunks, estados `draft` / `processing` / `executed` / `failed`).

**Roles**

- **ADMIN**: columna **Cliente** (o **Razón social**) **obligatoria** en cada fila.
- **RESPONSABLE N1**: columna Cliente **opcional**; el cliente se infiere de la cartera del usuario cuando falta.

**Columnas soportadas** (con alias en español; el Excel puede usar nombres alternativos):

| Campo interno | Encabezados / alias habituales |
|---------------|--------------------------------|
| `worker_document` | Cédula del empleado |
| `worker_name` | Nombres y apellidos |
| `worker_role` | Cargo |
| `client_name` | Cliente, Regional |
| `client_legal_name` | Razón social, Razón social cliente |
| `department` | Departamento |
| `city` | Ciudad |
| `post_name` | Puesto, Centro de costos |
| `brand` | Marca, Marca chaleco |
| `batch` | Lote |
| `serial_number` | No. serie o código, Serie (**obligatorio**) |
| `manufactured_at` | Fecha de fabricación |
| `expires_at` | Fecha de vencimiento, Vence |
| `size` | Talla |
| `device_responsible` | Responsable dispositivo |

**Comportamiento por fila**

- Llave principal: `serial_number`.
- Si la serie no existe → `create`; si existe y hay cambios → `update`; si no hay diferencias → `no_change`.
- **Preview** valida cliente, puesto y trabajador antes de ejecutar (el usuario que sube el archivo se usa para cartera y reglas por rol).
- **Cliente**: debe existir en el sistema (coincidencia exacta por nombre). ADMIN: obligatorio en cada fila. RESPONSABLE N1: obligatorio salvo inferencia por cartera única o cédula de trabajador en cartera. Nunca se crea cliente → si no coincide → `error`.
- **Puesto**: si viene en el Excel, debe existir para ese cliente (activo). **No se crea al ejecutar** — debe darse de alta antes en Puestos → si no existe → `error`.
- **Trabajador**: se valida por **cédula**. Si existe en el mismo cliente → se asigna el chaleco sin modificar datos del trabajador ni asignaciones de armamento. Si la cédula pertenece a **otro cliente** → `error`. Si no existe → se puede crear al ejecutar con nombre + cargo válidos.
- Duplicados de serie en el mismo archivo → `error` (bloquea ejecución del lote si hay al menos una fila en error).

**Mensajes de error frecuentes en preview**

| Situación | Mensaje (resumen) |
|-----------|-------------------|
| Cliente vacío (ADMIN) | El cliente es obligatorio en cada fila. |
| Cliente no registrado | Cliente no encontrado: {nombre}. |
| Cliente fuera de cartera (RESPONSABLE) | El cliente no pertenece a su cartera. |
| Puesto inexistente | Puesto no encontrado para el cliente. Debe crearlo antes en el sistema. |
| Cédula en otro cliente | La cédula pertenece a otro cliente ({nombre}). |
| Trabajador nuevo sin datos | Para crear el trabajador se requieren nombre y cargo válido. |

**Flujo operativo recomendado**

1. Tener **clientes** y **puestos** ya creados en el sistema (coincidencia exacta por nombre).
2. En `/subir-chalecos`, pulsar **Subir Excel** (header) → elegir archivo en el modal → **Validar archivo**.
3. Revisar preview del lote (filas rojas = corregir antes de ejecutar).
4. Ejecutar lote solo si `error_count = 0`.

**Centro de cargas (UI)**

Vista: `resources/views/vest-imports/center.blade.php`.

- **Header**: botones **Descargar formato**, **Subir Excel** (abre modal) y **Volver al inventario**; la página muestra solo el **historial** de lotes ejecutados (sin bloque “Nueva carga” en el cuerpo).
- **Modal de subida** (mismo patrón que Cargas masivas → armas): zona drag & drop, **Ctrl+V** para pegar archivo, selección manual, barra de progreso XHR al validar y redirección al preview del lote (`POST vest-imports.preview` con `Accept: application/json`). El JS del modal va en `@push('scripts')` **dentro** de `<x-app-layout>` para que `@stack('scripts')` lo renderice.
- Panel de ayuda dentro del modal: columnas soportadas y reglas por rol (ADMIN / responsable).

**Implementación técnica**

- `VestImportProcessor::prepareRows(..., ?User $user)` — validación en preview con cartera del usuario que sube.
- `resolveClientStrict()`, `validatePost()`, `validateWorker()` — reglas compartidas con ejecución.
- `ImportBatchProcessor::prepareRows` recibe `User` opcional; `WeaponImportService::createPreviewBatch` lo inyecta.

**Vistas de import**

- `resources/views/vest-imports/center.blade.php` — historial de lotes + modal pro de subida (header).
- `resources/views/vest-imports/batch.blade.php` — detalle del lote, tabla preview y panel de progreso AJAX; columna **Observación** muestra `errors` o `summary` (sin duplicar).

Auditoría en import: `vest_import_created`, `vest_import_updated` (además de `worker_created` cuando aplica).

**Tests**

- `tests/Feature/VestImportValidationTest.php` — preview (cliente, puesto, cédula en otro cliente, trabajador existente) y ejecución sin auto-crear puesto.

#### Migraciones

Archivos:

- `2026_03_15_000001_create_vests_table.php`
- `2026_03_15_000002_create_vest_photos_table.php`
- `weapon_import_rows.vest_id` y el valor `ALMACEN` de `users.role` viven en las migraciones de creación de cada tabla.

> ⚠️ No usar `migrate:fresh` en bases con datos de producción o hosting importados.

## 6. Auditoria

Tabla: `audit_logs`

Se registran, entre otros:

- Login / logout.
- Password update / reset request / reset completed.
- Profile update / delete.
- CRUD de clientes, puestos, trabajadores, usuarios, armas.
- Archivo / reactivación de **puestos** y **trabajadores** (acciones de auditoría asociadas).
- Alta de usuario con contraseña temporal y, en plataforma, `must_change_password` (redirección a cambio obligatorio). El alta envía el correo de bienvenida (`UserAccessCredentialsMail`) con enlace, usuario y contraseña temporal. La acción de auditoría del envío es `user_credentials_emailed`.
- Desde la ficha del usuario, **Enviar credenciales por correo** (`POST users.send-access-credentials`) genera otra contraseña temporal, marca `must_change_password` en usuarios de plataforma y reenvía el acceso. El enlace es la dirección por la que navega el administrador, o `APP_URL` si entra por `localhost`.
- Cambio de estado de usuario.
- Carga/actualizacion de fotos.
- Carga de documentos.
- Asignaciones cliente e internas (incluye combinacion trabajador + puesto y bloqueo sin coordenadas en mapa).
- Cierres de asignaciones por transferencia/cambio cliente.
- Solicitud, aceptación y **cancelación** de transferencias (registros antiguos pueden figurar como rechazados).
- Cambios de cartera.
- Cargas masivas de armas y clientes (`weapon_import_created`, `weapon_import_updated`).
- CRUD de chalecos (`vest_created`, `vest_updated`).
- Cargas masivas de chalecos (`vest_import_created`, `vest_import_updated`).
- Fotos de chaleco (`upload_vest_photo`, `update_vest_photo`).

## 7. Modelo de datos (tablas)

### Catalogos y seguridad

- `users` (incluye `must_change_password`, flujo de cambio forzado de contraseña y `role` ENUM: `ADMIN`, `RESPONSABLE`, `AUDITOR`, `ALMACEN`)
- `positions` (catálogo de **cargos** en formulario de usuario; lo crea cada empresa en **Mi empresa → Catálogos**)
- `responsibility_levels` (niveles 1 y 2 del sistema; nombre/descripción editables en Catálogos)
- `company_settings` (fila única: razón social, NIT, ciudad, representante legal, persona autorizada, prefijo de códigos, `logo_file_id`, `letterhead_file_id`)
- `user_clients` (pivot cartera)
- `password_reset_tokens`
- `personal_access_tokens`
- `failed_jobs`

### Nucleo operativo

- `clients`
- `posts` (incluye `archived_at`, `custody_role`, `owner_responsible_user_id`)
- `incident_types` (incluye `is_reportable`, `blocks_operation`, reglas operativas)
- `weapon_incidents`, `incident_modalities`, `weapon_incident_updates`, `weapon_incident_follow_ups`
- `post_histories`
- `workers` (incluye `archived_at`)
- `worker_histories`
- `weapons`
- `vests`
- `vest_photos`
- `weapon_client_assignments`
- `weapon_post_assignments`
- `weapon_worker_assignments`
- `weapon_transfers` (incluye `ammo_count`, `provider_count` opcionales en el envío)

### Archivos y trazabilidad

- `files`
- `weapon_photos`
- `weapon_documents`
- `weapon_import_batches`
- `weapon_import_rows` (incluye `client_id`, `weapon_id`, `vest_id` según tipo de lote)
- `audit_logs`

### Restricciones importantes

- Unicidad de `users.email`.
- Unicidad de `weapons.internal_code` y `weapons.serial_number`.
- Unicidad de `vests.serial_number`.
- Unicidad de foto por slot en chaleco: `vest_photos (vest_id, description)`.
- Unicidad de `user_clients (user_id, client_id)`.
- Unicidad de foto por tipo en arma: `weapon_photos (weapon_id, description)`.
- `weapon_photos.file_id` → `files` con **`cascadeOnDelete`**: al borrar un `files` referenciado se elimina la fila `weapon_photos`; por eso `WeaponPhotoController::update`/`store` reemplazo deben actualizar `file_id` antes de borrar el archivo viejo.
- `weapon_import_batches.type` clasifica el lote (`weapon`, `client`, `vest`).
- `weapon_import_rows.client_id` referencia opcional a `clients`.
- `weapon_import_rows.vest_id` referencia opcional a `vests` (lotes de chalecos).
- Indexado por lote/accion y lote/fila en `weapon_import_rows`.
- Unicidad de activa por arma en asignaciones:
  - `weapon_client_assignments (weapon_id, is_active)`
  - `weapon_post_assignments (weapon_id, is_active)`
  - `weapon_worker_assignments (weapon_id, is_active)`

## 8. Rutas principales (web)

Las rutas estan en `routes/web.php` y `routes/auth.php`.

Grupos funcionales:

- Auth:
  - `login`, `forgot-password`, `reset-password`, `verify-email`, `logout`.
  - `register` solo si `AUTH_ALLOW_PUBLIC_REGISTRATION=true`.
- Perfil:
  - `profile.edit/update/destroy` (la UI de **editar perfil** no expone eliminación de cuenta; la ruta `destroy` puede seguir existiendo por compatibilidad o pruebas).
- Administracion:
  - `users.*` (el alta envía el correo de bienvenida con enlace, usuario y contraseña temporal), `users.status`, `users.send-access-credentials` (POST: reenvío de credenciales con contraseña temporal nueva).
- Operacion:
  - `weapons.*`
  - `vests.*`, `vests.form-options`, `vests.photos.*`
  - `vest-imports.index`, `vest-imports.templates.vest`, `vest-imports.preview`, `vest-imports.show`, `vest-imports.start`, `vest-imports.process`, `vest-imports.status`, `vest-imports.execute`, `vest-imports.discard` (centro de cargas masivas de chalecos)
  - `weapon-imports.index`, `weapon-imports.templates.weapon`, `weapon-imports.templates.client`, `weapon-imports.preview`, `weapon-imports.start`, `weapon-imports.process`, `weapon-imports.status`, `weapon-imports.execute`, `weapon-imports.discard` (centro de cargas masivas: armas y clientes)
  - `weapons.client_assignments.store`
  - `weapons.internal_assignments.store/retire`
  - `weapons.custody.armerillo`, `weapons.custody.para_mantenimiento`, `weapons.custody.armero`, `weapons.custody.armero_posts.store`
  - `weapons.photos.*`
  - `weapons.documents.*`
  - `weapons.permit`, `weapons.permit.update`
  - `weapons.imprints.toggle`
- Maestros:
  - `clients.*`, `posts.*`, `workers.*`.
- Transferencias:
  - `transfers.index`, `transfers.bulk`, `transfers.accept`, `transfers.cancel`.
- Cartera:
  - `portfolios.index/edit/update/transfer`.
- Reportes y alertas:
  - `reports.*`, `reports.weapon-incidents.*`, `reports.weapon-custody.index`, `alerts.documents`, `alerts.documents.preview`, `alerts.documents.download`.
- Formatos:
  - `formatos.index`, `formatos.revista-mensual.vacio`, `formatos.revista-mensual.armas`, `formatos.revista-mensual.column-options`, `formatos.revista-mensual.vista-previa`, `formatos.revista-mensual.descargar`, `vest-imports.templates.vest` (plantilla chalecos también desde tarjeta en Formatos).
- Dashboard:
  - `dashboard`, `dashboard.metrics`.
- Mapa:
  - `maps.index`, `maps.weapons`.
- Locale:
  - `locale.switch`.

## 9. Frontend y UX

Entradas Vite:

- **`vite.config.js`** (local): `resources/css/app.css`, `resources/js/app.js`, `resources/js/map.js`, `resources/js/location-picker.js`.
- **`vite.hosting.config.js`** (deploy): mismas entradas; `envDir` = `build_hosting/`, salida bajo `build_hosting/build/` (no modifica `public/build` local).

Caracteristicas:

- **Shell autenticado**: sidebar de módulos + pestañas de vistas (`resources/views/layouts/navigation.blade.php`, `layouts/partials/sidebar.blade.php`, `layouts/partials/module-tabs.blade.php`).
- Árbol y visibilidad por rol/policy: `app/Support/Navigation/ModuleNavBuilder.php` (composer en `layouts.app`).
  - **Armamento**: Inicio, Armas, Revista, Mapa, Transferencias, Asignaciones, Reportes, Alertas.
  - **Dotación**: Chalecos.
  - **Plataforma**: Clientes, Instalaciones, Proveedores, Trabajadores, Cargas masivas, Formatos.
  - **Mi empresa** (solo ADMIN): Datos de la empresa, Catálogos.
- El logo del sidebar y del login es el que la empresa carga en Mi empresa (`CompanySetting::logoUrl()`, ruta pública `company.logo`); si no hay, se usa `public/images/Logo.png`.
- Sidebar ocultable (hamburguesa; estado en `localStorage` `sj-sidebar-hidden`). En móvil abre overlay.
- Barra superior: pestañas del módulo, tema claro/oscuro y campana de notificaciones.
- Pie del sidebar: Idioma, Historial de notificaciones, nombre del usuario (abre el perfil) y Cerrar sesión.
- Pestañas compactas sobre barra `--sj-navy`; acento aguamarina mate. Figtree 400–700.
- **Escala tipográfica** (`.sj-type-eyebrow|page|page-sub|section|body|meta|kpi` y variables `--sj-type-*`): títulos de página fijos a `1.5rem` / peso 700; KPI/números a `1.5rem` / peso **600**. Encabezados `sj-section-header__*` y KPIs del dashboard usan estos tokens.
- Idioma con cambio de session (`es`, `en`).
- Modales de seleccion de ubicacion con mapa, buscador textual y control de capas (hibrido / calles).
- Cluster de mapa con icono personalizado y contador; popup de lista de armas con zona scrolleable.
- Tailwind escanea vistas, JS y helpers PHP usados para clases dinamicas:
  - `./app/**/*.php`
  - `./resources/views/**/*.blade.php`
  - `./resources/js/**/*.js`
- Se usa `safelist` para clases dinamicas de estados documentales, de modo que los colores de alertas no se pierdan en el build.

**Kit UI (`sj-ui-*`)**

- Definido en `resources/css/app.css` (bloque «Kit UI» tras `.sj-btn-secondary`).
- Variables CSS: `--sj-ui-surface-bg`, `--sj-ui-neon-glow`, `--sj-ui-control-height` (2.25rem; `-sm` 2rem, `-xs` 1.75rem), etc.
- KPIs del dashboard (`.sj-kpi-card`) y paneles (`.sj-panel`) comparten superficie translúcida y perímetro neón con el kit.
- Componentes Blade `<x-primary-button>`, `<x-secondary-button>` y `<x-danger-button>` delegan en `.sj-ui-btn`.
- Tras editar `app.css` o clases en vistas: `npm run build` (local) o `npm run build:deploy` (hosting); refrescar con **Ctrl+F5**.
- JS específico Chalecos (vía `app.js` o `@vite`): `vest-form.js`, `vest-form-photos.js`, `weapon-photo-editor.js`.

## 10. Archivos y almacenamiento

Discos Laravel (`config/filesystems.php`):

- `local` (privado): `storage/app`
- `public` (publico): `storage/app/public` via `public/storage`

Rutas usadas por el dominio:

- Fotos arma: `storage/app/public/weapons/{weapon_id}/photos`
- Fotos chaleco: `storage/app/public/vests/{vest_id}/photos`
- Permiso arma: `storage/app/weapons/{weapon_id}/permits`
- Plantillas reverso autenticado (global, porte/tenencia): `storage/app/permit-authenticated-templates` (metadatos en `files` / `permit_authenticated_templates`)
- Documentos arma: `storage/app/weapons/{weapon_id}/documents`
- Renovacion autogenerada: `storage/app/weapons/{weapon_id}/documents/renovacion_{internal_code}.docx`
- Archivos de importacion: `storage/app/weapon-imports`
- Logo y membrete de la empresa: `storage/app/company` (metadatos en `files` / `company_settings`); imágenes del membrete extraídas en caché por archivo: `storage/app/tmp/letterhead/file-{id}`
- Plantillas incluidas: `resources/templates/Revista_mensual_armamento.xlsx` (el logo se reemplaza por el de la empresa al exportar) y `resources/templates/Chalecos.xlsx`
- Icono de mapa: `public/images/map/Icono_Ubicacion.png`

## 11. Internacionalizacion

- Locale por defecto: `es` (`config/app.php`).
- Fallback: `es`.
- Middleware de locale: `App\Http\Middleware\SetLocale`.
- Archivos:
  - `resources/lang/es/*` (incluye `audit.php` y `alerts.php` para etiquetas de auditoría y alertas documentales; acciones de chaleco: `vest_created`, `vest_updated`, `vest_import_*`, `upload_vest_photo`, `update_vest_photo`)
  - `resources/lang/en.json`
- **UTF-8 en todo el stack**: `.editorconfig` (`charset = utf-8`), Blade/PHP en UTF-8, MySQL `utf8mb4` / `utf8mb4_unicode_ci` (`config/database.php`), `<meta charset="utf-8">` en layouts.
- **Textos visibles al usuario**: preferir `__('clave')` / `trans('archivo.clave')` en archivos `lang` en lugar de cadenas con tildes embebidas en controladores o Blade (evita mojibake tipo `relaciÃ³n` o `sesiÃ³n` si un archivo se guarda con encoding incorrecto).
- Tras editar vistas o `lang`: `php artisan view:clear` si se usó caché de vistas.

## 12. Instalacion local

1. `composer install`
2. `npm install`
3. Copiar `.env.example` a `.env`
4. Configurar base de datos en `.env`
5. `php artisan key:generate`
6. `php artisan migrate --seed` (crea el administrador `admin@arzen.com`, ver §14)
7. Ingresar, cambiar la contraseña y completar **Mi empresa** (datos legales, logo, membrete y prefijo)
8. Si vas a usar geocodificacion, definir `NOMINATIM_USER_AGENT`
9. `php artisan storage:link`
10. `npm run build` (o `npm run dev`)
11. `php artisan serve`
12. Levantar el servidor de broadcasting en paralelo (ver `12.3 Broadcasting en tiempo real`)

### 12.1 Acceso por red local con Laragon/Apache

Arzen se abre desde otros equipos con `http://<IP-actual-del-PC>`, sin tocar nada al cambiar de red (cable de la oficina, otra Wi‑Fi). Tres piezas lo hacen posible:

- **Apache:** `00-aaa-arzen.conf` es el primer `VirtualHost *:80` que carga Laragon, así que Apache lo usa como servidor por defecto para cualquier Host que no sea de otro proyecto (una IP nueva incluida). Los demás proyectos siguen por su nombre `.test` o por su puerto propio (8082, 8083, 8084, 8085, 8086). No renombre el archivo a algo que ordene después de `00-default.conf`.
- **Laravel:** en `APP_ENV=local`, `AppServiceProvider` toma el host de cada petición para las URL y para Sanctum; el WebSocket de Reverb usa el mismo host que el navegador (`resources/js/bootstrap.js`). El correo de credenciales usa la dirección por la que navega el administrador (o `APP_URL` si entra por `localhost`).
- **Firewall de Windows:** reglas `Arzen - HTTP (80)` y `Arzen - Reverb (6001)`, entrada TCP, perfiles Dominio, Privado y Público. Solo abren esos dos puertos; las reglas de Apache y PHP de los otros proyectos no cambian. Para crearlas de nuevo (PowerShell como administrador):

```powershell
New-NetFirewallRule -DisplayName 'Arzen - HTTP (80)' -Direction Inbound -Protocol TCP -LocalPort 80 -Action Allow -Profile Domain,Private,Public
New-NetFirewallRule -DisplayName 'Arzen - Reverb (6001)' -Direction Inbound -Protocol TCP -LocalPort 6001 -Action Allow -Profile Domain,Private,Public
```

Notas:

- Para saber la IP actual: `ipconfig` (adaptador Wi‑Fi o Ethernet activo).
- Google Maps: si la clave tiene restricción por sitio (referrer), agregue `http://<IP>/*` de cada red en la consola de Google Cloud.
- Si se accede por un dominio local como `arzen.test`, cada equipo cliente debe resolver ese nombre vía `hosts` o DNS interno.

### 12.2 Configuracion recomendada en local (LAN)

`.env` local:

- `APP_ENV=local` (activa el ajuste de host por petición)
- `APP_URL=http://172.16.16.70` (IP de la oficina; solo se usa en consola y como respaldo del enlace del correo de credenciales cuando el administrador entra por `localhost`)
- `REVERB_HOST=127.0.0.1` y `REVERB_SERVER_HOST=0.0.0.0` (el navegador conecta al mismo host por el que abrió la página)
- `SESSION_DOMAIN=` vacío

VirtualHost Laragon (`00-aaa-arzen.conf`):

```apache
<VirtualHost *:80>
    ServerName SJPCANAOPE
    ServerAlias arzen.test
    ServerAlias *.arzen.test

    DocumentRoot "C:/laragon/www/Arzen/public"

    <Directory "C:/laragon/www/Arzen/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Acceso desde otros equipos en la misma red:

- `http://<IP-actual-del-servidor>` (p. ej. `http://172.16.16.70` en la oficina o `http://192.168.1.5` en Wi‑Fi)
- `http://SJPCANAOPE` (si el cliente resuelve ese nombre)
- `http://arzen.test` (requiere entrada en `hosts` del cliente)

No hace falta editar `.env` ni Apache al cambiar de red Wi‑Fi; solo usar la IP nueva del PC.

### 12.3 Broadcasting en tiempo real (Laravel Reverb)

El sistema usa Laravel Reverb como servidor WebSocket. Reverb debe correr **en paralelo** al servidor web. Si broadcasting está activo (`BROADCAST_ENABLED=true` y `BROADCAST_CONNECTION=reverb`) y Reverb no está levantado o es inalcanzable, las acciones que disparan eventos `ShouldBroadcast` pueden fallar con `BroadcastException`.

Arranque (mantener la terminal abierta):

```bash
php artisan reverb:start
```

Equivalente en este repo:

```bash
npm run reverb
```

```bash
composer reverb
```

Notas operativas:

- **`REVERB_HOST`** debe ser el host o IP con el que los navegadores alcanzan el servidor (p. ej. la misma IP que `APP_URL` si entras por LAN). El frontend resuelve bien el host cuando `VITE_REVERB_HOST` no fuerza `127.0.0.1` en clientes remotos (ver `resources/js/bootstrap.js`).
- **Puerto**: en Windows el **8080** a veces está reservado; el proyecto documenta **6001** en `.env.example`. Permite el puerto en el firewall para clientes en red.
- **Sin tiempo real temporalmente**: `BROADCAST_ENABLED=false` o `BROADCAST_CONNECTION=log`, luego `php artisan config:clear`.

Ejemplo explícito de bind (opcional):

```bash
php artisan reverb:start --host=0.0.0.0 --port=6001
```

### 12.4 Tiempo real en hosting compartido (Pusher)

En planes tipo Hostinger **no suele poder** mantener `reverb:start` como proceso permanente. Lo habitual es usar **Pusher** (Channels): Laravel publica eventos por HTTPS hacia Pusher y el navegador se conecta a los servidores de Pusher; no hace falta abrir puertos WebSocket propios.

1. Cree una app en [Pusher Channels](https://pusher.com/) (el plan gratuito permite pruebas).
2. En `.env` del servidor y en **`build_hosting/.env.production`** (solo para `npm run build:deploy` en tu PC):

   - `BROADCAST_CONNECTION=pusher`
   - `BROADCAST_ENABLED=true`
   - `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER` (según el panel de Pusher)
   - `PUSHER_SCHEME=https` en producción si el sitio usa HTTPS
   - `VITE_BROADCAST_CONNECTION=pusher`
   - `VITE_PUSHER_APP_KEY` igual que `PUSHER_APP_KEY`
   - `VITE_PUSHER_APP_CLUSTER` igual que `PUSHER_APP_CLUSTER`
   - `VITE_PUSHER_SCHEME=https`

3. Regenerar assets para el hosting sin tocar el build local: `npm run build:deploy` (usa `build_hosting/.env.production`) y suba al servidor el contenido de `build_hosting/build/` dentro de `public/build/`. En local: `npm run build` → `public/build` (modo `localbuild`: toma `VITE_*` de `.env` / `.env.local`, no de `.env.production` en la raíz).
4. En el servidor: `php artisan config:clear` (o `config:cache`).

`resources/js/bootstrap.js` usa Reverb o Pusher según `VITE_BROADCAST_CONNECTION`. Para **Soketi** u otro servidor compatible, configure `PUSHER_HOST` y `VITE_PUSHER_HOST` además del puerto y el esquema.

## 13. Variables de entorno relevantes

Base:

- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `FILESYSTEM_DISK`
- `SESSION_DRIVER`, `SESSION_LIFETIME`
- `SESSION_DOMAIN`
- `CACHE_DRIVER`
- `QUEUE_CONNECTION`
- `MAIL_*`
- `AWS_*` (si se usa S3)

Operacion:

- `AUTH_ALLOW_PUBLIC_REGISTRATION`
  - `false` por defecto
  - si esta en `false`, no se exponen rutas publicas de registro
- `GOOGLE_MAPS_API_KEY`
  - clave del navegador para mapas y geocodificación de Google. Debe quedar restringida a los sitios de Arzen.
- `APP_TIMEZONE`
  - zona horaria operativa del sistema
  - configurada actualmente para `America/Bogota`
- `SANCTUM_STATEFUL_DOMAINS`
  - lista de hosts/IP autorizados para cookies de sesion y autenticacion stateful
  - debe incluir hostname, alias local y/o IP real usada para acceder al sistema
- `WCODEX_SSO_SECRET`
  - secreto compartido con el panel WCodex para validar el token de ingreso como soporte
- `WCODEX_PANEL_URL`
  - URL del panel WCodex para el retorno desde la sesión de soporte

Broadcasting (tiempo real, Laravel Reverb):

- `BROADCAST_CONNECTION=reverb` (u otro driver soportado)
- `BROADCAST_ENABLED` (`true`/`false`): si es `false`, los eventos basados en `DomainBroadcastEvent` no se publican por WebSocket
- `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`
  - credenciales del servidor Reverb usadas tanto por el cliente como por el servidor
- `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`
  - host y puerto visible para el cliente (el navegador se conecta aqui)
- `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT`
  - bind real del proceso `reverb:start`
- `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME`
  - variables expuestas a Vite para configurar Laravel Echo en el frontend

Importante para entorno real:

- Ajustar `APP_URL` al dominio/IP real.
- Revisar `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE` si se publica por HTTPS.
- Si se necesita acceso flexible por IP, hostname o dominio, dejar `SESSION_DOMAIN` vacio para no fijar la cookie a un solo host.
- Si se usa Sanctum con SPA o frontends externos, agregar todos los hosts validos en `SANCTUM_STATEFUL_DOMAINS`.

## 14. Seeders y datos iniciales

La instalación queda **limpia**: sin clientes, puestos, trabajadores, armas ni cargos de ejemplo. `DatabaseSeeder` solo crea lo que el sistema necesita para funcionar:

- `ResponsibilityLevelSeeder` — niveles 1 (con gestión) y 2 (solo lectura); los permisos de responsables dependen de ellos.
- `IncidentTypeSeeder` — tipos de novedad por código (`hurtada`, `perdida`, `incautada`, `en_mantenimiento`, `para_mantenimiento`, `en_armerillo`, `dar_de_baja`); tablero, reportes y reglas de bloqueo dependen de esos códigos.
- `IncidentModalitySeeder` — modalidades iniciales de hurto, pérdida e incautación (editables en Catálogos).
- `AdminUserSeeder` — único usuario: **`admin@arzen.com`**, contraseña inicial **`ArzenAdmin.2026`**, con `must_change_password = true` (el primer ingreso obliga a cambiarla).
- Fila vacía de `company_settings` (prefijo por defecto `ARM-`).

## 14.1 Mi empresa y Catálogos (solo ADMIN)

- **Datos de la empresa** (`/empresa`, `CompanySettingsController`): razón social, NIT, dirección, ciudad (encabeza la fecha de la carta), contacto, representante legal (nombre, cédula, ciudad de expedición), persona autorizada para trámites (opcional; si se omite, la carta autoriza al representante), **logo** (PNG/JPG/WEBP ≤ 2 MB), **membrete en Word** (`.docx` ≤ 10 MB) y **prefijo de códigos internos**.
- **Membrete:** `CompanyLetterheadService` toma la imagen más grande referenciada por el encabezado y la más grande del pie del `.docx`, y `RevalidationDocumentBuilder` las aplica a cada página de la carta. Un Word sin imagen en el encabezado se rechaza.
- **Carta de revalidación:** razón social, NIT, ciudad y representante salen de `company_settings`. Si faltan datos obligatorios, Alertas muestra un aviso y la descarga/vista previa no se genera hasta completarlos.
- **Códigos internos:** `App\Support\WeaponInternalCode` genera `{prefijo}{consecutivo de 4 dígitos}` para altas manuales e importaciones; cambiar el prefijo no modifica códigos existentes.
- **Revista mensual (FO-OP-03):** el logo de la plantilla se reemplaza al exportar por el de la empresa, centrado en la misma casilla.
- **Catálogos** (`/empresa/catalogos`, `CatalogController`): **Cargos** (crear, editar, eliminar si no están asignados), **Tipos de novedad** (nombre, color, orden, horas de atención, adjunto/nota de cierre obligatorios, activo; no se crean ni eliminan), **modalidades** por tipo (crear, editar, activar/desactivar) y **Niveles de responsabilidad** (nombre y descripción).
- **Licencia y marca blanca:** ya no se editan en `/empresa`. El administrador de la instalación ve si la marca blanca está incluida; para habilitarla se usa el módulo **Soporte** de WCodex.

## 14.2 Soporte centralizado (WCodex)

El soporte de plataforma salió de Arzen y quedó en el panel WCodex.

**Qué se movió fuera de Arzen**

- Formulario **Licencia (solo soporte)** en Datos de la empresa y la ruta `PUT /soporte/licencia`.
- Login con correo y contraseña de la cuenta oculta de soporte. `LoginRequest` rechaza cualquier usuario `is_support`.
- La administración de estado de licencia, vencimientos y marca blanca.

**Qué permanece en Arzen**

- Login normal de cada instalación (`/login`) para administradores y roles operativos.
- Lectura de `licenses` para bloquear el acceso si la licencia no está vigente y para saber si la marca blanca está habilitada.
- Un actor interno `is_support` solo para sostener la sesión SSO. No aparece en Usuarios, no entra con contraseña y, en esa sesión, el sidebar oculta el perfil.

**SSO con token firmado**

1. En WCodex, un superadministrador abre **Soporte**, elige la instalación Arzen y pulsa **Ingresar como soporte**.
2. WCodex emite un token HMAC-SHA256 (`payload.firma`) con `iss=wcodex`, `aud=arzen`, host de la instalación, datos del staff, `return_url`, `iat`, `exp` (90 s) y `jti` de un solo uso.
3. El navegador llega a `GET /soporte/acceso/{token}`. Arzen valida firma, vigencia, host y que el `jti` no se haya usado.
4. Arzen inicia sesión con el actor `is_support`, marca `session('wcodex_support')` y muestra el aviso **Sesión de soporte WCodex** con **Volver a WCodex**.
5. El enlace de retorno vuelve al detalle de esa instalación en el panel.

Variables:

- `WCODEX_SSO_SECRET`: mismo secreto que `SUPPORT_SSO_SECRET` del panel. Sin este valor el endpoint responde 403.
- `WCODEX_PANEL_URL`: URL del panel, usada si el token no trae `return_url`.

## 15. Pruebas automatizadas

Suite actual en `tests/`:

- Unit basica.
- Feature de autenticacion y perfil (Breeze).
- Feature de `Subir armas` / cargas masivas, incluyendo preview, progreso/ejecucion de lote y descarga de plantillas Excel (`ImportTemplateExporterTest`).
- Feature de import de **Chalecos** (`VestImportValidationTest`): validación en preview de cliente/puesto/trabajador.
- Feature de rol **ALMACEN** (`AlmacenRoleTest`): acceso a Chalecos, bloqueo del resto de módulos, redirect post-login y alta de usuario por ADMIN.
- Unit/Feature de shell de módulos (`ModuleNavBuilderTest`, `ModuleNavigationTest`): visibilidad por rol y pestañas del módulo activo.
- Feature de inventario operativo (`WeaponOperationalInventoryTest`), incluyendo listado con transferencia pendiente y asignación de cliente legacy cerrada (`operationalDisplayClient`).
- Feature de **Mi empresa** (`CompanySettingsTest`): instalación limpia (solo admin y catálogos del sistema), acceso solo ADMIN, logo y membrete Word, rechazo de Word sin imagen, prefijo de códigos internos y cargos asignados no eliminables.

Con las migraciones unificadas la suite corre completa en SQLite (octubre 2026: 158 pruebas en verde).

Comando:

- `php artisan test`

Configuracion de testing:

- `phpunit.xml` define variables de entorno para PHPUnit (`APP_ENV=testing`, SQLite en memoria, broadcasting desactivado, etc.)

Con esto, `php artisan test` no debe tocar la base real del proyecto.

## 16. Operacion y despliegue (resumen)

**PHP y Blade** no se “compilan” como un binario: el servidor escucha PHP y Laravel puede **cachear** rutas, configuración y vistas compiladas para rendimiento. Si solo cambió backend o plantillas Blade **sin** tocar `resources/js` / `resources/css` ni variables `VITE_*`, **no** hace falta volver a ejecutar `npm run build` / `build:deploy`. Tras actualizar vistas, si usó `view:cache` antes, conviene `php artisan view:clear` y volver a `view:cache` (o dejar que Blade recompilara en caliente si no usa caché de vistas).

Checklist minimo de produccion:

1. Configurar `.env` de produccion.
2. `composer install --no-dev --optimize-autoloader`
3. **Frontend**: en la PC de build, `npm ci` y luego **`npm run build:deploy`** (requiere **crear** `build_hosting/.env.production`; vea `.env.example`); subir el contenido de **`build_hosting/build/`** a **`public/build/`** del servidor. Si compila directamente en el servidor con un solo `.env` que ya incluye los `VITE_*` de produccion, puede usar `npm run build`. **No hace falta** volver a generar este build si el cambio fue solo backend, README o vistas Blade **sin** tocar `resources/js`, `resources/css` ni variables `VITE_*`.
4. `php artisan migrate --force` **solo** si `php artisan migrate:status` muestra migraciones pendientes y hay respaldo de la base. Si el esquema de producción ya coincide, un despliegue de código **no** ejecuta migraciones, seeders ni cambios de datos.
5. `php artisan storage:link`
6. `php artisan config:cache`
7. `php artisan route:cache`
8. `php artisan view:cache`
9. Configurar backups y rotacion de logs.

**Despliegue 20 de diciembre de 2026** (Arzen `arzen.wcodex.cloud` y Nápoles `napoles.wcodex.cloud`): solo código, vistas, CSS, JS, controladores, rutas y ayudas. Las bases de producción no se migraron ni se modificaron. El esquema ya tenía `users.is_support` y la tabla `licenses`.

## 17. Estructura del proyecto (resumen)

- `app/Http/Controllers`: casos de uso web.
- `app/Services`: logica de negocio reusable.
- `app/Policies`: autorizacion por entidad.
- `app/Models`: modelo de dominio y relaciones.
- `database/migrations`: esquema.
- `database/seeders`: datos iniciales.
- `app/Support`: utilidades de dominio (p. ej. `Navigation\ModuleNavBuilder` para el shell).
- `resources/views`: UI Blade.
- `resources/js`: frontend modular (app, mapa, location-picker).
- `resources/css`: estilos Tailwind.
- `public/images`: assets publicos (incluye icono de mapa).

## 18. Cambios de la sesión del 20 de diciembre de 2026

- Compactación de módulos al kit `pf`/`wd`: Inicio, Fichas, Mapa, Transferencias, Asignaciones, Reportes, Alertas, Clientes, Instalaciones, Puestos, Proveedores, Trabajadores, Cargas masivas, Formatos, Mi empresa y Chalecos.
- Alta de cliente sin creación automática de instalación.
- Formatos y Revista de armas alineados en la relación para revista FO-OP-03.
- Ayudas nuevas o revisadas con el botón **Ayuda** del borde derecho.
- Modales y confirmaciones unificados al estilo compacto.
- Armerillo alineado al tema claro y oscuro.
- Documentación de proyecto actualizada. El despliegue a Arzen y Nápoles es solo de código; las bases de producción no se tocan.
- Soporte centralizado en WCodex: Arzen deja de editar licencia y marca blanca, rechaza el login con contraseña de soporte y acepta el ingreso SSO por token firmado. En esa sesión el sidebar oculta el perfil. Ver **§14.2**.
