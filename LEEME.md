# Subasta interna de mobiliario

- **Actividad 04 · Caso 01**
- **Estudiante** Franklin Flores Contreras
- **Fecha** 15/12/2026

Los postores ofertan en su sede. El subastador administra y resuelve lotes de su sede. Auditoría consulta el historial de ofertas de sus sedes y descarga el mismo resumen que ve en el portal.

## Instalación local

Requisitos del caso. PHP 8.2 o posterior con PDO MySQL, MySQLi y mbstring, MySQL 8.4 y Composer. El backend usa PHP nativo. Composer genera la carga automática de clases.

1. Inicia **MySQL** en Laragon. Abre PowerShell en la carpeta del proyecto y ejecuta:

   ```powershell
   cd "C:\laragon\www\Caso practico 1 - 15-12-2026"
   composer install
   & "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe" -h 127.0.0.1 -u root -p
   ```

2. Dentro de MySQL, cuando aparezca `mysql>`, ejecuta:

   ```sql
   SOURCE sql/instalar.sql
   exit
   ```

   El instalador crea `frank_subasta_caso01`, los datos ficticios, el procedimiento `resumen_subasta` y las cuentas locales de aplicación y lectura. Es un instalador de primera importación. Para otra ejecución de P01–P07 usa la base de pruebas y su restauración.

3. En PowerShell, fija el reloj local a la hora de cierre e inicia el servidor:

   ```powershell
   $env:SUBASTA_FECHA_HORA = "2026-12-15 10:00:00.000000"
   php -S 127.0.0.1:8225 -t public
   ```

   Abre [Subasta a la hora de cierre](http://127.0.0.1:8225/) y mantén abierta la terminal. Para aceptar ofertas de los datos ficticios, puedes fijar el reloj a `2026-12-15 09:59:00.000000` y arrancar otro servidor en el puerto `8226`. El reloj se fija desde configuración local. El PHP servido por Apache usa la hora real de Lima cuando no se configuró una hora fija.

## Cuentas de demostración

Todas usan **`Subasta01-demo!`**. El usuario de la página es distinto del usuario de MySQL.

| Usuario | Rol | Sede |
|---|---|---|
| `postor_norte`, `postor_norte2` | Postor | Norte |
| `subastador_norte` | Subastador | Norte |
| `auditoria_norte` | Auditoría | Norte |
| `postor_sur`, `postor_sur2` | Postor | Sur |
| `subastador_sur` | Subastador | Sur |
| `auditoria_sur` | Auditoría | Sur |

## Recorrido de demostración

1. Con `postor_norte` y el reloj a las **09:59**, entra a **L-007**. La cuenta ve su oferta 11. La oferta 12 pertenece al segundo postor y la ven solo Subastador y Auditoría de Norte antes del cierre. Los importes se ingresan en soles y PHP los convierte a céntimos enteros.
2. Con `subastador_norte` y el reloj a las **10:00**, abre **L-007** y pulsa **Cerrar lote**. La oferta 11 gana porque el importe y la hora coinciden con la oferta 12 y se aplica el menor identificador. En **L-008** el cierre queda Desierto.
3. Con `auditoria_norte`, abre **Resumen**, filtra sede y estado y descarga el CSV. La vista usa soles y el CSV exporta céntimos enteros. El procedimiento aplica el alcance de la cuenta y los filtros sobre el mismo conjunto de filas.
4. Si anulas L-007 desde **Adjudicado**, registra un motivo. La oferta 11 sigue en el resultado histórico y su importe deja de formar parte de las adjudicaciones vigentes.

## Permisos, consistencia y diagramas

El controlador obtiene la cuenta de la sesión. El servicio compara su rol en la sede que trae el lote desde MySQL. **Solo el subastador de la sede puede ejecutar CU03**. El postor y Auditoría consultan sus respectivos datos. La prueba P06 demuestra que el subastador de Sur recibe 403 para L-007 y el de Norte puede cerrarlo.

Registrar una oferta y cerrar un lote bloquean la misma fila de `lotes` con `SELECT … FOR UPDATE`. El servicio consulta la hora después del bloqueo. A las 10:00 acepta el cierre y rechaza una nueva oferta para un lote que cierra a esa hora. El cierre guarda la adjudicación cuando hay ganador, el estado y el movimiento en una transacción. Si una escritura falla, el servicio pide al repositorio revertir la transacción.

La multiplicidad de lote a adjudicación es **1 a 0..1**. En MySQL, `adjudicaciones.lote_id` es clave primaria y la clave foránea compuesta exige que la oferta ganadora pertenezca al lote. En PHP, el bloqueo y la relectura del estado impiden cerrar dos veces.

- [Casos de uso](diagramas/01-casos-de-uso.svg)
- [Secuencia del cierre](diagramas/02-cerrar-lote.svg)
- [Clases y registros persistidos](diagramas/03-clases.svg)

Para reproducir la variante, la prueba **Variación** usa L-019 y las ofertas 21 y 22. Predicción. La oferta **22** gana cuando importe y hora coinciden y se ordena el identificador de mayor a menor. Se activa el tercer argumento de `ServicioCaso` únicamente en esa ejecución de prueba. El caso normal usa un identificador ascendente.

## Pruebas reproducibles

1. Desde la carpeta del proyecto, entra a MySQL como en la instalación.
2. Ejecuta `SOURCE sql/instalar-pruebas.sql` una vez y sal de MySQL.
3. Ejecuta en PowerShell:

   ```powershell
   php pruebas/casos.php
   php pruebas/consulta-mysqli.php L-007
   ```

   P01–P07 solo escriben en `frank_subasta_caso01_pruebas`. El script restaura sus datos iniciales entre escenarios y al terminar. Usa `SUBASTA_PRUEBAS_USUARIO` y `SUBASTA_PRUEBAS_CLAVE` si tu cuenta de pruebas difiere de root local. MySQLi consulta el esquema de aplicación con una cuenta de solo lectura.

Consulta los [resultados de la ejecución](evidencias.md).

## Entrega de la Actividad 04

La carpeta de origen de esta entrega es `C:\laragon\www\Caso practico 1 - 15-12-2026`. Usa el nombre `Flores_Contreras_Franklin_Actividad04_Caso01.zip` al comprimirla. En el archivo comprimido deben estar `sql/03-resumen.sql`, `pruebas/consulta-mysqli.php`, los tres diagramas y `evidencias.md`. Adjunta el enlace Git correspondiente al Caso 01.
