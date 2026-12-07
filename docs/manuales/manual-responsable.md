# Manual de usuario — Responsable (rol RESPONSABLE)

**Empresa:** WCodex  
**Sistema:** Arzen  
**Perfil:** **RESPONSABLE** — permisos por matriz **Nada / Ver / Gestionar**  
**Versión del manual:** 3.5  
**Fecha:** [Completar]

---

## 1. Acceso al sistema

Este capítulo describe cómo entrar a Arzen con su cuenta de usuario (ADMIN, RESPONSABLE o AUDITOR). Cada figura incluye una tabla **«Qué señalar en la captura»** para armar el documento en Word.

### 1.1 Cómo leer las figuras de este manual

| Convención | Uso |
|------------|-----|
| **① ② ③** | Orden sugerido de callouts en la imagen |
| **Flecha** | Desde el recuadro de texto hacia el control (botón, campo, enlace) |
| **Ocultar datos** | Tache contraseñas y correos reales con rectángulo gris si publica el manual |
| **Resolución** | Preferible 1920×1080, navegador al 100 %, sin barra de favoritos recortada |
| **Nombre archivo** | Ejemplo: `fig-01-03-login-campos.png` |

---

### 1.2 Pantalla de bienvenida

| | |
|---|---|
| **Pantalla** | Vista de **bienvenida** |
| **Ruta** | `/` (raíz del sitio; también llega aquí si la sesión expiró) |
| **Objetivo** | Llegar al formulario de inicio de sesión |

#### Qué hacer

1. Abra la URL oficial del sistema en el navegador (la que le entregó su área de sistemas u operaciones).
2. Verá una **imagen institucional** a pantalla completa (fondo oscuro).
3. Localice el botón **Iniciar sesión** (pastilla azul degradada, icono de candado a la izquierda, texto en mayúsculas).
4. Haga **un clic** en ese botón.

#### Resultado esperado

El navegador abre la pantalla **Inicio de sesión** (`/login`).

#### Figura 1.1 — Bienvenida

| Ref. | Qué señalar en la captura |
|------|---------------------------|
| **①** | Botón completo **Iniciar sesión** (esquina inferior derecha en escritorio; abajo centrado en móvil) — **flecha hacia el botón** |
| *(opc.)* | Imagen de fondo / logo de la empresa (sin anotar si distrae) |

**[Insertar imagen: fig-01-01-bienvenida.png]**

#### Notas

- Si escribe `/login` directamente en la barra de direcciones, también es válido; el flujo recomendado para usuarios nuevos es **bienvenida → Iniciar sesión**.
- Si intentó entrar a un módulo sin sesión, el sistema le devolvió a `/` a propósito.

---

### 1.3 Pantalla de inicio de sesión

| | |
|---|---|
| **Pantalla** | **Inicio de sesión** |
| **Ruta** | `/login` |
| **Objetivo** | Autenticarse con correo y contraseña |

#### Qué hacer

1. En **Correo electrónico**, escriba su usuario asignado (**debe ser un correo válido**, p. ej. `nombre.apellido@empresa.com`).
2. En **Contraseña**, escriba la clave que le entregó el administrador (temporal o definitiva).
3. *(Opcional)* Marque **Recordarme** en equipo personal de confianza.
4. Pulse **Ingresar**.

#### Resultado esperado

- Credenciales correctas y **sin** cambio obligatorio pendiente → **Inicio** (dashboard).
- Debe cambiar contraseña (clave temporal) → §1.4 antes del menú.
- Error → mensaje bajo los campos; use **¿Olvidaste tu contraseña?** si aplica.

#### Figura 1.2 — Login (campos principales)

| Ref. | Qué señalar |
|------|-------------|
| **①** | Campo **Correo electrónico** |
| **②** | Campo **Contraseña** |
| **③** | Botón **Ingresar** |

**[Insertar imagen: fig-01-02-login-campos.png]**

#### Figura 1.3 — Login (opciones secundarias)

