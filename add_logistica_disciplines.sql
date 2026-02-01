-- Adicionar disciplinas do primeiro ano de Logística AMS
-- Execute este script no banco de dados 'ensalamento'

USE ensalamento;

-- Primeiro, vamos verificar se o curso Logística AMS existe
-- Se não existir, vamos criá-lo
INSERT IGNORE INTO courses (id, name, description) VALUES 
(7, 'Logística AMS', 'Curso de graduação em Logística AMS');

-- Adicionar disciplinas do primeiro ano (1º Semestre)
INSERT INTO disciplines (name, course_id, semester, workload) VALUES
('Projeto Integrador I', 7, '1º Semestre', 160),
('Pesquisa Operacional', 7, '1º Semestre', 160),
('Logística Empresarial', 7, '1º Semestre', 160),
('Tecnologia, Informação e Automação Aplicada à Logística', 7, '1º Semestre', 160),
('Gestão de Cadeia de Suprimentos', 7, '1º Semestre', 160),
('Gestão de Produção e Operações', 7, '1º Semestre', 160),
('Gestão de Equipes', 7, '1º Semestre', 160),
('Gestão Estratégica de Marketing', 7, '1º Semestre', 160),
('Logística Digital', 7, '1º Semestre', 160),
('Inovação e Empreendedorismo', 7, '1º Semestre', 160),
('Economia', 7, '1º Semestre', 160),
('Matemática Financeira', 7, '1º Semestre', 160),
('Língua Inglesa I', 7, '1º Semestre', 160),
('Língua Espanhola I', 7, '1º Semestre', 160);

-- Verificar se as disciplinas foram inseridas
SELECT d.name, d.semester, d.workload, c.name as course_name 
FROM disciplines d 
LEFT JOIN courses c ON d.course_id = c.id 
WHERE c.name = 'Logística AMS' 
ORDER BY d.name;

