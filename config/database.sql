-- Base de datos para la red social de Julián
-- Nota: La base de datos 'redsocial' debe crearse manualmente antes de ejecutar este script

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    nombre VARCHAR(100) UNIQUE NOT NULL,
    edad INT NOT NULL,
    password VARCHAR(255) NOT NULL,
    avatar INT NOT NULL DEFAULT 1,
    es_admin BOOLEAN DEFAULT FALSE,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de amistades (relación muchos a muchos)
CREATE TABLE amistades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    amigo_id INT NOT NULL,
    fecha_amistad TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (amigo_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    UNIQUE KEY unique_amistad (usuario_id, amigo_id)
);

-- Tabla de eventos
CREATE TABLE eventos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(200) NOT NULL,
    fecha DATE NOT NULL,
    descripcion TEXT,
    creador_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (creador_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabla de invitaciones a eventos (relación muchos a muchos)
CREATE TABLE invitaciones_eventos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    usuario_id INT NOT NULL,
    fecha_invitacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    UNIQUE KEY unique_invitacion (evento_id, usuario_id)
);

-- Insertar el administrador (Julián)
INSERT INTO usuarios (email, nombre, edad, password, avatar, es_admin) 
VALUES ('julian@admin.com', 'Julian', 25, '$2y$10$ATOD5b3vEzDbptUVVdKESONsnUIuRb9n7ADncUsyTwiMsx6vn4Z66', 1, TRUE);

-- Insertar algunos usuarios de ejemplo
INSERT INTO usuarios (email, nombre, edad, password, avatar) VALUES
('karla@email.com', 'Karla', 23, '$2y$10$ATOD5b3vEzDbptUVVdKESONsnUIuRb9n7ADncUsyTwiMsx6vn4Z66', 2),
('carlos@email.com', 'Carlos', 28, '$2y$10$ATOD5b3vEzDbptUVVdKESONsnUIuRb9n7ADncUsyTwiMsx6vn4Z66', 3),
('ana@email.com', 'Ana', 26, '$2y$10$ATOD5b3vEzDbptUVVdKESONsnUIuRb9n7ADncUsyTwiMsx6vn4Z66', 1),
('pedro@email.com', 'Pedro', 24, '$2y$10$ATOD5b3vEzDbptUVVdKESONsnUIuRb9n7ADncUsyTwiMsx6vn4Z66', 2);

-- Insertar algunas amistades de ejemplo
INSERT INTO amistades (usuario_id, amigo_id) VALUES
(1, 2), (1, 3), (1, 4), (1, 5), -- Julián es amigo de todos
(2, 3), (2, 4), -- María es amiga de Carlos y Ana
(3, 4), (3, 5), -- Carlos es amigo de Ana y Pedro
(4, 5); -- Ana es amiga de Pedro 