| Ref. | Qué señalar |
|------|-------------|
| **④** | **Recordarme** |
| **⑤** | **¿Olvidaste tu contraseña?** |

**[Insertar imagen: fig-01-03-login-opciones.png]**

#### Errores frecuentes (login)

| Mensaje / situación | Causa probable | Acción |
|---------------------|----------------|--------|
| Credenciales incorrectas | Correo o contraseña incorrectos | Verifique mayúsculas; pida **Enviar** credenciales al admin |
| No avanza tras Ingresar | Debe cambiar contraseña | Complete §1.4 |
| Usuario inactivo | Cuenta deshabilitada | Contacte al administrador |

---

### 1.4 Cambio de contraseña obligatorio (primer ingreso)

| | |
|---|---|
| **Pantalla** | **Cambio de contraseña obligatorio** |
| **Cuándo aplica** | Usuario creado en el sistema con **contraseña temporal** o tras acción **Enviar** en el listado de usuarios |
| **Cuándo NO aplica** | Casi siempre aplica **§1.4** en el primer ingreso (contraseña temporal). |

#### Qué hacer

1. Tras login exitoso, esta pantalla aparece **antes** del menú principal.
2. En **Nueva contraseña**, escriba una clave que cumpla la política (mínimo 8 caracteres).
3. En **Confirmar contraseña**, repita la misma clave.
4. Pulse **Establecer contraseña**.

#### Resultado esperado

Acceso al **Inicio** y menú según su rol.

#### Figura 1.4 — Cambio obligatorio

| Ref. | Qué señalar |
|------|-------------|
| **①** | Título **Cambio de contraseña obligatorio** |
| **②** | **Nueva contraseña** |
| **③** | **Confirmar contraseña** |
| **④** | **Establecer contraseña** |

**[Insertar imagen: fig-01-04-cambio-password-obligatorio.png]**

#### Notas

- Hasta completar este paso, no podrá usar Armamento, Reportes, etc.
- Si cierra sesión y vuelve a entrar con la temporal, el sistema volverá a pedir el cambio.

---

### 1.5 Recuperar contraseña olvidada

| | |
|---|---|
| **Ruta** | Desde `/login` → **¿Olvidaste tu contraseña?** |

1. Clic en **¿Olvidaste tu contraseña?**
2. Ingrese su **correo** registrado.
3. Siga el enlace del correo para definir nueva contraseña.

#### Figura 1.5 — Restablecimiento

| Ref. | Qué señalar |
|------|-------------|
| **①** | Campo correo |
| **②** | Botón de envío |

**[Insertar imagen: fig-01-05-olvido-password.png]**

---

### 1.6 Navegación tras ingresar

| Elemento | Función |
|----------|---------|
| **Logo** (sidebar, arriba) | Clic → **Inicio** |
| **Sidebar** (izquierda) | Módulos según **rol** |
| Pestañas superiores | Secciones del módulo activo |
| **Tema** (sol/luna, arriba a la derecha) | Modo claro u oscuro |
| **Campana** *(si aplica, arriba a la derecha)* | Notificaciones no leídas |
| **Idioma** (pie del sidebar) | Español / Inglés |
| **Historial de notificaciones** (pie del sidebar) | Leídas y no leídas |
| **Nombre de usuario** (pie del sidebar) | Abre el **Perfil** |
| **Cerrar sesión** (pie del sidebar) | Salir del sistema |

#### Figura 1.6 — Barra de navegación

| Ref. | Qué señalar |
|------|-------------|
| **①** | **Inicio** |
| **②** | Un módulo de su rol (ej. **Armamento**) |
| **③** | Pie del sidebar (**Idioma**, **nombre de usuario**, **Cerrar sesión**) |

**[Insertar imagen: fig-01-06-menu-superior.png]**

> Use una captura del **rol** de este manual (ADMIN tiene más ítems que AUDITOR o RESPONSABLE).

---

### 1.7 Cerrar sesión y sesión expirada

