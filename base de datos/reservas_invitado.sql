-- Reservas sin cuenta (/reservar).
--
-- NO hace falta importarlo: la tabla se crea sola con la primera reserva de un
-- invitado. Usarlo solo si el hosting no deja crear tablas desde PHP.
-- Se puede ejecutar más de una vez: no borra datos.

CREATE TABLE IF NOT EXISTS reservas_invitado (
  reserva_id INT NOT NULL PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  telefono VARCHAR(50) DEFAULT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  creado_en DATETIME NOT NULL,
  INDEX idx_inv_email (email),
  INDEX idx_inv_telefono (telefono),
  INDEX idx_inv_ip (ip, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Las reservas de invitados no tienen usuario: la columna tiene que aceptar NULL
-- (las reservas por teléfono del panel ya lo necesitaban).
ALTER TABLE reservas MODIFY usuario_id INT(11) NULL;
