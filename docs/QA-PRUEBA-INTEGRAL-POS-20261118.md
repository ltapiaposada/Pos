# Prueba integral en tiempo real — POS

- **Fecha:** 18/11/2026
- **Modalidad:** Pruebas manuales en el navegador integrado, con datos sintéticos en el entorno local.
- **Empresa de prueba:** `QA Integral POS 20261118` (#54), Barbería.

## Ensayo en producción del 21/11/2026

Se comprobó en Chrome que Administración, POS y la tienda existente de Visión a Tiempo cargan. Se crearon dos empresas nuevas con datos ficticios, sin cobros ni despachos reales.

| Empresa | Resultado observado |
| --- | --- |
| QA Óptica (#2) | Alta completada. El plan Óptica mensual por COP 0 quedó pendiente después de guardar el registro de prueba como pagado. El paso 3 quedó inhabilitado. |
| QA Barbería (#3) | Alta completada. El plan Barbería mensual por COP 0 presentó el mismo bloqueo después de guardar el registro de prueba como pagado. |
| Dominios de prueba | Se crearon ambos subdominios con la raíz documental de la tienda. El DNS de ambos apunta al hosting. Ambos respondieron por HTTPS con 404, a la espera de habilitar cada tienda. |

El fallo se reprodujo con los planes mensuales predeterminados. La conciliación exigía que la suma de los pagos fuera mayor que cero, incluso cuando el precio del plan era cero. Se corrigió el servicio para exigir un registro pagado que cubra el precio. La suite de Administración pasó 20 pruebas y el SQL de conciliación se validó en MySQL sobre las dos identidades de prueba.

### Reprueba tras el despliegue

- phpMyAdmin confirmó que los dos registros de prueba quedaron en `paid`. Se abrió el paso 3 y se completó la activación de QA Óptica (#2) y QA Barbería (#3) en Chrome. Administración mostró «Empresa activa» y listó los dos administradores operativos como activos.
- Las dos tiendas cargaron por HTTPS con su nombre correcto. Barbería mostró «Apartar cupo» y Óptica mostró «Agendar cita». Los catálogos de las empresas nuevas empezaron vacíos.
- El registro de clientes devolvió 500 en las dos tiendas. El registro de PHP mostró una URI sin host. En el archivo de entorno de la tienda se confirmó que `POS_API_URL` estaba vacía. Tras la autorización, se configuró `https://visionatiempo.com` y se repitió el registro. El POS aceptó dos clientes ficticios con el mismo correo, uno por empresa. Ambas sesiones abrieron «Mis pedidos» y mostraron su historial inicial vacío.

### Prueba de punta a punta en producción, 21–24/11/2026

| Flujo | QA Óptica (#2) | QA Barbería (#3) |
| --- | --- | --- |
| Acceso y registro desde tienda | Inició sesión el administrador de prueba. Un cliente nuevo de la tienda apareció en Contactos y Pacientes. | Inició sesión el administrador de prueba. El cliente nuevo apareció en Contactos de Barbería; el cliente de Óptica no apareció en esa lista. Se usó el mismo correo ficticio en las dos tiendas. |
| Citas | Se publicó una consulta por COP 25.000. La reserva de las 09:00 llegó a la agenda como «Tienda virtual». La factura #2 dejó la cita atendida a crédito y abrió el ticket. | Se publicó un corte por COP 25.000. La reserva de las 10:00 llegó a la agenda desde la tienda. El POS rechazó la primera facturación con la caja cerrada. Se abrió la caja de prueba con COP 0 y se repitió. La cita quedó atendida con la factura #2 a crédito. |
| Pedido e inventario | Con una unidad de la montura, la tienda creó el pedido #F87BBFE3 por COP 50.000. En el POS quedó «Entregado» y «Facturada» tras simular el flujo. El catálogo mostró «Agotado» y «0 disponibles». | Con una unidad de la cera, la tienda creó el pedido #DA307C1E por COP 40.000. En el POS quedó «Entregado» y «Facturada» tras simular el flujo. El catálogo mostró «Agotado» y «0 disponibles». |
| Imágenes | Se subió un PNG de 160 × 120 px a la montura. El navegador cargó correctamente el mismo archivo de Cloudflare R2 en el POS y en la tienda. | Se subió un PNG de 160 × 120 px a la cera. El navegador cargó correctamente el mismo archivo de Cloudflare R2 en el POS y en la tienda. |
| Documentos | Se creó la historia #1 y la orden #1 quedó vinculada a ella. Se descargaron ambos PDF de una página. La historia quedó en carta y la orden en media carta. | No aplica. |

Los estados «Entregado» y las facturas corresponden a operaciones ficticias en las empresas de prueba. No hubo cobros ni despachos reales. Se usó el selector nativo de archivos de Chrome para la subida de PNG.

## Ensayo de salida a producción

Se ejecutó una instalación limpia de Administración, POS y E-commerce en bases MySQL locales aisladas, con configuración de producción, datos de demostración desactivados y una cuenta sintética de Administración.

| Verificación | Resultado |
| --- | --- |
| Instalación | **Aprobada.** Las tres aplicaciones completaron sus migraciones y datos base, y generaron los archivos de configuración, rutas y vistas. Quedó un único administrador de plataforma y cero compañías, usuarios del POS, sucursales, productos o tiendas. |
| Base heredada | **Aprobada.** Una sucursal sintética creada en el esquema anterior conservó su vínculo con la empresa al migrar el maestro a Administración. En el esquema nuevo se comprobó que el POS consulta sucursales, usuarios y tipos de negocio en la base operativa. |
| Respaldo y restauración | **Aprobados en local.** Se generaron respaldos de ambas bases y se restauraron en bases desechables. Coincidieron los objetos del esquema y el conteo por tabla. Administración tenía 34 objetos y 104 filas. POS y E-commerce tenían 130 objetos y 1.774 filas. |
| Métodos de pago web | **Aprobados.** Se retiró la opción Tarjeta del checkout porque no hay pasarela integrada. El servidor rechaza el método antes de enviar un pedido al POS. El formulario ofrece transferencia, QR y contraentrega. |
| Regresión | **181 pruebas aprobadas.** 19 de Administración, 151 del POS y 11 de E-commerce. |

El ensayo corrigió la creación de una empresa vacía por la migración histórica, la conexión de las relaciones operativas de la empresa y un seeder de la tienda que intentaba insertar un usuario de ejemplo en una tabla inexistente.

La restauración descrita en este apartado corresponde al entorno local. Las verificaciones posteriores del hosting y de los recorridos en producción se documentan arriba.

## Pruebas de borde entre E-commerce y POS

- **Reservas:** en la empresa ficticia de Óptica #55 se guardó una cita para el 25/11 a las 09:00. El POS dejó de ofrecer ese cupo. Tanto la tienda como el POS rechazaron la segunda cita del mismo cliente a las 09:30. La cancelación desde la tienda devolvió las 09:00 al selector del POS.
- **QA-INT-021 · Precio desactualizado en checkout.** En el navegador se agregó la montura al carrito por COP 50.000 y luego se cambió su precio en el POS a COP 54.000. Con envío de COP 2.000, la tienda mostró COP 52.000 antes de enviar, pero el pedido ficticio #F73FBB04 quedó por COP 56.000. Se corrigió el carrito y el checkout para leer precios e impuestos vigentes. El POS compara el total antes de cupones y la moneda con los del resumen mostrado. Cuando cambian, rechaza la solicitud antes de crear la venta o consumir stock. La tienda conserva el carrito para revisar y reenviar.
- **QA-INT-022 · Conteo incorrecto de productos disponibles.** Una montura agotada se mostraba con el botón deshabilitado, pero contaba como disponible en dos secciones del catálogo. Se corrigió el conteo inicial y el contador al filtrar. Los productos agotados siguen visibles con su estado.

Las pruebas automatizadas también cubrieron el rechazo de un producto retirado del catálogo, la aceptación del importe vigente y el conteo de un producto con cero unidades.

### Verificación en Chrome local

Se repitieron ambos casos en la empresa ficticia de Óptica #55, con una sesión aislada de Chrome y pago contraentrega de prueba.

| Caso | Resultado |
| --- | --- |
| QA-INT-021 · Cambiar el precio con el checkout abierto | **Aprobado.** Con una unidad en el carrito, el total inicial era COP 56.000. Se cambió el precio de la montura de COP 54.000 a COP 55.000 en el POS. La tienda rechazó el importe anterior, conservó la unidad en el carrito y mostró un aviso para revisar el total. El inventario siguió en una unidad y el POS no registró el intento. Al reenviar por COP 57.000, se creó el pedido ficticio #D925457D, vinculado a la venta #24 del POS, y el stock pasó a cero. |
| QA-INT-022 · Agotar y filtrar un producto | **Aprobado.** La montura siguió visible como «Agotado» y el botón para agregarla quedó deshabilitado. El catálogo mostró «0 disponibles» antes y después de buscar «Montura ficticia». La portada también mostró cero productos disponibles. |

La ejecución no requirió cambios de código. Las operaciones fueron ficticias y quedaron sin cobro ni despacho.

## Segunda ejecución de los recorridos de punta a punta

Se repitieron los flujos en el navegador, primero Barbería y luego Óptica. Administración confirmó que las empresas QA #56 y #55 seguían activas. Se conservaron sus dominios y se generaron pedidos, reservas y documentos nuevos con datos ficticios.

| Recorrido | Resultado |
| --- | --- |
| Barbería #56 | La cera publicada pasó de una unidad disponible al pedido #A0F719E8 por COP 40.000. El pedido #4 se marcó entregado, se facturó en el POS y la tienda mostró «Entregado». El corte del 24/11 a las 10:30 llegó desde «Apartar cupo», conservó su hora al asignar el barbero y quedó atendido con la factura #5 por COP 25.000. El reporte mostró dos cortes acumulados por COP 50.000, igual al efectivo esperado de caja para ambos cortes. |
| Óptica #55 | La montura se repuso y el pedido #0BE0B33B mostró COP 50.000 más COP 2.000 de envío. El pedido #4 se facturó en el POS y la tienda mostró «Entregado» con COP 52.000. El stock quedó en cero. La cita del 24/11 a las 11:00 se canceló en la tienda, se verificó cancelada en el POS y se volvió a reservar el mismo cupo. La factura #5 quedó por COP 25.000 a crédito y apareció en cartera. Se creó la historia #4 y la orden #4 quedó vinculada a ella. |

No se detectaron fallos nuevos en estos recorridos. No se volvieron a aprovisionar las empresas. Se usaron las ya activadas en las rondas anteriores y se verificaron los flujos con operaciones nuevas.

## Reprueba de punta a punta: Barbería y luego Óptica

Los dos recorridos se hicieron en el navegador con clientes, reservas, pedidos y comprobantes ficticios. No hubo cobros reales ni despacho.

| Etapa | Barbería, empresa QA #56 | Óptica, empresa QA #55 |
| --- | --- | --- |
| Administración y POS | Se creó una empresa nueva, se activó en tres pasos y su administrador ingresó al POS. Se confirmó la identificación de la empresa y COP en Configuración. | Se revalidó la empresa activada desde cero en la ronda anterior. Su administrador entró a «Panel Óptica». Se guardó un envío de COP 2.000 en Configuración. |
| Publicación y pedido | Se publicaron una cera de COP 40.000 y un corte de COP 25.000. El pedido #A69840E6 apareció en Pedidos web. El POS rechazó facturarlo mientras estaba pendiente y lo contabilizó después de marcar la entrega ficticia. | El pedido #C9B82623 mostró COP 50.000 de montura y COP 2.000 de envío. La tienda y el POS coincidieron en COP 52.000. Se verificó que «Entregado» se propagó a «Mis pedidos» al actualizarlo en el POS, y se facturó el pedido. |
| Reserva, atención y factura | La reserva de las 09:30 llegó desde «Apartar cupo». Se asignó un barbero sin cambiar la hora y el corte quedó atendido con factura #2 y ticket en pestaña nueva. Caja mostró COP 25.000 y el reporte mostró un corte facturado por el mismo importe. | La reserva de las 10:00 llegó desde «Agendar cita». Se canceló en el POS, se reflejó en la tienda y se volvió a reservar el mismo cupo. La consulta quedó atendida con factura #3 a crédito y saldo por cobrar de COP 25.000. |
| Reportes y documentos | Mientras el pedido estaba pendiente, el reporte corregido mostró COP 25.000. Después de facturarlo, mostró COP 65.000 en total. | El cliente de la tienda apareció en Pacientes. Se generó la orden #3 desde la historia #3 y se confirmó el vínculo. El reporte mostró COP 77.000 tras facturar el pedido, separados en COP 52.000 recaudados por contraentrega y COP 25.000 de crédito otorgado. |

### Fallos detectados y corregidos

- **QA-INT-016 · Reportes de ventas y recaudo.** El tablero y los reportes incluían pedidos web pendientes como ventas y recaudo. Ahora usan el mismo criterio de facturación que la lista de facturas. Se verificó la exclusión antes de facturar y la inclusión después.
- **QA-INT-017 · Numeración contable entre empresas.** La factura de la consulta en Óptica falló con 500 cuando Barbería ya tenía el mismo consecutivo diario. Se aplicó una migración que hace único el consecutivo dentro de cada empresa. El reintento funcionó y ambas empresas conservaron el consecutivo `VS-20261119-0001` en sus propios libros.
- **QA-INT-018 · Espera circular en checkout.** El POS intentaba notificar a E-commerce mientras esta esperaba la respuesta del POS, lo que consumía unos 10 segundos. La creación conserva el evento y devuelve el pedido directamente. La repetición con el pedido #D34CFDBC tardó alrededor de 0,16 segundos desde el envío hasta mostrar el detalle en el navegador local.
- **QA-INT-019 · Estado del pedido no sincronizado.** Los cambios hechos desde el panel de pedidos del POS no se publicaban. Ahora se guardan y se envía el evento a la tienda. El cliente vio «Entregado» en Óptica tras actualizarlo en el POS. Si el envío falla, queda disponible para reintento en la bandeja de salida.
- **QA-INT-020 · Colisión de sesiones locales.** Administración y E-commerce compartían el nombre predeterminado de cookie cuando se usaban en el mismo host. Ahora las cookies predeterminadas son distintas. Se confirmó en el navegador que iniciar sesión en la tienda de Barbería no cerró la sesión de Administración.

Última ejecución completa: **180 pruebas automatizadas aprobadas** (150 POS, 19 Administración y 11 E-commerce).

## Prueba integrada de Óptica desde cero

Se completó en el navegador el recorrido Administración → POS → E-commerce con la misma empresa ficticia, **QA Óptica Integral 20261119 (#55)**.

| Paso | Resultado comprobado |
| --- | --- |
| Administración | Se creó la empresa con su administrador principal y tienda local. Se eligió Óptica mensual, se registró un comprobante ficticio de COP 70.000 y se ejecutó el aprovisionamiento en el tercer paso. La pantalla indicó «Empresa activa». |
| Acceso y configuración del POS | El administrador nuevo inició sesión y abrió el Panel Óptica. Configuración mostró el nombre, identificación y dirección de la empresa creada en Administración, y moneda COP. |
| Catálogo hacia la tienda | El POS publicó una montura ficticia de COP 50.000 con dos unidades y una consulta ficticia de COP 25.000. La tienda recién creada mostró la montura en el catálogo y la consulta en «Agendar cita». |
| Pedido hacia el POS | El cliente ficticio se registró y envió una montura contraentrega. El pedido web #D73C0C41 y el pedido #1 del POS mostraron una unidad por COP 50.000. El POS lo dejó «Recibido / por validar», con pago pendiente. No hubo cobro real ni despacho. |
| Cita y cancelación | Se reservó la consulta del 23/11 a las 09:00 desde la tienda. «Mis citas» y la agenda del POS mostraron el mismo cliente, servicio y hora. La agenda identificó el origen «Tienda virtual». La cancelación desde «Mis citas» se reflejó en el POS. |
| Óptica | El cliente registrado en la tienda apareció en Pacientes. Se creó su historia #2 y se generó la orden #2 desde esa historia. La orden quedó vinculada al mismo paciente y a la historia #2. Los formatos PDF se verificaron visualmente en la ronda anterior. |

**QA-INT-015 · Pedidos web bloqueados en el POS.** El plan principal pagado y las aplicaciones habilitadas permitían comprar en la tienda, pero el POS devolvía 403 al abrir «Pedidos web». El POS exigía una suscripción pagada independiente de E-commerce. Se corrigió para que use el plan principal pagado y exija que POS y E-commerce estén habilitados. En la misma sesión se comprobó que el menú apareció, el listado cargó y el pedido #1 pudo abrirse con su montura e importe correctos.

Los datos de QA #55 quedaron disponibles en el entorno local para reproducir el recorrido. No se modificaron los dominios ni las configuraciones de las demás empresas.

Pasaron **178 pruebas automatizadas**: 148 del POS, 19 de Administración y 11 de E-commerce.

## Cierre de la reprueba del 19/11/2026

| Flujo | Verificación en el navegador |
| --- | --- |
| Citas del POS | En una instalación aislada con datos ficticios, se creó una cita, se canceló y se volvió a reservar el mismo cupo del 23/11 a las 09:00. Se facturó la nueva reserva. En la repetición tras la corrección, la cita de las 09:30 pasó a Atendida y la agenda quedó en su pestaña con el ticket #2 en otra. |
| Historial del catálogo | Se dio de baja un servicio y un contacto ficticios con citas previas. Se verificó que el servicio aparecía en «Eliminados», que la factura y el ticket conservaban el servicio, y que la agenda conservaba ambas citas y sus facturas. La eliminación de una categoría y un impuesto sin uso se comprobó en la suite aislada. |
| Óptica | En el navegador se creó un paciente ficticio, se guardó la historia #1 y se generó la orden #1 con el paciente y la historia preseleccionados. Se descargaron y se revisaron ambos PDF de una página: carta (612 × 792 pt) y media carta (396 × 612 pt). La empresa de prueba no tenía logo y los documentos se renderizaron sin él. |
| E-commerce | Los dominios locales de las tiendas activas de Óptica y Barbería cargaron y pidieron iniciar sesión al intentar reservar. Para probar escrituras se usó una instancia local de la tienda conectada a la empresa QA #53. El cliente ficticio se registró, agregó un producto, envió dos pedidos de prueba contraentrega y pudo verlos. No hubo cobro ni despacho. |
| Reserva desde E-commerce | El servicio apareció en la agenda de la tienda y se reservó por separado del carrito. «Mis citas» mostró la reserva del 23/11 a las 09:00 y permitió cancelarla. El POS registró la cita #6 con origen E-commerce y estado Cancelada. |

### Fallos detectados y corregidos en esta ronda

- **QA-INT-012 · Ticket de cita.** El código del diálogo se colocaba en una pila que el layout no imprimía. Ahora el POS carga el controlador del diálogo y actualiza la agenda. Se verificó la apertura en pestaña separada en el POS. En una prueba controlada de ventana emergente bloqueada, quedó disponible «Abrir ticket» sin abandonar la agenda.
- **QA-INT-013 · Agenda tras la baja de un servicio.** La agenda daba 500 al intentar leer el nombre del servicio archivado. La relación histórica conserva servicios y contactos dados de baja. Se reabrió la agenda después de ambas bajas y se confirmó que seguían visibles el servicio, el contacto y el enlace a la factura. La corrección impide facturar citas nuevas con un servicio o contacto archivado.
- **QA-INT-014 · Diferencia en el total de E-commerce.** La primera compra mostraba 50,00 antes de enviar el pedido y el POS guardó 58,50 debido al envío. El carrito y el checkout ahora leen la tarifa del POS, y el catálogo usa su moneda. En la segunda compra, el checkout, el detalle del pedido #255471F6 y la venta POS #2 coincidieron en USD 58,50, incluido el envío de USD 8,50 según la configuración existente de la empresa QA.

Los casos de esta ronda se ejecutaron en Barbería y Óptica con datos ficticios. La prueba de Óptica usó un plan configurado en una base aislada. La tienda de prueba usó una empresa QA ya habilitada en Administración. El alta de una sola empresa nueva de Óptica con su tienda, recorriendo los tres sistemas consecutivamente desde un estado vacío, no se repitió en este navegador.

## Reprueba manual de facturación de cita

- Se guardó la cita ficticia **#5** para el 19/11/2026 a las 09:00 en Sucursal Principal. La agenda mostró el cliente, el servicio, el barbero y el estado «Pendiente de confirmar».
- Se facturó desde la agenda por COP 35 a crédito. Se verificaron la factura **#7** con el servicio correcto, el saldo por cobrar de COP 35 y la cita en estado «Atendida» con «Ver factura».
- Con el filtro hasta el 19/11, el reporte de cortes mostró **1 corte y COP 35 facturados** para el barbero de prueba.
- **QA-INT-012 · Ticket de cita, severidad baja.** La factura se guardó, pero el navegador integrado mostró el ticket #7 en la pestaña que antes contenía la agenda. El comportamiento esperado era conservar la agenda y abrir el ticket en otra pestaña. Falta reproducirlo en un navegador convencional y revisar el caso en que se bloquea la nueva pestaña.
- La cancelación con reutilización del cupo y las eliminaciones de catálogo siguen cubiertas en la base aislada. La cita #5 se conserva atendida y facturada como evidencia.

## Reejecución de agenda, catálogo e integración

- **POS, pruebas aisladas:** pasaron 13 pruebas con 95 verificaciones sobre agenda, cortes, eliminación de catálogo y Óptica. Incluyeron crear, cancelar, volver a reservar, facturar una sola vez y confirmar el corte en el reporte. También verificaron historias clínicas, impresión y uso de la orden médica en una venta.
- **Administración y tienda:** volvieron a pasar las 19 pruebas de Administración y las 11 de E-commerce. La tienda de QA de la empresa #53 figura habilitada con el dominio `qa-flujo.barberia.test`. El navegador no pudo resolver ese dominio, de modo que la verificación de compra y reserva en la tienda activa permanece pendiente.
- **Navegador, agenda:** en la empresa #54 se abrió y preparó una cita de QA para el 19/11/2026 a las 09:00, con el servicio de COP 35, el barbero de prueba y la sucursal principal. Se verificaron las opciones de cliente, servicio, barbero y hora. La cita quedó sin guardar a la espera de confirmación para registrar la reserva en el entorno compartido. Tampoco se ejecutaron eliminaciones en ese entorno.

## Seguimiento final de cartera

En el navegador se confirmaron dos anulaciones sobre registros sintéticos de COP 10 de la empresa #54.

| Operación | Saldo después de anular | Caja | Libro diario |
| --- | --- | --- | --- |
| Abono en efectivo de la factura #1 | Por cobrar: COP 1.030, antes COP 1.020 | Salida de COP 10 | ARC-20261118-0001. Débito a Clientes y crédito a Caja por COP 10. |
| Pago en efectivo de la compra #1 | Por pagar: COP 515, antes COP 505 | Entrada de COP 10 | APG-20261118-0001. Débito a Caja y crédito a Proveedores por COP 10. |

Los movimientos quedaron marcados «Anulado» en cartera. El efecto conjunto sobre la caja fue cero y ambos asientos quedaron cuadrados.

Se ejecutaron las suites vigentes en bases SQLite en memoria. Pasaron **147 pruebas del POS, 19 de Administración y 11 de E-commerce**. El ciclo de citas y la eliminación del catálogo siguen verificados en la base aislada. El navegador abrió el login de Administración y devolvió 404 al acceder a E-commerce por la IP local, que no está registrada como dominio de tienda. La experiencia de una tienda activa y los flujos de Óptica no quedaron verificados en el navegador en esta corrida.

## Corrección de los hallazgos de la reprueba

| Hallazgo | Verificación posterior |
| --- | --- |
| QA-INT-008 | El asiento «QA ASIENTO CON CONTRAPARTIDA VACÍA» se registró desde el navegador con COP 8 de débito y crédito. Los campos contrarios se dejaron vacíos. También se agregaron mensajes de validación visibles. |
| QA-INT-009 | El selector de cita muestra clientes activos y excluye al proveedor de la prueba. La prueba aislada verificó también el rechazo de una solicitud con un proveedor. Los registros históricos siguen permitiendo conservar su contacto original. |
| QA-INT-010 | Búsqueda y carrito muestran «Sin control de inventario» para el corte de prueba. La venta continúa disponible. |
| QA-INT-011 | El reporte muestra «Recaudo por método» y «Crédito otorgado» en líneas separadas. En Cuentas por cobrar, el crédito original no tiene acción de anulación. La prueba aislada comprobó el rechazo de esa anulación y que, al revertir un abono real, el crédito original no aumenta el saldo pagado. |

### Verificaciones adicionales

- **Navegador, caja:** apertura en cero, entrada de fondo por COP 20 y salida por consignación de COP 5. El efectivo esperado fue COP 15 antes de la venta mixta.
- **Navegador, pago mixto:** factura #6 por COP 35, con COP 10 en efectivo, COP 10 con tarjeta, COP 5 por transferencia y COP 10 a crédito. Cartera mostró COP 25 pagados y COP 10 pendientes.
- **Navegador, anulaciones y eliminaciones:** se revisó la confirmación personalizada del abono real. No se confirmó la anulación ni se eliminaron registros en la base compartida.
- **Base aislada de pruebas:** alta de cita, cancelación, rechazo de facturación de la cita cancelada, reutilización del cupo, facturación única y un corte en el reporte del barbero. También se probaron reversión de abonos y pagos a proveedores y eliminación de datos de catálogo de prueba.

La última ejecución completa del POS pasó **147 pruebas y 807 verificaciones**.

## Reprueba en tiempo real después de las correcciones

Se abrieron los **26 accesos** del menú del POS de Barbería en el navegador integrado. Los importes corresponden a operaciones sintéticas de la empresa #54. Los números de documentos permiten reproducir el cruce.

| Área | Resultado observado en el navegador |
| --- | --- |
| Inicio y sesión | Se usó la sesión del administrador QA. El tablero y los módulos cargaron. No se repitieron el inicio de sesión ni la activación desde Administración. |
| Roles, permisos y usuarios | Se creó un rol propio, se editó el nombre del barbero y se confirmó que mantuvo su rol. El alta de usuario no ofreció el rol técnico ni los roles de otra empresa en la verificación anterior. |
| Configuración | Persisten COP, envío fijo de cero, cupones vacíos y paleta Esmeralda. No se volvió a cargar logo ni QR. |
| Catálogos | Alta, consulta y edición de categoría, sucursal, contacto, impuesto y cuenta contable. Alta y edición del servicio QA. Su precio cambió de COP 30 a COP 35 y la factura histórica conservó COP 30. |
| Compras e inventario | Compras #2 y #3 por COP 525 cada una, en efectivo y transferencia. La compra #1 a crédito siguió visible. Los dos ingresos subieron la existencia de 0 a 2. Los ajustes manuales de entrada y salida cambiaron el stock de 2 a 3 y de 3 a 2. |
| POS, facturas y ticket | Ventas #2, #3, #4 y #5 por COP 30 cada una, en efectivo, tarjeta, transferencia y crédito. La factura #2 abrió ticket en otra pestaña. El POS rechazó un intento con texto de cliente escrito sin seleccionar la coincidencia. |
| Cuentas por cobrar | En la factura #1 se registraron tres abonos de COP 10 por efectivo, tarjeta y transferencia. Se confirmaron los tres asientos de recaudo y el saldo final de COP 1.020. La factura #5 a crédito agregó un saldo de COP 30. |
| Cuentas por pagar | En la compra #1 se registraron dos pagos de COP 10 por transferencia y efectivo. El saldo bajó de COP 525 a COP 505. Se listaron dos asientos de pago. |
| Devoluciones | Desde factura se cargaron las líneas. Devoluciones #1 y #2 por COP 30, en efectivo y banco. La primera registró una salida en caja. Al reabrir la línea ya devuelta, el disponible era cero y el campo de cantidad quedó deshabilitado. |
| Agenda y reporte de cortes | El servicio facturable, cliente, barbero y sucursal cargaron. El día actual aparecía seleccionable sin horas al terminar la jornada. El día siguiente mostraba 09:00–17:30 en intervalos de 30 minutos. Se guardó el 20/11/2026 como fecha sin atención, persistió en el calendario y desapareció de la lista de fechas reservables. El reporte de cortes abrió y quedó en estado vacío. No se registró ni facturó una nueva cita en esta corrida. |
| Gastos, saldos iniciales y libro diario | Gastos en efectivo, banco y crédito por COP 5 cada uno, con asientos GS-0001 a GS-0003. Se guardó saldo inicial de Bancos por COP 100. El asiento manual cuadró con débitos y créditos de COP 12 después de escribir ceros explícitos en los otros campos. |
| Caja | Apertura con fondo de cero. Se conciliaron movimientos de venta, devolución, gasto, abono y pago. Para COP −5 esperados y COP 0 contados, el sistema exigió un motivo. Al ingresarlo cerró la caja y dejó COP 5 de diferencia en el historial. |
| Reportes y cierre contable | Reporte general con cinco ventas por COP 1.170, sin los cajeros externos ni el importe ajeno de COP 50.000. Antes de cerrar, el estado de resultados mostraba COP 1.060 de ingresos y COP 515 de gastos y costo. El asiento CI-20261118-0001 registró COP 545 de utilidad y apareció en el historial de cierres. |

### Hallazgos nuevos

- **QA-INT-008 · Asiento manual, severidad media.** Un asiento que totaliza COP 12 a cada lado permanece en el formulario si las contrapartidas sin importe se dejan vacías, sin un error visible. El mismo asiento se registró al escribir cero en esos campos. Aceptar campos vacíos como cero o informar junto al campo qué dato falta.
- **QA-INT-009 · Agenda, severidad media.** El selector «Cliente» incluye a `QA Proveedor Integral 20261118`, creado con tipo Proveedor. Restringir la selección a contactos habilitados como clientes y aplicar la misma regla al guardar.
- **QA-INT-010 · Punto de venta, severidad baja.** El servicio no inventariable `QA Reprueba Corte` muestra «Disponible: 999999999.000» en búsqueda y carrito. Mostrar que es un servicio sin control de inventario.
- **QA-INT-011 · Cartera y reportes, severidad media.** En «Cuentas por cobrar», el importe original de crédito aparece en el historial junto a los abonos reales y con botón «Anular». «Pagos por método» lista COP 1.080 como `CREDIT` junto al recaudo efectivo y bancario. Distinguir monto financiado de recaudo y comprobar que la acción de anular solo se ofrezca cuando corresponda. La acción sobre el crédito original no se ejecutó.

### Cobertura manual restante

La revisión se limitó al POS de Barbería. Falta repetir el alta, cancelación y facturación de citas, el reporte de cortes con datos, eliminaciones del CRUD, anulaciones de abonos, movimientos de caja manuales y combinaciones de métodos en una misma venta. También quedan fuera de esta corrida Óptica, E-commerce y el aprovisionamiento de otra empresa. El registro de QA y sus documentos se conservaron para reproducir los resultados.

## Resultado después de las correcciones

| Hallazgo | Corrección y validación |
| --- | --- |
| QA-INT-001 | Los roles personalizados quedaron asociados a una empresa. Los roles base se pueden consultar y asignar, y su configuración compartida es de solo lectura. El navegador confirmó que el rol de la prueba anterior desapareció. Una regresión comprobó que otra empresa no puede verlo ni editarlo y que ambas pueden usar el mismo nombre para sus propios roles. |
| QA-INT-002 | Sin preferencias guardadas, Configuración inicia en COP, con envío de cero y cupones vacíos. Validado por prueba automatizada. Las preferencias ya guardadas se conservan. |
| QA-INT-003 | Usuarios y Roles comparten el filtro de permisos por tipo de negocio y servicios habilitados. Se verificó el formulario en el navegador y se comprobó que el servidor rechaza una asignación de rol ajeno o técnico. |
| QA-INT-004 | El plan de cuentas muestra los tipos de cuenta en español. Validado en el navegador. |
| QA-INT-005 | El filtro de cajeros se limita a la empresa activa. El resumen usa pagos vigentes de las ventas incluidas en los mismos filtros. En la empresa #54 desaparecieron los cajeros ajenos y el importe de COP 50.000. Cubierto también por regresión automatizada. |
| QA-INT-006 | La pantalla de devoluciones permite buscar una venta y el detalle de la factura enlaza al mismo formulario. En el navegador la venta de QA cargó el producto y la cantidad disponible. La prueba automatizada verificó el registro de la devolución y la reposición de inventario. |
| QA-INT-007 | El cierre presenta los errores junto a los campos. En el navegador se cerró la sesión de QA con COP 0 esperados y contados. Se confirmó el mensaje «Caja cerrada» y que ya no había una caja abierta. |

La migración de roles se aplicó en la base local. Los roles anteriores con usuarios asignados se conservaron en las empresas identificadas. Los roles anteriores sin usuarios ni propietario identificable se conservaron fuera del listado operativo.

La suite completa del POS pasó **145 pruebas y 771 verificaciones**. La tabla de fases y los hallazgos de abajo conservan el resultado de la primera corrida.

## Fases

| Fase | Alcance | Estado | Resultado / evidencia |
| --- | --- | --- | --- |
| 1 | Creación, activación y configuración de empresa | Aprobado | Empresa #54 creada, plan Barbería mensual pagado y activación completada. El administrador principal accede al POS de la nueva empresa. |
| 2 | Roles, permisos, usuarios, sucursales y configuración | Parcial con hallazgos | Alta y consulta del barbero verificadas. Se visualizó la sucursal principal. Esmeralda, COP y envío fijo de 0 persistieron al volver a Configuración. Pendientes CRUD de sucursales y pruebas de permisos efectivos. |
| 3 | Impuestos, cuentas contables, saldos iniciales y catálogo | Parcial con hallazgos | Alta de IVA QA 5 % y cuenta 519999. Alta y edición de la categoría. Formulario de saldos iniciales accesible. Pendiente registrar saldos y completar el CRUD. |
| 4 | Contactos, proveedores, productos, inventario y compras | Flujo principal aprobado | Altas de cliente, proveedor y producto verificadas. Compra #1 a crédito por COP 525. Existencia de 0 a 1, cuenta por pagar por COP 525 y asiento balanceado. |
| 5 | Caja, punto de venta, facturas y cuentas por cobrar | Venta a crédito aprobada | El POS exige caja abierta. Apertura con fondo cero, venta y factura #1 por COP 1.050, ticket en pestaña nueva, existencia de 1 a 0 y cuenta por cobrar por COP 1.050. |
| 6 | Agenda, devoluciones, gastos, cuentas por pagar y libro diario | Parcial | La agenda muestra los cinco estados, dos turnos por día y el calendario de fechas sin atención. Los formularios de devolución y gasto abren. Cuentas por pagar y libro diario abren sin registros. Pendientes reservas, cambios de estado, devoluciones, gastos, pagos y asientos. |
| 7 | Reportes, estado de resultados y validación de cruces | Parcial con hallazgos | El reporte de cortes conserva el filtro. La venta dejó COP 1.000 de ingresos y COP 500 de costo en el estado de resultados. El reporte general presenta datos inconsistentes (QA-INT-005). |
| 8 | Eliminaciones, cierre de caja y cierre contable | Parcial con hallazgos | Se intentó cerrar caja con esperado y contado en cero. La sesión siguió abierta. Se visualizó el formulario de cierre contable. |

## Hallazgos

### QA-INT-001 — Roles creados en otra empresa visibles en la nueva empresa

- **Severidad:** Alta.
- **Módulo:** POS / Administración / Roles y permisos.
- **Estado:** Corregido.
- **Pasos:** Crear y activar la empresa aislada `QA Integral POS 20261118` (#54), iniciar sesión con su administrador y abrir **Administración > Roles y permisos**.
- **Resultado esperado:** Solo deben mostrarse roles propios de la empresa nueva, además de los roles base definidos para el tipo de negocio.
- **Resultado obtenido:** Se muestra `QA Recepción 20261114`, rol de una empresa de pruebas anterior, con permisos configurables.
- **Impacto:** La gestión de roles no está aislada por empresa; un cambio podría afectar a otras compañías.
- **Evidencia:** `http://127.0.0.1:8000/security/roles`, sesión de empresa #54.

### QA-INT-002 — Moneda y envío iniciales no definidos durante el alta

- **Severidad:** Alta.
- **Módulo:** POS / Configuración.
- **Estado:** Corregido.
- **Pasos:** Iniciar sesión con el administrador de la empresa nueva #54 y abrir **Administración > Configuración**.
- **Resultado esperado:** Una empresa recién activada debe iniciar con valores propios predeterminados para Colombia o sin preferencias comerciales configuradas.
- **Resultado obtenido:** En la primera visita se observaron moneda `USD` y envío fijo `8.5`. Tras guardar, se verificó moneda `COP`, envío `0` y campo de cupones vacío. Los textos `BIENVENIDO10=10` y `PROMO15=15` visibles tras guardar son ejemplos del campo.
- **Impacto:** La configuración inicial puede mostrar una moneda o tarifa inesperadas. El origen de ambos valores iniciales queda por comprobar.
- **Evidencia:** `http://127.0.0.1:8000/settings`, sesión de empresa #54.

### QA-INT-003 — Permisos de otros negocios aparecen al crear usuarios de Barbería

- **Severidad:** Media.
- **Módulo:** POS / Administración / Usuarios.
- **Estado:** Corregido.
- **Pasos:** En la empresa #54 abrir **Administración > Usuarios > Nuevo usuario**.
- **Resultado esperado:** Una empresa de Barbería debe ofrecer únicamente roles y permisos aplicables a sus módulos.
- **Resultado obtenido:** El formulario ofrece el rol técnico `customer`, el rol ajeno `QA Recepción 20261114` y permisos de E-commerce, óptica y restaurante.
- **Impacto:** Un administrador puede asignar capacidades que no corresponden al servicio contratado y confundir la operación.
- **Evidencia:** `http://127.0.0.1:8000/security/users/create`, sesión de empresa #54.

### QA-INT-004 — Tipos de cuenta en inglés en el PUC

- **Severidad:** Baja.
- **Resultado obtenido:** En `/accounting/accounts` la columna de tipo muestra claves como `asset`. La interfaz debe presentar etiquetas en español, por ejemplo «Activo».

### QA-INT-005 — El reporte general muestra cajeros ajenos y pagos sin ventas

- **Severidad:** Alta.
- **Pasos:** Entrar como administrador de la empresa #54 y abrir **Reportes**, con el intervalo predeterminado del 1 al 18 de noviembre de 2026 y la sucursal «Todas».
- **Resultado esperado:** El filtro debe ofrecer solo cajeros de la empresa y los pagos deben corresponder a sus ventas.
- **Resultado obtenido:** El filtro muestra `QA Administrador 20261114` y `QA Barbero 20261114`. «Pagos por método» muestra `CASH $50,000.00` aunque Facturas, Ventas por día y Ventas por cajero están vacíos. Al aplicar «Sucursal Principal», el importe desaparece y los cajeros ajenos siguen en el filtro.
- **Impacto:** El total consolidado puede sobrestimar la recaudación. Queda por identificar el origen del pago mostrado.
- **Evidencia:** `/reports`, empresa #54, con y sin filtro de sucursal.

### QA-INT-006 — El formulario directo de devoluciones no carga las líneas

- **Severidad:** Media.
- **Resultado:** En el acceso del menú a `/returns/create`, ingresar el ID de la venta de prueba no carga los productos ni aparece una acción para buscarlos. No fue posible completar una devolución desde ese acceso.
- **Corrección esperada:** Ofrecer búsqueda de factura y carga de líneas elegibles desde el propio formulario.

### QA-INT-007 — El cierre de caja en cero no se confirmó en la interfaz

- **Severidad:** Media.
- **Resultado:** La caja de QA mostró COP 0 esperados. Al ingresar COP 0 contados y pulsar «Cerrar», el estado visible siguió en `open` y no apareció un mensaje de resultado.
- **Corrección esperada:** Cerrar la caja y mostrar una confirmación, o mostrar el motivo exacto del rechazo.

## Evidencia de las operaciones

- Compra #1, referencia `QA-COMP-20261118`: subtotal COP 500, IVA COP 25, total COP 525 y pagos registrados COP 0. El asiento `CP-20261118-0001` tiene débitos y créditos por COP 525.
- Venta #1, ID interno 3: subtotal COP 1.000, IVA COP 50, total COP 1.050. El ticket se abrió automáticamente en una pestaña nueva y mostró esos importes. El libro diario listó `VS-20261118-0001`. El efectivo esperado de la caja siguió en cero para esta venta a crédito.

## Pruebas automatizadas complementarias

- Suite completa del POS con SQLite en memoria: **141 pruebas aprobadas, 742 verificaciones**.
- La suite ejercitó, entre otros casos, devoluciones, cierres con diferencia, movimientos de caja, abonos de clientes y proveedores y sus anulaciones, saldos iniciales, gastos, asientos balanceados, configuración de horarios y facturación de citas.
- Estas pruebas verifican las reglas de la aplicación. Los resultados manuales quedan consignados en la tabla de fases.

## Alcance de esta ejecución

- La cobertura corresponde a las operaciones y pantallas observadas en el navegador. La apertura de un formulario acredita acceso, no la persistencia ni los efectos de guardarlo.
- El alta de empresa se ejecutó con Barbería. E-commerce y Óptica quedan fuera de esta corrida.
- Los datos de compra, venta y cartera se registraron con contactos sintéticos en la empresa de QA. Quedan sin completar en el navegador las variantes de pago, el CRUD completo, los flujos de agenda con citas guardadas, los asientos manuales, el cierre contable y los casos restantes listados por fase.

## Venta y conciliación en producción del 24/11/2026

Prueba desde el navegador en QA Barbería, Sucursal Principal, con el usuario Administrador QA Barbería y el contacto ficticio Cliente QA Barbería. Se simuló el cobro en efectivo. La factura #3, ID interno 5, abrió su ticket en otra pestaña.

| Fase | Cálculo o resultado esperado | Verificado en el navegador |
| --- | --- | --- |
| Catálogo | Categoría QA Venta Contable 24-11 y producto Pomada ficticia QA Contable 24-11, SKU QA-CONT-2411-01 | Categoría y producto creados. Precio unitario COP 50.000, costo unitario COP 30.000 e IVA del 19 %. |
| Entrada de inventario | 5 unidades ingresadas a COP 30.000 cada una | Entrada registrada y existencia de 5 unidades. |
| Apertura de caja | Fondo inicial COP 20.000 | Sesión abierta con ese valor. |
| Factura | 2 × COP 50.000 = COP 100.000. IVA COP 19.000, descuento COP 0 y total COP 119.000 | El ticket #3 mostró los valores esperados. |
| Salida de inventario | 5 − 2 = 3 unidades | Movimiento de salida de 2 unidades y saldo de 3. |
| Reportes | 1 venta y COP 119.000 de recaudo en efectivo. Sin crédito | El reporte filtrado al 24/11, Sucursal Principal y Administrador QA Barbería mostró 1 venta por COP 119.000, 2 unidades vendidas, recaudo COP 119.000 y crédito COP 0. |
| Estado de resultados | COP 100.000 de ingresos − COP 60.000 de costo = COP 40.000 de utilidad | El informe del 24/11 mostró ingresos de COP 100.000, costo de COP 60.000 y utilidad neta de COP 40.000. |
| Cierre de caja | COP 20.000 de fondo + COP 119.000 de venta = COP 139.000 | COP 139.000 esperados y contados. Diferencia COP 0. |

### Asiento VS-20261124-0002

| Cuenta | Debe (COP) | Haber (COP) |
| --- | ---: | ---: |
| 1105 · Caja | 119.000 | 0 |
| 4135 · Ingreso por venta | 0 | 100.000 |
| 2408 · IVA por pagar | 0 | 19.000 |
| 6135 · Costo de venta | 60.000 | 0 |
| 1435 · Inventario | 0 | 60.000 |
| **Totales** | **179.000** | **179.000** |

### Hallazgo y corrección del cobro con cambio

- Con COP 120.000 recibidos para una factura de COP 119.000, el POS mostró COP 1.000 de cambio y rechazó el cobro. Se completó el recorrido en producción ingresando el importe exacto.
- Se corrigieron en el código local las validaciones de la pantalla y del servidor. El cambio se descuenta del efectivo recibido al guardar los pagos, por lo que caja, contabilidad y reporte reconocen únicamente el efectivo neto. Se mantienen los rechazos por excedentes de tarjeta o con crédito.
- La prueba automatizada registra un cobro con cambio y verifica el pago guardado, el movimiento de caja, el débito contable, el recaudo del reporte y la actualización del inventario.
- Suite completa del POS después de la corrección: 151 pruebas aprobadas y 858 verificaciones.

### Reprueba en producción después del despliegue

El 24/11/2026 a las 09:06, QA Barbería emitió la factura #4, ID 6, por COP 119.000. Se ingresaron COP 120.000 en el POS. El cobro se completó, el ticket se abrió en otra pestaña y el detalle de la factura confirmó COP 1.000 de cambio y COP 119.000 de pago en efectivo.

| Verificación | Resultado observado |
| --- | --- |
| Inventario | 2 unidades vendidas. Existencias de 3 a 1. |
| Libro diario | Asiento VS-20261124-0003. Caja al debe por COP 119.000. Ingreso e IVA al haber por COP 100.000 y COP 19.000. Costo e inventario por COP 60.000 en debe y haber, respectivamente. Totales balanceados en COP 179.000. |
| Caja | Fondo de COP 20.000 y entrada de COP 119.000. Cierre a las 09:07 con COP 139.000 esperados, COP 139.000 contados y diferencia de COP 0. |
| Reportes del 24/11 | Las facturas #3 y #4 sumaron COP 238.000 en ventas y recaudo en efectivo, con 4 unidades vendidas. |
| Estado de resultados del 24/11 | Las dos ventas sumaron COP 200.000 en ingresos, COP 120.000 en costos y COP 80.000 en utilidad neta. |

El hallazgo del cobro con cambio quedó cerrado en producción.

## Compras, cartera y conciliación contable del 24/11/2026

Prueba en producción desde el navegador, en QA Barbería, Sucursal Principal. La compra, la venta y los abonos se registraron con un proveedor y un cliente ficticios, sin movimiento real de dinero. Todos los importes de esta sección están en COP.

| Fase | Resultado observado |
| --- | --- |
| Compra #1, referencia QA-CART-2411-01 | 4 unidades de pomada × 30.000 = 120.000. IVA al 19 % de 22.800. Total y saldo inicial de 142.800. Existencias de 1 a 5. |
| Cuentas por pagar | Abono simulado por transferencia de 42.800. Saldo de 100.000. Segunda transferencia de 100.000 y saldo final de 0, confirmado en el detalle de la compra. |
| Venta a crédito #5 | Una unidad por 50.000 más 9.500 de IVA. Saldo inicial a cobrar de 59.500 y existencias de 5 a 4. |
| Cuentas por cobrar | Abono en efectivo de 19.500. Saldo de 40.000. Abono final por transferencia de 40.000. Saldo de 0, confirmado en el detalle de la factura. |
| Caja | Solo entró el abono en efectivo, de 19.500. Cierre con saldo esperado y contado de 19.500, diferencia de 0. |
| Reporte del día | 3 ventas por 297.500, incluidas las dos ventas de prueba anteriores. Recaudo de 257.500 en efectivo y 40.000 por transferencia. Crédito otorgado de 59.500, que corresponde a financiación histórica y no al saldo pendiente. |
| Estado de resultados del día | Ingresos de 250.000, costo de 150.000 y utilidad neta de 100.000. Respecto al punto de partida, la venta a crédito añadió 50.000 de ingresos, 30.000 de costo y 20.000 de utilidad. Los abonos de cartera no duplicaron ingresos ni gastos. |

| Asiento | Debe | Haber |
| --- | --- | --- |
| CP-20261124-0001 | Inventario (1435) 142.800 | Proveedores (2205) 142.800 |
| PG-20261124-0001 | Proveedores (2205) 42.800 | Bancos (1110) 42.800 |
| PG-20261124-0002 | Proveedores (2205) 100.000 | Bancos (1110) 100.000 |
| VS-20261124-0004 | Clientes (1305) 59.500 y costo de venta (6135) 30.000 | Ingreso (4135) 50.000, IVA (2408) 9.500 e inventario (1435) 30.000 |
| RC-20261124-0001 | Caja (1105) 19.500 | Clientes (1305) 19.500 |
| RC-20261124-0002 | Bancos (1110) 40.000 | Clientes (1305) 40.000 |

### Hallazgo contable. IVA en compras

El asiento de compra cuadra, pero carga los 142.800 completos al inventario. La valoración operativa guarda un costo unitario base de 30.000 y la venta observada da de baja 30.000. En el código, el registro de compra actualiza el costo del producto con el valor base y el asiento de venta usa ese valor. Comprar y luego vender esas cuatro unidades al mismo costo dejaría los 22.800 de IVA en el mayor de inventario.

- Si el IVA es recuperable, el resultado esperado para este caso es un débito de 120.000 a inventario, un débito de 22.800 a IVA recuperable y un crédito de 142.800 a proveedores.
- Si el IVA no es recuperable, puede formar parte del costo. El mismo costo capitalizado debe reflejarse en la valoración del inventario y en el costo de venta según el método adoptado. [NIIF para las PYMES, módulo 13, párrafos 13.5–13.6](https://www.ifrs.org/content/dam/ifrs/supporting-implementation/smes/module-13.pdf?hash=50AF0D976DCC17574F87A19A9FB946BC1A540BFC&la=en)

### Hallazgo de presentación. Financiación en el detalle de factura

El detalle de la factura #5 lista los 59.500 de financiación original debajo de «Pagos», junto a los abonos efectivos de 19.500 y 40.000. El resumen «Pagado» de 59.500 y el saldo de 0 son correctos. Mostrar la financiación como tal evita que la lista se lea como 119.000 de recaudo.

### Correcciones verificadas localmente

- La compra con IVA permite indicar el tratamiento para la factura. Para IVA recuperable, el asiento de prueba debitó 120.000 a Inventario y 22.800 a 2408 con el concepto «IVA descontable en compra». Para IVA no recuperable, debitó 142.800 a Inventario y registró un costo unitario de 35.700. La cuenta por pagar fue 142.800 en los dos casos.
- La venta de las cuatro unidades de cada caso dio de baja el mismo valor registrado en el inventario, 120.000 y 142.800 respectivamente. Se conserva el método de valoración vigente del POS, basado en el costo actual del producto.
- El detalle de ventas separa el crédito original de los pagos aplicados y excluye abonos anulados de esa lista. Las compras históricas conservan su clasificación sin informar y sus asientos.
- Pasaron 153 pruebas del POS con 899 verificaciones. El SQL manual también se ejecutó dos veces en una base MySQL de prueba, conservó la compra existente y dejó una sola columna nueva.

### Instalación en el servidor

Ejecutar primero `database/sql/06_pos_iva_recuperable_compras.sql` en phpMyAdmin, dentro de la base del POS `visionat_pos_core`. En entornos con Artisan se puede aplicar la migración del POS en su lugar. Después, subir los siguientes archivos desde `pos-operativo/`, conservando sus rutas.

- `app/Http/Controllers/PurchaseController.php`
- `app/Http/Requests/PurchaseRequest.php`
- `app/Models/Purchase.php`
- `app/Services/PurchaseService.php`
- `app/Services/AccountingPostingService.php`
- `resources/views/purchases/create.blade.php`
- `resources/views/purchases/show.blade.php`
- `resources/views/sales/show.blade.php`

En producción falta aplicar el cambio y repetir una compra y una venta por cada tratamiento de IVA.

### Reprueba en producción tras la subida de archivos

El 24/11/2026, en QA Barbería, se crearon dos productos ficticios sin existencias previas. Se compraron y vendieron a crédito cuatro unidades de cada producto. Cada compra tuvo una base de COP 120.000, IVA de COP 22.800 y deuda de COP 142.800. Cada venta fue por COP 238.000, que coincidieron con su saldo en cuentas por cobrar. La caja se cerró con COP 0 y diferencia de COP 0.

| Caso | Compra observada en el libro diario | Costo de las cuatro unidades vendidas | Resultado |
| --- | --- | --- | --- |
| IVA recuperable, compra #2, venta #6 | CP-20261124-0002 debitó COP 142.800 a Inventario, sin línea de IVA descontable | VS-20261124-0005 registró COP 120.000 | Falla. Se esperaba debitar COP 120.000 a Inventario y COP 22.800 a IVA descontable. |
| IVA no recuperable, compra #3, venta #7 | CP-20261124-0003 debitó COP 142.800 a Inventario | VS-20261124-0006 registró COP 120.000 | Falla. Se esperaba un costo de venta de COP 142.800. |

El selector de IVA y la vista de factura actualizada están en producción. La factura #5 muestra «Crédito otorgado» por COP 59.500 por separado y un saldo de COP 0, con solo los abonos de COP 19.500 y COP 40.000 en Pagos. El defecto de presentación queda cerrado.

La corrección contable no quedó aplicada en el flujo probado. Verificar en la instalación del POS que la columna `sx_pos_purchases.tax_is_recoverable` esté presente y que se sirvan las versiones actualizadas de `PurchaseController.php`, `PurchaseRequest.php`, `Purchase.php`, `PurchaseService.php` y `AccountingPostingService.php`. Confirmar también la vista `resources/views/purchases/show.blade.php`. Los resultados del navegador no identifican el archivo o la configuración exacta que está causando la discrepancia.

### Validación final en producción

Después de reemplazar los archivos, el 24/11/2026 se repitió el recorrido en QA Barbería con dos productos nuevos y cuatro unidades por caso. Los importes están en COP.

| Caso | Asiento de compra | Asiento de venta |
| --- | --- | --- |
| IVA recuperable, compra #4 y venta #8 | CP-20261124-0004 debitó 120.000 a Inventario y 22.800 a IVA descontable. Acreditó 142.800 a Proveedores. | VS-20261124-0007 reconoció 120.000 de costo y de salida de inventario. Total en debe y haber de 358.000. |
| IVA no recuperable, compra #5 y venta #9 | CP-20261124-0005 debitó 142.800 a Inventario y acreditó 142.800 a Proveedores. | VS-20261124-0008 reconoció 142.800 de costo y de salida de inventario. Total en debe y haber de 380.800. |

Cada compra dejó una cuenta por pagar de 142.800 y cada venta una cuenta por cobrar de 238.000. Las ventas nuevas aportaron 400.000 de ingresos, 262.800 de costo y 137.200 de utilidad. El estado de resultados del día, con las operaciones previas incluidas, mostró 1.050.000 de ingresos, 652.800 de costo y 397.200 de utilidad. La sesión de caja de esta prueba cerró en cero, sin diferencia. La factura histórica #5 mantuvo el crédito separado de los abonos.

El hallazgo del IVA en compras queda cerrado para los recorridos verificados. Las compras #2 y #3 y las ventas #6 y #7 de la prueba anterior conservan sus asientos originales.

## Registro y contabilización de gastos del 24/11/2026

Prueba ejecutada en el navegador en QA Barbería, Sucursal Principal, con gastos ficticios. Los importes están en COP.

| Caso | Resultado |
| --- | --- |
| Efectivo con caja cerrada | El formulario rechazó el gasto y el libro diario no mostró un asiento para el intento. |
| Efectivo, GS-20261124-0001 | Débito de 12.000 en Servicios (5135) y crédito de 12.000 en Caja (1105). Se registró una sola salida de efectivo. |
| Banco, GS-20261124-0002 | Débito de 18.000 en Servicios (5135) y crédito de 18.000 en Bancos (1110). |
| Crédito, GS-20261124-0003 | Débito de 30.000 en Servicios (5135) y crédito de 30.000 en Proveedores nacionales (2205). |
| Caja | Fondo inicial de 50.000, salida de 12.000 y cierre de 38.000 esperados y contados. Diferencia de 0. |
| Estado de resultados | Servicios pasó a 60.000. Los ingresos se mantuvieron en 1.050.000. Los costos y gastos pasaron de 652.800 a 712.800 y la utilidad bajó de 397.200 a 337.200. |

Los tres asientos quedaron balanceados. **Hallazgo abierto:** el gasto a crédito quedó reconocido en el libro diario, pero no apareció en Cuentas por pagar. El formulario tampoco solicita el proveedor. Se verificó en el código que este registro genera un asiento y que la pantalla de cartera consulta únicamente compras pendientes. Por eso el saldo contable de 30.000 no tiene un registro desde el que se pueda identificar al proveedor y aplicar abonos o liquidar la obligación. La corrección debe registrar una obligación vinculada al gasto y descontar los abonos de esa deuda sin volver a cargar la cuenta de gasto.

### Corrección verificada localmente

Un gasto a crédito requiere un proveedor activo y una sucursal. El POS guarda el asiento inicial y la deuda en la misma transacción. La sección «Gastos a crédito» de Cuentas por pagar muestra la obligación, los abonos, los asientos vinculados y el estado pagado.

Se probó una deuda de COP 30.000, un abono de COP 12.000 por transferencia y la liquidación de los COP 18.000 restantes en efectivo. El efectivo generó una salida en Caja. Al anular el pago de COP 18.000, el POS revirtió el asiento y el movimiento de caja y reabrió el saldo por ese importe. Un pago superior al saldo, un pago en efectivo con caja cerrada y una segunda anulación fueron rechazados. El gasto se contabilizó una única vez.

La suite del POS quedó en 154 pruebas aprobadas y 947 verificaciones. El script MySQL se ejecutó dos veces en una base aislada y conservó la obligación y su abono. Los gastos a crédito anteriores a este cambio conservan sus asientos originales. Su proveedor y saldo histórico requieren conciliación individual antes de registrarlos en el auxiliar.

### Instalación de la corrección de gastos

Ejecutar primero `database/sql/07_pos_cuentas_por_pagar_gastos.sql` en phpMyAdmin, dentro de `visionat_pos_core`. Para entornos con Artisan, usar la migración `2026_11_24_120000_create_expense_payables.php` en su lugar. Después, subir desde `pos-operativo/` los siguientes archivos conservando sus rutas.

- `app/Http/Controllers/Accounting/CreditControlController.php`
- `app/Http/Controllers/Accounting/ExpenseController.php`
- `app/Http/Controllers/Accounting/ExpensePayableController.php`
- `app/Http/Requests/ExpenseRequest.php`
- `app/Models/ExpensePayable.php`
- `app/Models/ExpensePayment.php`
- `app/Services/AccountingPostingService.php`
- `resources/views/accounting/credit/expense-payables.blade.php`
- `resources/views/accounting/credit/payables.blade.php`
- `resources/views/accounting/expenses/create.blade.php`
- `routes/web.php`

El hallazgo queda pendiente de verificar en producción después del despliegue.

### Validación en producción después del despliegue

El 24/11/2026 se creó un proveedor ficticio en QA Barbería y se registró un gasto a crédito de COP 30.000. El gasto apareció en Cuentas por pagar con el proveedor y la sucursal. Los asientos quedaron balanceados.

| Operación | Asiento y saldo observado |
| --- | --- |
| Alta del gasto | GS-20261124-0004 debitó COP 30.000 a Servicios (5135) y acreditó COP 30.000 a Proveedores (2205). Saldo COP 30.000. |
| Abono por transferencia | PG-20261124-0003 debitó COP 12.000 a Proveedores y acreditó COP 12.000 a Bancos (1110). Saldo COP 18.000. |
| Liquidación en efectivo | PG-20261124-0004 debitó COP 18.000 a Proveedores y acreditó COP 18.000 a Caja (1105). Saldo COP 0. El efectivo esperado bajó de COP 20.000 a COP 2.000. |
| Anulación del pago en efectivo | APG-20261124-0001 debitó COP 18.000 a Caja y acreditó COP 18.000 a Proveedores. El saldo reabrió en COP 18.000 y el pago quedó marcado como anulado. |
| Cierre y estado de resultados | La caja cerró con COP 20.000 y diferencia de COP 0. Servicios aumentó de COP 60.000 a COP 90.000. La utilidad del día bajó de COP 337.200 a COP 307.200, el importe exacto del gasto original. |

El hallazgo queda cerrado para gastos nuevos. La obligación ficticia conserva COP 18.000 de saldo tras la anulación probada.

## Devoluciones y caja del 24/11/2026

Prueba en producción desde el navegador en QA Barbería, Sucursal Principal. Todas las ventas y los reembolsos se registraron con datos ficticios y no movieron dinero real.

| Caso | Resultado verificado |
| --- | --- |
| Venta #10 con pago mixto | Dos unidades por COP 119.000, incluyendo COP 19.000 de IVA. Pago simulado de COP 59.500 en efectivo y COP 59.500 por transferencia. |
| Devolución parcial en efectivo | Devolución #1 por COP 59.500, con salida en la caja. El asiento DV-20261124-0001 revirtió COP 50.000 de ingreso, COP 9.500 de IVA y COP 30.000 de costo. |
| Segunda devolución por banco | Devolución #2 por COP 59.500. El asiento DV-20261124-0002 revirtió los mismos valores contra Bancos. No generó otra salida de caja. |
| Devolución total | La venta quedó con 2 unidades devueltas y 0 disponibles para devolver. El inventario del producto regresó de 2 a 4 unidades. Las dos devoluciones devolvieron la utilidad del día a su línea base de COP 307.200 antes de las ventas adicionales. |
| Apertura y movimientos de caja | Fondo inicial COP 50.000. La venta mixta y el reembolso en efectivo se compensaron. Se registraron otro cobro en efectivo de COP 49.500, refuerzo por COP 10.000 y retiro por COP 5.000. Efectivo esperado COP 104.500. |
| Cierre con faltante | El POS rechazó el cierre de COP 104.000 sin motivo. Con motivo, cerró y dejó auditada la diferencia de COP -500. |

### Hallazgos abiertos

- **Descuento global.** La factura #11 cobró COP 49.500 después de un descuento de COP 10.000. Al devolver su única unidad, el POS rechazó el reembolso porque el cálculo toma el total original de la línea y no distribuye el descuento global. No se registró devolución ni salida de efectivo para este intento.
- **Ventas a crédito.** La factura #12 tenía COP 59.500 pendientes y ningún abono. El POS solo ofreció reembolsar en efectivo o banco y rechazó la devolución. Falta una forma de devolver el producto y reducir el saldo del cliente cuando no hay dinero que reintegrar.
- **Reportes.** El reporte del día mostró ventas brutas de COP 1.477.500 y el recaudo por método sin restar los dos reembolsos de la venta #10. No mostró un renglón de devoluciones ni un total neto de COP 1.358.500. El libro diario, la caja y el estado de resultados sí reflejaron las devoluciones registradas.

### Corrección local y despliegue

- La devolución prorratea el descuento global usando los valores de la factura y descuenta las devoluciones anteriores al calcular el importe de cada devolución parcial.
- Para ventas a crédito del POS, se reduce primero la cuenta por cobrar. El excedente se reembolsa hasta el importe disponible de los pagos. Caja se mueve solo por el efectivo reintegrado. Se verificó en pruebas que, con caja cerrada, se puede aplicar una devolución a la deuda y se rechaza un reembolso en efectivo.
- Reportes distingue ventas brutas, devoluciones, ventas netas y recaudo neto. Los movimientos se filtran por fecha de venta, cobro o devolución según corresponda, incluido el reembolso de una venta de un día anterior.
- La suite del POS aprobó 155 pruebas y 987 verificaciones. El SQL se ejecutó dos veces en MySQL aislado y conservó las filas existentes.

En producción se agregaron las dos columnas nuevas a `visionat_pos_core` y phpMyAdmin confirmó su existencia. El Administrador de archivos de cPanel confirmó la carga y extracción de `reemplazo-pos-devoluciones-cartera-2026-11-24.zip` en la raíz del POS.

### Validación en producción

- **Factura #12, a crédito.** La devolución #5 aplicó COP 59.500 a la deuda y reintegró COP 0 con la caja cerrada. El asiento DV-20261124-0003 acreditó Clientes (1305) por COP 59.500 y quedó balanceado por COP 89.500. La factura quedó con saldo COP 0.
- **Factura #11, con descuento.** El POS rechazó el reembolso en efectivo cuando la caja estaba cerrada. Con un fondo de prueba de COP 50.000, la devolución #7 reintegró COP 49.500. El asiento DV-20261124-0004 revirtió COP 40.000 de ingreso, COP 9.500 de IVA y COP 30.000 de costo. La caja cerró con COP 500 esperados y contados, sin diferencia.
- **Reporte del día.** El total mostró COP 1.542.500 en ventas brutas, COP 228.000 en devoluciones y COP 1.314.500 en ventas netas. De las devoluciones, COP 168.500 fueron reembolsos de dinero. El recaudo neto mostrado fue COP 337.500.

Los tres hallazgos de la prueba de devoluciones quedaron cerrados para los recorridos verificados en QA Barbería.

## Punto de venta del 24/11/2026

Prueba en producción desde el navegador en QA Barbería, Sucursal Principal. Se usaron el cliente y el producto ficticios de QA. Los pagos se registraron como simulados, sin procesar dinero real.

Se comprobó que con caja cerrada «Cobrar» estaba deshabilitado. Desde el POS se abrió caja con COP 30.000. También se probó búsqueda exacta por SKU, quitar un producto del carrito, el ajuste de cantidad al máximo disponible, el rechazo de una venta sin cliente, el rechazo de un pago insuficiente y el rechazo de una transferencia por encima del importe.

| Factura | Venta y pago | Asiento |
| --- | --- | --- |
| #13 | Precio COP 50.000, descuento de línea del 10 % (COP 5.000), base COP 45.000, IVA de COP 8.550 y total de COP 53.550. Efectivo recibido COP 55.000, cambio COP 1.450. | VS-20261124-0012. Caja COP 53.550. Debe y haber COP 83.550. |
| #14 | Venta por COP 59.500, pagada íntegramente por transferencia. | VS-20261124-0013. Bancos COP 59.500. Debe y haber COP 89.500. |
| #15 | Venta por COP 59.500. Pago de COP 25.000 con tarjeta y saldo a crédito de COP 34.500, confirmado en Cuentas por cobrar. | VS-20261124-0014. Bancos COP 25.000 y Clientes COP 34.500. Debe y haber COP 89.500. |

Cada venta abrió el ticket en otra pestaña. El inventario pasó de cuatro unidades a una. La caja registró únicamente el efectivo neto de COP 53.550 y cerró con COP 83.550 esperados y contados, diferencia de COP 0.

Las tres ventas sumaron COP 172.550, con ingresos sin IVA de COP 145.000, IVA de COP 27.550, costo de COP 90.000 y utilidad de COP 55.000. El reporte del día pasó a COP 1.487.050 en ventas netas y COP 475.550 en recaudo neto. El estado de resultados acumulado mostró COP 1.260.000 en ingresos, COP 840.800 en costos y gastos y COP 419.200 de utilidad.

Los recorridos probados pasaron. El saldo ficticio de la factura #15 quedó pendiente. La búsqueda se verificó mediante el SKU ingresado en pantalla. La cámara, el lector USB y el escáner desde celular requieren pruebas con sus dispositivos.

## Pedidos, citas, agenda y contactos del 24/11/2026

Pruebas desde el navegador en producción con QA Barbería y QA Óptica. Los contactos, la entrega y los importes del recorrido fueron ficticios.

| Proceso | Resultado observado |
| --- | --- |
| Alta y uso de contactos | Se crearon un cliente y un proveedor desde el POS. El cliente registrado desde la tienda figuró en Contactos después de reservar. El punto de venta encontró al cliente presencial por documento y al cliente web por nombre. El proveedor quedó disponible en compras y en el formulario de gasto a crédito. |
| Cita desde la tienda | La cita #3 quedó vinculada al cliente y apareció en «Mis citas» y en el POS. Se retiró la hora reservada y se rechazó otra reserva del mismo cliente para el mismo día. Confirmar desde el POS actualizó la tienda. Cancelar desde la tienda actualizó el POS y liberó la hora. La reserva quedó fuera del carrito. |
| Agenda | La tienda mostró turnos de 09:00 a 17:30 y deshabilitó el domingo 29. Se bloqueó temporalmente el lunes 30 desde «Fechas sin atención». La tienda deshabilitó el día. Al retirar la excepción, la tienda volvió a ofrecer la fecha. |
| Cita desde el POS y factura | La cita #4 quedó a nombre del cliente presencial. El POS exigió caja abierta para facturar. Registró la factura #17 por COP 25.000 en efectivo y dejó la cita como atendida con enlace a la venta. El asiento VS-20261124-0016 cargó Caja y abonó ingresos por COP 25.000. La caja cerró con COP 35.000 esperados y contados, diferencia de COP 0. |
| Compra de inventario | La compra a crédito #6 registró una unidad por COP 8.000. La tienda habilitó el producto y Cuentas por pagar mostró COP 8.000 a nombre del proveedor. El asiento CP-20261124-0006 cargó Inventario y abonó Proveedores por COP 8.000. |
| Pedido web e inventario | El pedido web #7A802F5B se reflejó como pedido #16 en el POS. Se rechazó facturarlo antes de validar el estado. Tras marcar la entrega ficticia, la tienda mostró «Entregado», el POS mostró «Facturado y contabilizado» y el producto quedó agotado. El asiento VS-20261124-0015 registró COP 40.000 de ingreso y COP 8.000 de costo, con debe y haber por COP 48.000. |
| Paciente de Óptica | El cliente de prueba registrado previamente en la tienda de QA Óptica apareció en Pacientes y se pudo seleccionar al crear una historia u orden. Al seleccionarlo en la orden, el formulario ofreció su historia existente #1. La prueba llegó hasta la selección en ambos formularios. |

### Hallazgo abierto. Pedido contraentrega sin saldo gestionable en cartera

- **Reproducción.** Crear un pedido contraentrega, marcarlo como entregado y facturarlo. El asiento VS-20261124-0015 registró COP 40.000 al debe en 1305 Clientes. El pedido figuró con pago «Validado», pero la venta #16 quedó fuera de Cuentas por cobrar.
- **Causa en el código.** El flujo marca el total como pagado al pasar la contraentrega a «Entregado» o «Pagada», mientras que el asiento de esa venta deja el valor en Clientes. Además, el listado de cartera filtra por origen POS y excluye las ventas de E-commerce.
- **Criterio de corrección.** Registrar el cobro de contraentrega cuando exista un recaudo identificado y contabilizarlo en la cuenta que corresponda. Si el cobro sigue pendiente tras facturar, mostrar el saldo en Cuentas por cobrar y permitir su registro. Probar ambos casos y conciliar la factura, el libro diario, la cartera y la caja.

El recorrido verificó el enlace de la factura de la cita. Quedó sin confirmar en esta ejecución la apertura automática de su ticket en una pestaña nueva.

### Corrección desplegada y validada en producción

- cPanel confirmó la carga y extracción del reemplazo del POS. El cambio no requiere migración. Para los pedidos contraentrega anteriores, el saldo se calcula con los recaudos vigentes registrados en el POS. El método de entrega se conserva al cobrar y su registro inicial queda fuera del total de recaudo de Reportes.
- En QA Barbería, la factura web #16 reapareció en Cuentas por cobrar por COP 40.000. Se registraron transferencias simuladas de COP 12.000 y COP 28.000. El primer abono dejó COP 28.000 pendientes. Tras el segundo, el pedido conservó el estado «Entregado», quedó sin saldo y salió de la lista de cartera. Los asientos RC-20261124-0003 y RC-20261124-0004 cargaron Bancos y abonaron Clientes por los importes respectivos.
- Al activar «Confirmar y facturar» con Enter en la cita ficticia #5, el navegador abrió el ticket #18 por COP 25.000 en una pestaña nueva. La cita quedó «Atendida» con enlace a su factura. La caja de prueba cerró con COP 25.000 esperados y contados, diferencia de COP 0. La segunda prueba confirmó el clic sobre «Confirmar y facturar» en la cita #6. El ticket #19 por COP 25.000 abrió en otra pestaña, la cita quedó «Atendida» y la caja cerró con diferencia de COP 0.
- La suite del POS aprobó 156 pruebas y 1.013 verificaciones. La prueba específica de contraentrega también pasó con el prefijo `sx_pos_`.

## Alta y operación de una empresa solo POS del 24/11/2026

Se creó [QA Solo POS 2411, empresa #4](https://administrador.visionatiempo.com/companies/4/activation), con el administrador principal de prueba, el servicio de plataforma «QA POS Autónomo» y el plan nuevo «QA Solo POS Mensual» de COP 0. Se dejó vacío el dominio de tienda y se mantuvo desmarcada la aplicación E-commerce. Las operaciones monetarias fueron registros de prueba.

| Etapa | Resultado observado |
| --- | --- |
| Servicio y plan | El catálogo permitió crear el servicio y asociarle el plan #6. El paso 2 omitió ese plan. Se reasignó el mismo plan al servicio base Barbería (`pos`) y apareció en el selector. |
| Pago y activación | Un registro pendiente dejó oculto el paso 3. Un segundo registro, marcado pagado por COP 0, lo habilitó. Se aprovisionó únicamente POS y Administración mostró «Empresa activa». |
| Primer ingreso y aislamiento | El administrador principal inició sesión en el host fijo del POS. Configuración mostró el nombre, la identificación y la dirección registrados en Administración, con moneda COP. El dashboard comenzó con cero ventas. La ruta de Pedidos web respondió 403 por servicio no habilitado. |
| Catálogo y contactos | Productos estaba vacío. Se crearon categoría, producto de inventario, servicio facturable y contactos ficticios de cliente y proveedor. El catálogo inicial tenía las categorías Bebidas y Snacks. |
| Compra e inventario | Compra #1 por tres unidades. Base COP 27.000, IVA recuperable COP 5.130 y saldo inicial COP 32.130. El asiento CP-20261124-0001 cargó Inventario e IVA descontable y abonó Proveedores. Un pago simulado por transferencia de COP 12.130 quedó reflejado en cartera, con saldo COP 20.000 y asiento PG-20261124-0001. |
| Venta presencial y caja | Con caja cerrada, «Cobrar» estaba deshabilitado. Se abrió con COP 10.000. La [factura #1](https://visionatiempo.com/sales/22/ticket) calculó base COP 20.000, IVA COP 3.800 y total COP 23.800. Con COP 25.000 entregados mostró COP 1.200 de cambio. El ticket abrió en otra pestaña, el inventario bajó de tres a dos y la caja cerró con COP 33.800 esperados y contados, diferencia COP 0. |
| Libro diario y reportes | El asiento VS-20261124-0001 cargó Caja por COP 23.800 y Costo de venta por COP 9.000. Abonó Ingresos, IVA generado e Inventario. El reporte de esa primera venta mostró COP 23.800 de venta y recaudo. El estado de resultados mostró COP 20.000 de ingresos, COP 9.000 de costo y COP 11.000 de utilidad. |
| Agenda y cartera de clientes | Se guardaron horarios, se creó una cita interna para el 26/11 a las 10:00 y se facturó a crédito. La cita quedó atendida y el [ticket #2](https://visionatiempo.com/sales/23/ticket) se abrió en otra pestaña. El abono simulado de COP 15.000 por transferencia dejó la factura sin saldo pendiente y generó RC-20261124-0001. Se envió el segundo cierre con COP 0, pero la sesión terminó antes de verificar el renglón del cierre en el historial. |

### Hallazgos de esta prueba

- **El catálogo permite planes que el alta de una empresa no puede usar.** El asistente filtra por los identificadores base `pos` y `optic`. El servicio nuevo quedó creado en el catálogo. Para usar planes asociados a servicios nuevos se debe definir la aplicación operativa y el tipo de negocio que aprovisiona cada servicio, o impedir que aparezcan como planes elegibles mientras no cumplan esa condición.
- **Las empresas nuevas reciben categorías ajenas al giro.** `CompanyKickoffService` inserta Bebidas y Snacks. El criterio de corrección es que el catálogo inicie vacío o con las categorías base que se definan para el giro correspondiente.

### Subdominios dinámicos

En cPanel confirmé que las dos tiendas QA existentes tienen dominios explícitos y comparten la raíz pública de la tienda, `/home/visionat/tienda.visionatiempo.com/public`. El DNS autoritativo devolvió `NXDOMAIN` para un host nuevo bajo `visionatiempo.com` y otro bajo `tiendas.visionatiempo.com`. cPanel aceptó escribir `*.tiendas.visionatiempo.com` en el formulario y habilitó «Enviar», pero bloqueó la selección de raíz y mostró la raíz del POS. No se envió el formulario ni se cambiaron DNS, servidor web o certificados.

Para habilitar tiendas dinámicas queda por confirmar con el proveedor la asignación de `*.tiendas.visionatiempo.com` a la raíz pública de E-commerce, el registro DNS comodín y su certificado TLS. Después se debe verificar una tienda de prueba por HTTPS y comprobar que un host sin una tienda registrada no cargue otro comercio. El plan solo POS usa el host fijo y pudo activarse sin ese trabajo. [Configuración de dominios en cPanel](https://docs.cpanel.net/cpanel/domains/domains/create-a-new-domain/130/), [AutoSSL y certificados comodín](https://docs.cpanel.net/knowledge-base/third-party/the-lets-encrypt-plugin/).

### Correcciones desplegadas y prueba de comodín del 25/11/2026

- cPanel creó `*.visionatiempo.com` con destino `/home/visionat/tienda.visionatiempo.com/public`. Un nombre aleatorio recibió la dirección del hosting desde el DNS autoritativo. El navegador abrió los nombres de prueba por HTTPS.
- Se aplicó la migración de Administración y se desplegaron los cambios de los tres proyectos. Se asignó el perfil Barbería/POS al servicio «QA POS Autónomo» y se creó el plan «QA POS Autónomo Validación». El asistente mostró ese plan, aceptó el registro de pago de COP 0 y aprovisionó ambas aplicaciones para la empresa QA #5. Su administrador inició sesión y Categorías mostró «Sin registros».
- [El subdominio de QA](https://qa-comodin-2511-4f2c.visionatiempo.com/) devolvió 404 antes del alta y mostró «QA Comodín 2511» después de registrar su dominio y activar la empresa. Se usó únicamente el comodín de cPanel. Otro nombre sin asignar devolvió 404. Visión a Tiempo, QA Barbería y QA Óptica cargaron por HTTPS con su nombre respectivo.
- Las suites locales aprobaron 21 pruebas de Administración, 156 del POS y 12 de E-commerce. Las pruebas nuevas cubren la selección del plan personalizado, su pago y el rechazo de hosts que no figuran en Compañías.

### Reserva por QR de barbería en navegador · 02/12/2026

La prueba usó una empresa ficticia con POS y E-commerce conectados por HTTP y bases de datos locales aisladas.

| Proceso | Resultado |
| --- | --- |
| Generación del QR | El POS mostró la imagen, el enlace y la opción de imprimir. El enlace se conservó al recargar. Se decodificó el QR guardado y se comprobó que coincide con el enlace de reserva. |
| Agenda por peluquero | El jueves 3 de diciembre, Ana ofreció las 10:00 y las 10:30. Bruno ofreció esas horas y también las 11:00 y las 11:30. Carlos quedó fuera de la lista porque no tenía turno. |
| Reserva como invitado | La reserva con Ana a las 10:00 apareció en el POS bajo Consumidor Final. Ese cupo dejó de ofrecerse para Ana y permaneció disponible para Bruno. El mismo invitado recibió el aviso al intentar reservar otra vez ese día. |
| Reserva con cuenta | El registro en la tienda devolvió al cliente a la agenda del QR. El cliente reservó con Bruno a las 10:00 y vio su reserva en Mis citas. |
| Cruce con el POS | La agenda y la base de datos registraron dos citas pendientes, de origen QR, para la misma hora con clientes y peluqueros distintos. |

Las comprobaciones anteriores pasaron. La impresión física y el despliegue en producción quedaron fuera de esta ejecución.

### QR, permisos y caja del barbero en producción · 02/12/2026

La prueba se hizo en la compañía ficticia QA Barbería QR 0212 con el plan QA de COP 0. La factura y el pago en efectivo fueron simulados dentro de esa compañía.

| Proceso | Resultado |
| --- | --- |
| Generar y actualizar QR | Cambió la imagen y se conservó el enlace, que abrió la tienda correcta por HTTPS. |
| Reservar como invitado y con cuenta | El jueves 3 de diciembre a las 10:00, un invitado reservó con Ana como Consumidor Final. Ese turno dejó de aparecer para Ana y siguió disponible para Bruno. Un cliente registrado reservó con Bruno y vio su cita en Mis citas. Ambas reservas aparecieron en el POS. |
| Permisos del barbero | El administrador vio ambas citas. Ana vio solo la suya y el enlace directo de la cita de Bruno devolvió 403. |
| Apertura, factura y cierre de caja | Ana abrió con COP 0, facturó su cita por COP 20.000 y el ticket se abrió en otra pestaña. La cita pasó a Atendida. El efectivo esperado y contado fueron COP 20.000, con diferencia de COP 0. |
| Reporte de cortes | Mi rendimiento mostró un corte de Ana y COP 20.000 facturados. |

Los registros quedaron en la compañía de QA para consulta. La reserva pendiente de Bruno sigue visible en la cuenta del cliente de prueba.
