-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 04-06-2025 a las 23:13:29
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
-- Base de datos: `reciclapp_flujo_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria`
--

CREATE TABLE `auditoria` (
  `id_registro_auditoria` int(11) NOT NULL,
  `id_usuario_afectado` varchar(20) DEFAULT NULL,
  `accion_realizada` varchar(255) NOT NULL,
  `tabla_modificada` varchar(100) DEFAULT NULL,
  `id_registro_modificado` varchar(50) DEFAULT NULL,
  `detalles_accion` text DEFAULT NULL,
  `ip_origen` varchar(45) DEFAULT NULL,
  `fecha_hora_auditoria` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `auditoria`
--

INSERT INTO `auditoria` (`id_registro_auditoria`, `id_usuario_afectado`, `accion_realizada`, `tabla_modificada`, `id_registro_modificado`, `detalles_accion`, `ip_origen`, `fecha_hora_auditoria`) VALUES
(1, 'admin001', 'NUEVO USUARIO REGISTRADO', 'usuarios', 'admin001', 'Usuario registrado: admin@gmail.com, Rol: administrador', 'SYSTEM_TRIGGER', '2025-06-04 06:56:18'),
(2, '1077427620', 'NUEVO USUARIO REGISTRADO', 'usuarios', '1077427620', 'Usuario registrado: kennethr1002@gmail.com, Rol: usuario', 'SYSTEM_TRIGGER', '2025-06-04 07:08:12'),
(3, '1077427621', 'NUEVO USUARIO REGISTRADO', 'usuarios', '1077427621', 'Usuario registrado: admin1@gmail.com, Rol: administrador', 'SYSTEM_TRIGGER', '2025-06-04 15:29:20'),
(4, '1077427621', 'RECOLECCIÓN APROBADA', 'reportes_recoleccion_usuario', '1', 'Reporte Recolección ID: 1. Usuario: 1077427620. Puntos: 7500. Observaciones: . Validado por Admin ID: 1077427621.', '::1', '2025-06-04 15:58:28');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `canjes_usuario`
--

CREATE TABLE `canjes_usuario` (
  `id_canje` int(11) NOT NULL,
  `id_usuario` varchar(20) NOT NULL,
  `id_premio` int(11) NOT NULL,
  `fecha_canje` datetime NOT NULL DEFAULT current_timestamp(),
  `puntos_usados` int(11) NOT NULL,
  `codigo_canje_fisico` varchar(50) DEFAULT NULL COMMENT 'Código para redimir físicamente el premio',
  `estado_canje` enum('pendiente_entrega','entregado','cancelado') NOT NULL DEFAULT 'pendiente_entrega',
  `fecha_entrega` datetime DEFAULT NULL,
  `observaciones_entrega` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `canjes_usuario`
--

INSERT INTO `canjes_usuario` (`id_canje`, `id_usuario`, `id_premio`, `fecha_canje`, `puntos_usados`, `codigo_canje_fisico`, `estado_canje`, `fecha_entrega`, `observaciones_entrega`) VALUES
(1, '1077427620', 1, '2025-06-04 16:08:19', 500, 'CANJE_6840b5c36705f', 'pendiente_entrega', NULL, NULL),
(2, '1077427620', 4, '2025-06-04 16:09:11', 500, 'CANJE_6840b5f7e3ccf', 'pendiente_entrega', NULL, NULL),
(3, '1077427620', 1, '2025-06-04 16:12:05', 500, 'CANJE_6840b6a5675d7', 'pendiente_entrega', NULL, NULL),
(4, '1077427620', 1, '2025-06-04 16:12:21', 500, 'CANJE_6840b6b5df9d4', 'pendiente_entrega', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_reporte_recoleccion`
--

CREATE TABLE `detalle_reporte_recoleccion` (
  `id_detalle_reporte` int(11) NOT NULL,
  `id_reporte_recoleccion` int(11) NOT NULL,
  `id_tipo_residuo` int(11) NOT NULL,
  `cantidad_kg_especifica` decimal(7,2) NOT NULL,
  `puntos_calculados_detalle` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_reporte_recoleccion`
--

INSERT INTO `detalle_reporte_recoleccion` (`id_detalle_reporte`, `id_reporte_recoleccion`, `id_tipo_residuo`, `cantidad_kg_especifica`, `puntos_calculados_detalle`) VALUES
(1, 1, 1, 500.00, 7500);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logros`
--

CREATE TABLE `logros` (
  `id_logro` int(11) NOT NULL,
  `nombre_logro` varchar(100) NOT NULL,
  `descripcion_logro` text NOT NULL,
  `condicion_tipo` enum('kg_total','kg_material_especifico','num_recolecciones','num_canjes','puntos_acumulados_total') NOT NULL,
  `condicion_valor_meta` decimal(10,2) NOT NULL,
  `id_tipo_residuo_condicion` int(11) DEFAULT NULL COMMENT 'Para logros de kg_material_especifico',
  `puntos_recompensa_logro` int(11) NOT NULL DEFAULT 0,
  `icono_logro` varchar(100) DEFAULT NULL COMMENT 'Ej: fa-star, fa-trophy'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `logros`
--

INSERT INTO `logros` (`id_logro`, `nombre_logro`, `descripcion_logro`, `condicion_tipo`, `condicion_valor_meta`, `id_tipo_residuo_condicion`, `puntos_recompensa_logro`, `icono_logro`) VALUES
(1, 'Reciclador Novato', 'Completa tu primera recolección aprobada.', 'num_recolecciones', 1.00, NULL, 50, 'fa-leaf'),
(2, 'Rey del Plástico (N1)', 'Recicla 10 kg de plástico.', 'kg_material_especifico', 10.00, 1, 100, 'fa-prescription-bottle'),
(3, 'Eco-Héroe', 'Acumula 1000 puntos en total.', 'puntos_acumulados_total', 1000.00, NULL, 200, 'fa-shield-alt');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `premios`
--

CREATE TABLE `premios` (
  `id_premio` int(11) NOT NULL,
  `nombre_premio` varchar(255) NOT NULL,
  `descripcion_premio` text DEFAULT NULL,
  `puntos_requeridos` int(11) NOT NULL DEFAULT 0,
  `stock_disponible` int(11) DEFAULT NULL COMMENT 'NULL si es ilimitado o no se controla stock aquí',
  `ruta_imagen_premio` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `premios`
--

INSERT INTO `premios` (`id_premio`, `nombre_premio`, `descripcion_premio`, `puntos_requeridos`, `stock_disponible`, `ruta_imagen_premio`, `activo`) VALUES
(1, 'Bono de Descuento $50.000', 'Bono de descuento aplicable en tiendas asociadas.', 500, 97, 'media/tarjeta-de-regalo-de-50000.jpg', 1),
(2, 'PS5', 'Consola de videojuegos de ultima generacion ', 8000, 50, 'media/ps5.png', 1),
(3, 'Recarga Celular $10.000', 'Recarga de saldo para operadores seleccionados.', 1000, NULL, 'media/recarga.png', 1),
(4, 'Bono de Descuento Cine', 'Bono para entrada a cine.', 500, 99, 'media/cineland.jpg', 1),
(5, 'Kit Ecológico', 'Cepillo de bambú y bolsa reutilizable.', 1200, 50, 'media/bambu.png', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `puntos_de_reciclaje`
--

CREATE TABLE `puntos_de_reciclaje` (
  `id_punto` int(11) NOT NULL,
  `nombre_punto` varchar(255) NOT NULL,
  `descripcion_punto` text DEFAULT NULL,
  `latitud` decimal(10,8) NOT NULL,
  `longitud` decimal(11,8) NOT NULL,
  `direccion_aproximada` varchar(255) DEFAULT NULL,
  `tipos_materiales_info` text DEFAULT NULL COMMENT 'Descripción textual de materiales aceptados. Para relación formal, usar tabla de enlace.',
  `id_usuario_propone` varchar(20) DEFAULT NULL,
  `fecha_propuesta` datetime DEFAULT current_timestamp(),
  `estado_punto` enum('pendiente_aprobacion','activo','inactivo','lleno_reportado','mantenimiento') NOT NULL DEFAULT 'pendiente_aprobacion',
  `fecha_ultima_actualizacion_estado` datetime DEFAULT NULL,
  `observaciones_admin_punto` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `puntos_de_reciclaje`
--

INSERT INTO `puntos_de_reciclaje` (`id_punto`, `nombre_punto`, `descripcion_punto`, `latitud`, `longitud`, `direccion_aproximada`, `tipos_materiales_info`, `id_usuario_propone`, `fecha_propuesta`, `estado_punto`, `fecha_ultima_actualizacion_estado`, `observaciones_admin_punto`) VALUES
(1, 'Contenedor Principal Centro', 'Contenedores grandes frente a la alcaldía de Quibdó.', 5.69470000, -76.65860000, 'Frente a la Alcaldía', 'Plástico, Papel, Cartón', NULL, '2025-06-04 06:19:56', 'activo', NULL, NULL),
(2, 'EcoPunto Parque Centenario', 'Zona de reciclaje claramente marcada en el Parque Centenario.', 5.69800000, -76.66000000, 'Parque Centenario, cerca de la fuente', 'Vidrio, Pilas, Plástico', NULL, '2025-06-04 06:19:56', 'activo', NULL, NULL),
(3, 'Reciclaje Mercado Quibdó', 'Área designada para reciclaje dentro de la plaza de mercado.', 5.69000000, -76.65500000, 'Interior del Mercado Municipal', 'Orgánico, Aceite Usado, Cartón', NULL, '2025-06-04 06:19:56', 'activo', NULL, NULL),
(4, 'Contenedor Principal Centro', 'Contenedores grandes frente a la alcaldía de Quibdó.', 5.69470000, -76.65860000, 'Frente a la Alcaldía', 'Plástico, Papel, Cartón', NULL, '2025-06-04 06:56:18', 'activo', NULL, NULL),
(5, 'EcoPunto Parque Centenario', 'Zona de reciclaje en el Parque Centenario.', 5.69800000, -76.66000000, 'Parque Centenario', 'Vidrio, Pilas, Plástico', NULL, '2025-06-04 06:56:18', 'activo', NULL, NULL),
(6, 'Reciclaje Mercado Quibdó', 'Área designada para reciclaje en la plaza de mercado.', 5.69000000, -76.65500000, 'Interior del Mercado', 'Orgánico, Aceite Usado', NULL, '2025-06-04 06:56:18', 'activo', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes_problemas_puntos`
--

CREATE TABLE `reportes_problemas_puntos` (
  `id_reporte_problema_punto` int(11) NOT NULL,
  `id_punto_reciclaje` int(11) DEFAULT NULL COMMENT 'FK a puntos_de_reciclaje si el punto es conocido y está en la BD',
  `ubicacion_texto_reportada` varchar(255) DEFAULT NULL COMMENT 'Si el usuario describe la ubicación manualmente',
  `latitud_reportada` decimal(10,8) DEFAULT NULL,
  `longitud_reportada` decimal(11,8) DEFAULT NULL,
  `id_usuario_reporta` varchar(20) NOT NULL,
  `tipo_problema` enum('lleno','dañado','ubicacion_incorrecta','no_existe_mas','otro') NOT NULL,
  `comentarios_usuario` text DEFAULT NULL,
  `fecha_reporte` datetime NOT NULL DEFAULT current_timestamp(),
  `estado_gestion_admin` enum('nuevo','en_revision','resuelto','descartado') NOT NULL DEFAULT 'nuevo',
  `observaciones_admin_gestion` text DEFAULT NULL,
  `fecha_ultima_actualizacion_gestion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes_recoleccion_usuario`
--

CREATE TABLE `reportes_recoleccion_usuario` (
  `id_reporte_recoleccion` int(11) NOT NULL,
  `id_usuario` varchar(20) NOT NULL,
  `id_punto_reciclaje_destino` int(11) DEFAULT NULL COMMENT 'Si el usuario lo llevó a un punto específico conocido',
  `fecha_recoleccion_usuario` datetime NOT NULL COMMENT 'Fecha que el usuario indica que hizo la recolección/entrega',
  `descripcion_general_materiales` text DEFAULT NULL COMMENT 'Descripción general si no se detallan los tipos',
  `cantidad_total_kg_aprox` decimal(7,2) DEFAULT NULL COMMENT 'Cantidad total aproximada reportada por el usuario',
  `recoleccion_fue_correcta` tinyint(1) DEFAULT 1 COMMENT 'Según el usuario, ¿se recogió bien o hubo problemas?',
  `descripcion_problema_usuario` text DEFAULT NULL COMMENT 'Si recoleccion_fue_correcta es FALSE',
  `ruta_evidencia_foto` varchar(255) DEFAULT NULL COMMENT 'Ruta a la foto si el usuario sube evidencia',
  `estado_validacion_admin` enum('pendiente','aprobada','rechazada_temporal','rechazada_definitiva') NOT NULL DEFAULT 'pendiente',
  `fecha_reporte_sistema` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_validacion_admin` datetime DEFAULT NULL,
  `observaciones_admin` text DEFAULT NULL,
  `puntos_otorgados` int(11) NOT NULL DEFAULT 0,
  `ip_reporte` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reportes_recoleccion_usuario`
--

INSERT INTO `reportes_recoleccion_usuario` (`id_reporte_recoleccion`, `id_usuario`, `id_punto_reciclaje_destino`, `fecha_recoleccion_usuario`, `descripcion_general_materiales`, `cantidad_total_kg_aprox`, `recoleccion_fue_correcta`, `descripcion_problema_usuario`, `ruta_evidencia_foto`, `estado_validacion_admin`, `fecha_reporte_sistema`, `fecha_validacion_admin`, `observaciones_admin`, `puntos_otorgados`, `ip_reporte`) VALUES
(1, '1077427620', NULL, '2025-06-20 00:00:00', 'botella de plastico', 500.00, 1, '', NULL, 'aprobada', '2025-06-04 15:28:29', '2025-06-04 15:58:28', '', 7500, '0');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_residuos`
--

CREATE TABLE `tipos_residuos` (
  `id_tipo_residuo` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `puntos_por_kg` decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT 'Puntos otorgados por cada KG de este residuo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tipos_residuos`
--

INSERT INTO `tipos_residuos` (`id_tipo_residuo`, `nombre`, `descripcion`, `puntos_por_kg`) VALUES
(1, 'Plástico', 'Botellas PET, envases, tapas, etc.', 15.00),
(2, 'Papel y Cartón', 'Periódicos, revistas, cajas, cartulinas, etc.', 10.00),
(3, 'Vidrio', 'Botellas, frascos, envases de vidrio (no cerámica ni espejos).', 12.00),
(4, 'Metal', 'Latas de aluminio, latas de conserva, chatarra ferrosa pequeña.', 20.00),
(5, 'Orgánico', 'Restos de frutas, verduras, cáscaras de huevo, posos de café (compostables).', 5.00),
(6, 'Pilas y Baterías', 'Pilas AA, AAA, baterías de celular. Requieren manejo especial.', 50.00),
(7, 'Aceite de Cocina Usado', 'Aceite vegetal usado. No verter por el desagüe.', 25.00),
(8, 'Textiles', 'Ropa, telas en desuso (limpias y secas).', 8.00),
(9, 'Aparatos Electrónicos (RAEE)', 'Residuos de aparatos eléctricos y electrónicos pequeños.', 30.00),
(10, 'Madera', 'Pequeños trozos de madera limpia, pallets rotos.', 7.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` varchar(20) NOT NULL COMMENT 'Puede ser cédula o un ID único generado',
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `contrasena_hash` varchar(255) NOT NULL,
  `rol` enum('usuario','administrador') NOT NULL DEFAULT 'usuario',
  `puntos_acumulados` int(11) NOT NULL DEFAULT 0,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` enum('activo','inactivo','bloqueado') NOT NULL DEFAULT 'activo',
  `intentos_fallidos` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `ultimo_intento_fallido` datetime DEFAULT NULL,
  `bloqueo_hasta` datetime DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `apellido`, `email`, `contrasena_hash`, `rol`, `puntos_acumulados`, `fecha_registro`, `estado`, `intentos_fallidos`, `ultimo_intento_fallido`, `bloqueo_hasta`, `fecha_nacimiento`) VALUES
('1077427620', 'kenneth', 'arriaga', 'kennethr1002@gmail.com', '$2y$10$msI1H8mEjnv5GNXdBg6aEOrBjU4/9l7ioeEI99A320BSV0H2xawkm', 'usuario', 5500, '2025-06-04 07:08:12', 'activo', 0, NULL, NULL, '2005-02-10'),
('1077427621', 'Ramses', 'Wnfried', 'admin1@gmail.com', '$2y$10$i0FlPW4rh.d5Xar297McCuPxO65hpbhUmh2RrT9HBxXJOBLsMpkqa', 'administrador', 0, '2025-06-04 15:29:20', 'activo', 0, NULL, NULL, '2002-01-04'),
('admin001', 'Admin', 'Principal', 'admin@gmail.com', '$2y$10$I/.n9qM2A08A51nLiojQ3e0sdgK64WV6oGSwGzfnR1risjCnmk08K', 'administrador', 0, '2025-06-04 06:56:18', 'activo', 4, '2025-06-04 15:50:12', NULL, NULL);

--
-- Disparadores `usuarios`
--
DELIMITER $$
CREATE TRIGGER `auditoria_actualizacion_usuario_flujo` AFTER UPDATE ON `usuarios` FOR EACH ROW BEGIN
    IF OLD.rol <> NEW.rol THEN
        INSERT INTO `auditoria` (id_usuario_afectado, accion_realizada, tabla_modificada, id_registro_modificado, detalles_accion, ip_origen)
        VALUES (OLD.id_usuario, 'ROL MODIFICADO', 'usuarios', OLD.id_usuario, 
                CONCAT('Rol cambiado de ', OLD.rol, ' a ', NEW.rol, ' para usuario ', OLD.email),
                COALESCE(NULLIF(@ip_actual, ''), 'SYSTEM_TRIGGER'));
    END IF;
    IF OLD.estado <> NEW.estado THEN
        INSERT INTO `auditoria` (id_usuario_afectado, accion_realizada, tabla_modificada, id_registro_modificado, detalles_accion, ip_origen)
        VALUES (OLD.id_usuario, 'ESTADO MODIFICADO', 'usuarios', OLD.id_usuario, 
                CONCAT('Estado cambiado de ', OLD.estado, ' a ', NEW.estado, ' para usuario ', OLD.email),
                COALESCE(NULLIF(@ip_actual, ''), 'SYSTEM_TRIGGER'));
    END IF;
    -- Puedes añadir más condiciones de auditoría (puntos, contraseña, etc.)
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `auditoria_eliminar_usuario_flujo` BEFORE DELETE ON `usuarios` FOR EACH ROW BEGIN
    INSERT INTO `auditoria` (id_usuario_afectado, accion_realizada, tabla_modificada, id_registro_modificado, detalles_accion, ip_origen)
    VALUES (OLD.id_usuario, 'USUARIO ELIMINADO', 'usuarios', OLD.id_usuario, 
            CONCAT('Usuario eliminado: ', OLD.email),
            COALESCE(NULLIF(@ip_actual, ''), 'SYSTEM_TRIGGER'));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `auditoria_nuevo_usuario_flujo` AFTER INSERT ON `usuarios` FOR EACH ROW BEGIN
    INSERT INTO `auditoria` (id_usuario_afectado, accion_realizada, tabla_modificada, id_registro_modificado, detalles_accion, ip_origen)
    VALUES (NEW.id_usuario, 'NUEVO USUARIO REGISTRADO', 'usuarios', NEW.id_usuario, 
            CONCAT('Usuario registrado: ', NEW.email, ', Rol: ', NEW.rol), 
            COALESCE(NULLIF(@ip_actual, ''), 'SYSTEM_TRIGGER'));
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_logros_obtenidos`
--

CREATE TABLE `usuario_logros_obtenidos` (
  `id_usuario_logro` int(11) NOT NULL,
  `id_usuario` varchar(20) NOT NULL,
  `id_logro` int(11) NOT NULL,
  `fecha_obtencion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD PRIMARY KEY (`id_registro_auditoria`);

--
-- Indices de la tabla `canjes_usuario`
--
ALTER TABLE `canjes_usuario`
  ADD PRIMARY KEY (`id_canje`),
  ADD UNIQUE KEY `codigo_canje_fisico` (`codigo_canje_fisico`),
  ADD KEY `fk_canje_usuario` (`id_usuario`),
  ADD KEY `fk_canje_premio` (`id_premio`);

--
-- Indices de la tabla `detalle_reporte_recoleccion`
--
ALTER TABLE `detalle_reporte_recoleccion`
  ADD PRIMARY KEY (`id_detalle_reporte`),
  ADD KEY `fk_detalle_reporte` (`id_reporte_recoleccion`),
  ADD KEY `fk_detalle_tipo_residuo` (`id_tipo_residuo`);

--
-- Indices de la tabla `logros`
--
ALTER TABLE `logros`
  ADD PRIMARY KEY (`id_logro`),
  ADD UNIQUE KEY `nombre_logro` (`nombre_logro`),
  ADD KEY `fk_logro_tipo_residuo` (`id_tipo_residuo_condicion`);

--
-- Indices de la tabla `premios`
--
ALTER TABLE `premios`
  ADD PRIMARY KEY (`id_premio`);

--
-- Indices de la tabla `puntos_de_reciclaje`
--
ALTER TABLE `puntos_de_reciclaje`
  ADD PRIMARY KEY (`id_punto`),
  ADD KEY `fk_punto_usuario_propone` (`id_usuario_propone`);

--
-- Indices de la tabla `reportes_problemas_puntos`
--
ALTER TABLE `reportes_problemas_puntos`
  ADD PRIMARY KEY (`id_reporte_problema_punto`),
  ADD KEY `fk_reporte_problema_punto` (`id_punto_reciclaje`),
  ADD KEY `fk_reporte_problema_usuario` (`id_usuario_reporta`);

--
-- Indices de la tabla `reportes_recoleccion_usuario`
--
ALTER TABLE `reportes_recoleccion_usuario`
  ADD PRIMARY KEY (`id_reporte_recoleccion`),
  ADD KEY `fk_reporte_recoleccion_usuario` (`id_usuario`),
  ADD KEY `fk_reporte_recoleccion_punto` (`id_punto_reciclaje_destino`);

--
-- Indices de la tabla `tipos_residuos`
--
ALTER TABLE `tipos_residuos`
  ADD PRIMARY KEY (`id_tipo_residuo`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `usuario_logros_obtenidos`
--
ALTER TABLE `usuario_logros_obtenidos`
  ADD PRIMARY KEY (`id_usuario_logro`),
  ADD UNIQUE KEY `idx_usuario_logro_unico` (`id_usuario`,`id_logro`),
  ADD KEY `fk_usuariologro_logro` (`id_logro`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditoria`
--
ALTER TABLE `auditoria`
  MODIFY `id_registro_auditoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `canjes_usuario`
--
ALTER TABLE `canjes_usuario`
  MODIFY `id_canje` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `detalle_reporte_recoleccion`
--
ALTER TABLE `detalle_reporte_recoleccion`
  MODIFY `id_detalle_reporte` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `logros`
--
ALTER TABLE `logros`
  MODIFY `id_logro` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `premios`
--
ALTER TABLE `premios`
  MODIFY `id_premio` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `puntos_de_reciclaje`
--
ALTER TABLE `puntos_de_reciclaje`
  MODIFY `id_punto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `reportes_problemas_puntos`
--
ALTER TABLE `reportes_problemas_puntos`
  MODIFY `id_reporte_problema_punto` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reportes_recoleccion_usuario`
--
ALTER TABLE `reportes_recoleccion_usuario`
  MODIFY `id_reporte_recoleccion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `tipos_residuos`
--
ALTER TABLE `tipos_residuos`
  MODIFY `id_tipo_residuo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `usuario_logros_obtenidos`
--
ALTER TABLE `usuario_logros_obtenidos`
  MODIFY `id_usuario_logro` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `canjes_usuario`
--
ALTER TABLE `canjes_usuario`
  ADD CONSTRAINT `fk_canje_premio` FOREIGN KEY (`id_premio`) REFERENCES `premios` (`id_premio`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_canje_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `detalle_reporte_recoleccion`
--
ALTER TABLE `detalle_reporte_recoleccion`
  ADD CONSTRAINT `fk_detalle_reporte` FOREIGN KEY (`id_reporte_recoleccion`) REFERENCES `reportes_recoleccion_usuario` (`id_reporte_recoleccion`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detalle_tipo_residuo` FOREIGN KEY (`id_tipo_residuo`) REFERENCES `tipos_residuos` (`id_tipo_residuo`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `logros`
--
ALTER TABLE `logros`
  ADD CONSTRAINT `fk_logro_tipo_residuo` FOREIGN KEY (`id_tipo_residuo_condicion`) REFERENCES `tipos_residuos` (`id_tipo_residuo`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `puntos_de_reciclaje`
--
ALTER TABLE `puntos_de_reciclaje`
  ADD CONSTRAINT `fk_punto_usuario_propone` FOREIGN KEY (`id_usuario_propone`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `reportes_problemas_puntos`
--
ALTER TABLE `reportes_problemas_puntos`
  ADD CONSTRAINT `fk_reporte_problema_punto` FOREIGN KEY (`id_punto_reciclaje`) REFERENCES `puntos_de_reciclaje` (`id_punto`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reporte_problema_usuario` FOREIGN KEY (`id_usuario_reporta`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `reportes_recoleccion_usuario`
--
ALTER TABLE `reportes_recoleccion_usuario`
  ADD CONSTRAINT `fk_reporte_recoleccion_punto` FOREIGN KEY (`id_punto_reciclaje_destino`) REFERENCES `puntos_de_reciclaje` (`id_punto`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reporte_recoleccion_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario_logros_obtenidos`
--
ALTER TABLE `usuario_logros_obtenidos`
  ADD CONSTRAINT `fk_usuariologro_logro` FOREIGN KEY (`id_logro`) REFERENCES `logros` (`id_logro`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuariologro_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
