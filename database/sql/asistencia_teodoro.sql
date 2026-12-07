-- Esquema de referencia (fuente de verdad). NO ejecutar sobre una base que ya tenga las tablas.
-- Solo se usa para crear la base en una instalación nueva (ver README).
CREATE DATABASE IF NOT EXISTS asistencia_teodoro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE asistencia_teodoro;

CREATE TABLE usuarios (
    idUsuarios INT AUTO_INCREMENT PRIMARY KEY,
    Usuario VARCHAR(50) NOT NULL UNIQUE,
    Contrasena VARCHAR(255) NOT NULL,
    rol ENUM('administrador', 'maestro') NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE maestros (
    idMaestros INT AUTO_INCREMENT PRIMARY KEY,
    idUsuarios INT NOT NULL UNIQUE,
    Nombre VARCHAR(50) NOT NULL,
    ap_paterno VARCHAR(50) NOT NULL,
    ap_materno VARCHAR(50),
    telefono VARCHAR(15),
    FOREIGN KEY (idUsuarios) REFERENCES usuarios(idUsuarios)
) ENGINE=InnoDB;

CREATE TABLE ciclos_escolares (
    idCiclos_escolares INT AUTO_INCREMENT PRIMARY KEY,
    Nombre VARCHAR(45) NOT NULL UNIQUE,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (fecha_fin > fecha_inicio)
) ENGINE=InnoDB;

CREATE TABLE grados (
    idGrados INT AUTO_INCREMENT PRIMARY KEY,
    Numero INT NOT NULL UNIQUE,
    descripcion VARCHAR(45),
    CHECK (Numero BETWEEN 1 AND 6)
) ENGINE=InnoDB;

CREATE TABLE tutores (
    idTutores INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    ap_paterno VARCHAR(50) NOT NULL,
    ap_materno VARCHAR(50),
    telefono VARCHAR(15) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE turnos (
    idTurnos INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(45) NOT NULL UNIQUE,
    hora_entrada TIME NOT NULL,
    hora_salida TIME NOT NULL,
    CHECK (hora_salida > hora_entrada)
) ENGINE=InnoDB;

CREATE TABLE aulas (
    idAulas INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(45) NOT NULL UNIQUE,
    capacidad INT NOT NULL,
    descripcion VARCHAR(150),
    CHECK (capacidad > 0)
) ENGINE=InnoDB;

CREATE TABLE grupos (
    idGrupos INT AUTO_INCREMENT PRIMARY KEY,
    idMaestros INT NOT NULL,
    idGrados INT NOT NULL,
    idCiclos_escolares INT NOT NULL,
    idTurnos INT NOT NULL,
    idAulas INT NOT NULL,
    nombre_Grupo VARCHAR(45) NOT NULL,
    UNIQUE (idMaestros, idCiclos_escolares),
    UNIQUE (idGrados, idCiclos_escolares, idTurnos, nombre_Grupo),
    UNIQUE (idGrupos, idCiclos_escolares),
    FOREIGN KEY (idMaestros) REFERENCES maestros(idMaestros),
    FOREIGN KEY (idGrados) REFERENCES grados(idGrados),
    FOREIGN KEY (idCiclos_escolares) REFERENCES ciclos_escolares(idCiclos_escolares),
    FOREIGN KEY (idTurnos) REFERENCES turnos(idTurnos),
    FOREIGN KEY (idAulas) REFERENCES aulas(idAulas)
) ENGINE=InnoDB;

CREATE TABLE alumnos (
    idAlumnos INT AUTO_INCREMENT PRIMARY KEY,
    idTutores INT NOT NULL,
    CURP CHAR(18) NOT NULL UNIQUE,
    nombre VARCHAR(50) NOT NULL,
    ap_paterno VARCHAR(50) NOT NULL,
    ap_materno VARCHAR(50),
    fecha_nacimiento DATE NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (idTutores) REFERENCES tutores(idTutores)
) ENGINE=InnoDB;

CREATE TABLE inscripciones (
    idInscripciones INT AUTO_INCREMENT PRIMARY KEY,
    idAlumnos INT NOT NULL,
    idGrupos INT NOT NULL,
    idCiclos_escolares INT NOT NULL,
    numero_lista INT NOT NULL,
    fecha_inscripcion DATE NOT NULL,
    UNIQUE (idAlumnos, idCiclos_escolares),
    UNIQUE (idGrupos, numero_lista),
    CHECK (numero_lista > 0),
    FOREIGN KEY (idAlumnos) REFERENCES alumnos(idAlumnos),
    FOREIGN KEY (idGrupos, idCiclos_escolares) REFERENCES grupos(idGrupos, idCiclos_escolares),
    FOREIGN KEY (idCiclos_escolares) REFERENCES ciclos_escolares(idCiclos_escolares)
) ENGINE=InnoDB;

CREATE TABLE estado_asistencia (
    idEstado_asistencia INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(45) NOT NULL UNIQUE,
    Descripcion VARCHAR(150)
) ENGINE=InnoDB;

CREATE TABLE asistencias (
    idAsistencias INT AUTO_INCREMENT PRIMARY KEY,
    idInscripciones INT NOT NULL,
    idEstado_asistencia INT NOT NULL,
    fecha DATE NOT NULL,
    hora_registro TIME NOT NULL,
    observacion TEXT,
    UNIQUE (idInscripciones, fecha),
    INDEX idx_asistencias_fecha (fecha),
    FOREIGN KEY (idInscripciones) REFERENCES inscripciones(idInscripciones),
    FOREIGN KEY (idEstado_asistencia) REFERENCES estado_asistencia(idEstado_asistencia)
) ENGINE=InnoDB;

CREATE TABLE motivos_justificacion (
    idMotivos_justificacion INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(150)
) ENGINE=InnoDB;

CREATE TABLE justificaciones (
    idJustificaciones INT AUTO_INCREMENT PRIMARY KEY,
    idAsistencias INT NOT NULL UNIQUE,
    idMotivos_justificacion INT NOT NULL,
    motivo TEXT NOT NULL,
    fecha_registro DATE NOT NULL,
    Documento VARCHAR(255),
    FOREIGN KEY (idAsistencias) REFERENCES asistencias(idAsistencias),
    FOREIGN KEY (idMotivos_justificacion) REFERENCES motivos_justificacion(idMotivos_justificacion)
) ENGINE=InnoDB;

CREATE TABLE dias_no_laborables (
    idDias_no_laborables INT AUTO_INCREMENT PRIMARY KEY,
    idCiclos_escolares INT NOT NULL,
    fecha DATE NOT NULL,
    motivo VARCHAR(100) NOT NULL,
    UNIQUE (idCiclos_escolares, fecha),
    FOREIGN KEY (idCiclos_escolares) REFERENCES ciclos_escolares(idCiclos_escolares)
) ENGINE=InnoDB;
