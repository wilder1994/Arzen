# Informe técnico del sistema de control de armamento

**Destinatario:** Gerencia  
**Empresa:** WCodex  
**Sistema:** aplicación web interna de gestión de armamento (proyecto **Arzen**)  
**Elaboración:** documento generado a partir del análisis del sistema y la documentación del repositorio (`README.md`).  
**Fecha del informe:** [Completar: mes / año]

---

## 1. Resumen ejecutivo

La empresa contaba con el registro del armamento en **hojas de cálculo (Excel)**, con edición manual y limitaciones para trazabilidad, reportes y trabajo simultáneo. Se implementó un **sistema web propio** que centraliza inventario, asignaciones, documentación, alertas, mapa operativo, transferencias, novedades operativas y auditoría, con acceso por **roles** (administrador, responsable, auditor).

**Puesta en producción prevista / realizada:** [30 de abril de 2026 — ajustar si aplica].  
**Infraestructura:** hosting **Hostinger** (contratación anual).  
**Desarrollo:** **Wilder Rivera** (Supervisor), sin contratación de proveedor de desarrollo ni herramientas de desarrollo adicionales a cargo de la empresa.  
**Capacitación:** convocatoria nacional por correo; sesión remota (p. ej. Microsoft Teams) con evidencia de asistencia.

> **Figura 1 — [Insertar imagen]**  
> *Logo de la empresa o pantalla institucional (opcional portada del informe).*

---

## 2. Objetivo del sistema

- Sustituir el control manual disperso por una **fuente única de verdad** en base de datos.
- Dar **trazabilidad** a asignaciones de armas a clientes, puestos y trabajadores.
- Facilitar el **seguimiento documental** (vencimientos, alertas, exportaciones).
- Apoyar la **operación diaria** (dashboard, mapa, notificaciones en tiempo real cuando está habilitado el servicio de *websockets*).
- Registrar acciones relevantes en **auditoría** para consulta posterior.
- Dejar la licencia, la marca blanca y el ingreso de soporte de plataforma en el panel WCodex, fuera de la operación diaria de Arzen.

> **Figura 2 — [Insertar imagen]**  
> *Diagrama simple “antes / después” (Excel vs sistema web). Puede ser un esquema en PowerPoint exportado a PNG.*

---

## 3. Alcance funcional (qué cubre el sistema)

| Área | Descripción breve |
|------|-------------------|
| **Armas** | Alta, consulta, edición de datos; **ficha de detalle** en dos columnas (`xl`): **Datos del arma** unificados a la izquierda con **Notas** (altura fija + scroll) y **Documentos**; **Operación** a la derecha (destino horizontal + asignación/custodia); fotos abajo; fotos técnicas y de permiso (**modo edición**: subir, **recortar o mover**, reemplazar); documentos; exportación; sin borrado físico de armas; **historial de notas** en la ficha (cronológico: asignaciones, novedades, documentos, transferencias, cambios de datos y actualización de fotos vía Revista armas). |
| **Asignaciones** | Operativa (arma–cliente–responsable) e interna (arma–puesto y/o trabajador). |
| **Transferencias** | Envío, aceptación, cancelación; historial; campos opcionales de munición/proveedores según reglas del sistema. |
| **Clientes, puestos, trabajadores** | Gestión con archivo/historial donde aplica; políticas por rol. |
| **Usuarios** | Roles ADMIN / RESPONSABLE / AUDITOR; cartera de clientes por responsable; credenciales y flujos de acceso. |
| **Cargas masivas** | Importación de armas por lotes (admin); plantillas de reverso autenticado de permiso (porte/tenencia) para PDF y ficha. |
| **Reportes** | Armas por cliente, sin destino, historial por arma, auditoría, **novedades operativas** (hurtos, pérdidas, etc.). |
| **Alertas** | Documentos vencidos, por vencer y armas sin alertas; filtro por **uno o varios meses** (panel con checkboxes y años distintos); modales con búsqueda, selección y exportación `.docx` / vista previa PDF (`Revalidacion_{mes}_{año}`). |
| **Revista armas** | El usuario de campo entra con correo y contraseña en los días del mes configurados y toma **cinco fotos**. El staff envía las armas y solo revisa: aprueba o rechaza el borrador. |
| **Mapa** | Visualización de ubicación operativa según reglas de prioridad (puesto / cliente / trabajador). |
| **Dashboard** | Indicadores y gráficos en tiempo casi real (actualización por eventos cuando broadcasting está activo). |
| **Notificaciones** | Campana con no leídas en la barra superior; historial en el pie del sidebar. |
| **Permisos (documento)** | Descarga de permiso como PDF (frente + reverso según plantillas), cuando aplica la configuración. |

