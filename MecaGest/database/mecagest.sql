
-- ============================================
-- BASE DE DATOS: MECAGEST
-- Sistema de gestión para taller mecánico
-- ============================================

CREATE DATABASE IF NOT EXISTS mecagest
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE mecagest;

-- ============================================
-- TABLA: USUARIOS
-- ============================================

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100),
    correo VARCHAR(100) NOT NULL UNIQUE,
    usuario VARCHAR(50) UNIQUE DEFAULT NULL,
    telefono VARCHAR(15),
    password VARCHAR(255) NOT NULL,
    rol ENUM('cliente', 'trabajador', 'administrador') NOT NULL,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLA: CATALOGO
-- ============================================

CREATE TABLE catalogo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    categoria ENUM('herramienta', 'refaccion') NOT NULL,
    cantidad INT NOT NULL DEFAULT 0,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_catalogo_cantidad CHECK (cantidad >= 0)
) ENGINE=InnoDB;

-- ============================================
-- TABLA: PRESTAMOS Y ENTREGAS
-- ============================================

CREATE TABLE prestamos (
    id INT AUTO_INCREMENT PRIMARY KEY,

    trabajador_id INT NOT NULL,
    cliente_id INT NULL,
    receptor_id INT NULL,

    catalogo_id INT NOT NULL,

    tipo_operacion ENUM('prestamo', 'entrega')
        NOT NULL DEFAULT 'prestamo',

    cantidad INT NOT NULL,
    motivo TEXT NOT NULL,

    fecha_prestamo DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_devolucion DATETIME NULL,

    estado ENUM(
        'prestado',
        'devuelto',
        'entregado',
        'devuelto_defectuoso'
    ) DEFAULT 'prestado',

    CONSTRAINT fk_prestamos_trabajador
        FOREIGN KEY (trabajador_id)
        REFERENCES usuarios(id),

    CONSTRAINT fk_prestamos_cliente
        FOREIGN KEY (cliente_id)
        REFERENCES usuarios(id),

    CONSTRAINT fk_prestamos_receptor
        FOREIGN KEY (receptor_id)
        REFERENCES usuarios(id),

    CONSTRAINT fk_prestamos_catalogo
        FOREIGN KEY (catalogo_id)
        REFERENCES catalogo(id),

    CONSTRAINT chk_prestamos_cantidad
        CHECK (cantidad > 0)

) ENGINE=InnoDB;

-- ============================================
-- TABLA: MOVIMIENTOS
-- ============================================

CREATE TABLE movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,

    prestamo_id INT NOT NULL,
    usuario_id INT NOT NULL,

    tipo ENUM(
        'prestamo',
        'entrega',
        'devolucion'
    ) NOT NULL,

    cantidad INT NOT NULL,
    fecha_movimiento DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_movimientos_prestamo
        FOREIGN KEY (prestamo_id)
        REFERENCES prestamos(id),

    CONSTRAINT fk_movimientos_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id),

    CONSTRAINT chk_movimientos_cantidad
        CHECK (cantidad > 0)

) ENGINE=InnoDB;

-- ============================================
-- FIN DEL SCRIPT
-- ============================================