**Cerrar sesión:** pie del sidebar → **Cerrar sesión** → bienvenida o login.

**Sesión expirada:** tras inactividad puede volver a `/`; repita **Iniciar sesión** → login.

**[Insertar imagen: fig-01-07-cerrar-sesion.png]**

---

### 1.8 Resumen del flujo de acceso

```text
URL del sistema (/)
    → Clic «Iniciar sesión»
        → /login: correo + contraseña → «Ingresar»
            → ¿Cambio obligatorio? → Sí → Establecer contraseña → Inicio
            → ¿Cambio obligatorio? → No  → Inicio (dashboard)
```

---
## 2. Ver y gestionar

El administrador define el acceso en **Ajustes → Usuarios**. Ya no hay niveles 1 y 2: **Ver** equivale a consulta y **Gestionar** a crear y modificar.

| Acción | Armas: Gestionar | Armas: Ver |
|--------|------------------|------------|
| Ver armas de cartera | Sí | Sí |
| Asignación interna, fotos, transferencias, Revista | Sí | No (consulta) |
| Asignar el arma a otro cliente | No (solo ADMIN) | No |
| Editar datos maestros arma | No | No |

---

### 3.1 Menú del responsable

| | |
|---|---|
| **Objetivo** | Confirmar módulos |

#### Qué hacer

1. Tras §1, verifique el menú que le dejó la matriz: lo habitual con **Gestionar** en armas es **Inicio**, **Armamento**, **Revista armas**, **Clientes**, **Puestos**, **Trabajadores**, **Mapa**, **Transferencias**.
2. No verá **Ajustes**, **Asignaciones**, **Cargas masivas**, **Reportes** ni **Alertas** si esos módulos están en **Nada**.

#### Resultado esperado

Menú acorde a nivel.

#### Figura 3.1 — Menú responsable

**[Insertar imagen: fig-03-01-menu-resp.png]**

---

## 4. Armamento en su cartera

### 4.1 Listar armas de su cartera

| | |
|---|---|
| **Menú** | **Armamento** |
| **Ruta** | `/weapons` |
| **Objetivo** | Inventario filtrado |

#### Qué hacer

1. Clic **Armamento**.
2. Filtre por **Cliente** de su cartera.
3. Abra ficha por serie.

#### Resultado esperado

Solo armas autorizadas.

#### Figura 4.1 — Listado cartera

| Ref. | Qué señalar |
|------|-------------|
| **①** | Filtro cliente |

**[Insertar imagen: fig-04-01-weapons.png]**

---

### 4.2 Destino del arma (solo consulta)

| | |
|---|---|
| **Pantalla** | Ficha — **Operación** → destino |
| **Objetivo** | Ver el cliente asignado |

#### Qué hacer

1. Abra la ficha.
2. En **Operación**, revise **Cliente actual** y **Responsable actual**.
3. Verifique el aviso de **transferencia pendiente** si aparece.
4. El cambio de **cliente** del arma lo hace el súper administrador.
5. Si el arma no está en su cartera, no la verá.

#### Resultado esperado

Destino visible, sin cambio de cliente.

#### Figura 4.2 — Destino

**[Insertar imagen: fig-04-02-destino.png]**

#### Errores frecuentes

| Situación | Acción |
|-----------|--------|
| No ve el arma | Fuera de cartera — contacte ADMIN |

---

### 4.3 Asignación interna (Armas: Gestionar)

| | |
|---|---|
| **Pantalla** | Ficha |
| **Objetivo** | Puesto/trabajador |

#### Qué hacer

1. Con cliente operativo activo, elija **puesto** y/o **trabajador**.
2. **Asignar munición** elige el armerillo y descuenta marca, calibre y lote. El calibre tiene que ser el del arma.
3. **Asignar proveedores** descuenta del stock tipado (marca + tipo) del armerillo hacia el arma.
4. Pulse **Asignar**.

#### Resultado esperado

Interna vigente; los descuentos de munición y proveedores tipados quedan en el historial de la sede.

