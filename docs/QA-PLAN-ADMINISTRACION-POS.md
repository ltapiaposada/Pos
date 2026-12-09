# Plan de pruebas funcionales: Administración → POS

## Objetivo

Validar en navegador el recorrido completo desde el acceso a Administración hasta que la configuración de una compañía se refleje correctamente en el POS. Las pruebas se ejecutarán como un usuario real; cada resultado se documentará y los defectos se registrarán por separado.

## Criterios de la prueba

- Las pruebas se harán con datos de una empresa de prueba identificable.
- No se eliminarán datos existentes ni se crearán pagos reales.
- Cada caso tendrá resultado: **Aprobado**, **Fallido**, **Bloqueado** o **Pendiente**.
- Un caso fallido se anotará en `docs/QA-CORRECCIONES-PENDIENTES.md` con pasos para reproducirlo y evidencia disponible.
- No se corregirá un hallazgo durante la ronda de pruebas, salvo autorización explícita para iniciar una ronda de correcciones.

## Datos necesarios antes de comenzar

| Dato | Uso |
| --- | --- |
| URL de Administración | Acceso y gestión de compañías |
| Usuario y contraseña de Administración | Ejecución de las pruebas administrativas |
| URL del POS | Validación de los cambios operativos |
| Usuario y contraseña del POS | Validación con la compañía creada o elegida |
| Nombre de la empresa de prueba | Trazabilidad de los datos creados |
| Tipo de negocio y plan | Barbería u Óptica; validación de módulos y permisos |

## Ronda 1 — Administración

| ID | Proceso | Validaciones |
| --- | --- | --- |
| ADM-01 | Inicio de sesión | Acceso correcto, error legible con credenciales inválidas, cierre de sesión. |
| ADM-02 | Listado de compañías | Datos visibles, búsqueda/filtros si existen, navegación y estado de cada compañía. |
| ADM-03 | Creación de compañía | Flujo secuencial en máximo tres pasos, validaciones, administrador principal y contraseña. |
| ADM-04 | Plan y pago | Solo planes necesarios, precio/vigencia provenientes del plan, método seleccionable, eliminar/corregir antes de continuar. |
| ADM-05 | Habilitación | Aplicaciones y suscripciones activas/pagadas, sin acciones redundantes, resultado comprensible. |
| ADM-06 | Datos de compañía | Nombre, dominio, logo, QR y datos empresariales guardados correctamente. |
| ADM-07 | Configuración visual | Paleta seleccionada, muestras de colores y persistencia de la selección. |
| ADM-08 | Seguridad administrativa | Cambio de contraseña y acceso restringido a pantallas protegidas. |

## Ronda 2 — Efecto de Administración en el POS

| ID | Proceso | Validaciones |
| --- | --- | --- |
| INT-01 | Acceso inicial al POS | Pantalla de acceso neutra sin identidad de otra empresa; acceso con usuario asignado. |
| INT-02 | Contexto de compañía | Tras iniciar sesión se muestra únicamente la empresa, sucursales y datos del usuario autenticado. |
| INT-03 | Perfil empresarial | El POS consulta nombre, identificación, contacto, dirección, logo y QR desde la compañía; no duplica lecturas locales. |
| INT-04 | Paleta | Colores configurados se aplican a acciones principales, estados de foco y hover en modo claro/oscuro. |
| INT-05 | Plan y módulos | Solo aparecen las funciones habilitadas por el plan y tipo de negocio. |
| INT-06 | Usuarios y permisos | Administrador principal puede gestionar usuarios; un rol restringido no accede a funciones no autorizadas. |
| INT-07 | Impuestos y monedas | Impuestos de empresa disponibles al crear productos/ventas; monedas locales se conservan. |

## Ronda 3 — POS por módulo habilitado

Los módulos se probarán según el tipo de negocio de la empresa de prueba.

| ID | Módulo | Validaciones principales |
| --- | --- | --- |
| POS-01 | Panel e inicio | Navegación, indicadores y aislamiento de datos por compañía. |
| POS-02 | Productos y servicios | Crear, editar, desactivar/eliminar, imágenes, impuestos, inventario y servicios facturables. |
| POS-03 | Clientes | Crear, editar, búsqueda y relación con ventas/citas. |
| POS-04 | Ventas y facturación | Apertura de caja, venta, impuestos, comprobante y cierre de caja. |
| POS-05 | Agenda | Horarios, fechas no disponibles, reserva, cancelación, atención y facturación de cita. |
| POS-06 | Barbería | Rol Barbero, asignación y reporte de cortes por barbero. |
| POS-07 | Óptica | Pacientes, historia clínica, diagnósticos, orden médica y PDF. |
| POS-08 | Reportes | Filtros, datos consistentes y permisos de acceso. |

