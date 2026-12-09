# Registro de correcciones encontradas en pruebas

Este archivo conserva los defectos detectados durante las pruebas funcionales. No se consideran corregidos hasta repetir el caso afectado y marcarlo como **Verificado**.

| ID | Fecha | Módulo | Severidad | Estado | Resumen |
| --- | --- | --- | --- | --- | --- |
| QA-001 | 14/11/2026 | Administración / aplicaciones | Media | Verificado | La descripción de Barbería ya no incluye óptica. |
| QA-002 | 14/11/2026 | Administración / aprovisionamiento | Alta | Verificado | Una empresa completada muestra su estado activo, sin botón de activación redundante. |
| QA-003 | 14/11/2026 | Administración / catálogo de planes | Alta | Verificado | El plan mensual quedó con período mensual y vigencia automática mensual. |
| QA-004 | 14/11/2026 | POS / facturación de citas | Alta | Verificado | La facturación AJAX muestra en la modal el error de caja cerrada antes de abrir ticket. |
| QA-005 | 14/11/2026 | E-commerce / reservas | Crítica | Verificado | La agenda muestra días habilitados y horas disponibles según el POS, sin caché. |
| QA-006 | 14/11/2026 | POS / roles y permisos | Media | Verificado | Barbería ya no muestra permisos de otros negocios ni etiquetas técnicas. |
| QA-007 | 14/11/2026 | POS / impuestos | Baja | Verificado | La miga de pan muestra Impuestos en español. |
| QA-008 | 14/11/2026 | Administración → POS / suscripciones | Crítica | Verificado | La vigencia se calcula y llega al POS; la compañía QA ya puede ingresar. |
| QA-009 | 14/11/2026 | POS / productos | Baja | Verificado | Los tipos de producto se presentan en español, incluido **Servicio**. |
| QA-010 | 14/11/2026 | POS / roles | Media | Verificado | El rol técnico `customer` no se expone ni se puede editar desde el panel operativo. |

## QA-001 — Descripción incorrecta de la aplicación Barbería

- **Módulo:** Administración / aplicaciones de compañía.
- **Severidad:** Media.
- **Estado:** Verificado.
- **Precondición:** Compañía Barbería 24 activa.
- **Pasos para reproducir:**
  1. Abrir la compañía Barbería 24.
  2. Entrar en **Aplicaciones**.
- **Resultado esperado:** La descripción de Barbería debe mencionar únicamente capacidades de barbería.
- **Resultado obtenido:** Se muestra: “Ventas, inventario, citas y óptica.”
- **Evidencia:** `http://127.0.0.1:8002/companies/52/applications`.
- **Fecha de verificación:** 14/11/2026. La aplicación muestra ahora “Ventas, inventario y agenda de citas para barbería”.

## QA-002 — Acción de activación disponible después de completar el aprovisionamiento

- **Módulo:** Administración / aprovisionamiento.
- **Severidad:** Alta.
- **Estado:** Verificado.
- **Precondición:** Compañía Barbería 24 con POS y E-commerce en estado **Completado**.
- **Pasos para reproducir:**
  1. Abrir el paso 3 de la compañía activa.
  2. Revisar el bloque **Resultado actual**.
- **Resultado esperado:** Si todas las aplicaciones ya están completadas, no debe aparecer una acción para activar de nuevo la empresa.
- **Resultado obtenido:** Se muestran POS y E-commerce como completados y, al mismo tiempo, el botón **Activar empresa ahora**.
- **Evidencia:** `http://127.0.0.1:8002/companies/52/provisioning`.
- **Fecha de verificación:** 14/11/2026. La vista de aprovisionamiento muestra que la empresa está activa y no presenta el botón de activación.

## QA-003 — Período anual en un plan identificado como mensual

- **Módulo:** Administración / catálogo de planes.
- **Severidad:** Alta.
- **Estado:** Verificado.
- **Precondición:** Plan Barbería mensual existente.
- **Pasos para reproducir:**
  1. Abrir **Servicios y planes**.
  2. Abrir **Editar plan** en Barbería mensual.
