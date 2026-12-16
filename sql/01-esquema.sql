CREATE TABLE sedes (
    id INT UNSIGNED PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cuentas (
    id INT UNSIGNED PRIMARY KEY,
    usuario VARCHAR(40) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL,
    clave_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE alcances (
    cuenta_id INT UNSIGNED NOT NULL,
    sede_id INT UNSIGNED NOT NULL,
    rol ENUM('postor','subastador','auditoria') NOT NULL,
    PRIMARY KEY (cuenta_id, sede_id, rol),
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
    FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

CREATE TABLE lotes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(16) NOT NULL UNIQUE,
    sede_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(100) NOT NULL,
    base_centimos INT UNSIGNED NOT NULL CHECK (base_centimos > 0),
    cierra_en DATETIME(6) NOT NULL,
    estado ENUM('Abierto','Adjudicado','Desierto','Anulado') NOT NULL DEFAULT 'Abierto',
    FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

CREATE TABLE ofertas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lote_id INT UNSIGNED NOT NULL,
    postor_id INT UNSIGNED NOT NULL,
    importe_centimos INT UNSIGNED NOT NULL CHECK (importe_centimos > 0),
    recibida_en DATETIME(6) NOT NULL,
    UNIQUE KEY (lote_id, id),
    INDEX orden_oferta (lote_id, importe_centimos DESC, recibida_en, id),
    FOREIGN KEY (lote_id) REFERENCES lotes(id),
    FOREIGN KEY (postor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE adjudicaciones (
    lote_id INT UNSIGNED PRIMARY KEY,
    oferta_ganadora_id INT UNSIGNED NOT NULL,
    adjudicada_en DATETIME(6) NOT NULL,
    FOREIGN KEY (lote_id, oferta_ganadora_id) REFERENCES ofertas(lote_id, id)
) ENGINE=InnoDB;

CREATE TABLE movimientos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lote_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    accion ENUM('crear','cerrar','anular') NOT NULL,
    estado_anterior ENUM('Abierto','Adjudicado','Desierto','Anulado') NULL,
    estado_nuevo ENUM('Abierto','Adjudicado','Desierto','Anulado') NOT NULL,
    registrado_en DATETIME(6) NOT NULL,
    motivo VARCHAR(200) NULL,
    FOREIGN KEY (lote_id) REFERENCES lotes(id),
    FOREIGN KEY (actor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;