#### Figura 4.3 — Interna

**[Insertar imagen: fig-04-03-interna.png]**

---

### 4.4 Custodia (Armas: Gestionar)

| | |
|---|---|
| **Pantalla** | Ficha |
| **Objetivo** | Armerillo / mantenimiento / armero |

#### Qué hacer

1. En **Operación**, los formularios de custodia solo aparecen si usted es el responsable del destino y puede operar custodia (nivel 1 con ese cliente en cartera).
2. En **Enviar a mi armerillo** o **Para mantenimiento**, busque y seleccione un armerillo existente. Para mantenimiento queda en esa caja, fuera de operación.
3. En **Enviar a armero**, elija uno de los armeros que le asignaron y escriba qué se envía.
4. Confirme. El armero se crea en **Proveedores**, no en la ficha.

#### Resultado esperado

Estado custodia actualizado.

#### Figura 4.4 — Custodia

**[Insertar imagen: fig-04-04-custody.png]**

---

### 4.5 Documentos en ficha (Armas: Gestionar)

| | |
|---|---|
| **Pantalla** | Documentos |
| **Objetivo** | Cargar soportes |

#### Qué hacer

1. Suba archivos con **Agregar**.
2. Descargue **permiso**.
3. No verá **Revalidación**.

#### Resultado esperado

Documentos actualizados.

#### Figura 4.5 — Documentos

**[Insertar imagen: fig-04-05-docs.png]**

---

### 4.6 Fotos del arma (Armas: Gestionar) — paso a paso

| | |
|---|---|
| **Pantalla** | Franja Fotos |
| **Objetivo** | Subir fotos oficiales |

#### Qué hacer

1. Active toggle **Editar** (rojo).
2. Clic casilla → modal **Agregar imagen**.
3. **Tomar foto** o **Galería**.
4. **Recortar o mover** → **Guardar** en cropper.
5. Espere **Imagen guardada**.
6. Repita por casilla: derecho, izquierdo, cañón, serie, impronta, permiso frente.
7. Toggle → **Guardar** (verde).

#### Resultado esperado

Fotos oficiales guardadas.

#### Figura 4.6a — Toggle

**[Insertar imagen: fig-04-06-toggle.png]**

#### Figura 4.6b — Cropper

**[Insertar imagen: fig-04-07-cropper.png]**

---

### 4.7 Novedad operativa (Armas: Gestionar)

| | |
|---|---|
| **Ruta** | `/reports/weapon-incidents` |
| **Objetivo** | Consultar hurtos, pérdidas y demás novedades de su cartera |

#### Qué hacer

1. Abra **Reportes → Novedades operativas**.
2. Filtre por estado, tipo o texto y revise gráficos.
3. Use **Gestionar** / **Ver caso** para ver actividad, documentos (vista previa en modal) y el estado del expediente.
4. El alta, seguimiento y cierre los realiza el administrador; usted consulta el caso de las armas de su cartera.

#### Resultado esperado

Visibilidad del expediente sin alterar el caso (salvo que su rol tenga permiso de actualización).

#### Figura 4.7 — Novedad

**[Insertar imagen: fig-04-08-incident.png]**

---

## 5. Transferencias (Armas: Gestionar)

### 5.1 Enviar transferencia

| | |
|---|---|
| **Menú** | **Transferencias** |
| **Ruta** | `/transfers` |
| **Objetivo** | Enviar armas |

#### Qué hacer

1. **Nueva transferencia**.
2. Seleccione armas y **destinatario**.
3. Opcional munición/proveedores.
4. Confirme.

#### Resultado esperado

Estado **Pendiente**.

#### Figura 5.1 — Nueva transferencia

**[Insertar imagen: fig-05-01-transfer-new.png]**

---

### 5.2 Aceptar transferencia

| | |
|---|---|
| **Objetivo** | Recibir armas |

#### Qué hacer

