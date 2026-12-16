CREATE DATABASE IF NOT EXISTS frank_subasta_caso01
    CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE frank_subasta_caso01;
SOURCE sql/01-esquema.sql
SOURCE sql/02-datos.sql
SOURCE sql/03-resumen.sql
CREATE USER IF NOT EXISTS 'subasta01_app'@'127.0.0.1' IDENTIFIED BY 'Subasta01-solo-local!';
GRANT SELECT ON frank_subasta_caso01.* TO 'subasta01_app'@'127.0.0.1';
GRANT INSERT, UPDATE (estado) ON frank_subasta_caso01.lotes TO 'subasta01_app'@'127.0.0.1';
GRANT INSERT ON frank_subasta_caso01.ofertas TO 'subasta01_app'@'127.0.0.1';
GRANT INSERT ON frank_subasta_caso01.adjudicaciones TO 'subasta01_app'@'127.0.0.1';
GRANT INSERT ON frank_subasta_caso01.movimientos TO 'subasta01_app'@'127.0.0.1';
GRANT EXECUTE ON PROCEDURE frank_subasta_caso01.resumen_subasta TO 'subasta01_app'@'127.0.0.1';

CREATE USER IF NOT EXISTS 'subasta01_lectura'@'127.0.0.1' IDENTIFIED BY 'Consulta01-solo-local!';
GRANT SELECT ON frank_subasta_caso01.sedes TO 'subasta01_lectura'@'127.0.0.1';
GRANT SELECT ON frank_subasta_caso01.lotes TO 'subasta01_lectura'@'127.0.0.1';
GRANT SELECT ON frank_subasta_caso01.ofertas TO 'subasta01_lectura'@'127.0.0.1';
GRANT SELECT ON frank_subasta_caso01.adjudicaciones TO 'subasta01_lectura'@'127.0.0.1';
GRANT SELECT ON frank_subasta_caso01.alcances TO 'subasta01_lectura'@'127.0.0.1';
GRANT EXECUTE ON PROCEDURE frank_subasta_caso01.resumen_subasta TO 'subasta01_lectura'@'127.0.0.1';
