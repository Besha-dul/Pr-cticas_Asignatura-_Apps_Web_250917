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
);


CREATE TABLE catalogo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    categoria ENUM('herramienta', 'refaccion') NOT NULL,
    cantidad INT NOT NULL DEFAULT 0,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE prestamos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trabajador_id INT NOT NULL,
    receptor_id INT NULL,
    catalogo_id INT NOT NULL,
    cantidad INT NOT NULL,
    motivo TEXT NOT NULL,
    fecha_prestamo DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_devolucion DATETIME NULL,
    estado ENUM('prestado', 'devuelto') DEFAULT 'prestado',
    
    FOREIGN KEY (receptor_id) REFERENCES usuarios(id),
    FOREIGN KEY (trabajador_id) REFERENCES usuarios(id),
    FOREIGN KEY (catalogo_id) REFERENCES catalogo(id)
);


CREATE TABLE movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prestamo_id INT NOT NULL,
    usuario_id INT NOT NULL,
    tipo ENUM('prestamo', 'devolucion') NOT NULL,
    cantidad INT NOT NULL,
    fecha_movimiento DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (prestamo_id) REFERENCES prestamos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);