1. Fila **Pendiente** como destinatario → **Aceptar**.
2. Elija cliente de **su cartera**, puesto/trabajador.
3. Confirme.

#### Resultado esperado

Transferencia completada.

#### Figura 5.2 — Aceptar

**[Insertar imagen: fig-05-02-accept.png]**

---

### 5.3 Cancelar transferencia

| | |
|---|---|
| **Objetivo** | Anular pendiente |

#### Qué hacer

1. **Cancelar** → confirme en modal del sistema.

#### Resultado esperado

Cancelada.

#### Figura 5.3 — Cancelar

**[Insertar imagen: fig-05-03-cancel.png]**

---

## 6. Revista armas (Armas: Gestionar)

Procedimiento detallado en **manual-revista-armas.md** (Parte A).

### 6.1 Resumen Revista para responsable

| | |
|---|---|
| **Menú** | **Revista armas** |
| **Ruta** | `/revista-armas` |
| **Objetivo** | Fotos de campo |

#### Qué hacer

1. En **Usuarios**, cree un **usuario de campo** con su zona, su responsable y los días del mes en que puede entrar.
2. En **Revista armas**, **Enviar a campo**: elija ese usuario y marque las armas en la tabla.
3. Cuando haya fotos, ábralas en revisión. **Actualizar** las pasa al arma. **Rechazar** borra el borrador. El responsable no toma fotos.

#### Resultado esperado

Fotos oficiales tras aprobar.

#### Figura 6.1 — Revista

**[Insertar imagen: fig-06-01-revista.png]**

---

## 7. Armas en solo lectura (Ver)

### 7.1 Consultar sin editar

| | |
|---|---|
| **Objetivo** | Solo lectura |

#### Qué hacer

1. Siga §4.1 para listar y abrir fichas.
2. Verifique que **no** hay toggle fotos ni botones asignar/custodia activos.
3. Use mapa y transferencias solo en consulta.

#### Resultado esperado

Vista de auditoría operativa sin cambios.

#### Figura 7.1 — Solo lectura

**[Insertar imagen: fig-07-01-readonly.png]**

---

## 8. Mapa, Inicio y perfil

### 8.1 Mapa

| | |
|---|---|
| **Menú** | **Mapa** |
| **Ruta** | `/mapa` |
| **Objetivo** | Ubicación |

#### Qué hacer

1. Igual que §13 admin: capas, marcador, enlace ficha.

#### Resultado esperado

Mapa consultado.

#### Figura 8.1 — Mapa

**[Insertar imagen: fig-08-01-map.png]**

---

### 8.2 Inicio y perfil

| | |
|---|---|
| **Menú** | **Inicio** / Perfil |
| **Objetivo** | Dashboard y cuenta |

#### Qué hacer

1. Revise KPIs en **Inicio**.
2. **Perfil** para contraseña.
3. §1.7 para salir.

#### Resultado esperado

Listo.

#### Figura 8.2 — Dashboard

**[Insertar imagen: fig-08-02-dashboard.png]**

---

## Control del documento

| Versión | Fecha | Elaboró | Aprobó | Cambios |
|---------|--------|---------|--------|----------|
| 3.0 | [fecha] | [nombre] | [nombre] | Procedimientos paso a paso en todas las funciones |
| 3.1 | 2026-10-24 | [nombre] | [nombre] | Ajustes, matriz de módulos, instalaciones, puestos y Mi empresa con mapa |
| 3.2 | 2026-11-06 | [nombre] | [nombre] | Revista con usuario de campo, sin código de 12 horas |
| 3.3 | 2026-11-08 | [nombre] | [nombre] | Custodia elige armerillo existente; munición por lote; armero desde Proveedores |
| 3.4 | 2026-12-06 | [nombre] | [nombre] | Asignación de proveedores tipados desde el armerillo y historial de la sede |
| 3.5 | 2026-12-06 | [nombre] | [nombre] | Ficha Operación/destino y custodia condicionada a cartera |

---

*Fin del manual de responsable.*