> **Figura 3 — [Insertar imagen]**  
> *Captura del **menú principal** o barra de navegación autenticada mostrando las secciones visibles para un usuario **ADMIN**.*

---

## 4. Roles y gobierno de acceso

- **ADMIN:** acceso amplio a configuración operativa, reportes, importaciones y usuarios.  
- **RESPONSABLE:** ve y opera según **cartera** de clientes asignada y armas bajo su responsabilidad; niveles 1 (gestión) y 2 (lectura) según configuración.  
- **AUDITOR:** consulta inventario, reportes y alertas; sin administración operativa completa.

Esto reduce el riesgo de que un usuario modifique datos fuera de su ámbito.

> **Figura 4 — [Insertar imagen]**  
> *Captura de la pantalla de **usuarios** o de **edición de usuario** mostrando el **rol** y, si aplica, el **nivel de responsabilidad**.*

---

## 5. Arquitectura técnica (resumen para gerencia)

| Componente | Tecnología principal |
|------------|----------------------|
| Aplicación servidor | **PHP**, framework **Laravel 10** |
| Base de datos | **MySQL** (en producción típica) |
| Interfaz | **HTML**, **Tailwind CSS**, **Vite**, **JavaScript** |
| Tiempo real (opcional) | **Laravel Reverb** + **Echo** (*WebSockets*) |
| Archivos | Almacenamiento en servidor según discos configurados (`storage`) |

El detalle de variables de entorno, compilación de *frontend* y despliegue está documentado en el `README.md` del repositorio para el equipo técnico.

> **Figura 5 — [Insertar imagen]**  
> *Opcional: esquema de arquitectura (navegador → hosting → base de datos). Puede ser una figura de una sola página.*

---

## 6. Seguridad y continuidad (puntos a conocer gerencia)

- Acceso por **sesión web** autenticada; rutas sensibles bajo middleware de autenticación.  
- **Auditoría** de acciones relevantes en tabla de logs.  
- Se recomienda política de **copias de seguridad** periódicas de la base de datos y de `storage` según criterio de TI.  
- El sistema **no elimina físicamente** armas; se privilegia trazabilidad.

> **Figura 6 — [Insertar imagen]**  
> *Captura de un registro en **auditoría** (reporte de auditoría) mostrando usuario, fecha y acción.*

---

## 7. Pantallas representativas (guía de capturas)

Use las figuras siguientes para ilustrar el informe. Sustituya cada bloque por la imagen correspondiente (PNG o JPG, buena legibilidad).

### 7.1 Acceso

> **Figura 7 — [Insertar imagen]**  
> *Pantalla de **inicio de sesión** (`/login`).*

### 7.2 Tablero principal

> **Figura 8 — [Insertar imagen]**  
> *Vista del **dashboard** con KPIs y al menos un gráfico visible.*

### 7.3 Inventario de armas

> **Figura 9 — [Insertar imagen]**  
> *Listado de **armas** (vista índice) con filtros o columnas principales visibles.*

> **Figura 10 — [Insertar imagen]**  
> *Ficha de un **arma** (detalle `/weapons/{id}`): columnas izquierda (**Datos del arma**, notas, documentos) y derecha (**Operación**: destino + asignación/custodia); franja inferior de **Fotos**.*

### 7.4 Operación en campo

> **Figura 11 — [Insertar imagen]**  
> *Vista del **mapa** con marcadores o cluster.*

### 7.5 Documentación y alertas

Módulo **Alertas documentales**: tres tarjetas resumen (vencidos, por vencer en ventana de 120 días, sin alertas). Los contadores cuentan solo **armas revalidables** (excluyen hurtada, pérdida, dar de baja e **incautación definitiva**; **incautada en trámite sí entra**). El filtro **Meses** permite marcar varios períodos en un panel con checkboxes (cambio de año con flechas); al pulsar **Filtrar** se acota la consulta. Desde cada tarjeta se abre un modal con búsqueda, opción **Excluir armas no revalidables**, selección de armas y **Descargar relación** (Word) o vista previa (PDF). El archivo descargado se nombra automáticamente, por ejemplo `Revalidacion_mayo_2025.docx`. El KPI **Documentos vencidos** del **dashboard** usa la misma regla (`WeaponIncident::scopeRevalidationDocumentExclusions`).