## Evidencia y cierre de cada ronda

Al terminar una ronda se actualizará este documento con el total de casos aprobados, fallidos y bloqueados. Los hallazgos se detallarán en el registro de correcciones.

## Ejecución en curso

| ID | Fecha | Estado | Resultado observado |
| --- | --- | --- | --- |
| ADM-01 | 14/11/2026 | Aprobado | El acceso con la cuenta de Administración redirige al panel y muestra la sesión autenticada. |
| ADM-02 | 14/11/2026 | Aprobado | El listado muestra las dos compañías, aplicaciones, suscripciones, estado y acceso a gestión. |
| ADM-03 | 14/11/2026 | Aprobado | Se creó `QA Barbería Flujo 20261114` con administrador principal y E-commerce. El flujo es secuencial de 3 pasos y los datos generales persistieron. |
| ADM-04 | 14/11/2026 | Aprobado | El plan Barbería mensual conserva período mensual; su vigencia se calcula automáticamente y el pago QA se refleja con vencimiento correcto. |
| ADM-05 | 14/11/2026 | Aprobado | El aprovisionamiento completado muestra el estado activo y ya no presenta una acción de activación redundante. |
| ADM-06 | 14/11/2026 | Pendiente | Se inspeccionó el formulario, sin alterar datos de una compañía existente. |
| ADM-07 | 14/11/2026 | Pendiente | Requiere una compañía de prueba para validar guardado y propagación de paleta. |
| ADM-08 | 14/11/2026 | Parcial | La vista de actualización de contraseña está disponible; no se envió el cambio para no alterar la cuenta de pruebas. |
| ADM-08 | 14/11/2026 | Parcial | El directorio administrativo filtra correctamente los usuarios por compañía y permite editar el usuario QA de Barbería 24. No se enviaron cambios de contraseña ni correos. |
| INT-01 | 14/11/2026 | Aprobado | El acceso no autenticado del POS usa identidad neutra, sin nombre ni colores de una empresa antes de autenticar al usuario. |
| INT-02 | 14/11/2026 | Aprobado | La sesión operativa muestra únicamente el contexto de la empresa autenticada. El administrador de la compañía QA recién habilitada accede correctamente al dashboard. |
| INT-03 | 14/11/2026 | Aprobado | Nombre, NIT, teléfono, correo y dirección de Barbería 24 coinciden en la configuración del POS y están identificados como datos de Administración. |
| INT-04 | 14/11/2026 | Aprobado | La paleta Ciruela está seleccionada en POS y se muestra visualmente en la tienda virtual de Barbería 24. |
| INT-05 | 14/11/2026 | Aprobado | El POS expone agenda y reporte de cortes para Barbería; no expone funciones de óptica. |
| INT-06 | 14/11/2026 | Aprobado | La gestión de roles de Barbería presenta solo permisos aplicables y etiquetas en español; se mantienen los permisos operativos del rol Barbero. |
| POS-01 | 14/11/2026 | Aprobado | La navegación operativa muestra el contexto de Barbería 24 y permite llegar a catálogos, sucursales, agenda, reportes y seguridad. |
| POS-03 | 14/11/2026 | Aprobado | El listado de usuarios muestra al administrador y a `QA Barbero 20261114`, ambos asociados a Sucursal Principal; el selector de roles incluye el rol QA creado. |
| INT-07 | 14/11/2026 | Aprobado | Se creó y quedó activo el impuesto `QA Impuesto 5%` para Barbería 24; los impuestos se gestionan por compañía. |
| POS-05 | 14/11/2026 | Aprobado | Horarios, fechas sin atención, creación y facturación de cita funcionan. La modal informa visiblemente si no existe caja abierta y abre el ticket solo después de facturar. |
| POS-06 | 14/11/2026 | Parcial | Se creó el usuario `QA Barbero 20261114` con rol Barbero y quedó disponible al asignar la cita. Falta validar cálculos del reporte después de facturar. |
| POS-02 | 14/11/2026 | Aprobado | Se creó el servicio `QA Corte reservable 20261114`; queda activo y visible para reserva en línea. |
| POS-02 | 14/11/2026 | Aprobado | La categoría `QA Categoría 20261114` se creó correctamente; al editar el servicio QA aparecen tanto esa categoría como el impuesto `QA Impuesto 5%` en sus selectores. |
| POS-03 | 14/11/2026 | Aprobado | Se creó el contacto `QA Cliente 20261114` y quedó disponible en el formulario de citas. |
| POS-04 | 14/11/2026 | Aprobado | Con caja QA abierta en COP 0, la factura de la cita creó la venta #1 por COP 30.000, abrió el ticket en una pestaña nueva y el cierre con COP 30.000 no tuvo diferencia. |
| POS-04 | 14/11/2026 | Aprobado | El tablero, el listado y el detalle de Venta #1 concuerdan: cliente QA, Sucursal Principal, servicio QA, efectivo, total y saldo COP 30.000 / COP 0. |
| POS-06 | 14/11/2026 | Aprobado | El reporte, al incluir la fecha de la cita, muestra 1 corte y COP 30.000 facturados para `QA Barbero 20261114`. |
| POS-08 | 14/11/2026 | Aprobado | El reporte de cortes filtra por fecha y refleja la cita facturada del barbero de prueba. |
| ECOM-01 | 14/11/2026 | Aprobado | La cuenta `QA Cliente Tienda 20261114` se creó, inició sesión y se asoció a Barbería 24. |
| ECOM-02 | 14/11/2026 | Aprobado | Apartar cupo muestra días de atención habilitados y, al seleccionar lunes 16 de noviembre, presenta los horarios configurados en POS. |

