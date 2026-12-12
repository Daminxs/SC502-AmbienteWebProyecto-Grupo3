USE campus_virtual;

-- Usuarios de prueba (id_rol: 1=Administrador, 2=Docente, 3=Estudiante)
INSERT INTO USUARIOS (id_rol, nombre, apellidos, correo, contrasena_hash, estado) VALUES
(2, 'Carlos', 'Méndez Rojas', 'docente@ufide.ac.cr', '123456', TRUE),
(3, 'Damián', 'Pérez Mora', 'dperez40842@ufide.ac.cr', '123456', TRUE);

-- Programa y asignación al estudiante
INSERT INTO PROGRAMAS (nombre, nivel, descripcion, activo) VALUES
('Ingeniería en Sistemas de Computación', 'Bachillerato', 'Carrera de desarrollo de software y TI', TRUE);

INSERT INTO ESTUDIANTES_PROGRAMAS (id_usuario, id_programa, fecha_ingreso, estado) VALUES
(2, 1, '2025-01-15', 'Activo');

-- Período y Cursos
INSERT INTO PERIODOS (nombre, fecha_inicio, fecha_fin, activo) VALUES
('III Cuatrimestre 2026', '2026-09-01', '2026-12-19', TRUE);

INSERT INTO CURSOS (codigo, nombre, descripcion, creditos, activo) VALUES
('SC-502', 'Ambiente Web Cliente Servidor', 'Desarrollo de aplicaciones web con HTML, CSS, JS, PHP y MySQL.', 4, TRUE),
('SC-403', 'Administración de Bases de Datos', 'Modelado relacional, consultas avanzadas y optimización en MySQL.', 4, TRUE);

-- Grupos y Horarios
INSERT INTO GRUPOS (id_curso, id_periodo, id_usuario, numero_grupo, cupo_maximo, activo) VALUES
(1, 1, 1, '01', 30, TRUE),
(2, 1, 1, '02', 25, TRUE);

INSERT INTO HORARIOS_GRUPO (id_grupo, dia_semana, hora_inicio, hora_fin, aula) VALUES
(1, 2, '18:00:00', '21:00:00', 'Lab-204'),
(2, 4, '18:00:00', '21:00:00', 'Lab-102');

-- Matrícula del estudiante (id_usuario = 2)
INSERT INTO MATRICULAS (id_usuario, id_grupo, estado) VALUES
(2, 1, 'Activa'),
(2, 2, 'Activa');

-- Materiales de estudio
INSERT INTO MATERIALES (id_grupo, titulo, descripcion, enlace, activo) VALUES
(1, 'Guía de Arquitectura Cliente-Servidor y PHP PDO', 'Documentación base sobre conexión segura a MySQL con PDO.', 'https://www.php.net/manual/es/book.pdo.php', TRUE),
(2, 'Normalización y Llaves Foráneas en MySQL', 'Material de apoyo sobre integridad referencial.', 'https://dev.mysql.com/doc/', TRUE);

-- Actividades
INSERT INTO ACTIVIDADES (id_grupo, titulo, instrucciones, fecha_limite, puntaje_maximo, activo) VALUES
(1, 'Avance 1: Maquetación del Campus Virtual', 'Subir enlace del repositorio con las vistas HTML5 y CSS3.', '2026-10-15 23:59:00', 25.00, TRUE),
(1, 'Avance 2: Conexión PHP y Base de Datos', 'Implementar módulo funcional conectado a MySQL.', DATE_ADD(NOW(), INTERVAL 36 HOUR), 35.00, TRUE),
(2, 'Laboratorio SQL: Joins y Subconsultas', 'Resolver los ejercicios prácticos de consultas relacionales.', DATE_ADD(NOW(), INTERVAL 5 DAY), 20.00, TRUE);

-- Una entrega ya calificada para probar notas y retroalimentación
INSERT INTO ENTREGAS (id_actividad, id_matricula, contenido, fecha_entrega, estado, nota_obtenida, observaciones) VALUES
(1, 1, 'https://github.com/Daminxs/SC502-AmbienteWebProyecto-Grupo3', '2026-10-14 20:30:00', 'Entregada', 24.00, 'Excelente estructura visual y orden en el repositorio.');