-- Limpar dados da tabela assignments
USE ensalamento;

-- Deletar todos os registros da tabela assignments
DELETE FROM assignments;

-- Resetar o AUTO_INCREMENT para começar do 1 novamente
ALTER TABLE assignments AUTO_INCREMENT = 1;

-- Verificar se a tabela está vazia
SELECT COUNT(*) as total_records FROM assignments;


