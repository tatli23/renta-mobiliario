-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 02-12-2026 a las 04:33:46
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `renta_mobiliario`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(80) DEFAULT NULL,
  `categoria` varchar(40) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precio` decimal(10,2) DEFAULT NULL,
  `foto` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `nombre`, `categoria`, `cantidad`, `precio`, `foto`) VALUES
(1, 'Mesas plegables', 'Mesas', 48, 80.00, 'mesas-plegables.jpg'),
(2, 'Sillas blancas', 'Sillas', 240, 15.00, 'sillas-blancas.jpg'),
(3, 'Mantelería blanca', 'Mantelería', 12, 40.00, 'manteleria-blanca.jpg'),
(4, 'Cubresillas', 'Mantelería', 100, 10.00, 'cubresillas.jpg'),
(5, 'Tablones', 'Mesas', 30, 50.00, 'tablones.jpg'),
(6, 'Carpas 3 x 6 m', 'Carpas', 4, 600.00, 'carpas-3x6.jpg'),
(7, 'Cubiertos (juego)', 'Vajilla', 100, 8.00, 'cubiertos.jpg'),
(8, 'Vajilla (juego)', 'Vajilla', 80, 25.00, 'vajilla.jpg'),
(9, 'Inflable infantil', 'Inflables', 2, 900.00, 'inflable-infantil.jpg');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rentas`
--

CREATE TABLE `rentas` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `tipo` varchar(60) DEFAULT NULL,
  `lugar` varchar(120) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `estado` varchar(20) DEFAULT NULL,
  `pago` varchar(20) DEFAULT NULL,
  `confirmada` tinyint(4) DEFAULT 0,
  `fecha_devolucion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `renta_items`
--

CREATE TABLE `renta_items` (
  `id` int(11) NOT NULL,
  `renta_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `nombre` varchar(80) DEFAULT NULL,
  `precio` decimal(10,2) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(80) DEFAULT NULL,
  `correo` varchar(80) DEFAULT NULL,
  `pw` char(64) DEFAULT NULL,
  `rol` enum('admin','encargado','cliente') DEFAULT NULL,
  `intentos` int(11) DEFAULT 0,
  `bloqueado` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `pw`, `rol`, `intentos`, `bloqueado`) VALUES
(1, 'Administrador', 'admin@demo.com', '857543b838193bccae3dba0dd7662cd76f789190a24b9fe3166075ee92e055b5', 'admin', 0, 0),
(2, 'Encargado de Renta', 'encargado@demo.com', '10455ba0e208132c5a25612d68dfbc91b8cdeacf1d1ed6d38f818bdae48ed9f7', 'encargado', 0, 0),
(3, 'María López', 'cliente@demo.com', 'faa08d7e00fc5038af2fc6d63433282328b1e4c84b93db541290b0841e66c73b', 'cliente', 0, 0);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `rentas`
--
ALTER TABLE `rentas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cliente_id` (`cliente_id`);

--
-- Indices de la tabla `renta_items`
--
ALTER TABLE `renta_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `renta_id` (`renta_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `rentas`
--
ALTER TABLE `rentas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `renta_items`
--
ALTER TABLE `renta_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `rentas`
--
ALTER TABLE `rentas`
  ADD CONSTRAINT `rentas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `renta_items`
--
ALTER TABLE `renta_items`
  ADD CONSTRAINT `renta_items_ibfk_1` FOREIGN KEY (`renta_id`) REFERENCES `rentas` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
