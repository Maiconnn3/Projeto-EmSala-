-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 29/06/2025 às 22:33
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `ensalamento`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `slot_id` varchar(50) NOT NULL,
  `room_id` varchar(50) NOT NULL,
  `professor` varchar(100) DEFAULT NULL,
  `aula` varchar(100) DEFAULT NULL,
  `horario` varchar(50) DEFAULT NULL,
  `dia` varchar(50) DEFAULT NULL,
  `semestre` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `assignments`
--

INSERT INTO `assignments` (`id`, `slot_id`, `room_id`, `professor`, `aula`, `horario`, `dia`, `semestre`, `created_at`, `updated_at`) VALUES
(2, 'Sala 10', 'GTI4', 'Wilson Chagas', 'Gestão Financeira', '10:00-11:30', '2025-07-01', 'quarto', '2025-06-29 19:58:53', '2025-06-29 19:58:53'),
(3, 'Sala 10', 'GTI4', 'Priscila Marinheiro', 'Inglês IV', '08:00-09:40', '2025-07-01', 'quarto', '2025-06-29 19:58:53', '2025-06-29 19:58:53');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
