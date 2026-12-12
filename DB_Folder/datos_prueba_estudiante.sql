USE campus_virtual;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE MENSAJES;
TRUNCATE TABLE AVISOS;
TRUNCATE TABLE NOTIFICACIONES;
TRUNCATE TABLE EVENTOS;
TRUNCATE TABLE CALIFICACIONES;
TRUNCATE TABLE ENTREGAS;
TRUNCATE TABLE ACTIVIDADES;
TRUNCATE TABLE MATERIALES;
TRUNCATE TABLE MATRICULAS;
TRUNCATE TABLE HORARIOS_GRUPO;
TRUNCATE TABLE GRUPOS;
TRUNCATE TABLE PRERREQUISITOS;
TRUNCATE TABLE PLAN_CURSOS;
TRUNCATE TABLE ESTUDIANTES_PROGRAMAS;
TRUNCATE TABLE USUARIOS;
TRUNCATE TABLE PERIODOS;
TRUNCATE TABLE CURSOS;
TRUNCATE TABLE PROGRAMAS;
TRUNCATE TABLE ROLES;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- 1. ROLES BASE
-- ============================================
INSERT IGNORE INTO ROLES (id_rol, descripcion) VALUES
(1, 'Administrador'),
(2, 'Docente'),
(3, 'Estudiante');

-- ============================================
-- 2. USUARIOS DE PRUEBA (Correos ficticios y claves fáciles)
-- ============================================
INSERT IGNORE INTO USUARIOS (id_usuario, id_rol, nombre, apellidos, correo, contrasena_hash, estado) VALUES
-- Administradores
(1, 1, 'Elena', 'Navarro Solís', 'elena.navarro91@campusdemo.edu', 'admin123', TRUE),
(2, 1, 'Jorge', 'Mora Villalobos', 'jorge.mora44@campusdemo.edu', 'clave123', TRUE),

-- Docentes
(3, 2, 'Patricia', 'Cordero Leitón', 'patricia.cordero77@campusdemo.edu', 'profe123', TRUE),
(4, 2, 'Ricardo', 'Fonseca Marín', 'ricardo.fonseca82@campusdemo.edu', 'clave123', TRUE),
(5, 2, 'Silvia', 'Zúñiga Hidalgo', 'silvia.zuniga53@campusdemo.edu', 'profe123', TRUE),

-- Estudiantes activos
(6, 3, 'Kevin', 'Calderón Núñez', 'kevin.calderon619@campusdemo.edu', 'alumno123', TRUE),
(7, 3, 'Melissa', 'Porras Segura', 'melissa.porras804@campusdemo.edu', 'clave123', TRUE),
(8, 3, 'Diego', 'Rojas Valverde', 'diego.rojas372@campusdemo.edu', 'alumno123', TRUE),
(9, 3, 'Natalia', 'Gómez Quirós', 'natalia.gomez951@campusdemo.edu', 'pass123', TRUE),
(10, 3, 'Esteban', 'Chaves Aguilar', 'esteban.chaves286@campusdemo.edu', 'clave123', TRUE),
(11, 3, 'Paola', 'Brenes Alfaro', 'paola.brenes740@campusdemo.edu', 'alumno123', TRUE),

-- Estudiante inactivo (para probar bloqueo de cuenta)
(12, 3, 'Mauricio', 'Solano Vega', 'mauricio.solano508@campusdemo.edu', 'clave123', FALSE);

-- ============================================
-- 3. PROGRAMAS ACADÉMICOS
-- ============================================
INSERT IGNORE INTO PROGRAMAS (id_programa, nombre, nivel, descripcion, activo) VALUES
(1, 'Ingeniería en Sistemas de Información', 'Bachillerato', 'Diseño de software, bases de datos, redes y desarrollo web.', TRUE),
(2, 'Ingeniería en Seguridad Informática', 'Licenciatura', 'Protección de infraestructuras, auditoría y respuesta a incidentes.', TRUE),
(3, 'Gestión de Tecnologías Empresariales', 'Bachillerato', 'Administración de proyectos, procesos y servicios tecnológicos.', TRUE);

