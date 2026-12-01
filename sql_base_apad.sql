-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 01/12/2026 às 01:50
-- Versão do servidor: 10.11.16-MariaDB
-- Versão do PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `apad`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `animais`
--

CREATE TABLE `animais` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(60) NOT NULL,
  `especie` enum('Cachorro','Gato') NOT NULL,
  `sexo` enum('Macho','Fêmea') NOT NULL,
  `faixa_etaria` enum('filhote','adulto','idoso') NOT NULL,
  `porte` enum('P','P/M','M','M/G','G') NOT NULL,
  `castrado` tinyint(1) NOT NULL DEFAULT 0,
  `data_resgate` date DEFAULT NULL,
  `historia` text DEFAULT NULL,
  `responsavel_nome` varchar(100) NOT NULL,
  `responsavel_telefone` varchar(15) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('disponivel','em_processo','adotado','inativo') NOT NULL DEFAULT 'disponivel',
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `animais`
--

INSERT INTO `animais` (`id`, `nome`, `especie`, `sexo`, `faixa_etaria`, `porte`, `castrado`, `data_resgate`, `historia`, `responsavel_nome`, `responsavel_telefone`, `foto`, `status`, `criado_em`, `atualizado_em`) VALUES
(1, 'Rambo', 'Cachorro', 'Macho', 'adulto', 'G', 1, '2024-08-01', 'Oii gente, eu sou Rambo! 🐶🤎\r\nTenho nome de lutador por que já enfrentei muitas batalhas na vida. Fui abandonado longe da minha antiga casa e precisei sobreviver nas ruas, cercado de perigos. Me alimentei de restos encontrados em lixeiras, me envolvi em brigas com outros cães e, infelizmente, apanhei de pessoas que não queriam a minha presença. Foram dias e noites difíceis, onde cada momento era uma luta para continuar. Sou um cão de porte grande e muito forte. Mesmo quando estou apenas brincando, meu tamanho e energia podem parecer um pouco brutos, por isso preciso de alguém que saiba lidar com o meu jeitão e que esteja disposto a me orientar com paciência e firmeza, mas também com muito carinho. Apesar de tudo, eu continuo acreditando nas pessoas. Adoro passear e caminho muito bem ao lado do meu guia, curtindo cada momento de liberdade de forma segura. O que mais preciso agora é simples: um lar com amor, paciência e dedicação. Um lugar onde eu possa me sentir seguro, protegido e, finalmente, em paz. ⚠️Não sou sociável com outros animais e ainda estou muito traumatizado!⚠️', 'APAD', '47996073004', 'IMG_0490.JPEG', 'disponivel', '2026-11-30 21:27:43', '2026-11-30 21:27:43'),
(2, 'Jiló', 'Cachorro', 'Macho', 'adulto', 'G', 1, '2021-01-01', 'Oi pessoal, eu sou o Jiló. 🐶\r\nSou um verdadeiro guerreiro! Se estou aqui hoje, é porque lutei muito. Minhas cicatrizes mostram o quanto já sofri. Passei por duas brigas graves com outros cães que quase me custaram a vida, deixando marcas por dentro e por fora. Levei tempo para me recuperar e, aos poucos, me tornei um cãozinho mais sociável. Ainda carrego muito medo e traumas, mas aprendi a confiar. Desde que cheguei à APAD, poucas pessoas se interessaram por mim, e eu entendo... Não me encaixo nos padrões de \"cãozinho dos sonhos\". Mas as tias da APAD dizem que o mais importante está dentro de mim: todo o amor e carinho que eu ainda tenho para dar. E sei que um dia, vou encontrar alguém que enxergue isso e que o dia mais feliz da minha vida vai chegar. 💖', 'APAD', '47996073004', 'IMG_0491.JPEG', 'disponivel', '2026-11-30 21:27:43', '2026-11-30 21:27:43'),
(3, 'Ruth', 'Cachorro', 'Fêmea', 'adulto', 'M', 1, '2025-10-01', 'Olá pessoal, eu sou a Ruth! 🐶\r\nFui encontrada sozinha na serra do IFC, em busca de um cantinho seguro para chamar de meu. 💔 Apesar do meu jeitinho mais reservado e de não me dar muito bem com outros animais, sou extremamente leal e carinhosa com quem conquista minha confiança. 💕 Só preciso de uma chance e de uma família disposta a me oferecer o amor e o cuidado que sempre mereci. 🏡', 'APAD', '47996073004', 'IMG_0492.JPEG', 'disponivel', '2026-11-30 21:27:43', '2026-11-30 21:27:43'),
(4, 'Sandy', 'Cachorro', 'Fêmea', 'adulto', 'G', 1, '2021-09-01', 'Olá pessoal, eu sou a Sandy! 🐶\r\nSou uma cadelinha estopinha muito querida e fui resgatada ainda filhote com meu irmão Junior. Faz muito tempo que estamos procurando uma família que nos queira adotar e dar todo o amor que merecemos. Sabemos que, talvez, nossa aparência não agrade a todos, mas só temos um desejo: ser amados. Temos muito carinho e alegria para compartilhar e, acima de tudo, queremos fazer parte de uma família que nos acolha com amor e cuidado. 🥰 Se você pode nos dar essa chance de viver num lar cheio de afeto, prometemos que vamos retribuir com toda nossa lealdade e companheirismo! Nos ajude a realizar o nosso maior sonho: encontrar uma família para chamar de nossa ❤️', 'APAD', '47996073004', 'IMG_0493.JPEG', 'disponivel', '2026-11-30 21:27:43', '2026-11-30 21:27:43'),
(5, 'Balu', 'Cachorro', 'Fêmea', 'adulto', 'M/G', 1, '2025-07-01', 'Oi, eu sou a Balu !! 🐶\nQuando fui resgatada, estava grávida e muito assustada. Mesmo com todo o medo e as incertezas, fui uma mãezona: dei à luz 7 lindos bebês e cuidei de cada um deles com todo o amor que existia em mim. Agora que meus filhotes ja foram todos adotados e seguindo seus próprios caminhos, chegou a minha vez de ser cuidada. Eu também mereço um lar onde possa ser amada, sentir segurança e viver com dignidade. Tenho muito amor para dar e estou pronta para recomeçar. Sou um pouco desconfiada e ainda não me dou bem com outros animais, posso até avançar se me sinto ameaçada. Por isso, preciso de um lar tranquilo, paciente e seguro até que eu me adapte melhor! Meu sonho é encontrar alguém especial que me aceite como sou e me dê a vida feliz que sempre mereci.❤️🤍', 'APAD', '47996646380', 'IMG_0494.JPEG', 'disponivel', '2026-11-30 21:27:43', '2026-11-30 21:36:01'),
(6, 'Aila', 'Cachorro', 'Fêmea', 'adulto', 'M', 1, '2026-11-01', 'sdfasgahf', 'APAD', '47996073004', 'f068074f32901c0e.jpg', 'disponivel', '2026-11-30 21:28:12', '2026-11-30 21:29:55');

