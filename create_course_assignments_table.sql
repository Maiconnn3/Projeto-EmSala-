-- Criação da tabela de vinculações curso-disciplina-horário-professor
-- Execute este script no banco de dados 'ensalamento'

USE ensalamento;

-- Tabela para vinculações avançadas
CREATE TABLE IF NOT EXISTS course_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT,
    discipline_id INT,
    professor_id INT,
    schedule_id INT,
    day_of_week VARCHAR(20),
    room_id VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (discipline_id) REFERENCES disciplines(id) ON DELETE CASCADE,
    FOREIGN KEY (professor_id) REFERENCES professors(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (course_id, discipline_id, professor_id, schedule_id, day_of_week)
);

-- Inserir alguns horários adicionais se não existirem
INSERT IGNORE INTO schedules (start_time, end_time, shift) VALUES
('07:30:00', '08:20:00', 'Vespertino'),
('08:20:00', '09:10:00', 'Vespertino'),
('09:10:00', '10:00:00', 'Vespertino'),
('10:20:00', '11:10:00', 'Vespertino'),
('11:10:00', '12:00:00', 'Vespertino'),
('19:00:00', '20:40:00', 'Noturno'),
('20:50:00', '22:30:00', 'Noturno');

-- Verificar se a tabela foi criada
SHOW TABLES LIKE 'course_assignments';

