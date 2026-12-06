-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 06-12-2026 a las 22:56:59
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `mecagest`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `catalogo`
--

CREATE TABLE `catalogo` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `categoria` enum('herramienta','refaccion') NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `catalogo`
--

INSERT INTO `catalogo` (`id`, `nombre`, `descripcion`, `categoria`, `cantidad`, `estado`, `fecha_registro`) VALUES
(1, 'Llave inglesa', 'Herramienta ajustable para apretar y aflojar tuercas.', 'herramienta', 10, 'activo', '2026-12-06 20:51:39'),
(2, 'Martillo de prueba', 'Martillo metálico para trabajos de mecánica.', 'herramienta', 2, 'activo', '2026-12-06 21:36:51');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos`
--

CREATE TABLE `movimientos` (
  `id` int(11) NOT NULL,
  `prestamo_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo` enum('prestamo','devolucion') NOT NULL,
  `cantidad` int(11) NOT NULL,
  `fecha_movimiento` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `movimientos`
--

INSERT INTO `movimientos` (`id`, `prestamo_id`, `usuario_id`, `tipo`, `cantidad`, `fecha_movimiento`) VALUES
(1, 1, 4, 'prestamo', 2, '2026-12-06 15:04:56'),
(2, 1, 5, 'devolucion', 2, '2026-12-06 15:07:56'),
(3, 2, 4, 'prestamo', 3, '2026-12-06 15:46:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `prestamos`
--

CREATE TABLE `prestamos` (
  `id` int(11) NOT NULL,
  `trabajador_id` int(11) NOT NULL,
  `receptor_id` int(11) DEFAULT NULL,
  `catalogo_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `fecha_prestamo` datetime DEFAULT current_timestamp(),
  `fecha_devolucion` datetime DEFAULT NULL,
  `estado` enum('prestado','devuelto') DEFAULT 'prestado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `prestamos`
--

INSERT INTO `prestamos` (`id`, `trabajador_id`, `receptor_id`, `catalogo_id`, `cantidad`, `motivo`, `fecha_prestamo`, `fecha_devolucion`, `estado`) VALUES
(1, 4, 5, 1, 2, 'Uso en reparación de vehículo', '2026-12-06 15:04:56', '2026-12-06 15:07:56', 'devuelto'),
(2, 4, 6, 2, 3, 'Una prueba de MecaGest', '2026-12-06 15:46:26', NULL, 'prestado');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellidos` varchar(100) DEFAULT NULL,
  `correo` varchar(100) NOT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('cliente','trabajador','administrador') NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `usuario` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellidos`, `correo`, `telefono`, `password`, `rol`, `estado`, `fecha_registro`, `usuario`) VALUES
(1, 'Dulce', 'Tolentino Garcia', 'dulcegr891@gmail.com', '782 100 44 10', '$2y$10$m70K3Zv8BfEn76AhDQ0houOwhMZ4X0rCj6e4Mq3EP.2JZ8WkT5HZ6', 'cliente', 'activo', '2026-12-06 20:24:50', NULL),
(2, 'Dulce', 'Tolentino Garcia', '250917@utxicotepec.edu.mx', '782 100 44 10', '$2y$10$dqYHauSvA2x9Sv1Ul82d3eCxPmO48f0FPnbuxyvFIoBrRapOVlagO', 'cliente', 'activo', '2026-12-06 20:33:43', NULL),
(3, 'Admin', 'MECAGEST', 'admin@gmail.com', NULL, '$2y$10$9r7sBC.UeezR9PHNlwwk2.mvb7oJmGU84yz8WNn0CmxToCdejWw3m', 'administrador', 'activo', '2026-12-06 20:41:41', 'AdminMecagest'),
(4, 'Trabajador', 'Prueba', 'trabajadorprueba@gmail.com', '1234567890', '$2y$10$PenVXn1s9DhmpygZjzpOKedrBqr3JTK07NKGL7asqTrSPHuDHR6ti', 'trabajador', 'activo', '2026-12-06 20:47:26', 'trabajador01'),
(5, 'Carlos', 'López Pérez', 'carlos@gmail.com', '782 100 65 34', '$2y$10$plEgkept83b8rOapuudPbuft7JRQiyzICka8iOEFCWUf.D7nZOsMO', 'trabajador', 'activo', '2026-12-06 21:00:39', 'trabajador02'),
(6, 'Leslie', 'Tellez', 'les@gmail.com', '123 456 78 98', '$2y$10$5jx7yjcT51zF.N/wIncRDuKpQvfrOfuA3LKWETsp5VQQJNGd7Okcq', 'trabajador', 'activo', '2026-12-06 21:42:54', 'trabajador03');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `catalogo`
--
ALTER TABLE `catalogo`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `movimientos`
--
ALTER TABLE `movimientos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prestamo_id` (`prestamo_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `prestamos`
--
ALTER TABLE `prestamos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `trabajador_id` (`trabajador_id`),
  ADD KEY `catalogo_id` (`catalogo_id`),
  ADD KEY `fk_prestamos_receptor` (`receptor_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `catalogo`
--
ALTER TABLE `catalogo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `movimientos`
--
ALTER TABLE `movimientos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `prestamos`
--
ALTER TABLE `prestamos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `movimientos`
--
ALTER TABLE `movimientos`
  ADD CONSTRAINT `movimientos_ibfk_1` FOREIGN KEY (`prestamo_id`) REFERENCES `prestamos` (`id`),
  ADD CONSTRAINT `movimientos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `prestamos`
--
ALTER TABLE `prestamos`
  ADD CONSTRAINT `fk_prestamos_receptor` FOREIGN KEY (`receptor_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `prestamos_ibfk_1` FOREIGN KEY (`trabajador_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `prestamos_ibfk_2` FOREIGN KEY (`catalogo_id`) REFERENCES `catalogo` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
