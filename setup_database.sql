-- Script para criar o banco de dados completo do Sistema de Reserva de Salas SENAI
-- Execute este script no MySQL Workbench

CREATE DATABASE IF NOT EXISTS senai;
USE senai;

-- Limpar tabelas existentes (se houver)
DROP TABLE IF EXISTS aulas;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS salas;
DROP TABLE IF EXISTS aluno;
DROP TABLE IF EXISTS professor;
DROP TABLE IF EXISTS administrador;

-- Tabela de Administradores 
CREATE TABLE administrador (
    id_administrador INT AUTO_INCREMENT PRIMARY KEY,
    codigo_administrador INT NOT NULL UNIQUE, 
    nome_administrador VARCHAR(100) NOT NULL, 
    senha_administrador VARCHAR(100) NOT NULL 
); 

-- Tabela de Professores 
CREATE TABLE professor (
    id_professor INT AUTO_INCREMENT PRIMARY KEY,
    codigo_professor INT NOT NULL UNIQUE, 
    nome_professor VARCHAR(100) NOT NULL, 
    senha_professor VARCHAR(100) NOT NULL 
); 

-- Tabela de Alunos
CREATE TABLE aluno (
    id_aluno INT AUTO_INCREMENT PRIMARY KEY,
    codigo_aluno INT NOT NULL UNIQUE,
    nome_aluno VARCHAR(100) NOT NULL,
    senha_aluno VARCHAR(100) NOT NULL
);
    
-- Tabela de Salas 
CREATE TABLE salas (
    id_sala INT AUTO_INCREMENT PRIMARY KEY,
    numero_sala INT NOT NULL,
    bloco INT NOT NULL DEFAULT 1,
    reservado_por INT DEFAULT NULL,
    FOREIGN KEY (reservado_por) REFERENCES professor(id_professor) ON DELETE SET NULL 
);

-- Tabela de Reservas (PRINCIPAL para o sistema funcionar)
CREATE TABLE reservas (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,
    id_sala INT NOT NULL,
    id_professor INT NOT NULL,
    data_reserva DATE NOT NULL,
    periodo ENUM('manha','tarde','noite') NOT NULL,
    FOREIGN KEY (id_sala) REFERENCES salas(id_sala) ON DELETE CASCADE,
    FOREIGN KEY (id_professor) REFERENCES professor(id_professor) ON DELETE CASCADE,
    UNIQUE (id_sala, data_reserva, periodo) -- Evita reservas duplicadas
);

-- Tabela de Aulas (para alunos verem onde serão as aulas)
CREATE TABLE aulas (
    id_aula INT AUTO_INCREMENT PRIMARY KEY,
    id_professor INT NOT NULL,
    id_sala INT NOT NULL,
    data_aula DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    FOREIGN KEY (id_professor) REFERENCES professor(id_professor) ON DELETE CASCADE,
    FOREIGN KEY (id_sala) REFERENCES salas(id_sala) ON DELETE CASCADE,
    INDEX (data_aula),
    INDEX (id_professor)
);

-- Inserir dados de teste

-- Administrador de teste 
INSERT INTO administrador (codigo_administrador, nome_administrador, senha_administrador) 
VALUES (1000, 'Admin Master', '1234'); 

-- Professores de teste 
INSERT INTO professor (codigo_professor, nome_professor, senha_professor) 
VALUES 
(2000, 'Professor Marcio', 'abcd'),
(2001, 'Professor Vinicius', '1234'); 

-- Alunos de teste
INSERT INTO aluno (codigo_aluno, nome_aluno, senha_aluno)
VALUES
(3000, 'Aluno Pedro', '1234'),
(3001, 'Aluno Ana', 'abcd');

-- Salas de exemplo (3 blocos com 5 salas cada) 
INSERT INTO salas (numero_sala, bloco) 
VALUES 
(1, 1), (2, 1), (3, 1), (4, 1), (5, 1), 
(101, 2), (102, 2), (103, 2), (104, 2), (105, 2), 
(201, 3), (202, 3), (203, 3), (204, 3), (205, 3);

-- Aulas de exemplo (hoje e amanhã)
INSERT INTO aulas (id_professor, id_sala, data_aula, hora_inicio, hora_fim, descricao)
SELECT p.id_professor, s.id_sala, CURDATE(), '08:00:00', '09:40:00', 'Aula de Matemática (exemplo)'
FROM professor p, salas s
WHERE p.codigo_professor = 2000 AND s.numero_sala = 1 AND s.bloco = 1
LIMIT 1;

INSERT INTO aulas (id_professor, id_sala, data_aula, hora_inicio, hora_fim, descricao)
SELECT p.id_professor, s.id_sala, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '19:00:00', '20:40:00', 'Aula de Programação (exemplo)'
FROM professor p, salas s
WHERE p.codigo_professor = 2001 AND s.numero_sala = 101 AND s.bloco = 2
LIMIT 1;