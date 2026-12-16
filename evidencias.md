# Evidencias de ejecución

Pruebas ejecutadas con PHP 8.3 y MySQL 8.4. La primera ejecución usó el commit `ec76ef8`. Se repitieron P01–P07, la variación del desempate y las comprobaciones de corte, filtros y MySQLi con el commit `0211ef49ed73b373258d275e0766c9a9ecb25ace`. Todas pasaron. Cada escenario parte de `sql/02-datos.sql` en la base aislada `frank_subasta_caso01_pruebas`.

| Prueba y requisito | Cuenta y datos iniciales | Pasos con reloj de Lima | Resultado esperado | Resultado real y estado de MySQL |
|---|---|---|---|---|
| P01 · RF03 / R01 | `subastador_norte`; L-007 Abierto; ofertas 11 y 12 de 12000 céntimos a las 09:58 | Cerrar a las 10:00 | Gana 11; una adjudicación y un movimiento; se conserva 12 | **Conforme.** Adjudicado; ofertas 11 y 12; ganadora 11; un movimiento `cerrar` del actor 3 a las 10:00. |
| P02 · RF02 | `postor_norte`; L-007 Abierto con 11 y 12 | Registrar 13000 céntimos a las 10:00 exactas | Rechazo y dos ofertas originales | **Conforme.** Error 409; Abierto; ofertas 11 y 12; cero adjudicaciones y movimientos. |
| P03 · RF03 / R01 | `subastador_norte`; L-008 Abierto y sin ofertas | Cerrar a las 10:00 | Desierto; un movimiento y cero adjudicaciones | **Conforme.** Desierto; sin ofertas ni adjudicación; un movimiento `cerrar`. |
| P04 · RF03 / R01 | `subastador_norte`; L-007 Abierto | Cerrar y repetir a las 10:00 | 409 en el segundo cierre; sin filas extra | **Conforme.** Adjudicado; ofertas 11 y 12; una adjudicación con la 11 y un solo movimiento `cerrar`. |
| P05 · RF04 / RF05 | `subastador_norte` y `auditoria_norte`; L-007 Abierto | Cerrar, consultar resumen vigente, anular con motivo y consultar otra vez | Anulado; ganador anterior y ofertas conservados; deja de sumar | **Conforme.** Anulado; ofertas 11 y 12; ganadora histórica 11; movimientos `cerrar` y `anular` con motivo. Importe vigente del resumen de Norte de 12000 a 0 céntimos. |
| P06 · RNF2 / CU06 | `subastador_sur` y `subastador_norte`; mismo L-007 Abierto | Intentar cerrar a las 10:00 con Sur, comparar las filas y repetir con Norte | Sur obtiene 403 y conserva las filas; Norte resuelve el lote | **Conforme.** Antes y después de Sur, Abierto con 11 y 12 presentes y cero adjudicaciones o movimientos. Con Norte, Adjudicado con 11 y un movimiento. Postor y Auditoría también recibieron 403 al pedir el cierre. |
| P07 · RF03 / RNF1 | `subastador_norte`; L-007 Abierto con ofertas 11 y 12 | Instalar el disparador de prueba, cerrar a las 10:00, verificar, quitar el disparador y reintentar | La primera operación revierte estado y adjudicación; el reintento confirma | **Conforme.** SQLSTATE 45000. Tras el fallo, Abierto; ofertas 11 y 12; cero adjudicaciones y movimientos. Tras el reintento, Adjudicado; ganadora 11; un movimiento `cerrar`. |
| Variación · R01 | `subastador_sur`; L-019 Abierto con ofertas 21 y 22 de 12000 céntimos a las 09:58 | Predecir 22 y ejecutar el servicio de prueba con orden de identificador descendente | Gana 22; ambas ofertas se conservan | **Conforme.** Adjudicado; ofertas 21 y 22; ganadora 22; un movimiento de cierre. |

## Cómo se provocó el fallo de P07

En la base de pruebas, el script crea un disparador `BEFORE INSERT ON movimientos` que emite `SIGNAL SQLSTATE '45000'`. El servicio ya había insertado la adjudicación y actualizado el lote al llegar a esa escritura. Ante el error, `ServicioCaso::transaccion()` llama a `RepositorioPDO::revertir()`. La prueba compara antes y después el estado, las ofertas, el resultado y el historial, y confirma que el PDO salió de la transacción. El disparador se elimina al final de la prueba y el cierre se repite correctamente.

## Operación web y comprobaciones adicionales

- El postor de Norte vio su oferta 11 y se registró una oferta de S/ 100.00 a las 09:59. La oferta 12 se mantuvo fuera de su vista.
- La petición de detalle de L-007 con el subastador de Sur devolvió HTTP 403. El subastador de Norte ejecutó **Cerrar lote** a las 10:00 desde el formulario. La página mostró el ganador 11 y el movimiento confirmado.
- Auditoría de Norte filtró por sede Norte y estado Adjudicado. El HTML mostró un lote y S/ 120.00. El CSV descargado tuvo una fila con sede Norte, estado Adjudicado, un lote y 12000 céntimos. Tras anular, el importe vigente pasó a S/ 0.00 y el detalle conservó la adjudicación anterior.
- Se creó L-023 desde el formulario y quedó Abierto. Las comprobaciones que escribieron en el navegador usaron la base de pruebas y esta se restauró al terminar.
- Se aceptaron 8000 céntimos un microsegundo antes del cierre. Se rechazaron 7999 céntimos y un intento de cerrar antes de las 10:00.
- El script MySQLi de solo lectura consultó L-007 en el esquema de la aplicación. Devolvió Norte, Abierto, base de 8000 céntimos y cierre a las 10:00 de la fecha ficticia.

## Instalación desde cero

Se exportó el commit `1af102d80ada277a8fb97a2ebb34a5d6e6f2d8d8` a una carpeta vacía y se inició MySQL 8.4 en una instancia temporal. Composer validó el manifiesto y generó la carga automática a partir del archivo de bloqueo. Los instaladores crearon la base de aplicación y la de pruebas. P01–P07, la variante del desempate, el borde anterior al cierre y los filtros de Auditoría volvieron a pasar. La consulta MySQLi devolvió el lote de la semilla. Desde la web se inició sesión como `subastador_norte`, se cerró L-007 y la página confirmó la oferta #11 como ganadora.

## Revisión de los diagramas

Se revisaron visualmente los tres diagramas renderizados. El de casos de uso identifica quién puede cerrar, el de secuencia muestra la confirmación y la reversión, y el de clases representa el límite de una adjudicación por lote.

## Sugerencia revisada durante el desarrollo

Una herramienta de inteligencia artificial propuso bloquear la misma fila al ofertar y al cerrar. El servicio aplica ese bloqueo y consulta la hora después de obtenerlo. P02 confirmó el rechazo a la hora exacta y la prueba anterior al corte confirmó la aceptación un microsegundo antes. P07 verificó que, si falla el registro del movimiento, se revierten también las escrituras previas.
