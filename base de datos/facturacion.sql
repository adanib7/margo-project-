-- Módulo de caja y facturación.
--
-- NO hace falta importarlo: las tablas se crean solas la primera vez que un
-- admin abre /caja. Usarlo solo si el hosting no deja crear tablas desde PHP.
-- Se puede ejecutar más de una vez: no borra ni modifica datos existentes.
-- Requiere que ya existan las tablas `usuarios`, `mesas` y `reservas`.

CREATE TABLE IF NOT EXISTS carta_productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  categoria VARCHAR(30) NOT NULL DEFAULT 'principales',
  precio DECIMAL(10,2) NOT NULL DEFAULT 0,
  iva VARCHAR(10) NOT NULL DEFAULT 'basica',
  destino VARCHAR(10) NOT NULL DEFAULT 'cocina',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  en_web TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS carta_categorias (
  clave VARCHAR(30) NOT NULL PRIMARY KEY,
  nombre VARCHAR(40) NOT NULL,
  orden INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Categorías iniciales, solo si la tabla está vacía (no revive las que se borraron).
INSERT INTO carta_categorias (clave, nombre, orden)
SELECT * FROM (
  SELECT 'entradas', 'Entradas', 10 UNION ALL SELECT 'principales', 'Principales', 20
  UNION ALL SELECT 'guarniciones', 'Guarniciones', 30 UNION ALL SELECT 'postres', 'Postres', 40
  UNION ALL SELECT 'bebidas', 'Bebidas', 50 UNION ALL SELECT 'vinos', 'Vinos y sidras', 60
  UNION ALL SELECT 'cafeteria', 'Cafetería', 70 UNION ALL SELECT 'otros', 'Otros', 80
) AS iniciales
WHERE NOT EXISTS (SELECT 1 FROM carta_categorias);

CREATE TABLE IF NOT EXISTS turnos_caja (
  id INT AUTO_INCREMENT PRIMARY KEY,
  abierto_por VARCHAR(100) NOT NULL,
  abierto_en DATETIME NOT NULL,
  fondo_inicial DECIMAL(10,2) NOT NULL DEFAULT 0,
  cerrado_por VARCHAR(100) DEFAULT NULL,
  cerrado_en DATETIME DEFAULT NULL,
  efectivo_esperado DECIMAL(10,2) DEFAULT NULL,
  efectivo_contado DECIMAL(10,2) DEFAULT NULL,
  diferencia DECIMAL(10,2) DEFAULT NULL,
  arqueo TEXT DEFAULT NULL,
  nota VARCHAR(255) DEFAULT NULL,
  INDEX idx_turno_abierto (cerrado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cuentas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mesa_id INT DEFAULT NULL,
  mesa_numero INT NOT NULL DEFAULT 0,
  reserva_id INT DEFAULT NULL,
  estado VARCHAR(15) NOT NULL DEFAULT 'abierta',
  comensales INT NOT NULL DEFAULT 1,
  mozo_id INT DEFAULT NULL,
  mozo_nombre VARCHAR(100) DEFAULT NULL,
  turno_id INT DEFAULT NULL,
  abierta_en DATETIME NOT NULL,
  pidio_cuenta_en DATETIME DEFAULT NULL,
  cerrada_en DATETIME DEFAULT NULL,
  motivo_anulacion VARCHAR(255) DEFAULT NULL,
  INDEX idx_cuenta_estado (estado),
  INDEX idx_cuenta_mesa (mesa_id, estado),
  INDEX idx_cuenta_reserva (reserva_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cuenta_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cuenta_id INT NOT NULL,
  producto_id INT DEFAULT NULL,
  nombre VARCHAR(120) NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  iva VARCHAR(10) NOT NULL DEFAULT 'basica',
  destino VARCHAR(10) NOT NULL DEFAULT 'cocina',
  cantidad INT NOT NULL DEFAULT 1,
  asiento VARCHAR(2) DEFAULT NULL,
  nota VARCHAR(160) DEFAULT NULL,
  anulado TINYINT(1) NOT NULL DEFAULT 0,
  motivo_anulacion VARCHAR(160) DEFAULT NULL,
  comanda_impresa TINYINT(1) NOT NULL DEFAULT 0,
  cargado_por VARCHAR(100) DEFAULT NULL,
  creado_en DATETIME NOT NULL,
  INDEX idx_item_cuenta (cuenta_id),
  INDEX idx_item_comanda (comanda_impresa, anulado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS comprobantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(10) NOT NULL DEFAULT 'eticket',
  serie VARCHAR(4) NOT NULL DEFAULT 'X',
  numero INT NOT NULL,
  cuenta_id INT NOT NULL,
  turno_id INT DEFAULT NULL,
  receptor_rut VARCHAR(12) DEFAULT NULL,
  receptor_nombre VARCHAR(150) DEFAULT NULL,
  receptor_email VARCHAR(255) DEFAULT NULL,
  total DECIMAL(10,2) NOT NULL,
  neto_basica DECIMAL(10,2) NOT NULL DEFAULT 0,
  iva_basica DECIMAL(10,2) NOT NULL DEFAULT 0,
  neto_minima DECIMAL(10,2) NOT NULL DEFAULT 0,
  iva_minima DECIMAL(10,2) NOT NULL DEFAULT 0,
  exento DECIMAL(10,2) NOT NULL DEFAULT 0,
  propina DECIMAL(10,2) NOT NULL DEFAULT 0,
  medio VARCHAR(15) NOT NULL,
  detalle TEXT NOT NULL,
  estado_dgi VARCHAR(15) NOT NULL DEFAULT 'sin_integrar',
  creado_en DATETIME NOT NULL,
  UNIQUE KEY uq_comprobante (serie, numero),
  INDEX idx_comp_turno (turno_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cuenta_id INT NOT NULL,
  turno_id INT NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  propina DECIMAL(10,2) NOT NULL DEFAULT 0,
  medio VARCHAR(15) NOT NULL,
  asiento VARCHAR(2) DEFAULT NULL,
  comprobante_id INT DEFAULT NULL,
  mozo_nombre VARCHAR(100) DEFAULT NULL,
  cobrado_por VARCHAR(100) NOT NULL,
  creado_en DATETIME NOT NULL,
  INDEX idx_pago_cuenta (cuenta_id),
  INDEX idx_pago_turno (turno_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- La carta de ejemplo NO se incluye: se carga sola si la tabla está vacía al
-- abrir la caja, o se arma desde /carta.