> **Figura 12 — [Insertar imagen]**  
> *Pantalla de **alertas** (tarjetas de vencidos / por vencer / sin alertas) con el panel **Meses** abierto mostrando checkboxes por mes.*

> **Figura 13 — [Insertar imagen]**  
> *Bloque **Documentos** en la columna izquierda de la ficha (subida + tabla), debajo de **Notas**.*

### 7.6 Transferencias

> **Figura 14 — [Insertar imagen]**  
> *Listado de **transferencias** (unificada) mostrando estados o columnas clave.*

### 7.7 Novedades operativas

Módulo `/reports/weapon-incidents` para hurtada, pérdida, incautada y dar de baja: listado con KPIs y gráficos, alta con una sola nota, ficha del expediente (actividad / documentos al 50 %, acción Seguimiento|Cierre), soportes hasta 50 MB y vista previa PDF/imagen en modal.

> **Figura 15 — [Insertar imagen]**  
> *Reporte de **novedades operativas** (cifras, tabla y gráficos).*

> **Figura 16 — [Insertar imagen]**  
> *Expediente abierto con actividad, documentos y panel de acción.*

### 7.8 Cargas masivas

> **Figura 17 — [Insertar imagen]**  
> *Centro de **cargas masivas** / **Subir armas** (vista principal o modal de carga).*

### 7.9 Notificaciones

> **Figura 18 — [Insertar imagen]**  
> ***Campana** de notificaciones desplegada o menú de **historial de notificaciones**.*

### 7.10 Revista armas (fotos en campo)

Módulo para digitalizar la **revista fotográfica** del armamento sin dar acceso completo al sistema a personal externo.

**Quién participa**

| Participante | Acceso |
|--------------|--------|
| **Usuario de campo** | Correo y contraseña en `/revista-armas/ingreso`, solo en los días del mes configurados. Ve las armas que le enviaron. |
| **Responsable nivel 1** | Crea o usa su usuario de campo, envía armas y revisa fotos. No toma fotos. |
| **Administrador** | Mismo flujo con alcance global. El usuario de campo se crea en **Usuarios**. |

**Flujo resumido**

1. En **Usuarios** se crea la cuenta de campo: correo, zona, responsable y días del mes (por defecto del 1 al 5).
2. En **Revista armas**, **Enviar a campo** elige ese usuario y las armas en una tabla (cliente, puesto o trabajador, tipo, serie, marca).
3. La persona entra con correo y contraseña y toma cinco fotos: lado derecho, lado izquierdo, cañón/disparador/marca, serie e impronta.
4. El staff abre la revisión. Las casillas son solo lectura. **Actualizar** pasa las fotos al arma. **Rechazar** borra el borrador. **Cancelar** cierra.
5. La ficha del arma deja una nota de fotografías con fecha, cantidad y usuario de campo.

**Puntos importantes para gerencia**

- Fuera de la ventana de días la cuenta de campo no entra, aunque la contraseña sea correcta.
- El responsable y el administrador no capturan fotos en Revista.
- Desactivar la cuenta no borra las fotos que ya están en revisión.
- El historial de **Notas** en la ficha también registra destino operativo, asignación interna, novedades, documentos, transferencias y ediciones de datos del arma.

> **Figura 19 — [Insertar imagen]**  
> *Revisión de Revista, solo lectura, con las cinco casillas.*

> **Figura 20 — [Insertar imagen]**  
> *Modal **Enviar a campo** con la tabla de armas.*

> **Figura 21 — [Insertar imagen]**  
> *Ingreso de campo y captura de las cinco fotos.*

> **Figura 22 — [Insertar imagen]**  
> *Modal de **revisión** con las cuatro imágenes y acciones Actualizar / Rechazar (opcional).*

> **Figura 23 — [Insertar imagen]**  
> *Modal de **confirmación** o **aviso** al pulsar Actualizar (cuatro fotos completas vs. fotos pendientes).*

> **Figura 24 — [Insertar imagen]**  
> *Ficha del arma — tarjeta **Notas** con entrada **Fotografías** tras aprobar en Revista armas (fecha y detalle).*

### 7.11 Historial de notas en la ficha del arma

La tarjeta **Notas** del detalle del arma (`/weapons/{id}`) es un **historial cronológico** de eventos relevantes para operación y trazabilidad gerencial, distinto del campo único `weapons.notes` usado en formularios de alta/edición.

**Contenido típico del historial**