-- ============================================
-- 4. ESTUDIANTES ASIGNADOS A PROGRAMAS
-- ============================================
INSERT IGNORE INTO ESTUDIANTES_PROGRAMAS (id_estudiante_programa, id_usuario, id_programa, fecha_ingreso, estado) VALUES
(1, 6, 1, '2025-01-20', 'Activo'),
(2, 7, 1, '2025-01-20', 'Activo'),
(3, 8, 1, '2025-05-10', 'Activo'),
(4, 9, 2, '2024-09-02', 'Activo'),
(5, 10, 3, '2025-09-01', 'Activo'),
(6, 11, 1, '2026-01-18', 'Activo');

-- ============================================
-- 5. CURSOS
-- ============================================
INSERT IGNORE INTO CURSOS (id_curso, codigo, nombre, descripcion, creditos, activo) VALUES
(1, 'PRG-201', 'Fundamentos de Programación', 'Estructuras de control, arreglos, funciones y lógica algorítmica.', 4, TRUE),
(2, 'BD-302', 'Bases de Datos Relacionales', 'Diseño ER, normalización, llaves foráneas y consultas en MySQL.', 4, TRUE),
(3, 'WEB-401', 'Desarrollo Web Cliente-Servidor', 'Construcción de sitios y aplicaciones con HTML, CSS, JS, PHP y MySQL.', 4, TRUE),
(4, 'ING-405', 'Análisis y Diseño de Sistemas', 'Requerimientos, diagramas de flujo, casos de uso y planificación.', 4, TRUE),
(5, 'SEG-501', 'Seguridad en Aplicaciones y Redes', 'Control de accesos, sesiones seguras y prevención de fallos comunes.', 4, TRUE),
(6, 'PRO-310', 'Administración de Proyectos TI', 'Alcance, tiempos, costos, riesgos y seguimiento de entregables.', 3, TRUE);

-- ============================================
-- 6. PLAN DE CURSOS Y PRERREQUISITOS
-- ============================================
INSERT IGNORE INTO PLAN_CURSOS (id_plan_curso, id_programa, id_curso, cuatrimestre, obligatorio) VALUES
(1, 1, 1, 2, TRUE),
(2, 1, 2, 3, TRUE),
(3, 1, 3, 4, TRUE),
(4, 1, 4, 4, TRUE),
(5, 2, 5, 5, TRUE),
(6, 3, 6, 3, TRUE);

INSERT IGNORE INTO PRERREQUISITOS (id_prerrequisito, id_curso, id_curso_requisito) VALUES
(1, 2, 1),
(2, 3, 2),
(3, 4, 1);

-- ============================================
-- 7. PERÍODOS ACADÉMICOS
-- ============================================
INSERT IGNORE INTO PERIODOS (id_periodo, nombre, fecha_inicio, fecha_fin, activo) VALUES
(1, 'II Periodo 2026', '2026-05-01', '2026-08-25', FALSE),
(2, 'III Periodo 2026', '2026-09-01', '2026-12-20', TRUE);

-- ============================================
-- 8. GRUPOS Y HORARIOS
-- ============================================
INSERT IGNORE INTO GRUPOS (id_grupo, id_curso, id_periodo, id_usuario, numero_grupo, cupo_maximo, activo) VALUES
(1, 3, 2, 3, 'G1', 30, TRUE), -- WEB-401 con Patricia Cordero
(2, 2, 2, 4, 'G1', 25, TRUE), -- BD-302 con Ricardo Fonseca
(3, 4, 2, 3, 'G2', 28, TRUE), -- ING-405 con Patricia Cordero
(4, 5, 2, 5, 'G1', 20, TRUE), -- SEG-501 con Silvia Zúñiga
(5, 6, 2, 4, 'G1', 30, TRUE); -- PRO-310 con Ricardo Fonseca

INSERT IGNORE INTO HORARIOS_GRUPO (id_horario, id_grupo, dia_semana, hora_inicio, hora_fin, aula) VALUES
(1, 1, 2, '18:00:00', '20:30:00', 'Aula-101'),
(2, 2, 4, '18:00:00', '20:30:00', 'Lab-201'),
(3, 3, 3, '17:30:00', '20:00:00', 'Aula-205'),
(4, 4, 6, '09:00:00', '12:00:00', 'Lab-302'),
(5, 5, 1, '19:00:00', '21:00:00', 'Aula-108');