-- --------------------------------------------------------

--
-- Estrutura para tabela `solicitacoes_adocao`
--

CREATE TABLE `solicitacoes_adocao` (
  `id` int(10) UNSIGNED NOT NULL,
  `animal_id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(120) NOT NULL,
  `data_nascimento` date NOT NULL,
  `telefone` varchar(20) NOT NULL,
  `endereco` varchar(255) NOT NULL,
  `residencia` enum('Casa própria','Casa alugada') NOT NULL,
  `adultos` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `criancas` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `porte_desejado` enum('Pequeno','Médio','Grande') DEFAULT NULL,
  `outros_animais` tinyint(1) NOT NULL DEFAULT 0,
  `disponibilidade_visita` text DEFAULT NULL,
  `status` enum('nova','em_contato','entrevista','aprovada','recusada','cancelada') NOT NULL DEFAULT 'nova',
  `observacoes` text DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Despejando dados para a tabela `solicitacoes_adocao`
--

INSERT INTO `solicitacoes_adocao` (`id`, `animal_id`, `nome`, `data_nascimento`, `telefone`, `endereco`, `residencia`, `adultos`, `criancas`, `porte_desejado`, `outros_animais`, `disponibilidade_visita`, `status`, `observacoes`, `criado_em`, `atualizado_em`) VALUES
(1, 2, 'teste', '2026-11-30', '47989074300', 'teste', 'Casa própria', 1, 0, 'Pequeno', 0, 'teste', 'nova', NULL, '2026-11-30 21:43:44', '2026-11-30 21:43:44');

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `vw_animais_adocao`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `vw_animais_adocao` (
`id` int(10) unsigned
,`nome` varchar(60)
,`especie` enum('Cachorro','Gato')
,`sexo` enum('Macho','Fêmea')
,`faixa` enum('filhote','adulto','idoso')
,`porte` enum('P','P/M','M','M/G','G')
,`castrado` tinyint(1)
,`data_resgate` date
,`foto` varchar(255)
,`historia` text
,`responsavel_telefone` varchar(15)
);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `animais`
--
ALTER TABLE `animais`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_animais_nome` (`nome`),
  ADD KEY `idx_animais_filtros` (`status`,`especie`,`porte`,`faixa_etaria`,`sexo`,`castrado`);

--
-- Índices de tabela `solicitacoes_adocao`
--
ALTER TABLE `solicitacoes_adocao`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_solic_animal` (`animal_id`),
  ADD KEY `idx_solic_status` (`status`,`criado_em`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `animais`
--
ALTER TABLE `animais`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `solicitacoes_adocao`
--
ALTER TABLE `solicitacoes_adocao`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estrutura para view `vw_animais_adocao`
--
DROP TABLE IF EXISTS `vw_animais_adocao`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_animais_adocao`  AS SELECT `animais`.`id` AS `id`, `animais`.`nome` AS `nome`, `animais`.`especie` AS `especie`, `animais`.`sexo` AS `sexo`, `animais`.`faixa_etaria` AS `faixa`, `animais`.`porte` AS `porte`, `animais`.`castrado` AS `castrado`, `animais`.`data_resgate` AS `data_resgate`, `animais`.`foto` AS `foto`, `animais`.`historia` AS `historia`, `animais`.`responsavel_telefone` AS `responsavel_telefone` FROM `animais` WHERE `animais`.`status` = 'disponivel' ;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `solicitacoes_adocao`
--
ALTER TABLE `solicitacoes_adocao`
  ADD CONSTRAINT `fk_solic_animal` FOREIGN KEY (`animal_id`) REFERENCES `animais` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
