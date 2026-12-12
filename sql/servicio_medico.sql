SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

CREATE TABLE IF NOT EXISTS `lista_roles` (
  `id_rol` tinyint PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `nombre_rol` text NOT NULL,
  `descripcion_rol` text
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `lista_permisos` (
  `id_permiso` integer PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `nombre_permiso` varchar(100) UNIQUE NOT NULL,
  `descripcion_permiso` text
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `lista_tipos` (
  `id_tipo` integer PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `nombre_tipo` text NOT NULL,
  `descripcion_tipo` text
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `lista_patologias` (
  `codigo_icd` varchar(10) PRIMARY KEY NOT NULL,
  `patologia` text NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `lista_condiciones` (
  `id` integer PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `nombre_condicion` varchar(255) UNIQUE NOT NULL,
  `descripcion_condicion` text
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `lista_sintomas` (
  `id_sintoma` integer PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `nombre_sintoma` text NOT NULL,
  `descripcion_sintoma` text
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `lista_pnfs` (
  `id_pnf` integer PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `nombre_pnf` text NOT NULL,
  `estado` integer DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `lista_nucleos` (
  `id_nucleo` integer PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `nombre_nucleo` text NOT NULL,
  `estado` integer DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `usuarios` (
  `cedula` integer PRIMARY KEY NOT NULL,
  `nombre` text NOT NULL,
  `apellido` text NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `tipo` integer NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `tlfprincipal` varchar(20) NOT NULL,
  `tlfemergencia` varchar(20) NOT NULL,
  `nombre_contacto_emergencia` text NOT NULL,
  `direccion` text NOT NULL,
  `activo` tinyint NOT NULL DEFAULT 1,
  `debe_cambiar_clave` tinyint(1) NOT NULL DEFAULT 0,
  `clave_temporal_expira` datetime DEFAULT NULL,
  `rol` tinyint NOT NULL DEFAULT 0,
  `sexo` tinyint NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  FOREIGN KEY (`tipo`) REFERENCES `lista_tipos` (`id_tipo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`rol`) REFERENCES `lista_roles` (`id_rol`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `login_intentos` (
  `cedula` varchar(20) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `intentos` int NOT NULL DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL,
  PRIMARY KEY (`cedula`, `ip`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `roles_permisos` (
  `id_rol` tinyint NOT NULL,
  `id_permiso` integer NOT NULL,
  PRIMARY KEY (`id_rol`, `id_permiso`),
  FOREIGN KEY (`id_rol`) REFERENCES `lista_roles` (`id_rol`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_permiso`) REFERENCES `lista_permisos` (`id_permiso`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `configuracion` (
  `rol_defecto` tinyint NOT NULL,
  FOREIGN KEY (`rol_defecto`) REFERENCES `lista_roles` (`id_rol`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `consulta_medica` (
  `id` integer PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `id_usuario` integer NOT NULL,
  `id_medico` integer NOT NULL,
  `motivo_de_visita` text NOT NULL,
  `observaciones` text NOT NULL,
  `medicamento_suministrado` text,
  `fecha_consulta` timestamp NOT NULL DEFAULT current_timestamp(),
  FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`cedula`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_medico`) REFERENCES `usuarios` (`cedula`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `diagnosticos_consulta` (
  `id_consulta` integer NOT NULL,
  `codigo_icd_diagnostico` varchar(10) NOT NULL,
  PRIMARY KEY (`id_consulta`, `codigo_icd_diagnostico`),
  FOREIGN KEY (`id_consulta`) REFERENCES `consulta_medica` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`codigo_icd_diagnostico`) REFERENCES `lista_patologias` (`codigo_icd`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `sintomas_consulta` (
  `id_consulta` integer NOT NULL,
  `id_sintoma` integer NOT NULL,
  PRIMARY KEY (`id_consulta`, `id_sintoma`),
  FOREIGN KEY (`id_consulta`) REFERENCES `consulta_medica` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_sintoma`) REFERENCES `lista_sintomas` (`id_sintoma`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `patologias_usuarios` (
  `cedula_usuario` integer NOT NULL,
  `codigo_icd` varchar(10) NOT NULL,
  PRIMARY KEY (`cedula_usuario`, `codigo_icd`),
  FOREIGN KEY (`cedula_usuario`) REFERENCES `usuarios` (`cedula`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`codigo_icd`) REFERENCES `lista_patologias` (`codigo_icd`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `condiciones_usuarios` (
  `id` integer PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `cedula_usuario` integer NOT NULL,
  `id_condicion` integer NOT NULL,
  `fecha_registro` timestamp DEFAULT current_timestamp(),
  FOREIGN KEY (`cedula_usuario`) REFERENCES `usuarios` (`cedula`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_condicion`) REFERENCES `lista_condiciones` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `pnfs_usuarios` (
  `cedula_usuario` integer PRIMARY KEY NOT NULL,
  `nucleo_id` integer NOT NULL,
  `pnf_id` integer NOT NULL,
  FOREIGN KEY (`cedula_usuario`) REFERENCES `usuarios` (`cedula`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`nucleo_id`) REFERENCES `lista_nucleos` (`id_nucleo`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`pnf_id`) REFERENCES `lista_pnfs` (`id_pnf`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `nucleo_pnf` (
  `id_nucleo` integer NOT NULL,
  `id_pnf` integer NOT NULL,
  `estado` integer DEFAULT 1,
  PRIMARY KEY (`id_nucleo`, `id_pnf`),
  FOREIGN KEY (`id_nucleo`) REFERENCES `lista_nucleos` (`id_nucleo`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`id_pnf`) REFERENCES `lista_pnfs` (`id_pnf`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO `lista_nucleos` (`id_nucleo`, `nombre_nucleo`) VALUES
(1, 'Sede Central (Barquisimeto)'),
(2, 'Núcleo Carora (Torres)'),
(3, 'Núcleo El Tocuyo (Morán)'),
(4, 'Núcleo Sarare (Simón Planas)');

INSERT IGNORE INTO `lista_pnfs` (`id_pnf`, `nombre_pnf`) VALUES
(1, 'Administración'),
(2, 'Agroalimentación'),
(3, 'Ciencias de la Información'),
(4, 'Contaduría Pública'),
(5, 'Deportes'),
(6, 'Distribución y Logística'),
(7, 'Higiene y Seguridad Laboral'),
(8, 'Informática'),
(9, 'Materiales Industriales'),
(10, 'Procesos Químicos'),
(11, 'Sistemas de Calidad y Ambiente'),
(12, 'Turismo');

INSERT IGNORE INTO `nucleo_pnf` (`id_nucleo`, `id_pnf`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10), (1, 11), (1, 12),
(2, 1), (2, 2), (2, 4), (2, 8),
(3, 1), (3, 4), (3, 8), (3, 10),
(4, 1), (4, 2), (4, 4);

INSERT IGNORE INTO `lista_roles` (`id_rol`, `nombre_rol`, `descripcion_rol`) VALUES
(5, 'Administrador', 'Acceso completo al sistema'),
(1, 'Usuario', 'Rol de paciente regular'),
(2, 'Enfermero', 'Registro de usuarios'),
(3, 'Médico', 'Gestión de consultas y diagnósticos'),
(4, 'Director', 'Control total del sistema');

INSERT IGNORE INTO `lista_permisos` (`id_permiso`, `nombre_permiso`, `descripcion_permiso`) VALUES
(1, 'gestionar_usuarios', 'Permite registrar, actualizar y eliminar usuarios'),
(2, 'ver_consultas', 'Permite ver y buscar el historial de consultas médicas'),
(3, 'realizar_consulta', 'Permite registrar una nueva consulta médica'),
(4, 'modificar_consulta', 'Permite actualizar y modificar consultas médicas'),
(5, 'generar_reportes', 'Permite generar reportes de morbilidad médica'),
(6, 'gestionar_roles_permisos', 'Permite administrar roles, permisos y configuración del sistema'),
(7, 'gestionar_condiciones', 'Permite añadir, modificar y borrar condiciones'),
(8, 'gestionar_oferta_academica', 'Permite administrar los núcleos, PNFs y la oferta académica global');

INSERT IGNORE INTO `roles_permisos` (`id_rol`, `id_permiso`) VALUES
(2, 1),
(2, 2),
(3, 1),
(3, 2),
(3, 3),
(3, 4),
(3, 5),
(3, 7),
(4, 1),
(4, 5),
(4, 6),
(4, 7),
(4, 8),
(5, 1),
(5, 2),
(5, 3),
(5, 4),
(5, 5),
(5, 6),
(5, 7),
(5, 8);

INSERT IGNORE INTO `configuracion` (`rol_defecto`) VALUES (1);

INSERT IGNORE INTO `lista_tipos` (`id_tipo`, `nombre_tipo`, `descripcion_tipo`) VALUES
(1, 'Estudiante', ''),
(2, 'Docente', ''),
(3, 'Administrativo', ''),
(4, 'Obrero', ''),
(6, 'Personal Médico', '');
