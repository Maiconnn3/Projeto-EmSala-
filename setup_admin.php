<?php
// Script para criar as tabelas de administração
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ensalamento";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// SQL commands
$sql_commands = [
    // Tabela de cursos
    "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    // Tabela de professores
    "CREATE TABLE IF NOT EXISTS professors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE,
        phone VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    // Tabela de disciplinas
    "CREATE TABLE IF NOT EXISTS disciplines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        course_id INT,
        semester VARCHAR(50),
        workload INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )",
    
    // Tabela de horários
    "CREATE TABLE IF NOT EXISTS schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        shift VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    // Tabela de vinculações professor-disciplina
    "CREATE TABLE IF NOT EXISTS professor_disciplines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        professor_id INT,
        discipline_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (professor_id) REFERENCES professors(id) ON DELETE CASCADE,
        FOREIGN KEY (discipline_id) REFERENCES disciplines(id) ON DELETE CASCADE,
        UNIQUE KEY unique_professor_discipline (professor_id, discipline_id)
    )"
];

// Execute SQL commands
foreach ($sql_commands as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Tabela criada com sucesso!\n";
    } else {
        echo "Erro ao criar tabela: " . $conn->error . "\n";
    }
}

// Insert initial data
$initial_data = [
    // Cursos
    "INSERT IGNORE INTO courses (name, description) VALUES
    ('Análise e Desenvolvimento de Sistemas', 'Curso de graduação em ADS'),
    ('Gestão da Tecnologia da Informação', 'Curso de graduação em GTI'),
    ('Administração de Sistemas', 'Curso técnico em AMS'),
    ('Marketing', 'Curso de graduação em Marketing'),
    ('Logística', 'Curso de graduação em Logística'),
    ('Gestão Empresarial', 'Curso de graduação em Gestão Empresarial')",
    
    // Professores
    "INSERT IGNORE INTO professors (name, email, phone) VALUES
    ('Wilson Chagas', 'wilson.chagas@email.com', '(11) 99999-0001'),
    ('Priscila Marinheiro', 'priscila.marinheiro@email.com', '(11) 99999-0002'),
    ('Camile Silva', 'camile.silva@email.com', '(11) 99999-0003'),
    ('Orlando Santos', 'orlando.santos@email.com', '(11) 99999-0004'),
    ('Maria Silva', 'maria.silva@email.com', '(11) 99999-0005'),
    ('João Santos', 'joao.santos@email.com', '(11) 99999-0006')",
    
    // Disciplinas
    "INSERT IGNORE INTO disciplines (name, course_id, semester, workload) VALUES
    ('Programação I', 1, '1º Semestre', 80),
    ('Banco de Dados I', 1, '2º Semestre', 80),
    ('Desenvolvimento Web', 1, '3º Semestre', 80),
    ('Engenharia de Software', 1, '4º Semestre', 80),
    ('Gestão de Projetos', 2, '5º Semestre', 80),
    ('Segurança da Informação', 2, '6º Semestre', 80),
    ('Administração de Redes', 3, '1º Semestre', 60),
    ('Sistemas Operacionais', 3, '2º Semestre', 60),
    ('Marketing Digital', 4, '1º Semestre', 80),
    ('Gestão de Vendas', 4, '2º Semestre', 80),
    ('Gestão de Estoque', 5, '5º Semestre', 80),
    ('Cadeia de Suprimentos', 5, '6º Semestre', 80),
    ('Administração Geral', 6, '1º Semestre', 80),
    ('Gestão Financeira', 6, '2º Semestre', 80)",
    
    // Horários
    "INSERT IGNORE INTO schedules (start_time, end_time, shift) VALUES
    ('19:00:00', '20:40:00', 'Noturno'),
    ('20:50:00', '22:30:00', 'Noturno')",
    
    // Vinculações
    "INSERT IGNORE INTO professor_disciplines (professor_id, discipline_id) VALUES
    (1, 1),
    (2, 2),
    (3, 3),
    (4, 4),
    (5, 5),
    (6, 6)"
];

// Execute initial data
foreach ($initial_data as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Dados inseridos com sucesso!\n";
    } else {
        echo "Erro ao inserir dados: " . $conn->error . "\n";
    }
}

echo "Setup concluído com sucesso!";
$conn->close();
?>