## Repetición de pruebas — 14/11/2026

| Área | Estado | Resultado observado |
| --- | --- | --- |
| Administración / compañía QA | Aprobado | La compañía `QA Barbería Flujo 20261114` conserva Barbería y E-commerce, el plan mensual pagado con vigencia 14/11/2026–14/12/2026 y no ofrece una activación duplicada. |
| POS / operación de Barbería 24 | Aprobado | El panel carga con su contexto correcto; la agenda conserva la cita atendida y su factura, y la configuración semanal mantiene lunes a viernes 09:00–18:00 y sábado 09:00–13:00. |
| E-commerce / disponibilidad | Aprobado por integración | El endpoint público de fechas devuelve las fechas reservables de Barbería 24 para el servicio QA, incluyendo 14/11/2026 y los días laborables posteriores. |
| E-commerce / navegación en navegador | Aprobado | El dominio `la24.barbershop.com:8001` ya carga la tienda en el navegador integrado. En **Apartar cupo**, después de terminar la consulta asíncrona, se habilitan los días con atención (del 14 al 21 de noviembre, excepto domingo) y se mantienen deshabilitados los días sin atención. El 404 inicial fue transitorio y no volvió a reproducirse. |

La batería automatizada también se ejecutó nuevamente: Administración **19 pruebas / 97 aserciones**, POS **139 / 730** y E-commerce **11 / 48**, sin fallos.

## Prueba de integración entre proyectos — 14/11/2026

| Origen → destino | Estado | Evidencia |
| --- | --- | --- |
| Administración → POS y E-commerce | Aprobado | Para **Barbería 24**, Administración muestra el plan `Barbería mensual` pagado (02/11/2026–02/12/2026) y las aplicaciones POS y E-commerce en estado **Completado**. |
| POS → E-commerce | Aprobado | El POS mantiene atención de lunes a viernes 09:00–18:00 y sábado 09:00–13:00, en bloques de 30 minutos. La tienda habilita de lunes a sábado y bloquea domingos. |
| Disponibilidad compartida | Aprobado | Al elegir lunes 16 de noviembre en **Apartar cupo**, la tienda muestra las horas 09:30–17:30. La franja de 09:00 ya está ocupada por la cita atendida existente, por lo que la disponibilidad coincide con el estado del POS. |
| Aislamiento de flujo comercial | Aprobado | No se creó ninguna cita, venta, pago ni cancelación durante esta ronda; las verificaciones se hicieron en modo consulta. |

Pruebas automatizadas de integración ejecutadas en esta ronda: Administración **14 / 82 aserciones**, POS **27 / 123** y E-commerce **8 / 37**, todas aprobadas.

## Ronda de POS — 14/11/2026

| Área | Estado | Resultado observado |
| --- | --- | --- |
| Inicio y navegación | Aprobado | El tablero identifica correctamente a Barbería 24, muestra 1 transacción por COP 30.000 y expone los módulos correspondientes a barbería. |
| Productos y contactos | Aprobado | Listados, filtros y datos cargan correctamente; QA-009 quedó corregido y el tipo de servicio se presenta como **Servicio**. |
| Roles y permisos | Aprobado | Los permisos operativos y el rol Barbero se muestran correctamente; QA-010 quedó corregido y el rol técnico `customer` no se expone en el panel. |
| Agenda y reporte de cortes | Aprobado | La cita atendida/facturada se conserva y el reporte, al incluir el 16/11/2026, muestra 1 corte y COP 30.000 para el barbero QA. |
| Impuestos, inventario, caja y facturas | Aprobado en consulta | Impuestos activos disponibles, inventario sin existencias físicas, caja cerrada con su último cierre consistente y factura #1 visible con sus datos correctos. |
| Pruebas automatizadas POS | Aprobado | Tras las correcciones: batería completa **141 pruebas, 742 aserciones**, sin fallos. |