- **Resultado esperado:** El período debe ser mensual, coherente con el nombre e identificador `barberia-mensual`.
- **Resultado obtenido:** El campo **Periodo** está seleccionado como **Anual**.
- **Evidencia:** `http://127.0.0.1:8002/plans/1/edit`.
- **Fecha de verificación:** 14/11/2026. El plan Barbería mensual presenta período Mensual y se repararon las vigencias existentes.

## QA-004 — La facturación de una cita no informa que requiere caja abierta

- **Módulo:** POS / agenda de citas.
- **Severidad:** Alta.
- **Estado:** Verificado.
- **Precondición:** Cita QA pendiente, sin venta asociada y caja cerrada.
- **Pasos para reproducir:**
  1. Abrir **Agenda de citas**.
  2. Seleccionar **Facturar** en una cita pendiente.
  3. Elegir efectivo y confirmar la factura.
- **Resultado esperado:** La aplicación debe generar la factura o informar de forma visible que primero se debe abrir caja.
- **Resultado obtenido:** La agenda no cambia, no muestra error, la cita queda sin facturar y no se abre ticket. La solicitud se envía a una pestaña objetivo, por lo que el mensaje de validación no es visible desde el flujo que inició la factura.
- **Evidencia:** Cita QA #4, `http://127.0.0.1:8000/appointments`. Al abrir caja con COP 0 y reintentar, se creó correctamente la venta #1; esto confirma que el bloqueo original era la caja cerrada, no la cita.
- **Fecha de verificación:** 14/11/2026. Prueba automatizada JSON confirma el mensaje de caja cerrada; el ticket solo se abre después de una respuesta exitosa.

## QA-005 — La tienda bloquea todas las fechas de reserva disponibles

- **Módulo:** E-commerce / Apartar cupo.
- **Severidad:** Crítica.
- **Estado:** Verificado.
- **Precondición:** Barbería 24 tiene horario de lunes a sábado y servicios activos reservables; el POS ofrece el lunes 16 de noviembre y sus franjas horarias.
- **Pasos para reproducir:**
  1. Iniciar sesión en la tienda de Barbería 24 con un cliente sin citas previas.
  2. Abrir **Apartar cupo**.
  3. Seleccionar cualquier servicio, incluido `QA Corte reservable 20261114`.
- **Resultado esperado:** Los días futuros con atención y cupo deben ser seleccionables.
- **Resultado obtenido:** Todos los días del calendario aparecen deshabilitados; no se puede abrir la modal de horas ni reservar.
- **Evidencia:** `http://la24.barbershop.com:8001/agendar`, con cliente QA y servicio QA. El POS expone las fechas y horas para la misma compañía.
- **Fecha de verificación:** 14/11/2026. En navegador, la agenda de Barbería 24 habilita lunes a sábado y muestra horas reservables el lunes 16 de noviembre.

## QA-006 — Roles de Barbería incluyen permisos de otros negocios y etiquetas técnicas

- **Módulo:** POS / seguridad / roles y permisos.
- **Severidad:** Media.
- **Estado:** Verificado.
- **Precondición:** Sesión de Barbería 24 con acceso a gestión de roles.
- **Pasos para reproducir:**
  1. Abrir **Usuarios > Roles y permisos**.
  2. Crear o editar un rol de Barbería.
  3. Revisar las opciones disponibles.
- **Resultado esperado:** Un negocio de tipo Barbería debe mostrar permisos aplicables a sus módulos y todos deben presentarse en español legible.
- **Resultado obtenido:** Se muestran permisos de óptica, restaurante y comercio electrónico; varios aparecen como identificadores técnicos en inglés, por ejemplo `manage_optometry_orders`, `manage_restaurant` y `manage_purchases`.
- **Evidencia:** `http://127.0.0.1:8000/security/roles`.
- **Fecha de verificación:** 14/11/2026. La pantalla de roles de una barbería oculta los módulos de óptica, restaurante y tienda virtual; las etiquetas visibles están en español.

## QA-007 — La miga de pan de Impuestos no está traducida

- **Módulo:** POS / impuestos.
- **Severidad:** Baja.
- **Estado:** Verificado.
- **Precondición:** Sesión en Barbería 24.
- **Pasos para reproducir:**
  1. Abrir **Administración > Impuestos**.
  2. Revisar la primera etiqueta de la miga de pan.
