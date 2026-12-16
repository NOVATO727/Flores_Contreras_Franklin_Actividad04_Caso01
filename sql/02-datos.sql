-- Fecha de prueba: 15/12/2026, hora de Lima. Clave de las cuentas: Subasta01-demo!
INSERT INTO sedes VALUES (1, 'Norte'), (2, 'Sur');
SET @clave_demo = '$2y$10$4KqB31IpG1ayO5H9Ht0E2uAIDSrFJ7cnJhGW7K34pSFeojF7U0lHm';
INSERT INTO cuentas VALUES
    (1,'postor_norte','Elena Vargas',@clave_demo),
    (2,'postor_norte2','Luis Quispe',@clave_demo),
    (3,'subastador_norte','Pablo Salas',@clave_demo),
    (4,'subastador_sur','Rosa Medina',@clave_demo),
    (5,'auditoria_norte','Ana Torres',@clave_demo),
    (6,'postor_sur','Diego Paredes',@clave_demo),
    (7,'postor_sur2','Clara Ríos',@clave_demo),
    (8,'auditoria_sur','Julia Vega',@clave_demo);
INSERT INTO alcances VALUES
    (1,1,'postor'),(2,1,'postor'),(3,1,'subastador'),(4,2,'subastador'),
    (5,1,'auditoria'),(6,2,'postor'),(7,2,'postor'),(8,2,'auditoria');
INSERT INTO lotes (id,codigo,sede_id,titulo,base_centimos,cierra_en) VALUES
    (7,'L-007',1,'Escritorio de melamina',8000,'2026-12-15 10:00:00'),
    (8,'L-008',1,'Archivador de dos puertas',8000,'2026-12-15 10:00:00'),
    (19,'L-019',2,'Escritorio de melamina',8000,'2026-12-15 10:00:00');
INSERT INTO ofertas VALUES
    (11,7,1,12000,'2026-12-15 09:58:00'),
    (12,7,2,12000,'2026-12-15 09:58:00'),
    (21,19,6,12000,'2026-12-15 09:58:00'),
    (22,19,7,12000,'2026-12-15 09:58:00');
