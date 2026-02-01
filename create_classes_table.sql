-- Criação da tabela de turmas
-- Execute este script no banco de dados 'ensalamento'

USE ensalamento;

-- Tabela de turmas
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    course_id INT,
    semester VARCHAR(50),
    shift VARCHAR(50),
    max_students INT DEFAULT 40,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Inserir dados iniciais para turmas
INSERT INTO classes (name, course_id, semester, shift, max_students, description) VALUES
-- ADS
('ADS 1A', 1, '1º Semestre', 'Noturno', 40, 'Turma A do 1º semestre de ADS'),
('ADS 1B', 1, '1º Semestre', 'Noturno', 40, 'Turma B do 1º semestre de ADS'),
('ADS 2A', 1, '2º Semestre', 'Noturno', 40, 'Turma A do 2º semestre de ADS'),
('ADS 2B', 1, '2º Semestre', 'Noturno', 40, 'Turma B do 2º semestre de ADS'),
('ADS 3A', 1, '3º Semestre', 'Noturno', 40, 'Turma A do 3º semestre de ADS'),
('ADS 3B', 1, '3º Semestre', 'Noturno', 40, 'Turma B do 3º semestre de ADS'),
('ADS 4A', 1, '4º Semestre', 'Noturno', 40, 'Turma A do 4º semestre de ADS'),
('ADS 4B', 1, '4º Semestre', 'Noturno', 40, 'Turma B do 4º semestre de ADS'),
('ADS 5A', 1, '5º Semestre', 'Noturno', 40, 'Turma A do 5º semestre de ADS'),
('ADS 5B', 1, '5º Semestre', 'Noturno', 40, 'Turma B do 5º semestre de ADS'),
('ADS 6A', 1, '6º Semestre', 'Noturno', 40, 'Turma A do 6º semestre de ADS'),
('ADS 6B', 1, '6º Semestre', 'Noturno', 40, 'Turma B do 6º semestre de ADS'),

-- GTI
('GTI 1A', 2, '1º Semestre', 'Noturno', 40, 'Turma A do 1º semestre de GTI'),
('GTI 1B', 2, '1º Semestre', 'Noturno', 40, 'Turma B do 1º semestre de GTI'),
('GTI 2A', 2, '2º Semestre', 'Noturno', 40, 'Turma A do 2º semestre de GTI'),
('GTI 2B', 2, '2º Semestre', 'Noturno', 40, 'Turma B do 2º semestre de GTI'),
('GTI 3A', 2, '3º Semestre', 'Noturno', 40, 'Turma A do 3º semestre de GTI'),
('GTI 3B', 2, '3º Semestre', 'Noturno', 40, 'Turma B do 3º semestre de GTI'),
('GTI 4A', 2, '4º Semestre', 'Noturno', 40, 'Turma A do 4º semestre de GTI'),
('GTI 4B', 2, '4º Semestre', 'Noturno', 40, 'Turma B do 4º semestre de GTI'),
('GTI 5A', 2, '5º Semestre', 'Noturno', 40, 'Turma A do 5º semestre de GTI'),
('GTI 5B', 2, '5º Semestre', 'Noturno', 40, 'Turma B do 5º semestre de GTI'),
('GTI 6A', 2, '6º Semestre', 'Noturno', 40, 'Turma A do 6º semestre de GTI'),
('GTI 6B', 2, '6º Semestre', 'Noturno', 40, 'Turma B do 6º semestre de GTI'),

-- AMS
('AMS 1A', 3, '1º Semestre', 'Vespertino', 30, 'Turma A do 1º semestre de AMS'),
('AMS 1B', 3, '1º Semestre', 'Vespertino', 30, 'Turma B do 1º semestre de AMS'),
('AMS 2A', 3, '2º Semestre', 'Vespertino', 30, 'Turma A do 2º semestre de AMS'),
('AMS 2B', 3, '2º Semestre', 'Vespertino', 30, 'Turma B do 2º semestre de AMS'),

-- Marketing
('Marketing 1A', 4, '1º Semestre', 'Noturno', 40, 'Turma A do 1º semestre de Marketing'),
('Marketing 1B', 4, '1º Semestre', 'Noturno', 40, 'Turma B do 1º semestre de Marketing'),
('Marketing 2A', 4, '2º Semestre', 'Noturno', 40, 'Turma A do 2º semestre de Marketing'),
('Marketing 2B', 4, '2º Semestre', 'Noturno', 40, 'Turma B do 2º semestre de Marketing'),

-- Logística
('Logística 1A', 5, '1º Semestre', 'Noturno', 40, 'Turma A do 1º semestre de Logística'),
('Logística 1B', 5, '1º Semestre', 'Noturno', 40, 'Turma B do 1º semestre de Logística'),
('Logística 2A', 5, '2º Semestre', 'Noturno', 40, 'Turma A do 2º semestre de Logística'),
('Logística 2B', 5, '2º Semestre', 'Noturno', 40, 'Turma B do 2º semestre de Logística'),

-- Gestão Empresarial
('Gestão Empresarial 1A', 6, '1º Semestre', 'Noturno', 40, 'Turma A do 1º semestre de Gestão Empresarial'),
('Gestão Empresarial 1B', 6, '1º Semestre', 'Noturno', 40, 'Turma B do 1º semestre de Gestão Empresarial'),
('Gestão Empresarial 2A', 6, '2º Semestre', 'Noturno', 40, 'Turma A do 2º semestre de Gestão Empresarial'),
('Gestão Empresarial 2B', 6, '2º Semestre', 'Noturno', 40, 'Turma B do 2º semestre de Gestão Empresarial');

