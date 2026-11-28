-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 28/11/2026 às 23:26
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
(194, 194, '6b0b54b205f1c.jpeg');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_pagamento`
--

CREATE TABLE `tb_pagamento` (
  `id_pagamento` int(11) NOT NULL,
  `id_venda` int(11) NOT NULL,
  `id_forma_pagamento` int(11) NOT NULL,
  `status_pagamento` tinyint(1) NOT NULL,
  `data_pagamento` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_pagamento`
--

INSERT INTO `tb_pagamento` (`id_pagamento`, `id_venda`, `id_forma_pagamento`, `status_pagamento`, `data_pagamento`) VALUES
(1, 1, 4, 0, NULL),
(2, 2, 4, 0, NULL),
(3, 3, 1, 0, NULL),
(4, 4, 1, 0, NULL),
(5, 5, 1, 0, NULL),
(6, 1, 1, 0, NULL);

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
(1, 'Blusa de tricÃ´', 'Blusa feminina preta em tricÃ´ canelado encorpado, com gola alta dobrada, mangas longas bufantes e punhos ajustados. Possui modelagem moderna e confortÃ¡vel, ideal para compor looks estilosos e quentinhos nos dias mais frios.', 100.00, 8, 2, 0, '2026-11-28', 'Nenhum'),
(2, 'Blusa', 'Blusa feminina bordÃ´ em tricÃ´, com gola redonda canelada, mangas curtas amplas com barra dobrada e cintura ajustada com acabamento canelado. Possui modelagem moderna e confortÃ¡vel, ideal para compor looks elegantes no dia a dia.', 40.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(3, 'Jeans wide leg', 'CalÃ§a jeans feminina azul escuro, modelagem ampla estilo wide leg, cintura alta e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos tradicionais, unindo conforto, estilo e um design moderno para compor looks casuais cheios de personalidade.', 100.01, 4, 2, 1, '2026-11-28', 'Nenhum'),
(4, 'Vestido azul-marinho', 'Vestido feminino midi azul-marinho, com decote quadrado, alÃ§as largas e modelagem acinturada com saia evasÃª rodada. Possui design clÃ¡ssico e elegante, ideal para compor looks sofisticados.', 120.01, 14, 2, 1, '2026-11-28', 'Nenhum'),
(5, 'Jaqueta de couro', 'Jaqueta feminina bordÃ´/marsala em efeito couro (PU), com modelagem ampla, mangas longas bufantes, gola clÃ¡ssica e fechamento frontal por zÃ­per. Possui design moderno e despojado, ideal para compor looks cheios de estilo.', 200.00, 8, 2, 1, '2026-11-28', 'Exclusivo'),
(6, 'Camisa social marrom', 'Camisa social feminina marrom com estampa risca-de-giz, mangas curtas, gola clÃ¡ssica e abotoamento frontal. Possui modelagem acinturada e design elegante, ideal para compor looks sofisticados.', 30.00, 6, 2, 1, '2026-11-28', 'Nenhum'),
(7, 'CalÃ§a off-white  wide leg.', 'CalÃ§a feminina off-white em veludo cotelÃª, com cintura alta, modelagem ampla estilo wide leg e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos frontais embutidos, unindo conforto e elegÃ¢ncia para compor looks modernos e sofisticados.', 120.00, 4, 2, 0, '2026-11-28', 'Nenhum'),
(8, 'CalÃ§a jeans wide leg.', 'CalÃ§a jeans feminina azul claro com lavagem estonada suave, modelagem ampla estilo wide leg, cintura alta e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos tradicionais, unindo conforto e versatilidade para compor looks casuais modernos e despojados.', 120.04, 4, 2, 1, '2026-11-28', 'Nenhum'),
(9, 'Blusinha preta', 'Blusa feminina preta, com decote canoa, sem mangas e modelagem peplum acinturada. Possui design moderno e elegante, ideal para compor looks sofisticados.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(10, 'SuÃ©ter  off-white de tricÃ´', 'SuÃ©ter feminino off-white em tricÃ´ com listras horizontais azul-marinho, gola alta com fechamento parcial por zÃ­per (meio zÃ­per) e mangas longas. Possui modelagem confortÃ¡vel e atemporal, ideal para looks elegantes nos dias mais frios.', 130.00, 8, 2, 1, '2026-11-28', 'Nenhum'),
(11, 'Jaqueta cropped de moletom', 'Jaqueta feminina cropped cinza em moletom, com capuz, fechamento frontal por zÃ­per, mangas longas bufantes e detalhe sobreposto na cintura estilo corselet ajustado. Possui design moderno e diferenciado, ideal para compor looks estilosos e confortÃ¡veis.', 100.00, 8, 2, 1, '2026-11-28', 'Nenhum'),
(12, 'Blusa cinza mescla', 'Blusa feminina cinza mescla, com modelagem ampla, mangas trÃªs quartos, decote assimÃ©trico estilo ombro sÃ³ com alÃ§a fina preta e estampa frontal \"YOUOWY 33\" em azul-marinho. Possui design urbano e despojado, ideal para looks casuais cheios de atitude.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(13, 'Camiseta off-white.', 'Camiseta feminina off-white, com gola redonda, mangas curtas, modelagem ampla e estampa frontal retrÃ´ em preto com carro clÃ¡ssico e frases \"KEEP CLASSIC ALIVE VINTAGE\". Possui design despojado e versÃ¡til, ideal para o dia a dia.', 45.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(14, 'Vestido midi off-white.', 'Vestido feminino midi off-white, com decote arredondado, alÃ§as finas com amarraÃ§Ã£o em laÃ§os marrons nos ombros e cintura bem marcada com saia rodada pregueada. Possui design romÃ¢ntico e refinado, ideal para ocasiÃµes especiais.', 140.00, 14, 2, 1, '2026-11-28', 'Nenhum'),
(15, 'Saia midi marrom.', 'Saia feminina midi marrom, com cintura alta, detalhe de torÃ§Ã£o (nÃ³) drapeado na frente e caimento fluido. Possui design sofisticado e contemporÃ¢neo, ideal para composiÃ§Ãµes elegantes no dia a dia.', 120.00, 12, 2, 1, '2026-11-28', 'Nenhum'),
(16, 'Blusinha estilo polo.', 'Blusa feminina estilo polo, com mangas curtas, gola e decote em V contrastantes na cor azul-marinho e pequeno bordado no peito. Possui design esportivo e casual, ideal para looks confortÃ¡veis e arrumados.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(17, 'Bermuda Jeans Estonada', 'Bermuda jeans preta com lavagem estonada e efeito vintage, modelagem ampla estilo jorts, cintura alta e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos tradicionais, unindo conforto e estilo urbano para compor looks casuais modernos e despojados.', 50.00, 2, 1, 1, '2026-11-28', 'Nenhum'),
(18, 'Jaqueta de Couro ', 'Jaqueta preta em efeito couro, com modelagem ampla, gola clÃ¡ssica, fechamento frontal por zÃ­per e mangas longas com punhos ajustados. Possui detalhes de recortes pespontados na parte frontal, bolsos laterais discretos e barra reta com leve elÃ¡stico nas laterais, unindo estilo urbano e sofisticaÃ§Ã£o para compor looks modernos e versÃ¡teis.', 300.00, 8, 1, 1, '2026-11-28', 'Exclusivo'),
(19, 'CalÃ§a Jeans Reta', 'CalÃ§a jeans preta com lavagem leve estonada, modelagem reta clÃ¡ssica, cintura mÃ©dia alta e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos tradicionais, unindo conforto, versatilidade e um design atemporal para compor looks casuais modernos e elegantes.', 100.00, 4, 1, 1, '2026-11-28', 'Nenhum'),
(20, 'Camiseta Jersey Raiders', 'Camiseta estilo Jersey de futebol americano do time Las Vegas Raiders na cor preta, com modelagem ampla, mangas curtas com listras cinza, decote em V listrado e estampa frontal do nÃºmero \"60\" em cinza com contorno branco. Possui tecido leve e respirÃ¡vel com detalhes oficiais da NFL e emblema do time no peito, unindo conforto e estilo esportivo urbano para compor looks casuais cheios de atitude.', 60.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(21, 'CalÃ§a Jeans Barrel ', 'CalÃ§a jeans feminina azul claro com lavagem estonada, modelagem ampla estilo barrel (arredondada nas pernas), cintura alta e fechamento frontal por botÃ£o e zÃ­per. Possui recortes estruturados nos joelhos e nas laterais da barra, alÃ©m de passantes para cinto e bolsos tradicionais, unindo conforto e design contemporÃ¢neo para compor looks casuais cheios de estilo e personalidade.', 120.00, 4, 1, 1, '2026-11-28', 'Nenhum'),
(22, 'Camisa Polo Texturizada.', 'Camisa polo em tecido texturizado canelado fino, com modelagem reta e confortÃ¡vel, mangas curtas e gola clÃ¡ssica com abertura em V sem botÃµes (gola resort). Possui acabamento liso na barra e nos punhos, unindo leveza e sofisticaÃ§Ã£o para compor looks casuais modernos e elegantes.', 100.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(23, 'CalÃ§a de Alfaiataria Reta', 'CalÃ§a de alfaiataria, com modelagem reta ampla, cintura mÃ©dia-alta, passantes para cinto e bolsos laterais estilo faca. Possui vinco central estruturado ao longo das pernas e acabamento limpo, unindo elegÃ¢ncia e conforto para compor looks formais ou casuais sofisticados.', 150.00, 4, 1, 0, '2026-11-28', 'Nenhum'),
(24, 'Regata Canelada.', 'Regata preta em malha canelada, com decote arredondado, alÃ§as mÃ©dias e acabamento reforÃ§ado na gola e nas cavas. Possui modelagem ajustada e versÃ¡til, unindo conforto e praticidade para compor looks casuais modernos ou servir como peÃ§a-chave em sobreposiÃ§Ãµes.', 90.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(25, 'Moletom Nike.', 'BlusÃ£o de moletom na cor preta, com gola alta, fechamento frontal parcial por meio zÃ­per, mangas longas com ombros levemente caÃ­dos e acabamento canelado nos punhos e na barra. Possui modelagem ampla e confortÃ¡vel, com pequeno logotipo Nike bordado em branco no peito, unindo estilo esportivo urbano e versatilidade para compor looks casuais modernos nos dias mais frios.', 200.00, 8, 1, 1, '2026-11-28', 'Nenhum'),
(26, 'Camisa Manga Curta', 'Camisa na cor preta em tecido leve com textura discreta, modelagem reta e confortÃ¡vel, mangas curtas e gola aberta. Possui fechamento frontal por botÃµes no mesmo tom e barra reta, unindo leveza, frescor e elegÃ¢ncia para compor looks casuais modernos e versÃ¡teis.', 80.00, 6, 1, 1, '2026-11-28', 'Nenhum'),
(27, 'Jaqueta de Couro.', 'Jaqueta feminina preta em efeito couro  com gola alta estruturada, fechamento frontal assimÃ©trico por botÃµes e mangas longas com detalhes abotoados nos punhos e nos ombros. Possui faixa do mesmo material para amarraÃ§Ã£o na cintura que valoriza a silhueta, unindo elegÃ¢ncia, modernidade e atitude para compor looks sofisticados nos dias mais frios.', 300.00, 8, 2, 1, '2026-11-28', 'Exclusivo'),
(28, 'Jaqueta com ZÃ­per.', 'Jaqueta na cor off-white em tecido estruturado de toque macio, com modelagem ampla, gola clÃ¡ssica, fechamento frontal por zÃ­per metÃ¡lico e mangas longas com ombros levemente caÃ­dos e punhos ajustados. Possui bolsos frontais embutidos e acabamento pespontado limpo na barra, unindo elegÃ¢ncia, conforto e um design atemporal para compor looks modernos e versÃ¡teis.', 150.00, 8, 1, 1, '2026-11-28', 'Nenhum'),
(29, 'CalÃ§a Jeans Estonada.', 'CalÃ§a jeans feminina na cor cinza com lavagem estonada e efeito vintage, modelagem ampla estilo barrel, cintura alta e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos tradicionais, unindo conforto e um corte contemporÃ¢neo para compor looks casuais modernos e cheios de estilo.', 120.00, 4, 1, 1, '2026-11-28', 'Nenhum'),
(30, 'Camisa Oversized.', 'Camisa azul-clara com listras verticais finas em branco, modelagem ampla com ombros caÃ­dos, gola clÃ¡ssica, fechamento frontal por botÃµes e mangas longas com punhos largos estruturados. Possui barra arredondada levemente alongada na parte de trÃ¡s, unindo conforto, leveza e elegÃ¢ncia atemporal para compor looks casuais sofisticados ou de trabalho.', 100.00, 6, 1, 1, '2026-11-28', 'Nenhum'),
(31, 'Camiseta Esportiva.', 'Camiseta branca em malha macia, com modelagem ampla, gola redonda canelada, com faixas pretas aplicadas ao longo dos ombros e braÃ§os. Possui estampa frontal minimalista em preto com a inscriÃ§Ã£o \"BEARDLESS\" e elementos grÃ¡ficos esportivos, unindo conforto, leveza e estÃ©tica streetwear para compor looks casuais modernos e despojados.', 50.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(32, 'Camiseta Esportiva.', 'Camiseta preta em malha encorpada de toque macio, com modelagem ampla e gola redonda canelada. Possui acabamento em vivo branco contornando as cavas e listras brancas duplas aplicadas nas mangas, unindo conforto, minimalismo e estÃ©tica esportiva urbana para compor looks casuais modernos e versÃ¡teis.', 50.00, 7, 1, 1, '2026-11-28', 'Nenhum'),
(33, 'Camisa Polo Texturizada.', 'Camisa polo na cor verde militar em tecido leve com textura canelada discreta, modelagem reta e confortÃ¡vel, mangas curtas e gola aberta estilo camp. Possui fechamento frontal por botÃµes no mesmo tom e barra reta, unindo frescor, versatilidade e sofisticaÃ§Ã£o para compor looks casuais modernos.', 70.00, 6, 1, 1, '2026-11-28', 'Nenhum');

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
(194, 33, 'XG', 'Verde-oliva', 100);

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
  MODIFY `id_carrinho` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `tb_categoria`
--
ALTER TABLE `tb_categoria`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de tabela `tb_endereco`
--
ALTER TABLE `tb_endereco`
  MODIFY `id_endereco` int(11) NOT NULL AUTO_INCREMENT;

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
  MODIFY `id_imagem` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=195;

--
-- AUTO_INCREMENT de tabela `tb_pagamento`
--
ALTER TABLE `tb_pagamento`
  MODIFY `id_pagamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `tb_produto`
--
ALTER TABLE `tb_produto`
  MODIFY `id_produto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT de tabela `tb_produto_salvo`
--
ALTER TABLE `tb_produto_salvo`
  MODIFY `id_produto_salvo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `tb_produto_venda`
--
ALTER TABLE `tb_produto_venda`
  MODIFY `id_produto_venda` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `tb_usuario`
--
ALTER TABLE `tb_usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `tb_variacao_produto`
--
ALTER TABLE `tb_variacao_produto`
  MODIFY `id_variacao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=195;

--
-- AUTO_INCREMENT de tabela `tb_venda`
--
ALTER TABLE `tb_venda`
  MODIFY `id_venda` int(11) NOT NULL AUTO_INCREMENT;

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
-- Restrições para tabelas `tb_produto`
--
ALTER TABLE `tb_produto`
  ADD CONSTRAINT `tb_produto_ibfk_1` FOREIGN KEY (`id_genero`) REFERENCES `tb_genero` (`id_genero`),
  ADD CONSTRAINT `tb_produto_ibfk_2` FOREIGN KEY (`id_categoria`) REFERENCES `tb_categoria` (`id_categoria`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
