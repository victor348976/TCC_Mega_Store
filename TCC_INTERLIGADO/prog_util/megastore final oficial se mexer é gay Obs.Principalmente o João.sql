-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 03/12/2026 às 20:27
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `megastore`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_carrinho`
--

CREATE TABLE `tb_carrinho` (
  `id_carrinho` int(11) NOT NULL,
  `id_variacao` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `qtd_carrinho` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_carrinho`
--

INSERT INTO `tb_carrinho` (`id_carrinho`, `id_variacao`, `id_usuario`, `qtd_carrinho`) VALUES
(9, 439, 1, 1),
(10, 457, 1, 1),
(11, 532, 1, 1),
(12, 440, 1, 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_categoria`
--

CREATE TABLE `tb_categoria` (
  `id_categoria` int(11) NOT NULL,
  `nome_categoria` varchar(255) NOT NULL,
  `descricao_categoria` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_categoria`
--

INSERT INTO `tb_categoria` (`id_categoria`, `nome_categoria`, `descricao_categoria`) VALUES
(1, 'Acessorio', 'Produtos complementares utilizados para compor estilos, facilitar atividades do dia a dia ou agregar funcionalidade, como bolsas, cintos, bonés, carteiras e outros itens.'),
(2, 'Bermuda', 'Peças de vestuário com comprimento geralmente até os joelhos, disponíveis em diferentes modelos, materiais e estilos para diversas ocasiões.'),
(3, 'Body', 'Peça de vestuário que cobre o tronco e possui fechamento na parte inferior, podendo ser utilizada em diferentes combinações e estilos.'),
(4, 'Calca', 'Peça de vestuário que cobre as pernas, disponível em diferentes cortes, tecidos e modelos, atendendo a diversas necessidades e ocasiões.'),
(5, 'Calcado', 'Produtos utilizados para proteger e vestir os pés, incluindo tênis, sapatos, sandálias, botas, chinelos e outros modelos.'),
(6, 'Camisa', 'Peça de vestuário geralmente caracterizada por gola, abertura frontal e botões, disponível em diferentes tecidos e estilos para ocasiões casuais ou formais.'),
(7, 'Camiseta', 'Peça de vestuário geralmente confeccionada em malha, com mangas curtas ou longas, disponível em diferentes cores, estampas e modelos.'),
(8, 'Casaco', 'Peça utilizada para proteger o corpo do frio ou complementar o visual, incluindo jaquetas, blusas de frio, cardigãs e outros modelos.'),
(9, 'Conjunto', 'Conjunto de peças comercializadas em combinação, desenvolvidas para serem utilizadas juntas ou separadamente, conforme o modelo e a finalidade.'),
(10, 'Macacao', 'Peça única que combina a parte superior e inferior do vestuário, disponível em diferentes modelos, tecidos e estilos para diversas ocasiões.'),
(11, 'Roupa de cama', 'Produtos destinados a compor, proteger e proporcionar conforto à cama, incluindo lençóis, fronhas, colchas, edredons e outros artigos.'),
(12, 'Saia', 'Peça de vestuário que cobre a parte inferior do corpo, disponível em diferentes comprimentos, cortes, tecidos e estilos.'),
(13, 'Tecido', 'Materiais utilizados na confecção de roupas, acessórios, itens de decoração e outros produtos, disponíveis em diferentes composições, texturas e estampas.'),
(14, 'Vestido', 'Peça de vestuário que combina a parte superior e inferior em uma única estrutura, disponível em diferentes comprimentos, modelos e estilos para diversas ocasiões.');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_endereco`
--

CREATE TABLE `tb_endereco` (
  `id_endereco` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `rua` varchar(255) NOT NULL,
  `numero` int(9) NOT NULL,
  `bairro` varchar(255) NOT NULL,
  `cidade` varchar(255) NOT NULL,
  `estado` varchar(2) NOT NULL,
  `cep` varchar(8) NOT NULL,
  `complemento` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_endereco`
--

INSERT INTO `tb_endereco` (`id_endereco`, `id_usuario`, `rua`, `numero`, `bairro`, `cidade`, `estado`, `cep`, `complemento`) VALUES
(1, 1, 'Luiz Bergamo', 320, 'centro', 'taguai', 'SP', '18890009', '');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_forma_pagamento`
--

CREATE TABLE `tb_forma_pagamento` (
  `id_forma_pagamento` int(11) NOT NULL,
  `nome_forma_pagamento` varchar(150) NOT NULL,
  `descricao_forma_pagamento` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Despejando dados para a tabela `tb_forma_pagamento`
--

INSERT INTO `tb_forma_pagamento` (`id_forma_pagamento`, `nome_forma_pagamento`, `descricao_forma_pagamento`) VALUES
(1, 'Boleto', 'Método de pagamento realizado por meio de um boleto bancário, que pode ser pago em bancos, aplicativos financeiros ou estabelecimentos autorizados, conforme as condições de vencimento.'),
(2, 'Crédito', 'Método de pagamento realizado por cartão de crédito, permitindo que o valor da compra seja cobrado na fatura do cliente, com possibilidade de parcelamento conforme as condições oferecidas.'),
(3, 'Débito', 'Método de pagamento realizado por cartão de débito, no qual o valor da compra é descontado diretamente do saldo disponível na conta bancária do cliente.'),
(4, 'PIX', 'Método de pagamento eletrônico que permite transferências e pagamentos instantâneos, disponíveis a qualquer dia e horário, por meio de instituições financeiras participantes.');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_genero`
--

CREATE TABLE `tb_genero` (
  `id_genero` int(11) NOT NULL,
  `nome_genero` varchar(255) NOT NULL,
  `descricao_genero` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_genero`
--

INSERT INTO `tb_genero` (`id_genero`, `nome_genero`, `descricao_genero`) VALUES
(1, 'Masculino', 'Produtos destinados ao público masculino.'),
(2, 'Feminino', 'Produtos destinados ao público feminino.'),
(3, 'Infantil', 'Produtos destinados ao público infantil.'),
(4, 'Unissex', 'Produtos destinados a todos os públicos, independentemente do gênero.');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_imagem_produto`
--

CREATE TABLE `tb_imagem_produto` (
  `id_imagem` int(11) NOT NULL,
  `id_variacao` int(11) NOT NULL,
  `caminho_imagem` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_imagem_produto`
--

INSERT INTO `tb_imagem_produto` (`id_imagem`, `id_variacao`, `caminho_imagem`) VALUES
(1, 1, '6b0b365ec4536.jpg'),
(2, 2, '6b0b365ec4536.jpg'),
(3, 3, '6b0b365ec4536.jpg'),
(4, 4, '6b0b365ec4536.jpg'),
(5, 5, '6b0b365ec4536.jpg'),
(6, 6, '6b0b365ec4536.jpg'),
(7, 7, '6b0b36f561d08.jpg'),
(8, 8, '6b0b36f561d08.jpg'),
(9, 9, '6b0b36f561d08.jpg'),
(10, 10, '6b0b36f561d08.jpg'),
(11, 11, '6b0b36f561d08.jpg'),
(12, 12, '6b0b3771d9844.jpeg'),
(13, 13, '6b0b3771d9844.jpeg'),
(14, 14, '6b0b3771d9844.jpeg'),
(15, 15, '6b0b3771d9844.jpeg'),
(16, 16, '6b0b3771d9844.jpeg'),
(17, 17, '6b0b3771d9844.jpeg'),
(18, 18, '6b0b37de43178.jpeg'),
(19, 19, '6b0b37de43178.jpeg'),
(20, 20, '6b0b37de43178.jpeg'),
(21, 21, '6b0b37de43178.jpeg'),
(22, 22, '6b0b37de43178.jpeg'),
(23, 23, '6b0b37de43178.jpeg'),
(24, 24, '6b0b38bdafc60.jpg'),
(25, 25, '6b0b38bdafc60.jpg'),
(26, 26, '6b0b38bdafc60.jpg'),
(27, 27, '6b0b38bdafc60.jpg'),
(28, 28, '6b0b38bdafc60.jpg'),
(29, 29, '6b0b38bdafc60.jpg'),
(30, 30, '6b0b3a1ba311e.jpg'),
(31, 31, '6b0b3a1ba311e.jpg'),
(32, 32, '6b0b3a1ba311e.jpg'),
(33, 33, '6b0b3ad932f05.jpeg'),
(34, 34, '6b0b3ad932f05.jpeg'),
(35, 35, '6b0b3ad932f05.jpeg'),
(36, 36, '6b0b3ad932f05.jpeg'),
(37, 37, '6b0b3ad932f05.jpeg'),
(38, 38, '6b0b3ad932f05.jpeg'),
(39, 39, '6b0b3b59b72eb.jpeg'),
(40, 40, '6b0b3b59b72eb.jpeg'),
(41, 41, '6b0b3b59b72eb.jpeg'),
(42, 42, '6b0b3b59b72eb.jpeg'),
(43, 43, '6b0b3b59b72eb.jpeg'),
(44, 44, '6b0b3be8b414e.jpg'),
(45, 45, '6b0b3be8b414e.jpg'),
(46, 46, '6b0b3be8b414e.jpg'),
(47, 47, '6b0b3da8c8d86.jpeg'),
(48, 48, '6b0b3da8c8d86.jpeg'),
(49, 49, '6b0b3da8c8d86.jpeg'),
(50, 50, '6b0b3da8c8d86.jpeg'),
(51, 51, '6b0b3da8c8d86.jpeg'),
(52, 52, '6b0b3da8c8d86.jpeg'),
(53, 53, '6b0b3e02a3d29.jpeg'),
(54, 54, '6b0b3e02a3d29.jpeg'),
(55, 55, '6b0b3e02a3d29.jpeg'),
(56, 56, '6b0b3e02a3d29.jpeg'),
(57, 57, '6b0b3e754752f.jpeg'),
(58, 58, '6b0b3e754752f.jpeg'),
(59, 59, '6b0b3e754752f.jpeg'),
(60, 60, '6b0b3e754752f.jpeg'),
(61, 61, '6b0b3e754752f.jpeg'),
(62, 62, '6b0b3e754752f.jpeg'),
(63, 63, '6b0b3eeebe112.jpeg'),
(64, 64, '6b0b3eeebe112.jpeg'),
(65, 65, '6b0b3eeebe112.jpeg'),
(66, 66, '6b0b3eeebe112.jpeg'),
(67, 67, '6b0b3eeebe112.jpeg'),
(68, 68, '6b0b3eeebe112.jpeg'),
(69, 69, '6b0b3f712c805.jpeg'),
(70, 70, '6b0b3f712c805.jpeg'),
(71, 71, '6b0b3f712c805.jpeg'),
(72, 72, '6b0b3f712c805.jpeg'),
(73, 73, '6b0b3fcf2ef4b.jpeg'),
(74, 74, '6b0b3fcf2ef4b.jpeg'),
(75, 75, '6b0b3fcf2ef4b.jpeg'),
(76, 76, '6b0b3fcf2ef4b.jpeg'),
(77, 77, '6b0b3fcf2ef4b.jpeg'),
(78, 78, '6b0b3fcf2ef4b.jpeg'),
(79, 79, '6b0b40c7573b6.jpeg'),
(80, 80, '6b0b40c7573b6.jpeg'),
(81, 81, '6b0b40c7573b6.jpeg'),
(82, 82, '6b0b40c7573b6.jpeg'),
(83, 83, '6b0b40c75f8ee.jpeg'),
(84, 84, '6b0b40c75f8ee.jpeg'),
(85, 85, '6b0b40c75f8ee.jpeg'),
(86, 86, '6b0b40c762bc7.jpeg'),
(87, 87, '6b0b40c762bc7.jpeg'),
(88, 88, '6b0b40c762bc7.jpeg'),
(89, 89, '6b0b40c762bc7.jpeg'),
(90, 90, '6b0b40c767131.jpeg'),
(91, 91, '6b0b40c767131.jpeg'),
(92, 92, '6b0b40c767131.jpeg'),
(93, 93, '6b0b40c767131.jpeg'),
(94, 94, '6b0b40c767131.jpeg'),
(95, 95, '6b0b483209b1a.jpeg'),
(96, 96, '6b0b483209b1a.jpeg'),
(97, 97, '6b0b483209b1a.jpeg'),
(98, 98, '6b0b483209b1a.jpeg'),
(99, 99, '6b0b483209b1a.jpeg'),
(100, 100, '6b0b48f5d863b.jpeg'),
(101, 101, '6b0b48f5d863b.jpeg'),
(102, 102, '6b0b48f5d863b.jpeg'),
(103, 103, '6b0b48f5d863b.jpeg'),
(104, 104, '6b0b49f31d969.jpeg'),
(105, 105, '6b0b49f31d969.jpeg'),
(106, 106, '6b0b49f31d969.jpeg'),
(107, 107, '6b0b49f31d969.jpeg'),
(108, 108, '6b0b49f31d969.jpeg'),
(109, 109, '6b0b4aa79fa41.jpeg'),
(110, 110, '6b0b4aa79fa41.jpeg'),
(111, 111, '6b0b4aa79fa41.jpeg'),
(112, 112, '6b0b4aa79fa41.jpeg'),
(113, 113, '6b0b4aa79fa41.jpeg'),
(114, 114, '6b0b4b6525195.jpeg'),
(115, 115, '6b0b4b6525195.jpeg'),
(116, 116, '6b0b4b6525195.jpeg'),
(117, 117, '6b0b4b6525195.jpeg'),
(118, 118, '6b0b4b6525195.jpeg'),
(119, 119, '6b0b4c50a0d5a.jpeg'),
(120, 120, '6b0b4c50a0d5a.jpeg'),
(121, 121, '6b0b4c50a0d5a.jpeg'),
(122, 122, '6b0b4c50a0d5a.jpeg'),
(123, 123, '6b0b4c50b87e7.jpeg'),
(124, 124, '6b0b4c50b87e7.jpeg'),
(125, 125, '6b0b4c50b87e7.jpeg'),
(126, 126, '6b0b4c50b87e7.jpeg'),
(127, 127, '6b0b4c50c08d4.jpeg'),
(128, 128, '6b0b4c50c08d4.jpeg'),
(129, 129, '6b0b4c50c08d4.jpeg'),
(130, 130, '6b0b4c50c08d4.jpeg'),
(131, 131, '6b0b4cfe25e8c.jpeg'),
(132, 132, '6b0b4cfe25e8c.jpeg'),
(133, 133, '6b0b4cfe25e8c.jpeg'),
(134, 134, '6b0b4cfe25e8c.jpeg'),
(135, 135, '6b0b4cfe33b9b.jpeg'),
(136, 136, '6b0b4cfe33b9b.jpeg'),
(137, 137, '6b0b4cfe33b9b.jpeg'),
(138, 138, '6b0b4cfe33b9b.jpeg'),
(139, 139, '6b0b4cfe38156.jpeg'),
(140, 140, '6b0b4cfe38156.jpeg'),
(141, 141, '6b0b4cfe38156.jpeg'),
(142, 142, '6b0b4cfe38156.jpeg'),
(143, 143, '6b0b4cfe38156.jpeg'),
(144, 144, '6b0b4cfe38156.jpeg'),
(145, 145, '6b0b4e00706cc.jpeg'),
(146, 146, '6b0b4e00706cc.jpeg'),
(147, 147, '6b0b4e00706cc.jpeg'),
(148, 148, '6b0b4e00706cc.jpeg'),
(149, 149, '6b0b4e8feb1c3.jpeg'),
(150, 150, '6b0b4e8feb1c3.jpeg'),
(151, 151, '6b0b4e8feb1c3.jpeg'),
(152, 152, '6b0b4e8feb1c3.jpeg'),
(153, 153, '6b0b4f45370e3.jpeg'),
(154, 154, '6b0b4f45370e3.jpeg'),
(155, 155, '6b0b4f45370e3.jpeg'),
(156, 156, '6b0b4f45370e3.jpeg'),
(157, 157, '6b0b4f45370e3.jpeg'),
(158, 158, '6b0b507e91188.jpg'),
(159, 159, '6b0b507e91188.jpg'),
(160, 160, '6b0b507e91188.jpg'),
(161, 161, '6b0b507e91188.jpg'),
(162, 162, '6b0b507e91188.jpg'),
(163, 163, '6b0b511a0dfa8.jpeg'),
(164, 164, '6b0b511a0dfa8.jpeg'),
(165, 165, '6b0b511a0dfa8.jpeg'),
(166, 166, '6b0b511a0dfa8.jpeg'),
(167, 167, '6b0b511a0dfa8.jpeg'),
(168, 168, '6b0b51b15f4bb.jpeg'),
(169, 169, '6b0b51b15f4bb.jpeg'),
(170, 170, '6b0b51b15f4bb.jpeg'),
(171, 171, '6b0b51b15f4bb.jpeg'),
(172, 172, '6b0b51b15f4bb.jpeg'),
(173, 173, '6b0b51b15f4bb.jpeg'),
(174, 174, '6b0b5246e5683.jpeg'),
(175, 175, '6b0b5246e5683.jpeg'),
(176, 176, '6b0b5246e5683.jpeg'),
(177, 177, '6b0b5246e5683.jpeg'),
(178, 178, '6b0b52f08cb69.jpeg'),
(179, 179, '6b0b52f08cb69.jpeg'),
(180, 180, '6b0b52f08cb69.jpeg'),
(181, 181, '6b0b52f08cb69.jpeg'),
(182, 182, '6b0b52f08cb69.jpeg'),
(183, 183, '6b0b52f08cb69.jpeg'),
(184, 184, '6b0b53d5a5636.jpeg'),
(185, 185, '6b0b53d5a5636.jpeg'),
(186, 186, '6b0b53d5a5636.jpeg'),
(187, 187, '6b0b53d5a5636.jpeg'),
(188, 188, '6b0b53d5a5636.jpeg'),
(189, 189, '6b0b54b205f1c.jpeg'),
(190, 190, '6b0b54b205f1c.jpeg'),
(191, 191, '6b0b54b205f1c.jpeg'),
(192, 192, '6b0b54b205f1c.jpeg'),
(193, 193, '6b0b54b205f1c.jpeg'),
(194, 194, '6b0b54b205f1c.jpeg'),
(195, 195, '6b0b558206892.jpeg'),
(196, 196, '6b0b558206892.jpeg'),
(197, 197, '6b0b558206892.jpeg'),
(198, 198, '6b0b558206892.jpeg'),
(199, 199, '6b0b558206892.jpeg'),
(200, 200, '6b0b558206892.jpeg'),
(201, 201, '6b0b5c78516cf.jpeg'),
(202, 202, '6b0b5c78516cf.jpeg'),
(203, 203, '6b0b5d5de5b7c.jpeg'),
(204, 204, '6b0b5d5de5b7c.jpeg'),
(205, 205, '6b0b5d5de5b7c.jpeg'),
(206, 206, '6b0b5d5de5b7c.jpeg'),
(207, 207, '6b0b5e50bf403.jpeg'),
(208, 208, '6b0b5e50bf403.jpeg'),
(209, 209, '6b0b5e50bf403.jpeg'),
(210, 210, '6b0b5e50bf403.jpeg'),
(211, 211, '6b0b5e50bf403.jpeg'),
(212, 212, '6b0b5f709accc.jpeg'),
(213, 213, '6b0b5f709accc.jpeg'),
(214, 214, '6b0b5f709accc.jpeg'),
(215, 215, '6b0b5f709accc.jpeg'),
(216, 216, '6b0b5f709accc.jpeg'),
(217, 217, '6b0b63611fd33.jpeg'),
(218, 218, '6b0b63611fd33.jpeg'),
(219, 219, '6b0b63611fd33.jpeg'),
(220, 220, '6b0b64795c068.jpeg'),
(221, 221, '6b0b64795c068.jpeg'),
(222, 222, '6b0b64795c068.jpeg'),
(223, 223, '6b0b64795c068.jpeg'),
(224, 224, '6b0b64795c068.jpeg'),
(225, 225, '6b0b65e97a27d.jpeg'),
(226, 226, '6b0b65e97a27d.jpeg'),
(227, 227, '6b0b65e97a27d.jpeg'),
(228, 228, '6b0b65e97a27d.jpeg'),
(229, 229, '6b0b65e97a27d.jpeg'),
(230, 230, '6b0b65e97a27d.jpeg'),
(231, 231, '6b0b67784e46f.jpeg'),
(232, 232, '6b0b67784e46f.jpeg'),
(233, 233, '6b0b67784e46f.jpeg'),
(234, 234, '6b0b67784e46f.jpeg'),
(235, 235, '6b0b67784e46f.jpeg'),
(236, 236, '6b0b67784e46f.jpeg'),
(237, 237, '6b0b681b330cc.jpeg'),
(238, 238, '6b0b681b330cc.jpeg'),
(239, 239, '6b0b681b330cc.jpeg'),
(240, 240, '6b0b681b330cc.jpeg'),
(241, 241, '6b0b681b330cc.jpeg'),
(242, 242, '6b0b68b7c69a4.jpeg'),
(243, 243, '6b0b68b7c69a4.jpeg'),
(244, 244, '6b0b68b7c69a4.jpeg'),
(245, 245, '6b0b68b7c69a4.jpeg'),
(246, 246, '6b0b68b7c69a4.jpeg'),
(247, 247, '6b0b68b7c69a4.jpeg'),
(248, 248, '6b0b69a4b2476.jpeg'),
(249, 249, '6b0b69a4b2476.jpeg'),
(250, 250, '6b0b69a4b2476.jpeg'),
(251, 251, '6b0b69a4b2476.jpeg'),
(252, 252, '6b0b69a4b2476.jpeg'),
(253, 253, '6b0b69a4b2476.jpeg'),
(254, 254, '6b0b69a4b2476.jpeg'),
(255, 255, '6b0b69a4ba02f.jpeg'),
(256, 256, '6b0b69a4ba02f.jpeg'),
(257, 257, '6b0b69a4ba02f.jpeg'),
(258, 258, '6b0b69a4ba02f.jpeg'),
(259, 259, '6b0b69a4ba02f.jpeg'),
(260, 260, '6b0b69a4ba02f.jpeg'),
(261, 261, '6b0b69a4ba02f.jpeg'),
(262, 262, '6b0b6a5b0f3a7.jpeg'),
(263, 263, '6b0b6a5b0f3a7.jpeg'),
(264, 264, '6b0b6a5b0f3a7.jpeg'),
(265, 265, '6b0b6a5b0f3a7.jpeg'),
(266, 266, '6b0b6a5b0f3a7.jpeg'),
(267, 267, '6b0b6ae9c6f8f.jpeg'),
(268, 268, '6b0b6ae9c6f8f.jpeg'),
(269, 269, '6b0b6bac2cc27.jpeg'),
(270, 270, '6b0b6bac2cc27.jpeg'),
(271, 271, '6b0b6bac2cc27.jpeg'),
(272, 272, '6b0b6bac2cc27.jpeg'),
(273, 273, '6b0b6c34bf0cf.jpeg'),
(274, 274, '6b0b6c34bf0cf.jpeg'),
(275, 275, '6b0b6c34bf0cf.jpeg'),
(276, 276, '6b0b6cc09958a.jpeg'),
(277, 277, '6b0b6cc09958a.jpeg'),
(278, 278, '6b0b6cc09958a.jpeg'),
(279, 279, '6b0b6cc09958a.jpeg'),
(280, 280, '6b0b6cc09958a.jpeg'),
(281, 281, '6b0b6de916988.jpeg'),
(282, 282, '6b0b6de916988.jpeg'),
(283, 283, '6b0b6de916988.jpeg'),
(284, 284, '6b0b6de916988.jpeg'),
(285, 285, '6b0b6de916988.jpeg'),
(286, 286, '6b0b6e669c5b7.jpeg'),
(287, 287, '6b0b6e669c5b7.jpeg'),
(288, 288, '6b0b6e669c5b7.jpeg'),
(289, 289, '6b0b6e669c5b7.jpeg'),
(290, 290, '6b0b6e669c5b7.jpeg'),
(291, 291, '6b0b6ec6e0179.jpeg'),
(292, 292, '6b0b6ec6e0179.jpeg'),
(293, 293, '6b0b6ec6e0179.jpeg'),
(294, 294, '6b0b6ec6e0179.jpeg'),
(295, 295, '6b0b6ec6e0179.jpeg'),
(296, 296, '6b0b6ec6e0179.jpeg'),
(297, 297, '6b0b6ec6e0179.jpeg'),
(298, 298, '6b0b6ec6e0179.jpeg'),
(299, 299, '6b0c27ef7151d.jpeg'),
(300, 300, '6b0c27ef7151d.jpeg'),
(301, 301, '6b0c27ef7151d.jpeg'),
(302, 302, '6b0c27ef7151d.jpeg'),
(303, 303, '6b0c27ef7151d.jpeg'),
(304, 304, '6b0c27ef7151d.jpeg'),
(305, 305, '6b0c27ef7151d.jpeg'),
(306, 306, '6b0c287269454.jpeg'),
(307, 307, '6b0c287269454.jpeg'),
(308, 308, '6b0c287269454.jpeg'),
(309, 309, '6b0c287269454.jpeg'),
(310, 310, '6b0c287269454.jpeg'),
(311, 311, '6b0c287269454.jpeg'),
(312, 312, '6b0c287269454.jpeg'),
(313, 313, '6b0c28e94ae87.jpeg'),
(314, 314, '6b0c28e94ae87.jpeg'),
(315, 315, '6b0c28e94ae87.jpeg'),
(316, 316, '6b0c28e94ae87.jpeg'),
(317, 317, '6b0c28e94ae87.jpeg'),
(318, 318, '6b0c28e94ae87.jpeg'),
(319, 319, '6b0c28e94ae87.jpeg'),
(320, 320, '6b0c298b26729.jpeg'),
(321, 321, '6b0c298b26729.jpeg'),
(322, 322, '6b0c298b26729.jpeg'),
(323, 323, '6b0c298b26729.jpeg'),
(324, 324, '6b0c298b26729.jpeg'),
(325, 325, '6b0c298b26729.jpeg'),
(326, 326, '6b0c298b26729.jpeg'),
(327, 327, '6b0c2aaa58aa7.jpeg'),
(328, 328, '6b0c2aaa58aa7.jpeg'),
(329, 329, '6b0c2aaa58aa7.jpeg'),
(330, 330, '6b0c2aaa58aa7.jpeg'),
(331, 331, '6b0c2aaa58aa7.jpeg'),
(332, 332, '6b0c2aaa58aa7.jpeg'),
(333, 333, '6b0c2aaa58aa7.jpeg'),
(334, 334, '6b0c2aaa58aa7.jpeg'),
(335, 335, '6b0c2aaa58aa7.jpeg'),
(336, 336, '6b0c2b245d824.jpeg'),
(337, 337, '6b0c2b245d824.jpeg'),
(338, 338, '6b0c2b245d824.jpeg'),
(339, 339, '6b0c2b245d824.jpeg'),
(340, 340, '6b0c2b245d824.jpeg'),
(341, 341, '6b0c2bbf605da.jpeg'),
(342, 342, '6b0c2bbf605da.jpeg'),
(343, 343, '6b0c2bbf605da.jpeg'),
(344, 344, '6b0c2bbf605da.jpeg'),
(345, 345, '6b0c2bbf605da.jpeg'),
(346, 346, '6b0c30096281e.jpeg'),
(347, 347, '6b0c30096281e.jpeg'),
(348, 348, '6b0c30096281e.jpeg'),
(349, 349, '6b0c30096281e.jpeg'),
(350, 350, '6b0c30096281e.jpeg'),
(351, 351, '6b0c304cb687a.jpeg'),
(352, 352, '6b0c304cb687a.jpeg'),
(353, 353, '6b0c304cb687a.jpeg'),
(354, 354, '6b0c304cb687a.jpeg'),
(355, 355, '6b0c304cb687a.jpeg'),
(356, 356, '6b0c30b01e0db.jpeg'),
(357, 357, '6b0c33e9db1e0.jpeg'),
(358, 358, '6b0c33e9db1e0.jpeg'),
(359, 359, '6b0c33e9db1e0.jpeg'),
(360, 360, '6b0c33e9db1e0.jpeg'),
(361, 361, '6b0c33e9db1e0.jpeg'),
(362, 362, '6b0c3667e993e.jpeg'),
(363, 363, '6b0c3667e993e.jpeg'),
(364, 364, '6b0c3667e993e.jpeg'),
(365, 365, '6b0c3667e993e.jpeg'),
(366, 366, '6b0c381549a66.jpeg'),
(367, 367, '6b0c381549a66.jpeg'),
(368, 368, '6b0c381549a66.jpeg'),
(369, 369, '6b0c381549a66.jpeg'),
(370, 370, '6b0c381549a66.jpeg'),
(371, 371, '6b0c381549a66.jpeg'),
(372, 372, '6b0c381549a66.jpeg'),
(373, 373, '6b0c381549a66.jpeg'),
(374, 374, '6b0c381549a66.jpeg'),
(375, 375, '6b0c381549a66.jpeg'),
(376, 376, '6b0c381557b05.jpeg'),
(377, 377, '6b0c381557b05.jpeg'),
(378, 378, '6b0c381557b05.jpeg'),
(379, 379, '6b0c381557b05.jpeg'),
(380, 380, '6b0c381557b05.jpeg'),
(381, 381, '6b0c381557b05.jpeg'),
(382, 382, '6b0c381557b05.jpeg'),
(383, 383, '6b0c381557b05.jpeg'),
(384, 384, '6b0c381557b05.jpeg'),
(385, 385, '6b0c381557b05.jpeg'),
(386, 386, '6b0c381562c39.jpeg'),
(387, 387, '6b0c381562c39.jpeg'),
(388, 388, '6b0c381562c39.jpeg'),
(389, 389, '6b0c381562c39.jpeg'),
(390, 390, '6b0c381562c39.jpeg'),
(391, 391, '6b0c381562c39.jpeg'),
(392, 392, '6b0c381562c39.jpeg'),
(393, 393, '6b0c381562c39.jpeg'),
(394, 394, '6b0c381562c39.jpeg'),
(395, 395, '6b0c381562c39.jpeg'),
(396, 396, '6b0c38156d0de.jpeg'),
(397, 397, '6b0c38156d0de.jpeg'),
(398, 398, '6b0c38156d0de.jpeg'),
(399, 399, '6b0c38156d0de.jpeg'),
(400, 400, '6b0c38156d0de.jpeg'),
(401, 401, '6b0c38156d0de.jpeg'),
(402, 402, '6b0c38156d0de.jpeg'),
(403, 403, '6b0c38156d0de.jpeg'),
(404, 404, '6b0c38156d0de.jpeg'),
(405, 405, '6b0c38156d0de.jpeg'),
(406, 406, '6b0c38157566c.jpeg'),
(407, 407, '6b0c38157566c.jpeg'),
(408, 408, '6b0c38157566c.jpeg'),
(409, 409, '6b0c38157566c.jpeg'),
(410, 410, '6b0c38157566c.jpeg'),
(411, 411, '6b0c38157566c.jpeg'),
(412, 412, '6b0c38157566c.jpeg'),
(413, 413, '6b0c38157566c.jpeg'),
(414, 414, '6b0c38157566c.jpeg'),
(415, 415, '6b0c38157566c.jpeg'),
(416, 416, '6b0c38157ecd7.jpeg'),
(417, 417, '6b0c38157ecd7.jpeg'),
(418, 418, '6b0c38157ecd7.jpeg'),
(419, 419, '6b0c38157ecd7.jpeg'),
(420, 420, '6b0c38157ecd7.jpeg'),
(421, 421, '6b0c38157ecd7.jpeg'),
(422, 422, '6b0c38157ecd7.jpeg'),
(423, 423, '6b0c38d62edad.jpeg'),
(424, 424, '6b0c38d62edad.jpeg'),
(425, 425, '6b0c38d62edad.jpeg'),
(426, 426, '6b0c38d62edad.jpeg'),
(427, 427, '6b0c38d62edad.jpeg'),
(428, 428, '6b0c39ca84d17.jpeg'),
(429, 429, '6b0c3a4389a5e.jpeg'),
(430, 430, '6b0c3abcafdd5.jpeg'),
(431, 431, '6b0c3b0ceca07.jpeg'),
(432, 432, '6b0c3b8b4463c.jpeg'),
(433, 433, '6b0c3bd5f2a63.jpeg'),
(434, 434, '6b0c3c5ea98b9.jpeg'),
(435, 435, '6b0c3cb496232.jpeg'),
(436, 436, '6b0c3d15aa86b.jpeg'),
(437, 437, '6b0c3d67ea580.jpeg'),
(438, 438, '6b0c3da6c101a.jpeg'),
(439, 439, '6b0c3e08dd5b4.jpeg'),
(440, 440, '6b0c3f2f9f8ba.jpeg'),
(441, 441, '6b0c3f9b1c18b.jpeg'),
(442, 442, '6b0c401d9f68e.jpeg'),
(443, 443, '6b0c40eb7a546.jpeg'),
(444, 444, '6b0c40eb7a546.jpeg'),
(445, 445, '6b0c414fceead.jpeg'),
(446, 446, '6b0c414fd328b.jpeg'),
(447, 447, '6b0c41a511b3c.jpeg'),
(448, 448, '6b0cac62b2769.jpeg'),
(449, 449, '6b0cac62b2769.jpeg'),
(450, 450, '6b0cac62b2769.jpeg'),
(451, 451, '6b0cac62b2769.jpeg'),
(452, 452, '6b0cad98b0d2c.jpeg'),
(453, 453, '6b0cad98b0d2c.jpeg'),
(454, 454, '6b0cad98b0d2c.jpeg'),
(455, 455, '6b0cad98b0d2c.jpeg'),
(456, 456, '6b0cae1fb6638.jpeg'),
(457, 457, '6b0cae1fb6638.jpeg'),
(458, 458, '6b0cae1fb6638.jpeg'),
(459, 459, '6b0cae1fb6638.jpeg'),
(460, 460, '6b0caea226617.jpeg'),
(461, 461, '6b0caea226617.jpeg'),
(462, 462, '6b0caea226617.jpeg'),
(463, 463, '6b0caea226617.jpeg'),
(464, 464, '6b0caf1c8cf6f.jpeg'),
(465, 465, '6b0caf1c8cf6f.jpeg'),
(466, 466, '6b0caf1c8cf6f.jpeg'),
(467, 467, '6b0caf996b05b.jpeg'),
(468, 468, '6b0caf996c526.jpeg'),
(469, 469, '6b0caf996c526.jpeg'),
(470, 471, '6b0caf996b05b.jpeg'),
(471, 470, '6b0caf996c526.jpeg'),
(472, 472, '6b0caf996b05b.jpeg'),
(473, 473, '6b0caf996c526.jpeg'),
(474, 474, '6b0caf996b05b.jpeg'),
(475, 475, '6b0caf996c526.jpeg'),
(476, 476, '6b0caf996b05b.jpeg'),
(477, 477, '6b0cb00d2d7c9.jpeg'),
(478, 478, '6b0cb00d2d7c9.jpeg'),
(479, 479, '6b0cb00d2d7c9.jpeg'),
(480, 480, '6b0cb00d2d7c9.jpeg'),
(481, 481, '6b0cb00d2d7c9.jpeg'),
(482, 482, '6b0cb00d2d7c9.jpeg'),
(483, 483, '6b0cb06e0e644.jpeg'),
(484, 484, '6b0cb06e0e644.jpeg'),
(485, 485, '6b0cb06e0e644.jpeg'),
(486, 486, '6b0cb06e0e644.jpeg'),
(487, 487, '6b0cb0df8b0b2.jpeg'),
(488, 488, '6b0cb0df8b0b2.jpeg'),
(489, 489, '6b0cb0df8b0b2.jpeg'),
(490, 490, '6b0cb0df8b0b2.jpeg'),
(491, 491, '6b0cb0df8b0b2.jpeg'),
(492, 492, '6b0cb14416b6d.jpeg'),
(493, 493, '6b0cb14416b6d.jpeg'),
(494, 494, '6b0cb14416b6d.jpeg'),
(495, 495, '6b0cb1a8c6eeb.jpeg'),
(496, 496, '6b0cb1a8c6eeb.jpeg'),
(497, 497, '6b0cb1a8c6eeb.jpeg'),
(498, 498, '6b0cb1a8c6eeb.jpeg'),
(499, 499, '6b0cb21f66fda.jpeg'),
(500, 500, '6b0cb21f66fda.jpeg'),
(501, 501, '6b0cb21f66fda.jpeg'),
(502, 502, '6b0cb21f66fda.jpeg'),
(503, 503, '6b0cb2c584628.jpeg'),
(504, 504, '6b0cb2c584628.jpeg'),
(505, 505, '6b0cb2c584628.jpeg'),
(506, 506, '6b0cb32a62732.jpeg'),
(507, 507, '6b0cb32a62732.jpeg'),
(508, 508, '6b0cb32a62732.jpeg'),
(510, 510, '6b0cb394555da.jpeg'),
(511, 511, '6b0cb394555da.jpeg'),
(512, 512, '6b0cb394555da.jpeg'),
(513, 513, '6b0cb394555da.jpeg'),
(514, 514, '6b0cb394555da.jpeg'),
(515, 515, '6b0cb394555da.jpeg'),
(516, 516, '6b0cb3e69609f.jpeg'),
(517, 517, '6b0cb3e69609f.jpeg'),
(518, 518, '6b0cb3e69609f.jpeg'),
(519, 519, '6b0cb3e69609f.jpeg'),
(520, 520, '6b0cb449717fb.jpeg'),
(521, 521, '6b0cb449717fb.jpeg'),
(522, 522, '6b0cb4a6b4e74.jpeg'),
(523, 523, '6b0cb4a6b4e74.jpeg'),
(524, 524, '6b0cb4a6b4e74.jpeg'),
(525, 525, '6b0cb4a6b4e74.jpeg'),
(526, 526, '6b0cb537ea268.jpeg'),
(527, 527, '6b0cb537ea268.jpeg'),
(528, 528, '6b0cb537ea268.jpeg'),
(529, 529, '6b0cb537ea268.jpeg'),
(530, 530, '6b0cb537ea268.jpeg'),
(531, 531, '6b0cb537ea268.jpeg'),
(532, 532, '6b0cb629579ab.jpeg'),
(533, 533, '6b0cb629579ab.jpeg'),
(534, 534, '6b0cb629579ab.jpeg'),
(535, 535, '6b0cb629579ab.jpeg'),
(536, 536, '6b0cb6aa87ea5.jpeg'),
(537, 537, '6b0cb6aa87ea5.jpeg'),
(538, 538, '6b0cb6aa87ea5.jpeg'),
(539, 539, '6b0cb6aa87ea5.jpeg'),
(540, 540, '6b0cb6aa87ea5.jpeg'),
(541, 541, '6b0cb6aa87ea5.jpeg'),
(542, 542, '6b0d6375dc5b2.jpeg'),
(543, 543, '6b0d6375dc5b2.jpeg'),
(544, 544, '6b0d6375dc5b2.jpeg'),
(545, 545, '6b0d648c89eb6.jpeg'),
(546, 546, '6b0d648c89eb6.jpeg'),
(547, 547, '6b0d648c89eb6.jpeg'),
(548, 548, '6b0d648c89eb6.jpeg'),
(549, 549, '6b0d648c89eb6.jpeg'),
(550, 550, '6b0d648c89eb6.jpeg'),
(551, 551, '6b0d65686cd64.jpeg'),
(552, 552, '6b0d65686cd64.jpeg'),
(553, 553, '6b0d65686cd64.jpeg'),
(554, 554, '6b0d65686cd64.jpeg'),
(555, 555, '6b0d66191414c.jpeg'),
(556, 556, '6b0d66191414c.jpeg'),
(557, 557, '6b0d66191414c.jpeg'),
(558, 558, '6b0d66c06c56b.jpeg'),
(559, 559, '6b0d66c06c56b.jpeg'),
(560, 560, '6b0d6a345f544.jpeg'),
(561, 561, '6b0d6a345f544.jpeg'),
(562, 562, '6b0d6a345f544.jpeg'),
(563, 563, '6b0d6a345f544.jpeg'),
(564, 564, '6b0d6a345f544.jpeg'),
(565, 565, '6b0d6d5e03a84.jpeg'),
(566, 566, '6b0d6d5e03a84.jpeg'),
(567, 567, '6b0d6d5e03a84.jpeg'),
(568, 568, '6b0d6d5e03a84.jpeg'),
(569, 569, '6b0d6d5e03a84.jpeg'),
(570, 570, '6b0d6ebc47572.jpeg'),
(571, 571, '6b0d6ebc47572.jpeg'),
(572, 572, '6b0d6ebc47572.jpeg'),
(573, 573, '6b0d6fd296e5f.jpeg'),
(574, 574, '6b0d6fd296e5f.jpeg'),
(575, 575, '6b0d6fd296e5f.jpeg'),
(576, 576, '6b0d7014d5f0a.jpeg'),
(577, 577, '6b0d7014d5f0a.jpeg'),
(578, 578, '6b0d7014d5f0a.jpeg'),
(579, 579, '6b0d7014d5f0a.jpeg'),
(580, 580, '6b0d7096dd848.jpeg'),
(581, 581, '6b0d7096dd848.jpeg'),
(582, 582, '6b0d7096dd848.jpeg'),
(583, 583, '6b0d7133ca527.jpeg'),
(584, 584, '6b0d7133ca527.jpeg'),
(585, 585, '6b0d7133ca527.jpeg'),
(586, 586, '6b0d71c19d5ea.jpeg'),
(587, 587, '6b0d71c19d5ea.jpeg'),
(588, 588, '6b0d71c19d5ea.jpeg'),
(589, 589, '6b0d71c19d5ea.jpeg'),
(590, 590, '6b0d71c19d5ea.jpeg'),
(591, 591, '6b0d71c19d5ea.jpeg'),
(592, 592, '6b0d71c19d5ea.jpeg'),
(593, 593, '6b0d72cf89f4b.jpeg'),
(594, 594, '6b0d72cf89f4b.jpeg'),
(595, 595, '6b0d72cf89f4b.jpeg'),
(596, 596, '6b0d72cf89f4b.jpeg'),
(597, 597, '6b0d72cf89f4b.jpeg'),
(598, 598, '6b0d72cf89f4b.jpeg'),
(599, 599, '6b0d72cf89f4b.jpeg');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_pagamento`
--

CREATE TABLE `tb_pagamento` (
  `id_pagamento` int(11) NOT NULL,
  `id_venda` int(11) NOT NULL,
  `id_forma_pagamento` int(11) NOT NULL,
  `status_pagamento` tinyint(1) NOT NULL,
  `data_pagamento` date DEFAULT NULL,
  `parcelas` int(11) NOT NULL DEFAULT 1,
  `taxa_juros` decimal(5,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_pagamento`
--

INSERT INTO `tb_pagamento` (`id_pagamento`, `id_venda`, `id_forma_pagamento`, `status_pagamento`, `data_pagamento`, `parcelas`, `taxa_juros`) VALUES
(1, 1, 4, 0, NULL, 1, 0.00),
(2, 2, 4, 0, NULL, 1, 0.00),
(3, 3, 1, 0, NULL, 1, 0.00),
(4, 4, 1, 0, NULL, 1, 0.00),
(5, 5, 1, 0, NULL, 1, 0.00),
(6, 1, 1, 0, NULL, 1, 0.00),
(7, 1, 4, 0, NULL, 1, 0.00),
(8, 2, 1, 0, NULL, 1, 0.00),
(9, 3, 4, 0, NULL, 1, 0.00),
(10, 4, 4, 0, NULL, 1, 0.00),
(11, 5, 4, 0, NULL, 1, 0.00),
(12, 6, 4, 0, NULL, 1, 0.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_produto`
--

CREATE TABLE `tb_produto` (
  `id_produto` int(11) NOT NULL,
  `nome_produto` varchar(255) NOT NULL,
  `descricao_produto` varchar(500) NOT NULL,
  `preco` double(10,2) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `id_genero` int(11) NOT NULL,
  `ativo` tinyint(1) NOT NULL,
  `data_cadastro` date NOT NULL,
  `selo` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_produto`
--

INSERT INTO `tb_produto` (`id_produto`, `nome_produto`, `descricao_produto`, `preco`, `id_categoria`, `id_genero`, `ativo`, `data_cadastro`, `selo`) VALUES
(1, 'Blusa de Tricô', 'Blusa feminina confeccionada em tricô canelado encorpado, na cor preta, com gola alta dobrada e mangas longas bufantes com punhos ajustados. Possui modelagem moderna e confortável, proporcionando aconchego e estilo. Ideal para compor looks elegantes e versáteis nos dias mais frios.', 100.00, 8, 2, 0, '2026-11-28', 'Nenhum'),
(2, 'Blusa', 'Blusa feminina confeccionada em tricô na cor bordô, com gola redonda canelada, mangas curtas amplas com acabamento dobrado e cintura ajustada com detalhe canelado. Possui modelagem moderna e confortável, ideal para compor looks elegantes e versáteis para o dia a dia', 40.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(3, 'Jeans wide leg', 'Calça jeans feminina na cor azul-escuro, com modelagem ampla estilo wide leg e cintura alta. Possui fechamento frontal por botão e zíper, passantes para cinto e bolsos tradicionais. Uma peça que combina conforto, estilo e modernidade, ideal para compor looks casuais cheios de personalidade.', 100.01, 4, 2, 1, '2026-11-28', 'Nenhum'),
(4, 'Vestido azul-marinho', 'Vestido feminino midi na cor azul-marinho, com decote quadrado, alças largas e modelagem acinturada com saia evasê rodada. Apresenta um design clássico e elegante, proporcionando um caimento delicado e sofisticado. Ideal para compor looks elegantes em diversas ocasiões.', 120.01, 14, 2, 1, '2026-11-28', 'Nenhum'),
(5, 'Jaqueta de couro', 'Jaqueta feminina na cor bordô/marsala, confeccionada em material sintético com efeito couro (PU). Possui modelagem ampla, mangas longas bufantes, gola clássica e fechamento frontal por zíper. Apresenta um design moderno e despojado, ideal para compor looks cheios de personalidade e estilo.', 200.00, 8, 2, 1, '2026-11-28', 'Exclusivo'),
(6, 'Camisa social marrom', 'Camisa social feminina na cor marrom, com estampa de risca de giz, mangas curtas e gola clássica. Possui fechamento frontal por botões e modelagem acinturada, proporcionando um caimento elegante. Uma peça versátil e sofisticada, ideal para compor looks modernos e refinados.', 30.00, 6, 2, 1, '2026-11-28', 'Nenhum'),
(7, 'Calça off-white  wide leg.', 'Calça feminina na cor off-white, confeccionada em veludo cotelê, com cintura alta e modelagem ampla estilo wide leg. Possui fechamento frontal por botão e zíper, passantes para cinto e bolsos frontais embutidos. Uma peça que combina conforto e elegância, ideal para compor looks modernos e sofisticados.', 120.00, 4, 2, 0, '2026-11-28', 'Nenhum'),
(8, 'Calça jeans wide leg.', 'Calça jeans feminina na cor azul-claro, com lavagem estonada suave e modelagem ampla estilo wide leg. Possui cintura alta, fechamento frontal por botão e zíper, passantes para cinto e bolsos tradicionais. Uma peça que combina conforto e versatilidade, ideal para compor looks casuais, modernos e despojados.', 120.04, 4, 2, 1, '2026-11-28', 'Nenhum'),
(9, 'Blusinha preta', 'Blusa feminina preta, com decote canoa, sem mangas e modelagem peplum acinturada. Possui design moderno e elegante, ideal para compor looks sofisticados.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(10, 'Suéter Off-White de Tricô', 'Suéter feminino off-white em tricô, com listras horizontais em azul-marinho, gola alta e fechamento parcial por zíper (meio zíper), além de mangas longas. Possui modelagem confortável e atemporal, ideal para compor looks elegantes nos dias mais frios.', 130.00, 8, 2, 1, '2026-11-28', 'Nenhum'),
(11, 'Jaqueta cropped de moletom', 'Jaqueta feminina cropped cinza em moletom, com capuz, fechamento frontal por zíper, mangas longas bufantes e detalhe sobreposto na cintura em estilo corselet ajustado. Possui design moderno e diferenciado, ideal para compor looks estilosos e confortáveis.', 100.00, 8, 2, 1, '2026-11-28', 'Nenhum'),
(12, 'Blusa cinza mescla', 'Blusa feminina cinza mescla, com modelagem ampla, mangas três quartos e decote assimétrico estilo ombro único, com alça fina preta. Apresenta estampa frontal \"YOUOWY 33\" em azul-marinho. Possui design urbano e despojado, ideal para compor looks casuais com personalidade e atitude.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(13, 'Camiseta off-white.', 'Camiseta feminina off-white, com gola redonda, mangas curtas e modelagem ampla. Apresenta estampa frontal retrô em preto, com ilustração de carro clássico e frases \"KEEP CLASSIC ALIVE VINTAGE\". Possui design despojado e versátil, ideal para compor looks casuais no dia a dia.', 45.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(14, 'Vestido midi off-white.', 'Vestido feminino midi off-white, com decote arredondado, alças finas com amarração em laços marrons nos ombros e cintura marcada. Apresenta saia rodada com pregas, proporcionando um caimento delicado e elegante. Possui design romântico e refinado, ideal para ocasiões especiais.', 140.00, 14, 2, 1, '2026-11-28', 'Nenhum'),
(15, 'Saia midi marrom.', 'Saia feminina midi marrom, com cintura alta, detalhe frontal de torção em nó e efeito drapeado. Possui caimento fluido e design sofisticado e contemporâneo, ideal para compor looks elegantes e modernos no dia a dia.', 120.00, 12, 2, 1, '2026-11-28', 'Nenhum'),
(16, 'Blusinha estilo polo.', 'Blusa feminina estilo polo, com mangas curtas, gola e decote em V contrastantes na cor azul-marinho e pequeno bordado no peito. Possui design esportivo e casual, ideal para looks confortáveis e arrumados.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(17, 'Bermuda Jeans Estonada', 'Bermuda jeans feminina preta, com lavagem estonada e efeito vintage, modelagem ampla estilo jorts e cintura alta. Possui fechamento frontal por botão e zíper, passantes para cinto e bolsos tradicionais. Apresenta design urbano e despojado, ideal para compor looks casuais modernos com conforto e estilo.', 50.00, 2, 1, 1, '2026-11-28', 'Nenhum'),
(18, 'Jaqueta de Couro', 'Jaqueta feminina preta em efeito couro, com modelagem ampla, gola clássica e fechamento frontal por zíper. Possui mangas longas com punhos ajustados, recortes frontais pespontados, bolsos laterais discretos e barra reta com leve elástico nas laterais. Apresenta design urbano e sofisticado, ideal para compor looks modernos e versáteis.', 300.00, 8, 1, 1, '2026-11-28', 'Exclusivo'),
(19, 'Calça Jeans Reta', 'Calça jeans feminina preta, com lavagem levemente estonada, modelagem reta clássica e cintura média-alta. Possui fechamento frontal por botão e zíper, passantes para cinto e bolsos tradicionais. Apresenta design atemporal e versátil, ideal para compor looks casuais modernos e elegantes com conforto.', 100.00, 4, 1, 1, '2026-11-28', 'Nenhum'),
(20, 'Camiseta Jersey Raiders', 'Camiseta feminina estilo jersey de futebol americano do time Las Vegas Raiders, na cor preta, com modelagem ampla, mangas curtas com listras cinza e decote em V listrado. Apresenta estampa frontal com o número \"60\" em cinza e contorno branco, além de emblema do time no peito e detalhes oficiais da NFL. Possui tecido leve e respirável, ideal para compor looks esportivos e urbanos com conforto e personalidade.', 60.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(21, 'Calça Jeans Barrel', 'Calça jeans feminina azul-claro, com lavagem estonada, modelagem ampla estilo barrel e cintura alta. Possui fechamento frontal por botão e zíper, recortes estruturados nos joelhos e nas laterais da barra, passantes para cinto e bolsos tradicionais. Apresenta design contemporâneo e diferenciado, ideal para compor looks casuais modernos com conforto e personalidade.', 120.00, 4, 1, 1, '2026-11-28', 'Nenhum'),
(22, 'Camisa Polo Texturizada.', 'Camisa polo feminina em tecido texturizado com canelado fino, modelagem reta e confortável e mangas curtas. Possui gola clássica estilo resort, com abertura em V sem botões, além de acabamento liso na barra e nos punhos. Apresenta design minimalista e sofisticado, ideal para compor looks casuais modernos e elegantes.', 100.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(23, 'Calça de Alfaiataria Reta', 'Calça feminina de alfaiataria, com modelagem reta ampla e cintura média-alta. Possui passantes para cinto, bolsos laterais estilo faca e vinco central estruturado ao longo das pernas. Apresenta acabamento refinado e design atemporal, ideal para compor looks formais ou casuais sofisticados com elegância e conforto.', 150.00, 4, 1, 0, '2026-11-28', 'Nenhum'),
(24, 'Regata Canelada.', 'Regata feminina preta em malha canelada, com decote arredondado, alças médias e acabamento reforçado na gola e nas cavas. Possui modelagem ajustada e confortável, com design básico e versátil, ideal para compor looks casuais modernos ou criar sobreposições.', 90.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(25, 'Moletom Nike.', 'Blusão de moletom preto, com gola alta, fechamento frontal parcial por zíper e mangas longas com ombros levemente caídos. Possui modelagem ampla e confortável, acabamento canelado nos punhos e na barra, além de pequeno logotipo Nike bordado em branco no peito. Apresenta design esportivo e urbano, ideal para compor looks casuais modernos nos dias mais frios.', 200.00, 8, 1, 1, '2026-11-28', 'Nenhum'),
(26, 'Camisa Manga Curta', 'Camisa preta em tecido leve com textura discreta, modelagem reta e confortável, mangas curtas e gola aberta. Possui fechamento frontal por botões no mesmo tom e barra reta, ideal para compor looks casuais modernos e versáteis.', 80.00, 6, 1, 1, '2026-11-28', 'Nenhum'),
(27, 'Jaqueta de Couro.', 'Jaqueta feminina preta em efeito couro, com gola alta estruturada, fechamento frontal assimétrico por botões e mangas longas com detalhes abotoados nos punhos e nos ombros. Possui faixa do mesmo material para amarração na cintura.', 300.00, 8, 2, 1, '2026-11-28', 'Exclusivo'),
(28, 'Jaqueta com Zíper.', 'Jaqueta na cor off-white, confeccionada em tecido estruturado de toque macio, com modelagem ampla e gola clássica. Possui fechamento frontal por zíper metálico, mangas longas com ombros levemente caídos e punhos ajustados. Apresenta bolsos frontais embutidos e acabamento pespontado na barra. Uma peça que combina elegância, conforto e design atemporal, ideal para compor looks modernos e versáteis.', 150.00, 8, 1, 1, '2026-11-28', 'Nenhum'),
(29, 'Calça Jeans Estonada.', 'Calça jeans feminina na cor cinza, com lavagem estonada e efeito vintage. Possui modelagem ampla estilo barrel, cintura alta, fechamento frontal por botão e zíper, passantes para cinto e bolsos tradicionais. Uma peça que combina conforto e design contemporâneo, ideal para compor looks casuais, modernos e cheios de estilo.', 120.00, 4, 1, 1, '2026-11-28', 'Nenhum'),
(30, 'Camisa Oversized.', 'Camisa azul-clara com listras verticais finas em branco, modelagem ampla e ombros levemente caídos. Possui gola clássica, fechamento frontal por botões e mangas longas com punhos largos estruturados. Apresenta barra arredondada e levemente alongada na parte traseira. Uma peça que combina conforto, leveza e elegância atemporal, ideal para compor looks casuais sofisticados ou produções de trabalho.', 100.00, 6, 1, 1, '2026-11-28', 'Nenhum'),
(31, 'Camiseta Esportiva.', 'Camiseta branca confeccionada em malha macia, com modelagem ampla e gola redonda canelada. Possui faixas pretas aplicadas ao longo dos ombros e das mangas, além de estampa frontal minimalista em preto, com a inscrição \"BEARDLESS\" e elementos gráficos esportivos. Uma peça que combina conforto, leveza e estética streetwear, ideal para compor looks casuais, modernos e despojados.', 50.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(32, 'Camiseta Esportiva.', 'Camiseta preta em malha encorpada de toque macio, com modelagem ampla e gola redonda canelada. Possui acabamento em vivo branco contornando as cavas e listras brancas duplas aplicadas nas mangas, unindo conforto, minimalismo e estética esportiva urbana para compor looks casuais modernos e versáteis.', 50.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(33, 'Camisa Polo Texturizada.', 'Camisa polo na cor verde-militar, confeccionada em tecido leve com textura canelada discreta e modelagem reta e confortável. Possui mangas curtas, gola aberta estilo camp, fechamento frontal por botões no mesmo tom e barra reta. Uma peça que combina frescor, versatilidade e sofisticação, ideal para compor looks casuais e modernos.', 70.00, 6, 1, 1, '2026-11-28', 'Nenhum'),
(34, 'Camisa Polo Texturizada.', 'Camisa polo na cor verde militar em tecido leve com textura canelada discreta, modelagem reta e confortÃ¡vel, mangas curtas e gola aberta estilo camp. Possui fechamento frontal por botÃµes no mesmo tom e barra reta, unindo frescor, versatilidade e sofisticaÃ§Ã£o para compor looks casuais modernos.', 70.00, 6, 1, 0, '2026-11-28', 'Nenhum'),
(35, 'Conjunto Linho.', 'Conjunto infantil composto por camisa de mangas curtas e bermuda, ambos na cor bege, confeccionados em tecido leve com textura rústica. A camisa possui gola estilo camp, fechamento frontal por botões com acabamento amadeirado e bolso único no peito. A bermuda apresenta modelagem confortável e barras dobradas. Uma combinação que une frescor, delicadeza e elegância, ideal para compor looks infantis sofisticados e versáteis.', 30.00, 9, 3, 1, '2026-11-28', 'Nenhum'),
(36, 'Vestido Jardineira com camiseta', 'Conjunto infantil composto por vestido jardineira em sarja na cor rosa-suave e camiseta básica branca de mangas curtas, confeccionada em malha canelada com acabamento ondulado na gola. A jardineira possui alças ajustáveis com fivelas metálicas, bolso frontal aplicado no peitoral e modelagem evasê, proporcionando um caimento confortável. Uma combinação que une delicadeza, praticidade e charme para o dia a dia.', 40.00, 14, 3, 1, '2026-11-29', 'Nenhum'),
(37, 'Camiseta Homem-Aranha', 'Camiseta infantil confeccionada em malha macia e confortável, na cor azul, com modelagem reta e mangas curtas. Possui gola redonda canelada e estampa frontal temática da Marvel, com aplique bordado do rosto do Homem-Aranha. Uma peça que combina diversão, estilo e praticidade para o dia a dia dos pequenos.', 30.00, 7, 3, 1, '2026-11-29', 'Nenhum'),
(38, 'Tênis Adidas Samba.', 'Tênis clássico confeccionado em couro branco, com sobreposições em camurça cinza na biqueira em formato de T, icônicas três listras pretas nas laterais e inscrição dourada \"SAMBA\". Possui solado de borracha translúcida de perfil baixo, biqueira reforçada e fechamento por cadarços brancos. Combina herança esportiva, versatilidade e uma estética urbana atemporal.', 400.00, 5, 1, 1, '2026-11-29', 'Nenhum'),
(39, 'Cardigã Bordado', 'Cardigã infantil confeccionado em malha encorpada de tricô com textura canelada, na cor vinho. Possui gola redonda, mangas longas e acabamento reforçado nos punhos e na barra. Apresenta delicados bordados de margaridas brancas na região do peito e dos ombros, além de fechamento frontal por botões com acabamento amadeirado. Uma peça que combina conforto, aconchego e um toque delicado e lúdico, ideal para os dias mais frios.', 45.00, 8, 3, 1, '2026-11-29', 'Nenhum'),
(40, 'Calças com Elástico', 'Calças jeans infantis em tom azul-claro, com cintura elástica que facilita na hora de vestir e proporciona um ajuste confortável. Possuem modelagem ampla nas pernas e pequenos remendos decorativos, que acrescentam um toque divertido à peça. Combinam praticidade, conforto e estilo para o dia a dia dos pequenos.', 35.00, 4, 3, 1, '2026-11-29', 'Nenhum'),
(41, 'Polo Texturizada de Manga Curta', 'Polo confeccionada em malha encorpada com textura tipo favo de mel, na cor azul-marinho. Possui gola clássica, abertura frontal com fechamento por botões e mangas curtas amplas. Apresenta modelagem reta e acabamento canelado na gola, nos punhos e na barra. Uma peça que combina sofisticação, conforto e versatilidade, ideal para compor looks casuais e elegantes.', 30.00, 7, 3, 1, '2026-11-29', 'Nenhum'),
(42, 'Camiseta oversized.', 'Camiseta infantil confeccionada em malha com lavagem estonada na cor cinza, modelagem ampla no estilo oversized e mangas curtas. Possui gola redonda canelada e uma grande estampa frontal da personagem Marie, acompanhada de letras em tons de rosa. Uma peça que combina conforto, diversão e estilo para o dia a dia.', 30.00, 7, 3, 1, '2026-11-29', 'Nenhum'),
(43, 'Vestido de Alças Bordado', 'Vestido infantil na cor preta, confeccionado em tecido leve com textura rústica e caimento fluido. Possui modelagem evasê em camadas com franzidos delicados, alças finas reguláveis e decote quadrado. Apresenta delicado bordado floral em tom contrastante na região do busto e acabamento pespontado. Uma peça que combina charme, frescor e elegância, ideal para os dias mais quentes.', 50.00, 14, 3, 1, '2026-11-29', 'Nenhum'),
(44, 'Blusa de Malha com Gola Polo', 'Camisola infantil confeccionada em malha encorpada de tricô macio, na cor cinza, com modelagem confortável e mangas longas. Possui gola polo clássica com decote em V e acabamento canelado nos punhos e na barra. Combina conforto, aconchego e um visual sofisticado e atemporal, ideal para os dias mais frios.', 45.00, 8, 3, 1, '2026-11-29', 'Nenhum'),
(45, 'Polo Masculina', 'Polo infantil confeccionada em malha piquet macia e confortável, com modelagem reta e mangas curtas. Possui gola clássica e acabamento das mangas com fino vivo branco contrastante, além de abertura frontal com botões claros e barra reta. Combina elegância clássica, conforto e versatilidade, sendo ideal para o dia a dia dos pequenos.', 25.00, 7, 3, 1, '2026-11-29', 'Nenhum'),
(46, 'Camiseta feminina Oversized', 'Camiseta infantil confeccionada em malha preta macia, com modelagem ampla e gola redonda canelada. Apresenta diversas ilustrações que acrescentam personalidade à peça, combinando conforto, diversão e um visual descontraído para o dia a dia.', 30.00, 7, 3, 1, '2026-11-29', 'Nenhum'),
(47, 'Body de Bebê', 'Body de bebê confeccionado em algodão macio, na cor off-white, com mangas curtas e decote redondo. Possui ombros transpassados, que facilitam na hora de vestir, e fechamento inferior por botões de pressão. Uma peça delicada, confortável e ideal para os dias mais quentes.', 10.00, 3, 3, 1, '2026-11-29', 'Nenhum'),
(48, 'Conjunto Infantil em Malha', 'Conjunto infantil composto por camiseta e calça, com estampa de listras finas horizontais em azul-escuro sobre fundo off-white. Apresenta um visual sofisticado e atemporal, ideal para os dias mais quentes.', 100.00, 9, 3, 1, '2026-11-29', 'Nenhum'),
(49, 'Cardigã Infantil de Malha', 'Cardigã infantil confeccionado em malha encorpada de tricô texturizado, na cor rosa-suave. Possui gola redonda, mangas longas com punhos ajustados e ombros levemente caídos, proporcionando um caimento confortável. Uma peça charmosa e aconchegante, ideal para os dias mais frios.', 40.00, 8, 3, 1, '2026-11-29', 'Nenhum'),
(50, 'Sweatshirt Infantil', 'Moletom infantil confeccionado em algodão felpudo macio, na cor azul-acinzentado, com gola alta e fechamento frontal por meio zíper. Oferece conforto e aconchego, combinando estilo urbano e praticidade para os dias mais frescos.', 50.00, 8, 3, 1, '2026-11-29', 'Nenhum'),
(51, 'Tênis New Balance 530', 'Tênis com inspiração no estilo running retrô, confeccionado em malha branca respirável, com sobreposições sintéticas metalizadas em tons prateados e detalhes em azul-marinho. Apresenta uma estética esportiva e urbana, combinando referências clássicas e modernidade.', 380.00, 5, 4, 1, '2026-11-29', 'Nenhum'),
(52, 'TÃ©nis New Balance 530', 'TÃ©nis de inspiraÃ§Ã£o running retro em malha respirÃ¡vel branca com sobreposiÃ§Ãµes sintÃ©ticas metalizadas em tons prateados e apontamentos em azul-marinho. Uma estÃ©tica esportiva urbana de referÃªncia.', 380.00, 5, 4, 0, '2026-11-29', 'Nenhum'),
(53, 'Tênis Adidas Forum Low', 'Tênis com inspiração no basquete, confeccionado em couro em tons de bege e creme, com contrastes marcantes em preto na biqueira perfurada, nas icônicas três listras laterais e nos detalhes de reforço do calcanhar. Possui solado robusto de borracha resistente, biqueira perfurada para maior respirabilidade, fechamento por cadarços e gola acolchoada. Apresenta o icônico logotipo do trevo da marca na língua e na lateral, combinando herança esportiva, atitude urbana e versatilidade para o dia a dia.', 500.00, 5, 4, 1, '2026-11-29', 'Exclusivo'),
(54, 'Sandália Plataforma', 'Sandálias femininas confeccionadas em material sintético macio, na cor creme-claro, com tiras frontais e sobre o peito do pé, ambas com acabamento franzido. Combinam conforto ergonômico e um toque romântico e moderno, sendo ideais para os dias quentes.', 75.00, 5, 2, 1, '2026-11-29', 'Nenhum'),
(55, 'Crocs Crocband', 'Tamancos clássicos confeccionados em material Croslite, leve e resistente, na cor rosa-pastel suave. Possuem orifícios superiores para ventilação e tira traseira giratória, proporcionando um ajuste seguro. Garantem conforto anatômico, facilidade de limpeza e praticidade para o dia a dia.', 60.00, 5, 2, 1, '2026-11-29', 'Nenhum'),
(56, 'Bota Curta em Camurça', 'Botas de cano ultracurto em camurça macia, na cor castanho-camelo, com interior totalmente forrado em pelo sintético creme e aconchegante. Combinam isolamento térmico, máximo conforto e estilo urbano, sendo ideais para os dias frios de inverno.', 80.00, 5, 2, 1, '2026-11-29', 'Nenhum'),
(57, 'Sapato em Verniz Bordô com Salto', 'Sapatos estilo Mary Jane em acabamento envernizado brilhante na cor bordô profundo, com biqueira quadrada arredondada, delicado laço frontal e tira fina com cincola suspensas sobre o peito do pé. Apresentam interior forrado com estampa floral delicada e salto bloco baixo, unindo charme vintage, feminilidade e conforto.', 80.00, 5, 2, 1, '2026-11-29', 'Nenhum'),
(58, 'Botins Coturno em Pele Texturizada', 'Botins robustos estilo coturno confeccionados em pele granulada preta de alta durabilidade, com cano médio acolchoado, presilha traseira e sistema de atacadores com passadores metálicos reforçados. Unindo resistência, proteção e um visual utilitário urbano.', 199.99, 5, 1, 1, '2026-11-29', 'Nenhum'),
(59, 'Sapatos Scarpin', 'Sapatos scarpin intemporais em verniz espelhado na cor bordô intenso, com decote clássico, biqueira bicuda elegante e salto agulha fino coordenado. O seu design depurado e refinado ao longo da silhueta e confere sofisticação imediata aos visuais de festa, cerimónia ou escritório.', 150.00, 5, 2, 1, '2026-11-29', 'Novo'),
(60, 'Bota Polaina Dobrada', 'Botas de cano alto estilo polaina em pele sintética maleável de acabamento acetinado em cor castanho café, com caimento drapeado natural sobre o peito do pé e tira superior adornada por uma fivela metálica minimalista. Possuem biqueira arredondada e salto bloco baixo, unindo conforto e uma estética moderna arrojada.', 350.00, 5, 2, 1, '2026-11-29', 'Exclusivo'),
(61, 'Bota Biker Drapeada', 'Botas de cano médio de inspiração biker em pele preta macia com acabamento mate, destacando-se pelo efeito drapeado relaxado no cano e pelas duas tiras com cincolas metálicas prateadas e ilhós. Contam com biqueira integrada e salto bloco baixo robusto, oferecendo atitude urbana, personalidade e conforto para o cotidiano.', 320.00, 5, 2, 1, '2026-11-29', 'Novo'),
(62, 'Bota Biker Drapeada', 'Botas de cano médio de inspiração biker em pele preta macia com acabamento mate, destacando-se pelo efeito drapeado relaxado no cano e pelas duas tiras com cincolas metálicas prateadas e ilhós. Contam com biqueira integrada e salto bloco baixo robusto, oferecendo atitude urbana, personalidade e conforto para o cotidiano.', 320.00, 5, 2, 0, '2026-11-29', 'Novo'),
(63, 'Tecido Crepe Plissado', 'Tecido leve e fluido em cor creme suave, com textura finamente plissada e enrugada que confere movimento natural e um visual orgânico. Ideal para a confecção de vestidos esvoaçantes, blusas delicadas e saias com caimento leve e sofisticado.', 10.00, 13, 4, 1, '2026-11-29', 'Nenhum'),
(64, 'Sandália de Salto Bloco Nude', 'Sandálias femininas elegantes em material macio sintético de acabamento mate na cor bege nude, apresentando uma tira única sobre os dedos e tira fina ajustável ao tornozelo com fivela metálica dourada. Contam com palmilha anatômica acolchoada e salto bloco baixo e estável, oferecendo conforto prolongado e sofisticado para o dia a dia ou eventos sociais.', 100.00, 5, 2, 1, '2026-11-29', 'Nenhum'),
(65, 'Sandália de Salto Bloco', 'Sandálias contemporâneas em material macio sintético na cor rosa nude suave, compostas por tira frontal larga e tira no tornozelo destacada por uma fivela oval metálica dourada. O salto médio geométrico garante equilíbrio e conforto, tornando-as ideais para complementaridades visuais formais ou casuais elegantes.', 130.00, 5, 2, 1, '2026-11-29', 'Nenhum'),
(66, 'Tênis Converse Chuck 70', 'Tênis icônico de cano alto, o clássico emblema circular da estrela na lateral interna e atacadores claros, unindo tradições retrô, durabilidade e um estilo urbano intemporal.', 150.00, 5, 4, 1, '2026-11-29', 'Nenhum'),
(67, 'Botins de Salto Fino', 'Botins sofisticados em pele lisa de brilho sutil em cor bordô escuro profundo, caracterizados pela silhueta elegante de cano médio ajustado, costura central frontal e biqueira bicuda marcante. Apresentam fecho lateral discreto por zíper e salto fino alto (stiletto), proporcionando um visual marcante, feminino e refinado para composições noturnas ou de alfaiataria.', 399.95, 5, 2, 1, '2026-11-29', 'Exclusivo'),
(68, 'Tecido Cetim de Seda Bordô', 'Tecido encorpado e luxuoso em cor bordô profundo, com superfície extremamente lisa, toque sedoso e brilho acetinado intenso que realça o drapeado. Ideal para vestidos de noite, peças de alfaiataria fluida e confecções que desativam estilo e sofisticação.', 15.00, 13, 4, 1, '2026-11-29', 'Exclusivo'),
(69, 'Cetim Mate Lilás Acinzentado', 'Tecido de caimento fluido e estruturado em tom lilás acinzentado, apresentando um brilho acetinado discreto e sofisticado com toque macio. Excelente escolha para vestidos de cerimônia, blusas elegantes e saias invejadas com movimento suave.', 15.00, 13, 4, 1, '2026-11-29', 'Nenhum'),
(70, 'Cetim Charmouse Rosa Malva', 'Tecido fluido e maleável na cor rosa malva, com brilho perolado luminoso e superfície ultramacia que desliza facilmente. Proporciona um caimento impecável e drapeados ricos, sendo ideal para lingerie fina, vestidos de festa e blusas sofisticadas.', 15.02, 13, 4, 1, '2026-11-29', 'Exclusivo'),
(71, 'Cetim de Seda Verde Sálvia', 'Tecido elegante e macio em tom verde sálvia suave, com brilho acetinado equilibrado e excelente maleabilidade. Perfeito para a confecção de vestidos de madrinha, camisas fluidas e peças que combinam frescor cromático com um acabamento refinado.', 15.00, 13, 4, 1, '2026-11-29', 'Novo'),
(72, 'Seda Lavada Azul Petróleo', 'Tecido leve e maleável em tom azul petróleo, com acabamento fosco de aparência lavada e textura sutilmente aveludada ao toque. Ideal para camisas descontraídas, vestidos fluidos e calças largas com estética contemporânea e confortável.', 10.00, 13, 4, 1, '2026-11-29', 'Nenhum'),
(73, 'Cetim Sarjado Verde-Água Claro', 'Tecido de gramatura média em tom verde-água pastel, apresentando trama diagonal sutilmente texturizada e um brilho acetinado luminoso. Oferece caimento estruturado com movimento fluido, sendo ideal para vestidos de cerimônia, saias sofisticadas e peças de alfaiataria leves.', 15.00, 13, 4, 1, '2026-11-29', 'Exclusivo'),
(74, 'Malha de Algodão Encorpada', 'Malha de algodão de gramatura média-alta em tom camelo suave, com trama fechada, toque macio e elasticidade confortável.', 9.99, 13, 4, 1, '2026-11-29', 'Nenhum'),
(75, 'Malha de Algodão Cinzento', 'Malha de algodão macia e encorpada na cor cinzento antracite profundo, com trama uniforme e caimento maleável. Versátil e resistente.', 12.00, 13, 4, 1, '2026-11-29', 'Nenhum'),
(76, 'Sarja de Algodão Verde-Seco', 'Tecido resistente e encorpado em tom verde-seco, com trama diagonal clássica, acabamento fosco e toque suave.', 10.00, 13, 4, 1, '2026-11-29', 'Nenhum'),
(77, 'Cetim de Seda Verde Esmeralda', 'Tecido luxuoso e fluido na cor verde esmeralda intenso, com superfície extremamente lisa, brilho acetinado profundo e toque sedoso.', 13.00, 13, 4, 1, '2026-11-29', 'Exclusivo'),
(78, 'Crepe Alfaiataria Vinho Escuro', 'Tecido encorpado e elegante na cor vinho escuro profundo, com acabamento fosco de textura discreta e excelente caimento.', 13.00, 13, 4, 1, '2026-11-29', 'Nenhum'),
(79, 'Malha Canelada Fina Castanho', 'Malha de toque macio e elasticidade equilibrada na cor castanho chocolate intenso, apresentando trama fina e caimento ajustável ao corpo.', 15.00, 13, 4, 1, '2026-11-29', 'Exclusivo'),
(80, 'Camurça Sintática', 'Tecido encorpado e maleável em tom terracota quente, caracterizado pela sua textura aveludada densa e toque extremamente macio.', 15.00, 13, 4, 1, '2026-11-29', 'Exclusivo'),
(81, 'Malha Piqué de Algodão Verde Floresta', 'Malha de algodão respirável em tom verde floresta escuro, caracterizada pela sua textura micro perfurada em relevo sutil e toque macio.', 12.00, 13, 4, 1, '2026-11-29', 'Nenhum'),
(82, 'Cinto Clássico', 'Cinto fino em pele lisa de acabamento acetinado na cor castanho-Café profundo, com pespontos discretos nas bordas e ponteira estruturada.', 25.00, 1, 4, 1, '2026-11-29', 'Nenhum'),
(83, 'Luvas em Pele Castanho', 'Luvas clássicas em pele macia e flexível na cor castanho escuro, com costuras precisas e ajuste ergonômico aos dedos.', 15.00, 1, 2, 1, '2026-11-29', 'Nenhum'),
(84, 'Cachecol Amplo em Malha Suave', 'Cachecol longo e macio em tom bege areia neutro, confeccionado em malha leve de toque aveludado com acabamento de franjas delicadas nas pontas.', 20.00, 1, 4, 1, '2026-11-29', 'Nenhum'),
(85, 'bolsa de Ombro Hobo', 'Mala de ombro estilo bobo em material sintético macio de acabamento acetinado na cor creme claro, apresentando silhueta maleável e fecho superior por zíper.', 120.00, 1, 2, 1, '2026-11-29', 'Novo'),
(86, 'Vestido em Camadas', 'Vestido curto preto em tecido texturizado leve, com decote reto, alças de amarrar em laços nos ombros e modelagem ampla em camadas franzidas com acabamento delicado de folhos, unindo frescor, leveza e feminilidade.', 60.00, 14, 3, 1, '2026-11-29', 'Nenhum'),
(87, 'Vestido Curto de Alças', 'Vestido curto em tecido leve com textura natural de linho em tom verde-oliva suave, com decote reto, alças finas e saia franzida na cintura que proporciona movimento fluido e conforto para os dias quentes.', 60.00, 14, 3, 1, '2026-11-29', 'Nenhum'),
(88, 'T-Shirt Oversized', 'T-shirt de corte amplo em algodão macio com lavagem estonada em tom rosa malva, apresentando gola redonda canelada, ombros descaçados e discreto detalhe bordado no peito, unindo conforto e estilo urbano descontraído.', 30.00, 7, 3, 1, '2026-11-29', 'Nenhum'),
(89, '\"arrumar descrição \" Conjunto Infantil de Camisola', 'Conjunto infantil composto por camisola de mangas compridas com efeito sobreposto e riscas horizontais, acompanhada por calÃ§Ãµes em tecido macio cinzento antracite com cintura elástica confortável.', 100.00, 9, 3, 1, '2026-11-30', 'Nenhum'),
(90, 'Jaqueta Corta-Vento', 'Jaqueta corta-vento em nylon leve preto com recortes curvos em cinzento, vivos brancos contrastantes e bordado frontal em estrela. Possui gola alta, fecho frontal por zíper, punhos elásticos e barra ajustável com cordão, unindo proteção e estilo streetwear.', 150.00, 8, 1, 1, '2026-11-30', 'Novo'),
(91, 'Sobretudo Trench Coat', 'Sobretudo longo estilo trench coat em pele sintÃ©tica lisa na cor bordÃ´ escuro, com gola de lapela ampla, abotoamento duplo frontal, cinto de amarrar na cintura e tiras ajustÃ¡veis nos punhos, unindo sofisticaÃ§Ã£o e estilo marcante.', 230.99, 8, 2, 0, '2026-11-30', 'Exclusivo'),
(92, 'Sobretudo Trench Coat', 'Sobretudo longo estilo trench coat em pele sintática lisa na cor bordo escuro, com gola de lapela ampla, abotoamento duplo frontal, cinto de amarrar na cintura e tiras ajustáveis nos punhos, unindo sofisticação e estilo marcante.', 230.99, 8, 2, 1, '2026-11-30', 'Exclusivo'),
(93, 'Sobretudo Trench Coat', 'Sobretudo longo estilo trench coat em tecido encorpado preto, com gola de lapela ampla, abotoamento duplo frontal, dragonas nos ombros, tiras nos punhos e cinto de amarrar na cintura, unindo elegância intemporal e versatilidade.', 230.99, 8, 2, 1, '2026-11-30', 'Exclusivo'),
(94, 'Jaqueta Bomber em Pele Sintática', 'Jaqueta de corte descontraí­do em pele sintática lisa na cor castanho café escuro, com gola clássica dobrada, fecho frontal por zíper, bolsos laterais embutidos e barra elástica franzida, unindo conforto e estilo urbano moderno', 300.00, 8, 1, 1, '2026-11-30', 'Novo'),
(95, 'Casaco Capa em Lã Batida', 'Casaco curto estilo capa em tecido encorpado de lã batida na cor castanho chocolate profundo, com gola alta estruturada de abotoamento lateral assimétrico, mangas amplas estilo boca de sino, bolsos embutidos e cinto de amarrar na cintura, unindo sofisticação, aconchego e elegância arquitetônica.', 350.00, 8, 2, 1, '2026-11-30', 'Novo'),
(96, 'Jaqueta Aviador', 'Jaqueta aviador de corte estruturado em pele sintática com acabamento envelhecido em tom castanho escuro, com gola clássica, fecho frontal por zíper, bolsos oblíquos com fecho e cinto ajustável integrado na barra, unindo atitude utilitária e estilo intemporal.', 400.00, 8, 2, 1, '2026-11-30', 'Exclusivo'),
(97, 'Vestido Longo Drapeado', 'Vestido longo de silhueta ajustada em tecido fluido na cor castanho chocolate, com decote reto, alças largas estruturadas e elegante trabalho de drapeados assimétricos ao longo do corpo, unindo sofisticação e caimento impecável para ocasiões especiais.', 320.00, 14, 2, 1, '2026-11-30', 'Nenhum'),
(98, 'Vestido Curto', 'Vestido curto em tecido acetinado preto de caimento fluido, apresentando design assimétrico com gola alta drapeada, uma única manga longa bufante com punho ajustado, silhueta marcada na cintura e saia cruzada, unindo elegância dramática e sofisticação moderna para eventos noturnos.', 370.00, 14, 2, 1, '2026-11-30', 'Exclusivo'),
(99, 'Calças de Ganga Wide Leg', 'Calças de ganga em lavagem cinzenta estonada de cintura alta, com silhueta ampla tipo wide leg e pernas largas que oferecem conforto e um visual urbano descontraído.', 120.04, 4, 2, 1, '2026-11-30', 'Nenhum'),
(100, 'Top Cropped Halter', 'Top halter acinturado em tecido acetinado na cor champanhe, com decote drapeado e barra assimétrica.', 60.00, 7, 2, 0, '2026-11-30', 'Nenhum'),
(101, 'Camisa Assimétrica Drapeada', 'Camisa branca de algodão com gola clássica, mangas compridas franzidas e abotoamento diagonal assimétrico que acentuam a silhueta.', 90.99, 6, 2, 1, '2026-11-30', 'Nenhum'),
(102, 'Top Drapeado de Ombro', 'Top justo em tecido fluido e elástico com drapeado integral na cor castanho escuro, apresentando decote assimétrico de ombro .', 50.00, 7, 2, 1, '2026-11-30', 'Nenhum'),
(103, 'Top Acetinado', 'Top sem mangas em tecido acetinado branco, com gola alta drapeada, detalhes franzidos na cintura e barra assimétrica com laço lateral.', 89.00, 7, 2, 1, '2026-11-30', 'Nenhum'),
(104, 'Calça de Alfaiataria Wide Leg', 'Calças de alfaiataria de cintura alta em tecido cinzento mesclado, com pregas frontais, presilhas para cinto e pernas amplas e fluidas.', 130.00, 4, 2, 1, '2026-11-30', 'Nenhum'),
(105, 'Cardigan Cropped em Malha', 'Cardigan curto em malha grossa canelada preta, com decote em V, mangas compridas e abotoamento frontal com botões contrastantes.', 50.00, 8, 2, 1, '2026-11-30', 'Nenhum'),
(106, 'Camisa Justa em Malha', 'Camisola de manga comprida em malha canelada preta, com decote redondo e carcela frontal de botões.', 70.00, 6, 2, 1, '2026-11-30', 'Nenhum'),
(107, 'Suéter em Malha com Decote', 'Camisola clássica de manga comprida em malha suave azul-marinho, com decote em V e acabamentos canelados.', 40.00, 8, 2, 1, '2026-11-30', 'Nenhum'),
(108, 'Conjunto Jardineira Jeans e Camisa', 'Conjunto infantil composto por blusa branca em malha canelada com mangas onduladas e jardineira jeans azul com bolso frontal e alças ajustáveis.', 239.90, 9, 3, 1, '2026-11-30', 'Nenhum'),
(109, 'Botas Altas de Cano Longo', 'Botas altas em pele sintática castanha com sola tratorada e salto bloco.', 699.90, 5, 2, 1, '2026-11-30', 'Nenhum'),
(110, 'Polo em Malha de Lã Merino', 'Polo clássico de manga comprida em mistura macia de lã merino e caxemira na cor castanha, com gola estruturada, carcela com trás botões e acabamentos canelados.', 300.00, 8, 1, 1, '2026-11-30', 'Nenhum'),
(111, 'Suéter em Tricô com Estampa Gráfica', 'SuÃ©ter de corte descontraÃ­do em malha de tricÃ´ texturizada, com padrÃ£o grÃ¡fico abstrato em azul-marinho e cinza-claro, gola redonda e acabamentos canelados em off-white.', 359.99, 8, 1, 1, '2026-11-30', 'Exclusivo'),
(112, 'Calças de Ganga Wide Leg', 'Calças de ganga cinzentas de corte largo (wide leg) com efeito estonado e com duplo contrastante.', 499.90, 4, 1, 1, '2026-11-30', 'Novo'),
(113, 'Botas Chelsea em Couro', 'Botas Chelsea clássicas em couro preto liso, com painéis laterais elásticos, puxador traseiro e sola baixa estruturada.', 450.00, 5, 1, 1, '2026-11-30', 'Nenhum'),
(114, 'T-shirt Infantil Canelada', 'T-shirt infantil de manga curta em malha canelada com riscas multicoloridas, com decote redondo e acabamentos ondulados nas mangas e na barra.', 99.90, 7, 3, 1, '2026-11-30', 'Nenhum'),
(115, 'Calça Infantil Estilo Balão', 'Calça infantil de corte amplo em tecido leve bege, com cintura elástica franzida e bainhas ajustadas que criam um efeito balão.', 100.00, 4, 3, 1, '2026-11-30', 'Nenhum'),
(116, 'Calça Infantil Estilo Balão', 'Calça infantil de corte amplo em tecido leve bege, com cintura elástica franzida e bainhas ajustadas que criam um efeito balão.', 100.00, 4, 3, 0, '2026-11-30', 'Nenhum'),
(117, 'Tenis de bebe com Aplique de raposa', 'Tênis de bebe em tons de bege e caramelo com detalhes em texturização, fecho de velcro, atacadores elásticos e aplicação lateral de raposa.', 150.00, 5, 3, 1, '2026-11-30', 'Nenhum'),
(118, 'Conjunto Curto Infantil', 'Conjunto infantil de manga curta com t-shirt branca básica e jardineira curta estampada com motivos de dinossauros e animais coloridos.', 79.90, 9, 3, 1, '2026-11-30', 'Nenhum'),
(119, 'Conjunto Curto Infantil', 'Conjunto infantil de manga curta com t-shirt branca básica e jardineira curta estampada com motivos de dinossauros e animais coloridos.', 79.90, 9, 3, 0, '2026-11-30', 'Nenhum'),
(120, 'Sapatilhas de Bebe em Verniz', 'Sapatilhas clássicas estilo boneca (Mary Jane) em verniz brilhante vermelho, com tira ajustável de fivela metálica e acabamento em tecido contrastante.', 150.00, 5, 3, 1, '2026-11-30', 'Nenhum'),
(121, 'Sapatilhas de Bebe em Verniz', 'Sapatilhas clÃ¡ssicas estilo boneca (Mary Jane) em verniz brilhante vermelho, com tira ajustÃ¡vel de fivela metÃ¡lica e acabamento em tecido contrastante.', 150.00, 5, 3, 0, '2026-11-30', 'Nenhum');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_produto_salvo`
--

CREATE TABLE `tb_produto_salvo` (
  `id_produto_salvo` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `qtd_produtos` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_produto_salvo`
--

INSERT INTO `tb_produto_salvo` (`id_produto_salvo`, `id_produto`, `id_usuario`, `qtd_produtos`) VALUES
(3, 83, 1, 0),
(6, 106, 1, 0),
(7, 111, 1, 0);

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_produto_venda`
--

CREATE TABLE `tb_produto_venda` (
  `id_produto_venda` int(11) NOT NULL,
  `id_venda` int(11) NOT NULL,
  `id_variacao` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_produto_venda`
--

INSERT INTO `tb_produto_venda` (`id_produto_venda`, `id_venda`, `id_variacao`, `quantidade`, `preco_unitario`) VALUES
(1, 1, 346, 1, 320.00),
(2, 2, 186, 1, 50.00),
(3, 2, 346, 1, 320.00),
(4, 3, 346, 2, 320.00),
(5, 4, 445, 1, 20.00),
(6, 5, 273, 1, 40.00),
(7, 6, 203, 1, 40.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_usuario`
--

CREATE TABLE `tb_usuario` (
  `id_usuario` int(11) NOT NULL,
  `nome_usuario` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `cpf` varchar(14) DEFAULT NULL,
  `numero` varchar(11) DEFAULT NULL,
  `tipo` tinyint(1) NOT NULL,
  `data_cadastro` date NOT NULL,
  `modo_tela` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_usuario`
--

INSERT INTO `tb_usuario` (`id_usuario`, `nome_usuario`, `email`, `senha`, `cpf`, `numero`, `tipo`, `data_cadastro`, `modo_tela`) VALUES
(1, 'Gustavo Campos da Costa', 'Mega@gmail.com', '$2y$10$UUKr1UXqajSRRTEz.5HlbOiAAP9jZ/s/IA/u3RUp3.8MGd/4BVyKS', '11111111111', '13333333333', 1, '2026-11-29', 0);

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_variacao_produto`
--

CREATE TABLE `tb_variacao_produto` (
  `id_variacao` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `tamanho` varchar(5) NOT NULL,
  `cor` varchar(55) NOT NULL,
  `estoque` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_variacao_produto`
--

INSERT INTO `tb_variacao_produto` (`id_variacao`, `id_produto`, `tamanho`, `cor`, `estoque`) VALUES
(1, 1, 'PP', 'Preto', 80),
(2, 1, 'P', 'Preto', 80),
(3, 1, 'M', 'Preto', 80),
(4, 1, 'G', 'Preto', 80),
(5, 1, 'GG', 'Preto', 80),
(6, 1, 'XG', 'Preto', 80),
(7, 2, 'PP', 'Vinho', 78),
(8, 2, 'P', 'Vinho', 78),
(9, 2, 'M', 'Vinho', 78),
(10, 2, 'G', 'Vinho', 78),
(11, 2, 'GG', 'Vinho', 78),
(12, 3, 'PP', 'Jeans escuro', 100),
(13, 3, 'P', 'Jeans escuro', 100),
(14, 3, 'M', 'Jeans escuro', 100),
(15, 3, 'G', 'Jeans escuro', 100),
(16, 3, 'GG', 'Jeans escuro', 100),
(17, 3, 'XG', 'Jeans escuro', 100),
(18, 4, 'PP', 'Azul-marinho', 100),
(19, 4, 'P', 'Azul-marinho', 100),
(20, 4, 'M', 'Azul-marinho', 100),
(21, 4, 'G', 'Azul-marinho', 100),
(22, 4, 'GG', 'Azul-marinho', 100),
(23, 4, 'XG', 'Azul-marinho', 100),
(24, 5, 'PP', 'Vinho', 21),
(25, 5, 'P', 'Vinho', 21),
(26, 5, 'M', 'Vinho', 21),
(27, 5, 'G', 'Vinho', 21),
(28, 5, 'GG', 'Vinho', 21),
(29, 5, 'XG', 'Vinho', 21),
(30, 6, 'PP', 'Marrom', 100),
(31, 6, 'P', 'Marrom', 100),
(32, 6, 'M', 'Marrom', 100),
(33, 7, 'PP', 'Creme', 100),
(34, 7, 'P', 'Creme', 100),
(35, 7, 'M', 'Creme', 100),
(36, 7, 'G', 'Creme', 100),
(37, 7, 'GG', 'Creme', 100),
(38, 7, 'XG', 'Creme', 100),
(39, 8, 'PP', 'Jeans', 100),
(40, 8, 'P', 'Jeans', 100),
(41, 8, 'M', 'Jeans', 100),
(42, 8, 'G', 'Jeans', 100),
(43, 8, 'GG', 'Jeans', 100),
(44, 9, 'PP', 'Preto', 100),
(45, 9, 'P', 'Preto', 100),
(46, 9, 'M', 'Preto', 100),
(47, 10, 'PP', 'Creme', 100),
(48, 10, 'P', 'Creme', 100),
(49, 10, 'M', 'Creme', 100),
(50, 10, 'G', 'Creme', 100),
(51, 10, 'GG', 'Creme', 100),
(52, 10, 'XG', 'Creme', 100),
(53, 11, 'PP', 'Cinza', 100),
(54, 11, 'P', 'Cinza', 100),
(55, 11, 'M', 'Cinza', 100),
(56, 11, 'G', 'Cinza', 100),
(57, 12, 'PP', 'Cinza', 100),
(58, 12, 'P', 'Cinza', 100),
(59, 12, 'M', 'Cinza', 100),
(60, 12, 'G', 'Cinza', 100),
(61, 12, 'GG', 'Cinza', 100),
(62, 12, 'XG', 'Cinza', 100),
(63, 13, 'PP', 'Branco', 100),
(64, 13, 'P', 'Branco', 100),
(65, 13, 'M', 'Branco', 100),
(66, 13, 'G', 'Branco', 100),
(67, 13, 'GG', 'Branco', 100),
(68, 13, 'XG', 'Branco', 100),
(69, 14, 'PP', 'Creme', 100),
(70, 14, 'P', 'Creme', 100),
(71, 14, 'M', 'Creme', 100),
(72, 14, 'G', 'Creme', 100),
(73, 15, 'PP', 'Marrom', 100),
(74, 15, 'P', 'Marrom', 100),
(75, 15, 'M', 'Marrom', 100),
(76, 15, 'G', 'Marrom', 100),
(77, 15, 'GG', 'Marrom', 100),
(78, 15, 'XG', 'Marrom', 100),
(79, 16, 'PP', 'Azul', 10),
(80, 16, 'P', 'Azul', 10),
(81, 16, 'G', 'Azul', 10),
(82, 16, 'GG', 'Azul', 10),
(83, 16, 'PP', 'Vinho', 12),
(84, 16, 'P', 'Vinho', 12),
(85, 16, 'M', 'Vinho', 12),
(86, 16, 'P', 'Branco', 20),
(87, 16, 'M', 'Branco', 20),
(88, 16, 'G', 'Branco', 20),
(89, 16, 'GG', 'Branco', 20),
(90, 16, 'PP', 'Marrom', 30),
(91, 16, 'P', 'Marrom', 30),
(92, 16, 'M', 'Marrom', 30),
(93, 16, 'GG', 'Marrom', 30),
(94, 16, 'XG', 'Marrom', 30),
(95, 17, 'P', 'Preto', 100),
(96, 17, 'M', 'Preto', 100),
(97, 17, 'G', 'Preto', 100),
(98, 17, 'GG', 'Preto', 100),
(99, 17, 'XG', 'Preto', 100),
(100, 18, 'M', 'Preto', 20),
(101, 18, 'G', 'Preto', 20),
(102, 18, 'GG', 'Preto', 20),
(103, 18, 'XG', 'Preto', 20),
(104, 19, 'P', 'Preto', 100),
(105, 19, 'M', 'Preto', 100),
(106, 19, 'G', 'Preto', 100),
(107, 19, 'GG', 'Preto', 100),
(108, 19, 'XG', 'Preto', 100),
(109, 20, 'P', 'Preto', 100),
(110, 20, 'M', 'Preto', 100),
(111, 20, 'G', 'Preto', 100),
(112, 20, 'GG', 'Preto', 100),
(113, 20, 'XG', 'Preto', 100),
(114, 21, 'PP', 'Jeans', 50),
(115, 21, 'P', 'Jeans', 50),
(116, 21, 'M', 'Jeans', 50),
(117, 21, 'G', 'Jeans', 50),
(118, 21, 'GG', 'Jeans', 50),
(119, 22, 'M', 'Creme', 40),
(120, 22, 'G', 'Creme', 40),
(121, 22, 'GG', 'Creme', 40),
(122, 22, 'XG', 'Creme', 40),
(123, 22, 'PP', 'Azul-marinho', 20),
(124, 22, 'P', 'Azul-marinho', 20),
(125, 22, 'M', 'Azul-marinho', 20),
(126, 22, 'G', 'Azul-marinho', 20),
(127, 22, 'M', 'Marrom', 10),
(128, 22, 'G', 'Marrom', 10),
(129, 22, 'GG', 'Marrom', 10),
(130, 22, 'XG', 'Marrom', 10),
(131, 23, 'M', 'Azul-marinho', 20),
(132, 23, 'G', 'Azul-marinho', 20),
(133, 23, 'GG', 'Azul-marinho', 20),
(134, 23, 'XG', 'Azul-marinho', 20),
(135, 23, 'P', 'Marrom', 20),
(136, 23, 'M', 'Marrom', 20),
(137, 23, 'G', 'Marrom', 20),
(138, 23, 'GG', 'Marrom', 20),
(139, 23, 'PP', 'Preto', 20),
(140, 23, 'P', 'Preto', 20),
(141, 23, 'M', 'Preto', 20),
(142, 23, 'G', 'Preto', 20),
(143, 23, 'GG', 'Preto', 20),
(144, 23, 'XG', 'Preto', 20),
(145, 24, 'P', 'Preto', 50),
(146, 24, 'M', 'Preto', 50),
(147, 24, 'G', 'Preto', 50),
(148, 24, 'GG', 'Preto', 50),
(149, 25, 'M', 'Preto', 40),
(150, 25, 'G', 'Preto', 40),
(151, 25, 'GG', 'Preto', 40),
(152, 25, 'XG', 'Preto', 40),
(153, 26, 'P', 'Preto', 50),
(154, 26, 'M', 'Preto', 50),
(155, 26, 'G', 'Preto', 50),
(156, 26, 'GG', 'Preto', 50),
(157, 26, 'XG', 'Preto', 50),
(158, 27, 'PP', 'Preto', 10),
(159, 27, 'P', 'Preto', 10),
(160, 27, 'M', 'Preto', 10),
(161, 27, 'G', 'Preto', 10),
(162, 27, 'GG', 'Preto', 10),
(163, 28, 'P', 'Creme', 90),
(164, 28, 'M', 'Creme', 90),
(165, 28, 'G', 'Creme', 90),
(166, 28, 'GG', 'Creme', 90),
(167, 28, 'XG', 'Creme', 90),
(168, 29, 'PP', 'Cinza', 90),
(169, 29, 'P', 'Cinza', 90),
(170, 29, 'M', 'Cinza', 90),
(171, 29, 'G', 'Cinza', 90),
(172, 29, 'GG', 'Cinza', 90),
(173, 29, 'XG', 'Cinza', 90),
(174, 30, 'P', 'Azul-claro', 100),
(175, 30, 'M', 'Azul-claro', 100),
(176, 30, 'G', 'Azul-claro', 100),
(177, 30, 'GG', 'Azul-claro', 100),
(178, 31, 'PP', 'Branco', 50),
(179, 31, 'P', 'Branco', 50),
(180, 31, 'M', 'Branco', 50),
(181, 31, 'G', 'Branco', 50),
(182, 31, 'GG', 'Branco', 50),
(183, 31, 'XG', 'Branco', 50),
(184, 32, 'P', 'Preto', 100),
(185, 32, 'M', 'Preto', 100),
(186, 32, 'G', 'Preto', 100),
(187, 32, 'GG', 'Preto', 100),
(188, 32, 'XG', 'Preto', 100),
(189, 33, 'PP', 'Verde-oliva', 100),
(190, 33, 'P', 'Verde-oliva', 100),
(191, 33, 'M', 'Verde-oliva', 100),
(192, 33, 'G', 'Verde-oliva', 100),
(193, 33, 'GG', 'Verde-oliva', 100),
(194, 33, 'XG', 'Verde-oliva', 100),
(195, 34, 'PP', 'Verde-oliva', 100),
(196, 34, 'P', 'Verde-oliva', 100),
(197, 34, 'M', 'Verde-oliva', 100),
(198, 34, 'G', 'Verde-oliva', 100),
(199, 34, 'GG', 'Verde-oliva', 100),
(200, 34, 'XG', 'Verde-oliva', 100),
(201, 35, '2', 'Bege', 30),
(202, 35, '4', 'Bege', 30),
(203, 36, '2', 'Rosa', 40),
(204, 36, '4', 'Rosa', 40),
(205, 36, '6', 'Rosa', 40),
(206, 36, '8', 'Rosa', 40),
(207, 37, '2', 'Azul', 40),
(208, 37, '4', 'Azul', 40),
(209, 37, '6', 'Azul', 40),
(210, 37, '8', 'Azul', 40),
(211, 37, '10', 'Azul', 40),
(212, 38, '37', 'Branco', 29),
(213, 38, '38', 'Branco', 29),
(214, 38, '39', 'Branco', 29),
(215, 38, '40', 'Branco', 29),
(216, 38, '41', 'Branco', 29),
(217, 39, '2', 'Vinho', 50),
(218, 39, '4', 'Vinho', 50),
(219, 39, '6', 'Vinho', 50),
(220, 40, '2', 'Jeans', 40),
(221, 40, '4', 'Jeans', 40),
(222, 40, '6', 'Jeans', 40),
(223, 40, '8', 'Jeans', 40),
(224, 40, '10', 'Jeans', 40),
(225, 41, '2', 'Azul-marinho', 70),
(226, 41, '4', 'Azul-marinho', 70),
(227, 41, '6', 'Azul-marinho', 70),
(228, 41, '8', 'Azul-marinho', 70),
(229, 41, '10', 'Azul-marinho', 70),
(230, 41, '12', 'Azul-marinho', 70),
(231, 42, '4', 'Cinza', 40),
(232, 42, '8', 'Cinza', 40),
(233, 42, '10', 'Cinza', 40),
(234, 42, '12', 'Cinza', 40),
(235, 42, '14', 'Cinza', 40),
(236, 42, '16', 'Cinza', 40),
(237, 43, '8', 'Preto', 30),
(238, 43, '10', 'Preto', 30),
(239, 43, '12', 'Preto', 30),
(240, 43, '14', 'Preto', 30),
(241, 43, '16', 'Preto', 30),
(242, 44, '4', 'Cinza', 39),
(243, 44, '8', 'Cinza', 39),
(244, 44, '10', 'Cinza', 39),
(245, 44, '12', 'Cinza', 39),
(246, 44, '14', 'Cinza', 39),
(247, 44, '16', 'Cinza', 39),
(248, 45, '2', 'Azul-marinho', 20),
(249, 45, '4', 'Azul-marinho', 20),
(250, 45, '8', 'Azul-marinho', 20),
(251, 45, '10', 'Azul-marinho', 20),
(252, 45, '12', 'Azul-marinho', 20),
(253, 45, '14', 'Azul-marinho', 20),
(254, 45, '16', 'Azul-marinho', 20),
(255, 45, '2', 'Branco', 20),
(256, 45, '4', 'Branco', 20),
(257, 45, '8', 'Branco', 20),
(258, 45, '10', 'Branco', 20),
(259, 45, '12', 'Branco', 20),
(260, 45, '14', 'Branco', 20),
(261, 45, '16', 'Branco', 20),
(262, 46, '8', 'Preto', 50),
(263, 46, '10', 'Preto', 50),
(264, 46, '12', 'Preto', 50),
(265, 46, '14', 'Preto', 50),
(266, 46, '16', 'Preto', 50),
(267, 47, '1', 'Creme', 50),
(268, 47, '2', 'Creme', 50),
(269, 48, '2', 'Creme', 50),
(270, 48, '4', 'Creme', 50),
(271, 48, '6', 'Creme', 50),
(272, 48, '8', 'Creme', 50),
(273, 49, '2', 'Rosa', 40),
(274, 49, '4', 'Rosa', 40),
(275, 49, '6', 'Rosa', 40),
(276, 50, '4', 'Azul-claro', 50),
(277, 50, '6', 'Azul-claro', 50),
(278, 50, '8', 'Azul-claro', 50),
(279, 50, '10', 'Azul-claro', 50),
(280, 50, '12', 'Azul-claro', 50),
(281, 51, '37', 'Branco', 50),
(282, 51, '38', 'Branco', 50),
(283, 51, '39', 'Branco', 50),
(284, 51, '40', 'Branco', 50),
(285, 51, '41', 'Branco', 50),
(286, 52, '37', 'Branco', 50),
(287, 52, '38', 'Branco', 50),
(288, 52, '39', 'Branco', 50),
(289, 52, '40', 'Branco', 50),
(290, 52, '41', 'Branco', 50),
(291, 53, '34', 'Creme', 20),
(292, 53, '35', 'Creme', 20),
(293, 53, '36', 'Creme', 20),
(294, 53, '37', 'Creme', 20),
(295, 53, '38', 'Creme', 20),
(296, 53, '39', 'Creme', 20),
(297, 53, '40', 'Creme', 20),
(298, 53, '41', 'Creme', 20),
(299, 54, '33', 'Branco', 60),
(300, 54, '34', 'Branco', 60),
(301, 54, '35', 'Branco', 60),
(302, 54, '36', 'Branco', 60),
(303, 54, '37', 'Branco', 60),
(304, 54, '38', 'Branco', 60),
(305, 54, '39', 'Branco', 60),
(306, 55, '33', 'Rosa', 39),
(307, 55, '34', 'Rosa', 39),
(308, 55, '35', 'Rosa', 39),
(309, 55, '36', 'Rosa', 39),
(310, 55, '37', 'Rosa', 39),
(311, 55, '38', 'Rosa', 39),
(312, 55, '39', 'Rosa', 39),
(313, 56, '33', 'Marrom', 50),
(314, 56, '34', 'Marrom', 50),
(315, 56, '35', 'Marrom', 50),
(316, 56, '36', 'Marrom', 50),
(317, 56, '37', 'Marrom', 50),
(318, 56, '38', 'Marrom', 50),
(319, 56, '39', 'Marrom', 50),
(320, 57, '33', 'Preto', 60),
(321, 57, '34', 'Preto', 60),
(322, 57, '35', 'Preto', 60),
(323, 57, '36', 'Preto', 60),
(324, 57, '37', 'Preto', 60),
(325, 57, '38', 'Preto', 60),
(326, 57, '39', 'Preto', 60),
(327, 58, '37', 'Preto', 60),
(328, 58, '38', 'Preto', 60),
(329, 58, '39', 'Preto', 60),
(330, 58, '40', 'Preto', 60),
(331, 58, '41', 'Preto', 60),
(332, 58, '42', 'Preto', 60),
(333, 58, '43', 'Preto', 60),
(334, 58, '44', 'Preto', 60),
(335, 58, '45', 'Preto', 60),
(336, 59, '35', 'Vinho', 50),
(337, 59, '36', 'Vinho', 50),
(338, 59, '37', 'Vinho', 50),
(339, 59, '38', 'Vinho', 50),
(340, 59, '39', 'Vinho', 50),
(341, 60, '35', 'Marrom', 30),
(342, 60, '36', 'Marrom', 30),
(343, 60, '37', 'Marrom', 30),
(344, 60, '38', 'Marrom', 30),
(345, 60, '39', 'Marrom', 30),
(346, 61, '35', 'Preto', 30),
(347, 61, '36', 'Preto', 30),
(348, 61, '37', 'Preto', 30),
(349, 61, '38', 'Preto', 30),
(350, 61, '39', 'Preto', 30),
(351, 62, '35', 'Preto', 30),
(352, 62, '36', 'Preto', 30),
(353, 62, '37', 'Preto', 30),
(354, 62, '38', 'Preto', 30),
(355, 62, '39', 'Preto', 30),
(356, 63, 'P', 'Creme', 40),
(357, 64, '35', 'Bege', 90),
(358, 64, '36', 'Bege', 90),
(359, 64, '37', 'Bege', 90),
(360, 64, '38', 'Bege', 90),
(361, 64, '39', 'Bege', 90),
(362, 65, '35', 'Bege', 39),
(363, 65, '36', 'Bege', 39),
(364, 65, '37', 'Bege', 39),
(365, 65, '38', 'Bege', 39),
(366, 66, '33', 'Marrom', 25),
(367, 66, '34', 'Marrom', 25),
(368, 66, '35', 'Marrom', 25),
(369, 66, '36', 'Marrom', 25),
(370, 66, '37', 'Marrom', 25),
(371, 66, '38', 'Marrom', 25),
(372, 66, '39', 'Marrom', 25),
(373, 66, '40', 'Marrom', 25),
(374, 66, '41', 'Marrom', 25),
(375, 66, '42', 'Marrom', 25),
(376, 66, '33', 'Preto', 30),
(377, 66, '34', 'Preto', 30),
(378, 66, '35', 'Preto', 30),
(379, 66, '36', 'Preto', 30),
(380, 66, '37', 'Preto', 30),
(381, 66, '38', 'Preto', 30),
(382, 66, '39', 'Preto', 30),
(383, 66, '40', 'Preto', 30),
(384, 66, '41', 'Preto', 30),
(385, 66, '42', 'Preto', 30),
(386, 66, '33', 'Verde-oliva', 15),
(387, 66, '34', 'Verde-oliva', 15),
(388, 66, '35', 'Verde-oliva', 15),
(389, 66, '36', 'Verde-oliva', 15),
(390, 66, '37', 'Verde-oliva', 15),
(391, 66, '38', 'Verde-oliva', 15),
(392, 66, '39', 'Verde-oliva', 15),
(393, 66, '40', 'Verde-oliva', 15),
(394, 66, '41', 'Verde-oliva', 15),
(395, 66, '42', 'Verde-oliva', 15),
(396, 66, '33', 'Verde', 15),
(397, 66, '34', 'Verde', 15),
(398, 66, '35', 'Verde', 15),
(399, 66, '36', 'Verde', 15),
(400, 66, '37', 'Verde', 15),
(401, 66, '38', 'Verde', 15),
(402, 66, '39', 'Verde', 15),
(403, 66, '40', 'Verde', 15),
(404, 66, '41', 'Verde', 15),
(405, 66, '42', 'Verde', 15),
(406, 66, '33', 'Azul-marinho', 25),
(407, 66, '34', 'Azul-marinho', 25),
(408, 66, '35', 'Azul-marinho', 25),
(409, 66, '36', 'Azul-marinho', 25),
(410, 66, '37', 'Azul-marinho', 25),
(411, 66, '38', 'Azul-marinho', 25),
(412, 66, '39', 'Azul-marinho', 25),
(413, 66, '40', 'Azul-marinho', 25),
(414, 66, '41', 'Azul-marinho', 25),
(415, 66, '42', 'Azul-marinho', 25),
(416, 66, '33', 'Cinza', 20),
(417, 66, '34', 'Cinza', 20),
(418, 66, '35', 'Cinza', 20),
(419, 66, '36', 'Cinza', 20),
(420, 66, '37', 'Cinza', 20),
(421, 66, '38', 'Cinza', 20),
(422, 66, '39', 'Cinza', 20),
(423, 67, '34', 'Vinho', 30),
(424, 67, '35', 'Vinho', 30),
(425, 67, '36', 'Vinho', 30),
(426, 67, '37', 'Vinho', 30),
(427, 67, '38', 'Vinho', 30),
(428, 68, 'P', 'Vinho', 150),
(429, 69, 'P', 'LilÃ¡s', 150),
(430, 70, 'P', 'Rosa', 120),
(431, 71, 'P', 'Verde', 139),
(432, 72, 'P', 'Azul', 135),
(433, 73, 'P', 'Verde', 120),
(434, 74, 'P', 'Marrom', 150),
(435, 75, 'P', 'Cinza', 150),
(436, 76, 'P', 'Verde-oliva', 150),
(437, 77, 'P', 'Verde', 150),
(438, 78, 'P', 'Vinho', 150),
(439, 79, 'P', 'Marrom', 100),
(440, 80, 'P', 'Laranja', 150),
(441, 81, 'P', 'Verde', 130),
(442, 82, 'M', 'Marrom', 45),
(443, 83, 'P', 'Marrom', 55),
(444, 83, 'M', 'Marrom', 55),
(445, 84, 'P', 'Creme', 40),
(446, 84, 'P', 'Preto', 60),
(447, 85, 'P', 'Branco', 30),
(448, 86, '8', 'Preto', 40),
(449, 86, '10', 'Preto', 40),
(450, 86, '12', 'Preto', 40),
(451, 86, '14', 'Preto', 40),
(452, 87, '8', 'Bege', 60),
(453, 87, '10', 'Bege', 60),
(454, 87, '12', 'Bege', 60),
(455, 87, '14', 'Bege', 60),
(456, 88, '4', 'Rosa', 50),
(457, 88, '8', 'Rosa', 50),
(458, 88, '10', 'Rosa', 50),
(459, 88, '12', 'Rosa', 50),
(460, 89, '4', 'Bege', 60),
(461, 89, '8', 'Bege', 60),
(462, 89, '10', 'Bege', 60),
(463, 89, '12', 'Bege', 60),
(464, 90, 'M', 'Preto', 30),
(465, 90, 'G', 'Preto', 30),
(466, 90, 'GG', 'Preto', 30),
(467, 91, 'PP', 'Vinho', 50),
(468, 92, 'PP', 'Vinho', 50),
(469, 92, 'P', 'Vinho', 50),
(470, 92, 'M', 'Vinho', 50),
(471, 91, 'P', 'Vinho', 50),
(472, 91, 'M', 'Vinho', 50),
(473, 92, 'G', 'Vinho', 50),
(474, 91, 'G', 'Vinho', 50),
(475, 92, 'GG', 'Vinho', 50),
(476, 91, 'GG', 'Vinho', 50),
(477, 93, 'PP', 'Preto', 49),
(478, 93, 'P', 'Preto', 49),
(479, 93, 'M', 'Preto', 49),
(480, 93, 'G', 'Preto', 49),
(481, 93, 'GG', 'Preto', 49),
(482, 93, 'XG', 'Preto', 49),
(483, 94, 'M', 'Marrom', 30),
(484, 94, 'G', 'Marrom', 30),
(485, 94, 'GG', 'Marrom', 30),
(486, 94, 'XG', 'Marrom', 30),
(487, 95, 'PP', 'Marrom', 38),
(488, 95, 'P', 'Marrom', 38),
(489, 95, 'M', 'Marrom', 38),
(490, 95, 'G', 'Marrom', 38),
(491, 95, 'GG', 'Marrom', 38),
(492, 96, 'P', 'Marrom', 43),
(493, 96, 'M', 'Marrom', 43),
(494, 96, 'G', 'Marrom', 43),
(495, 97, 'PP', 'Marrom', 57),
(496, 97, 'P', 'Marrom', 57),
(497, 97, 'M', 'Marrom', 57),
(498, 97, 'G', 'Marrom', 57),
(499, 98, 'PP', 'Preto', 46),
(500, 98, 'P', 'Preto', 46),
(501, 98, 'M', 'Preto', 46),
(502, 98, 'G', 'Preto', 46),
(503, 99, 'PP', 'Cinza', 61),
(504, 99, 'P', 'Cinza', 61),
(505, 99, 'M', 'Cinza', 61),
(506, 100, 'PP', 'Creme', 50),
(507, 100, 'P', 'Creme', 50),
(508, 100, 'M', 'Creme', 50),
(510, 101, 'PP', 'Branco', 40),
(511, 101, 'P', 'Branco', 40),
(512, 101, 'M', 'Branco', 40),
(513, 101, 'G', 'Branco', 40),
(514, 101, 'GG', 'Branco', 40),
(515, 101, 'XG', 'Branco', 40),
(516, 102, 'PP', 'Marrom', 79),
(517, 102, 'P', 'Marrom', 79),
(518, 102, 'M', 'Marrom', 79),
(519, 102, 'G', 'Marrom', 79),
(520, 103, 'PP', 'Branco', 79),
(521, 103, 'P', 'Branco', 79),
(522, 104, 'PP', 'Cinza', 89),
(523, 104, 'P', 'Cinza', 89),
(524, 104, 'M', 'Cinza', 89),
(525, 104, 'G', 'Cinza', 89),
(526, 105, 'PP', 'Preto', 45),
(527, 105, 'P', 'Preto', 45),
(528, 105, 'M', 'Preto', 45),
(529, 105, 'G', 'Preto', 45),
(530, 105, 'GG', 'Preto', 45),
(531, 105, 'XG', 'Preto', 45),
(532, 106, 'PP', 'Preto', 46),
(533, 106, 'P', 'Preto', 46),
(534, 106, 'M', 'Preto', 46),
(535, 106, 'G', 'Preto', 46),
(536, 107, 'PP', 'Azul-marinho', 55),
(537, 107, 'P', 'Azul-marinho', 55),
(538, 107, 'M', 'Azul-marinho', 55),
(539, 107, 'G', 'Azul-marinho', 55),
(540, 107, 'GG', 'Azul-marinho', 55),
(541, 107, 'XG', 'Azul-marinho', 55),
(542, 108, '2', 'Jeans', 45),
(543, 108, '4', 'Jeans', 45),
(544, 108, '6', 'Jeans', 45),
(545, 109, '34', 'Marrom', 15),
(546, 109, '35', 'Marrom', 15),
(547, 109, '36', 'Marrom', 15),
(548, 109, '37', 'Marrom', 15),
(549, 109, '38', 'Marrom', 15),
(550, 109, '39', 'Marrom', 15),
(551, 110, 'P', 'Marrom', 50),
(552, 110, 'M', 'Marrom', 50),
(553, 110, 'G', 'Marrom', 50),
(554, 110, 'GG', 'Marrom', 50),
(555, 111, 'P', 'Azul', 20),
(556, 111, 'M', 'Azul', 20),
(557, 111, 'G', 'Azul', 20),
(558, 112, 'M', 'Cinza', 45),
(559, 112, 'G', 'Cinza', 45),
(560, 113, '37', 'Preto', 35),
(561, 113, '38', 'Preto', 35),
(562, 113, '39', 'Preto', 35),
(563, 113, '40', 'Preto', 35),
(564, 113, '41', 'Preto', 35),
(565, 114, '2', 'Laranja', 30),
(566, 114, '4', 'Laranja', 30),
(567, 114, '6', 'Laranja', 30),
(568, 114, '8', 'Laranja', 30),
(569, 114, '10', 'Laranja', 30),
(570, 115, '2', 'Bege', 25),
(571, 115, '4', 'Bege', 25),
(572, 115, '6', 'Bege', 25),
(573, 116, '2', 'Bege', 25),
(574, 116, '4', 'Bege', 25),
(575, 116, '6', 'Bege', 25),
(576, 117, '17', 'Bege', 20),
(577, 117, '18', 'Bege', 20),
(578, 117, '19', 'Bege', 20),
(579, 117, '20', 'Bege', 20),
(580, 118, '2', 'Bege', 25),
(581, 118, '4', 'Bege', 25),
(582, 118, '6', 'Bege', 25),
(583, 119, '2', 'Bege', 25),
(584, 119, '4', 'Bege', 25),
(585, 119, '6', 'Bege', 25),
(586, 120, '12', 'Vermelho', 20),
(587, 120, '13', 'Vermelho', 20),
(588, 120, '14', 'Vermelho', 20),
(589, 120, '15', 'Vermelho', 20),
(590, 120, '16', 'Vermelho', 20),
(591, 120, '17', 'Vermelho', 20),
(592, 120, '18', 'Vermelho', 20),
(593, 121, '12', 'Vermelho', 20),
(594, 121, '13', 'Vermelho', 20),
(595, 121, '14', 'Vermelho', 20),
(596, 121, '15', 'Vermelho', 20),
(597, 121, '16', 'Vermelho', 20),
(598, 121, '17', 'Vermelho', 20),
(599, 121, '18', 'Vermelho', 20);

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_venda`
--

CREATE TABLE `tb_venda` (
  `id_venda` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `data_pedido` date NOT NULL,
  `status_venda` varchar(55) NOT NULL,
  `valor_total` double(12,2) NOT NULL,
  `id_endereco` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_venda`
--

INSERT INTO `tb_venda` (`id_venda`, `id_usuario`, `data_pedido`, `status_venda`, `valor_total`, `id_endereco`) VALUES
(1, 1, '2026-11-29', 'Aguardando pagamento', 320.00, 1),
(2, 1, '2026-11-29', 'Aguardando pagamento', 370.00, 1),
(3, 1, '2026-11-29', 'Aguardando pagamento', 640.00, 1),
(4, 1, '2026-11-29', 'Aguardando pagamento', 20.00, 1),
(5, 1, '2026-11-29', 'Aguardando pagamento', 40.00, 1),
(6, 1, '2026-11-29', 'Aguardando pagamento', 40.00, 1);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `tb_carrinho`
--
ALTER TABLE `tb_carrinho`
  ADD PRIMARY KEY (`id_carrinho`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_variacao` (`id_variacao`);

--
-- Índices de tabela `tb_categoria`
--
ALTER TABLE `tb_categoria`
  ADD PRIMARY KEY (`id_categoria`);

--
-- Índices de tabela `tb_endereco`
--
ALTER TABLE `tb_endereco`
  ADD PRIMARY KEY (`id_endereco`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Índices de tabela `tb_forma_pagamento`
--
ALTER TABLE `tb_forma_pagamento`
  ADD PRIMARY KEY (`id_forma_pagamento`);

--
-- Índices de tabela `tb_genero`
--
ALTER TABLE `tb_genero`
  ADD PRIMARY KEY (`id_genero`);

--
-- Índices de tabela `tb_imagem_produto`
--
ALTER TABLE `tb_imagem_produto`
  ADD PRIMARY KEY (`id_imagem`),
  ADD KEY `id_produto` (`id_variacao`);

--
-- Índices de tabela `tb_pagamento`
--
ALTER TABLE `tb_pagamento`
  ADD PRIMARY KEY (`id_pagamento`),
  ADD KEY `id_venda` (`id_venda`),
  ADD KEY `forma_pagamento` (`id_forma_pagamento`);

--
-- Índices de tabela `tb_produto`
--
ALTER TABLE `tb_produto`
  ADD PRIMARY KEY (`id_produto`),
  ADD KEY `id_genero` (`id_genero`),
  ADD KEY `id_categoria` (`id_categoria`);

--
-- Índices de tabela `tb_produto_salvo`
--
ALTER TABLE `tb_produto_salvo`
  ADD PRIMARY KEY (`id_produto_salvo`),
  ADD KEY `id_produto` (`id_produto`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Índices de tabela `tb_produto_venda`
--
ALTER TABLE `tb_produto_venda`
  ADD PRIMARY KEY (`id_produto_venda`),
  ADD KEY `id_venda` (`id_venda`),
  ADD KEY `id_variacao` (`id_variacao`);

--
-- Índices de tabela `tb_usuario`
--
ALTER TABLE `tb_usuario`
  ADD PRIMARY KEY (`id_usuario`);

--
-- Índices de tabela `tb_variacao_produto`
--
ALTER TABLE `tb_variacao_produto`
  ADD PRIMARY KEY (`id_variacao`),
  ADD KEY `id_produto` (`id_produto`);

--
-- Índices de tabela `tb_venda`
--
ALTER TABLE `tb_venda`
  ADD PRIMARY KEY (`id_venda`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `fk_venda_endereco` (`id_endereco`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `tb_carrinho`
--
ALTER TABLE `tb_carrinho`
  MODIFY `id_carrinho` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de tabela `tb_categoria`
--
ALTER TABLE `tb_categoria`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de tabela `tb_endereco`
--
ALTER TABLE `tb_endereco`
  MODIFY `id_endereco` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `tb_forma_pagamento`
--
ALTER TABLE `tb_forma_pagamento`
  MODIFY `id_forma_pagamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `tb_genero`
--
ALTER TABLE `tb_genero`
  MODIFY `id_genero` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `tb_imagem_produto`
--
ALTER TABLE `tb_imagem_produto`
  MODIFY `id_imagem` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=607;

--
-- AUTO_INCREMENT de tabela `tb_pagamento`
--
ALTER TABLE `tb_pagamento`
  MODIFY `id_pagamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de tabela `tb_produto`
--
ALTER TABLE `tb_produto`
  MODIFY `id_produto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=123;

--
-- AUTO_INCREMENT de tabela `tb_produto_salvo`
--
ALTER TABLE `tb_produto_salvo`
  MODIFY `id_produto_salvo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de tabela `tb_produto_venda`
--
ALTER TABLE `tb_produto_venda`
  MODIFY `id_produto_venda` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de tabela `tb_usuario`
--
ALTER TABLE `tb_usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `tb_variacao_produto`
--
ALTER TABLE `tb_variacao_produto`
  MODIFY `id_variacao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=607;

--
-- AUTO_INCREMENT de tabela `tb_venda`
--
ALTER TABLE `tb_venda`
  MODIFY `id_venda` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `tb_carrinho`
--
ALTER TABLE `tb_carrinho`
  ADD CONSTRAINT `tb_carrinho_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuario` (`id_usuario`),
  ADD CONSTRAINT `tb_carrinho_ibfk_2` FOREIGN KEY (`id_variacao`) REFERENCES `tb_variacao_produto` (`id_variacao`);

--
-- Restrições para tabelas `tb_endereco`
--
ALTER TABLE `tb_endereco`
  ADD CONSTRAINT `tb_endereco_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuario` (`id_usuario`);

--
-- Restrições para tabelas `tb_imagem_produto`
--
ALTER TABLE `tb_imagem_produto`
  ADD CONSTRAINT `tb_imagem_produto_ibfk_1` FOREIGN KEY (`id_variacao`) REFERENCES `tb_variacao_produto` (`id_variacao`);

--
-- Restrições para tabelas `tb_pagamento`
--
ALTER TABLE `tb_pagamento`
  ADD CONSTRAINT `tb_pagamento_ibfk_1` FOREIGN KEY (`id_venda`) REFERENCES `tb_venda` (`id_venda`),
  ADD CONSTRAINT `tb_pagamento_ibfk_2` FOREIGN KEY (`id_forma_pagamento`) REFERENCES `tb_forma_pagamento` (`id_forma_pagamento`);

--
-- Restrições para tabelas `tb_produto`
--
ALTER TABLE `tb_produto`
  ADD CONSTRAINT `tb_produto_ibfk_1` FOREIGN KEY (`id_genero`) REFERENCES `tb_genero` (`id_genero`),
  ADD CONSTRAINT `tb_produto_ibfk_2` FOREIGN KEY (`id_categoria`) REFERENCES `tb_categoria` (`id_categoria`);

--
-- Restrições para tabelas `tb_produto_salvo`
--
ALTER TABLE `tb_produto_salvo`
  ADD CONSTRAINT `tb_produto_salvo_ibfk_1` FOREIGN KEY (`id_produto`) REFERENCES `tb_produto` (`id_produto`),
  ADD CONSTRAINT `tb_produto_salvo_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuario` (`id_usuario`);

--
-- Restrições para tabelas `tb_produto_venda`
--
ALTER TABLE `tb_produto_venda`
  ADD CONSTRAINT `tb_produto_venda_ibfk_1` FOREIGN KEY (`id_variacao`) REFERENCES `tb_variacao_produto` (`id_variacao`),
  ADD CONSTRAINT `tb_produto_venda_ibfk_2` FOREIGN KEY (`id_venda`) REFERENCES `tb_venda` (`id_venda`);

--
-- Restrições para tabelas `tb_variacao_produto`
--
ALTER TABLE `tb_variacao_produto`
  ADD CONSTRAINT `tb_variacao_produto_ibfk_1` FOREIGN KEY (`id_produto`) REFERENCES `tb_produto` (`id_produto`);

--
-- Restrições para tabelas `tb_venda`
--
ALTER TABLE `tb_venda`
  ADD CONSTRAINT `tb_venda_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuario` (`id_usuario`),
  ADD CONSTRAINT `tb_venda_ibfk_2` FOREIGN KEY (`id_endereco`) REFERENCES `tb_endereco` (`id_endereco`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