| Tipo en pantalla | Origen |
|------------------|--------|
| Creación | Alta del arma |
| Actualización | Edición de datos (resumen de cambios + notas del formulario si aplica) |
| Destino operativo | Asignación o retiro de cliente/responsable (observaciones del formulario) |
| Asignación interna | Puesto/trabajador; munición por lote desde un armerillo; cantidad de proveedores |
| Novedad | Expedientes de novedades operativas |
| Transferencia | Solicitud, aceptación o cancelación |
| Documento | Carga manual de documentos |
| Fotografías | Aprobación de las fotos de **Revista armas** (fecha, cantidad, usuario de campo) |

El contenedor de **Notas** tiene **altura fija** (18rem). Si el historial supera ese alto, el listado hace **scroll interno**. Si existía texto antiguo en `weapons.notes` antes del historial, puede mostrarse como **nota heredada** hasta que haya registros nuevos.

> **Figura 25 — [Insertar imagen]**  
> *Tarjeta **Notas** en ficha de arma con varias entradas del historial (etiqueta de tipo, fecha, usuario, texto).*

### 7.12 Fotos en la ficha del arma (modo edición y recorte)

En el detalle del arma (`/weapons/{id}`), la sección **Fotos** ocupa **todo el ancho** debajo de las dos columnas. Muestra **siete casillas en una fila** en pantallas grandes: cinco fotos técnicas (lados, cañón/marca, serie, impronta), **Permiso (frente)** y **Permiso autenticado** (imagen de referencia global, no editable desde la ficha).

Usuarios autorizados (**ADMIN** o **responsable nivel 1** sobre esa arma) pueden activar **Modo edición** y, en cada casilla editable con imagen, elegir **Recortar o mover** o **Cambiar imagen**.

**Comportamiento corregido (mayo 2026)**

- Antes, al guardar un recorte la foto podía **desaparecer** de la casilla (quedaba “Foto pendiente”) por un error técnico al borrar el archivo anterior antes de vincular el nuevo.
- Hoy el sistema **guarda primero la nueva imagen** y **después** elimina la anterior, de modo que la casilla conserva siempre su foto.
- Tras **Guardar** en el editor: mensaje verde **Imagen guardada**, compresión automática para móvil y avisos claros si falla la red o la sesión.

**Uso recomendado**

- Tras un recorte, esperar el mensaje de confirmación antes de cerrar o pasar a otra casilla.
- Si una foto se perdió antes de esta corrección, debe **volverse a cargar** en esa casilla (el sistema no recupera archivos ya borrados).

> **Figura 26 — [Insertar imagen]**  
> *Ficha del arma — franja **Fotos** con las siete casillas en una fila (opcional: **Modo edición** o modal **Recortar o mover**).*

### 7.13 Organización de la ficha de detalle (diciembre 2026)

La pantalla **Detalle de arma** se organiza para lectura rápida y operación en pantallas anchas (`xl` y superior):

| Zona | Contenido |
|------|-----------|
| Encabezado | Código/serie, **Editar**, **Volver al listado** (compacto) |
| Columna izquierda | **Datos del arma** (características, permiso, titular — solo lectura, sin campos editables falsos); **Notas** (altura fija + scroll); **Documentos** (tabla completa) |
| Columna derecha | Card **Operación**: destino operativo en filas horizontales; asignación interna y custodia (armerillo, para mantenimiento, armero) cuando el responsable del destino puede operar custodia |
| Pie de página | **Fotos** a ancho completo (fallback si falta el archivo en disco) |

**Beneficio para el usuario:** datos maestros claros; destino sin apilar innecesariamente; notas con scroll predecible; documentos visibles sin recorte.

> **Figura 27 — [Insertar imagen]**  
> *Captura completa de la ficha mostrando las dos columnas y la franja de fotos (recomendada para el informe).*

### 7.14 Interfaz compacta y ayudas (diciembre 2026)

En diciembre de 2026 la operación diaria pasó al kit compacto: encabezado liviano, filas densas, buscadores de 26 px, botón **Ayuda** en el borde derecho y modales de confirmación con el mismo aspecto de los formularios.