-- ============================================
-- 9. MATRÍCULAS
-- ============================================
INSERT IGNORE INTO MATRICULAS (id_matricula, id_usuario, id_grupo, estado) VALUES
(1, 6, 1, 'Activa'),
(2, 6, 2, 'Activa'),
(3, 6, 3, 'Activa'),
(4, 7, 1, 'Activa'),
(5, 7, 3, 'Activa'),
(6, 8, 1, 'Activa'),
(7, 8, 2, 'Activa'),
(8, 9, 4, 'Activa'),
(9, 9, 1, 'Activa'),
(10, 10, 5, 'Activa'),
(11, 10, 2, 'Activa'),
(12, 11, 1, 'Activa'),
(13, 11, 5, 'Activa');

-- ============================================
-- 10. MATERIALES DE ESTUDIO
-- ============================================
INSERT IGNORE INTO MATERIALES (id_material, id_grupo, titulo, descripcion, enlace, activo) VALUES
(1, 1, 'Manual de PHP y PDO', 'Guía práctica para consultas preparadas y manejo de errores.', 'https://www.php.net/manual/es/book.pdo.php', TRUE),
(2, 1, 'Guía de Estilos con Bootstrap', 'Ejemplos de diseño responsivo y componentes listos para usar.', 'https://getbootstrap.com/docs/5.3/getting-started/introduction/', TRUE),
(3, 2, 'Diseño Relacional y Claves en MySQL', 'Apuntes sobre normalización, índices y restricciones.', 'https://dev.mysql.com/doc/', TRUE),
(4, 3, 'Plantilla de Casos de Uso y Flujos', 'Formato base para documentar módulos y reglas del sistema.', 'https://www.uml.org/', TRUE),
(5, 4, 'Buenas Prácticas de Seguridad Web', 'Recomendaciones sobre autenticación, sesiones y validaciones.', 'https://owasp.org/www-project-top-ten/', TRUE),
(6, 5, 'Seguimiento de Tareas y Cronogramas', 'Ejemplo de tablero y control de avances por etapa.', 'https://www.scrum.org/resources', TRUE);

-- ============================================
-- 11. ACTIVIDADES ACADÉMICAS
-- ============================================
INSERT IGNORE INTO ACTIVIDADES (id_actividad, id_grupo, titulo, instrucciones, fecha_limite, puntaje_maximo, activo) VALUES
(1, 1, 'Práctica 1: Estructura HTML y CSS', 'Subir enlace o descripción del avance de interfaz principal.', '2026-10-20 23:59:00', 20.00, TRUE),
(2, 1, 'Práctica 2: Conexión y Login PHP', 'Implementar inicio de sesión conectado a la base de datos.', DATE_ADD(NOW(), INTERVAL 24 HOUR), 30.00, TRUE),
(3, 1, 'Entrega Final del Módulo Web', 'Presentar el sistema funcionando con datos de prueba.', DATE_ADD(NOW(), INTERVAL 6 DAY), 50.00, TRUE),
(4, 2, 'Guía SQL: Consultas y Joins', 'Completar los ejercicios de consulta entre tablas relacionadas.', DATE_ADD(NOW(), INTERVAL 3 DAY), 25.00, TRUE),
(5, 2, 'Diagrama de Base de Datos', 'Entregar el esquema de tablas con llaves y restricciones.', '2026-11-05 23:59:00', 25.00, TRUE),
(6, 3, 'Especificación de Requerimientos', 'Detallar funcionalidades por rol y flujos principales.', DATE_ADD(NOW(), INTERVAL 2 DAY), 25.00, TRUE),
(7, 4, 'Revisión de Permisos y Roles', 'Documentar control de acceso por sesión en el sistema.', DATE_ADD(NOW(), INTERVAL 5 DAY), 30.00, TRUE),
(8, 5, 'Plan de Trabajo y Riesgos', 'Definir etapas, responsables y posibles contratiempos.', DATE_ADD(NOW(), INTERVAL 4 DAY), 25.00, TRUE);