- **Resultado esperado:** Todo el texto visible debe presentarse en español; la etiqueta debe decir **Impuestos**.
- **Resultado obtenido:** La miga de pan muestra **Taxes** mientras el encabezado y el resto de la vista están en español.
- **Evidencia:** `http://127.0.0.1:8000/taxes`.
- **Fecha de verificación:** 14/11/2026. La miga de pan muestra “Impuestos”.

## QA-008 — Pago y activación no generan el vencimiento de la suscripción

- **Módulo:** Administración → POS / activación de compañía.
- **Severidad:** Crítica.
- **Estado:** Verificado.
- **Precondición:** Compañía nueva con Barbería y E-commerce, plan Barbería mensual y pago registrado como pagado.
- **Pasos para reproducir:**
  1. Crear una compañía mediante los tres pasos.
  2. En el paso 2, registrar el plan y un pago pagado.
  3. Completar el paso 3 de activación.
  4. Iniciar sesión en POS con el administrador principal creado.
- **Resultado esperado:** El usuario debe acceder al POS, con una suscripción vigente según la vigencia automática del plan.
- **Resultado obtenido:** Administración informa que POS y E-commerce están completados y que la empresa está activa. El listado global de pagos registra el vencimiento **14/11/2027**, pero al iniciar sesión en POS se muestra **Suscripción vencida** y **Vencimiento: No definido**, bloqueando toda la operación.
- **Evidencia:** Compañía `QA Barbería Flujo 20261114` (#53); pago QA de COP 70.000,00 y vencimiento 14/11/2027 visibles en `http://127.0.0.1:8002/payments`; POS bloqueado en `http://127.0.0.1:8000/dashboard` tras acceder como su administrador QA.
- **Fecha de verificación:** 14/11/2026. Tras la migración, el pago QA vencía el 14/12/2026 y el administrador QA accedió al dashboard de POS sin bloqueo.

## QA-009 — Tipo de producto sin traducir

- **Módulo:** POS / Productos.
- **Severidad:** Baja.
- **Estado:** Verificado.
- **Precondición:** Sesión de Barbería 24 con productos de tipo servicio activos.
- **Pasos para reproducir:**
  1. Abrir **Catálogos > Productos**.
  2. Revisar la columna **Tipo** de `Corte de cabello` o `QA Corte reservable 20261114`.
- **Resultado esperado:** El tipo debe mostrarse como **Servicio**, coherente con el idioma del POS.
- **Resultado obtenido:** Se muestra `Service`.
- **Evidencia:** `http://127.0.0.1:8000/products`.
- **Fecha de verificación:** 14/11/2026. Se centralizó la traducción de tipos de producto; el servicio ahora se muestra como **Servicio**. La prueba de interfaz del listado cubre este resultado.

## QA-010 — Rol técnico en inglés visible para una barbería

- **Módulo:** POS / Roles y permisos.
- **Severidad:** Media.
- **Estado:** Verificado.
- **Precondición:** Sesión administrativa de Barbería 24.
- **Pasos para reproducir:**
  1. Abrir **Administración > Roles y permisos**.
  2. Revisar los roles configurables.
- **Resultado esperado:** Los nombres deben estar en español y solo deben mostrarse roles operativos aplicables a la empresa; si el rol es requerido internamente para clientes de la tienda, no debe ser administrable desde este panel.
- **Resultado obtenido:** Se muestra el rol `customer` en inglés, con permisos configurables.
- **Evidencia:** `http://127.0.0.1:8000/security/roles`.
- **Fecha de verificación:** 14/11/2026. El rol técnico `customer` quedó excluido del listado y de las actualizaciones directas del panel operativo; el acceso de clientes de E-commerce no se modifica.

## Plantilla de hallazgo

### QA-XXX — Título breve

- **Módulo:**
- **Severidad:** Crítica / Alta / Media / Baja
- **Estado:** Abierto / En corrección / Verificado / No aplica
- **Precondición:**
- **Pasos para reproducir:**
  1. 
  2. 
  3. 
- **Resultado esperado:**
- **Resultado obtenido:**
- **Evidencia:** captura, URL o mensaje mostrado.
- **Fecha de verificación:**