- **Clientes:** el alta guarda solo el cliente. Ya no se crea una instalación automática.
- **Formatos y Revista de armas:** la relación para revista usa las mismas columnas FO-OP-03, con responsable del trabajador y nombre de puesto siempre informado.
- **Ayudas nuevas o actualizadas:** Inicio, Mapa, Asignaciones, Reportes, Alertas, Chalecos, Puestos, Clientes, Instalaciones, Proveedores, Trabajadores, Cargas masivas y Formatos.
- **Armerillo:** la caja sigue el tema claro u oscuro del sistema.
- **Despliegue:** el código se publicó en los subdominios de Arzen y Nápoles sin modificar las bases de producción.

---

## 8. Implementación y costos (resumen)

| Concepto | Situación |
|----------|-----------|
| **Hosting** | Contratación **Hostinger** por **un año**; anexar factura al expediente. |
| **Desarrollo** | Realizado por **Wilder Rivera**; **sin recargos adicionales** a la empresa ni contratación de proveedores ni herramientas de desarrollo. |
| **Despliegue** | Con acompañamiento de **Carlos Andrés Gutiérrez**, Analista TIC (según registro interno). |
| **Capacitación** | Convocatoria nacional por **correo**; evidencia de sesión (p. ej. **Teams**). |

> **Figura 27 — [Insertar imagen]**  
> *Captura del **panel de Hostinger** o pantalla de dominio/hosting **sin mostrar contraseñas** (solo zona pública segura).*

---

## 9. Riesgos y dependencias

- **Disponibilidad del hosting:** indisponibilidad afecta el acceso; mitigar con proveedor estable y monitoreo.  
- **Copias de seguridad:** riesgo de pérdida si no hay respaldo verificado; definir responsable y frecuencia.  
- **Tiempo real:** si Reverb no está en ejecución, la app funciona pero sin actualizaciones instantáneas en pantalla (según configuración).  
- **Geocodificación:** Google Maps en el navegador, con la clave `GOOGLE_MAPS_API_KEY`.

---

## 10. Conclusiones y recomendaciones

1. El sistema cumple el rol de **plataforma única** para el control de armamento frente al Excel manual.  
2. Manuales de usuario en `docs/manuales/`: **Auditoría**, **Administrador**, **Responsable** y **Revista armas** (formato con espacios para capturas). Se recomienda **plan de respaldos** aprobado por TI.  
3. Mantener **registro de cambios** (como el FO-CE-12) para mejoras posteriores.  
4. Programar **revisiones periódicas** con Dirección de Operaciones para priorizar mejoras.

---

## 11. Anexos sugeridos

- Factura / contrato **Hostinger**.  
- Evidencia de **capacitación** (captura Teams, lista de asistentes).  
- Constancia de **go-live** (correo o acta con fecha).  
- Manuales de usuario: carpeta **`docs/manuales/`** (índice en `docs/manuales/README.md`).  
- Extracto del **`README.md`** del repositorio (documentación técnica).

---

## 12. Control del documento

| Versión | Fecha | Autor | Cambios |
|---------|--------|--------|---------|
| 0.1 | [fecha] | [nombre] | Borrador inicial |
| 0.2 | [fecha] | [nombre] | Revista armas: alcance, flujo y capturas §7.10 |
| 0.3 | mayo 2026 | Wilder Rivera | Historial de notas en ficha de arma (§7.11); Revista armas: modales de confirmación/aviso y registro en Notas; README alineado |
| 0.4 | mayo 2026 | Wilder Rivera | Revista armas: filtro por acceso vigente, búsqueda local y captura móvil robusta (§7.10); ficha de arma: recorte sin pérdida de foto (§7.12); README técnico actualizado |
| 0.5 | mayo 2026 | Wilder Rivera | Revista staff: listado por último acceso aunque el código haya vencido; revisión de fotos en staging sin reasignar obligatoria |
| 0.6 | mayo 2026 | Wilder Rivera | Ficha de detalle: layout en dos columnas, notas/documentos alineados, fotos en franja de 7 casillas; §7.13; README §5.9.0 |
| 0.7 | mayo 2026 | Wilder Rivera | KPI y alertas documentales: conteo solo armas revalidables (excl. hurtada/pérdida/baja e incautación definitiva; incautada en trámite incluida) |
| 0.8 | diciembre 2026 | Wilder Rivera | Ficha de arma: Datos/Operación unificados, notas con altura fija, destino horizontal, documentos sin clip, fotos/permiso con exists+fallback; README §5.9.0 |
| 0.9 | 20 diciembre 2026 | Wilder Rivera | Interfaz compacta, alta de cliente sin instalación automática, relación para revista alineada, ayudas, modales compactos, armerillo según tema y despliegue de código sin tocar bases (§7.14) |

---

*Fin del informe.*