-- ============================================
-- 12. ENTREGAS Y NOTAS
-- ============================================
INSERT IGNORE INTO ENTREGAS (id_entrega, id_actividad, id_matricula, contenido, fecha_entrega, estado, nota_obtenida, observaciones) VALUES
(1, 1, 1, 'https://ejemplo.org/repo-kevin-practica1', '2026-10-19 18:10:00', 'Entregada', 19.00, 'Buena estructura y estilos ordenados.'),
(2, 5, 2, 'https://ejemplo.org/doc-kevin-bd', '2026-11-04 20:00:00', 'Entregada', 23.50, 'Relaciones bien definidas.'),
(3, 1, 4, 'https://ejemplo.org/repo-melissa-practica1', '2026-10-20 21:40:00', 'Entregada', 18.50, 'Cumple con lo solicitado.'),
(4, 1, 6, 'https://ejemplo.org/repo-diego-practica1', '2026-10-21 09:15:00', 'Entrega tardía', 16.00, 'Entregado tarde, pero con buen avance.'),
(5, 5, 7, 'https://ejemplo.org/doc-diego-bd', '2026-11-05 17:30:00', 'Entregada', 24.00, 'Muy buen trabajo.'),
(6, 1, 9, 'https://ejemplo.org/repo-natalia-practica1', '2026-10-20 15:20:00', 'Entregada', 20.00, 'Excelente presentación.');

-- ============================================
-- 13. CALIFICACIONES FINALES
-- ============================================
INSERT IGNORE INTO CALIFICACIONES (id_calificacion, id_matricula, nota_final, observaciones) VALUES
(1, 1, 92.00, 'Buen rendimiento en las prácticas del curso.');

-- ============================================
-- 14. EVENTOS
-- ============================================
INSERT IGNORE INTO EVENTOS (id_evento, id_grupo, titulo, descripcion, fecha_inicio, fecha_fin, lugar) VALUES
(1, 1, 'Revisión de Avances Web', 'Demostración de pantallas y conexión a MySQL.', '2026-12-16 18:00:00', '2026-12-16 20:30:00', 'Aula-101'),
(2, 2, 'Evaluación Práctica de SQL', 'Resolución de consultas y modelado en laboratorio.', '2026-12-18 18:00:00', '2026-12-18 20:30:00', 'Lab-201'),
(3, 3, 'Cierre de Documentación', 'Revisión final de requerimientos y flujos.', '2026-12-17 17:30:00', '2026-12-17 19:30:00', 'Aula-205');

-- ============================================
-- 15. NOTIFICACIONES
-- ============================================
INSERT IGNORE INTO NOTIFICACIONES (id_notificacion, id_usuario, id_evento, titulo, mensaje, leida) VALUES
(1, 6, 1, 'Nota publicada', 'Tu Práctica 1 obtuvo 19.00 de 20 puntos.', FALSE),
(2, 6, 1, 'Próxima entrega', 'La Práctica 2 vence pronto, revisa las instrucciones.', FALSE),
(3, 7, 1, 'Nota publicada', 'Tu Práctica 1 obtuvo 18.50 de 20 puntos.', FALSE),
(4, 8, 2, 'Recordatorio de evaluación', 'Recuerda la sesión práctica de SQL en Lab-201.', FALSE);

-- ============================================
-- 16. AVISOS
-- ============================================
INSERT IGNORE INTO AVISOS (id_aviso, id_usuario, id_grupo, titulo, contenido, activo) VALUES
(1, 1, NULL, 'Recordatorio de Cierre de Periodo', 'Favor completar sus entregas pendientes antes de la fecha límite del periodo.', TRUE),
(2, 3, 1, 'Indicaciones para la Entrega Final', 'Verifiquen que el sistema cargue sin errores de ruta ni conexión.', TRUE),
(3, 4, 2, 'Material de Apoyo Disponible', 'Ya pueden descargar la guía de consultas en la sección de materiales.', TRUE);

-- ============================================
-- 17. MENSAJES
-- ============================================
INSERT IGNORE INTO MENSAJES (id_mensaje, id_usuario_emisor, id_usuario_destinatario, asunto, contenido, leido) VALUES
(1, 6, 3, 'Duda sobre Práctica 2', 'Hola profe, ¿el formulario de login debe validar también si el usuario está activo?', TRUE),
(2, 3, 6, 'RE: Duda sobre Práctica 2', 'Hola Kevin, sí, si el estado es inactivo debe mostrar un mensaje y bloquear el acceso.', FALSE),
(3, 7, 1, 'Consulta de matrícula', 'Hola Elena, ¿podrían confirmar mi grupo en el curso de bases de datos?', FALSE);