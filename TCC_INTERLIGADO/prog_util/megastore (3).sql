-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 28/11/2026 às 22:01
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
(94, 94, '6b0b40c767131.jpeg');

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
(1, 'Blusa feminina de tricÃ´', 'Blusa feminina preta em tricÃ´ canelado encorpado, com gola alta dobrada, mangas longas bufantes e punhos ajustados. Possui modelagem moderna e confortÃ¡vel, ideal para compor looks estilosos e quentinhos nos dias mais frios.', 100.00, 8, 2, 1, '2026-11-28', 'Nenhum'),
(2, 'Blusa feminina bordÃ´ em tricÃ´', 'Blusa feminina bordÃ´ em tricÃ´, com gola redonda canelada, mangas curtas amplas com barra dobrada e cintura ajustada com acabamento canelado. Possui modelagem moderna e confortÃ¡vel, ideal para compor looks elegantes no dia a dia.', 40.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(3, 'CalÃ§a jeans feminina wide leg', 'CalÃ§a jeans feminina azul escuro, modelagem ampla estilo wide leg, cintura alta e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos tradicionais, unindo conforto, estilo e um design moderno para compor looks casuais cheios de personalidade.', 100.01, 4, 2, 1, '2026-11-28', 'Nenhum'),
(4, 'Vestido feminino midi azul-marinho', 'Vestido feminino midi azul-marinho, com decote quadrado, alÃ§as largas e modelagem acinturada com saia evasÃª rodada. Possui design clÃ¡ssico e elegante, ideal para compor looks sofisticados.', 120.01, 14, 2, 1, '2026-11-28', 'Nenhum'),
(5, 'Jaqueta feminina couro', 'Jaqueta feminina bordÃ´/marsala em efeito couro (PU), com modelagem ampla, mangas longas bufantes, gola clÃ¡ssica e fechamento frontal por zÃ­per. Possui design moderno e despojado, ideal para compor looks cheios de estilo.', 200.00, 8, 2, 1, '2026-11-28', 'Exclusivo'),
(6, 'Camisa social feminina marrom', 'Camisa social feminina marrom com estampa risca-de-giz, mangas curtas, gola clÃ¡ssica e abotoamento frontal. Possui modelagem acinturada e design elegante, ideal para compor looks sofisticados.', 30.00, 6, 2, 1, '2026-11-28', 'Nenhum'),
(7, 'CalÃ§a feminina off-white estilo wide leg.', 'CalÃ§a feminina off-white em veludo cotelÃª, com cintura alta, modelagem ampla estilo wide leg e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos frontais embutidos, unindo conforto e elegÃ¢ncia para compor looks modernos e sofisticados.', 120.00, 4, 2, 0, '2026-11-28', 'Nenhum'),
(8, 'CalÃ§a jeans feminina estilo wide leg. ', 'CalÃ§a jeans feminina azul claro com lavagem estonada suave, modelagem ampla estilo wide leg, cintura alta e fechamento frontal por botÃ£o e zÃ­per. Possui passantes para cinto e bolsos tradicionais, unindo conforto e versatilidade para compor looks casuais modernos e despojados. ', 120.04, 4, 2, 1, '2026-11-28', 'Nenhum'),
(9, 'Blusinha feminina preta', 'Blusa feminina preta, com decote canoa, sem mangas e modelagem peplum acinturada. Possui design moderno e elegante, ideal para compor looks sofisticados.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(10, 'SuÃ©ter feminino off-white em tricÃ´', 'SuÃ©ter feminino off-white em tricÃ´ com listras horizontais azul-marinho, gola alta com fechamento parcial por zÃ­per (meio zÃ­per) e mangas longas. Possui modelagem confortÃ¡vel e atemporal, ideal para looks elegantes nos dias mais frios. ', 130.00, 8, 2, 1, '2026-11-28', 'Nenhum'),
(11, 'Jaqueta feminina cropped em moletom', 'Jaqueta feminina cropped cinza em moletom, com capuz, fechamento frontal por zÃ­per, mangas longas bufantes e detalhe sobreposto na cintura estilo corselet ajustado. Possui design moderno e diferenciado, ideal para compor looks estilosos e confortÃ¡veis.', 100.00, 8, 2, 1, '2026-11-28', 'Nenhum'),
(12, 'Blusa feminina cinza mescla', 'Blusa feminina cinza mescla, com modelagem ampla, mangas trÃªs quartos, decote assimÃ©trico estilo ombro sÃ³ com alÃ§a fina preta e estampa frontal \"YOUOWY 33\" em azul-marinho. Possui design urbano e despojado, ideal para looks casuais cheios de atitude.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(13, 'Camiseta feminina off-white.', 'Camiseta feminina off-white, com gola redonda, mangas curtas, modelagem ampla e estampa frontal retrÃ´ em preto com carro clÃ¡ssico e frases \"KEEP CLASSIC ALIVE VINTAGE\". Possui design despojado e versÃ¡til, ideal para o dia a dia.', 45.00, 7, 2, 1, '2026-11-28', 'Nenhum'),
(14, 'Vestido feminino midi off-white.', 'Vestido feminino midi off-white, com decote arredondado, alÃ§as finas com amarraÃ§Ã£o em laÃ§os marrons nos ombros e cintura bem marcada com saia rodada pregueada. Possui design romÃ¢ntico e refinado, ideal para ocasiÃµes especiais.', 140.00, 14, 2, 1, '2026-11-28', 'Nenhum'),
(15, 'Saia feminina midi marrom.', 'Saia feminina midi marrom, com cintura alta, detalhe de torÃ§Ã£o (nÃ³) drapeado na frente e caimento fluido. Possui design sofisticado e contemporÃ¢neo, ideal para composiÃ§Ãµes elegantes no dia a dia.', 120.00, 12, 2, 1, '2026-11-28', 'Nenhum'),
(16, 'Blusa feminina estilo polo.', 'Blusa feminina estilo polo, com mangas curtas, gola e decote em V contrastantes na cor azul-marinho e pequeno bordado no peito. Possui design esportivo e casual, ideal para looks confortÃ¡veis e arrumados.', 50.00, 7, 2, 1, '2026-11-28', 'Nenhum');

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
(94, 16, 'XG', 'Marrom', 30);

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
  MODIFY `id_imagem` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

--
-- AUTO_INCREMENT de tabela `tb_pagamento`
--
ALTER TABLE `tb_pagamento`
  MODIFY `id_pagamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `tb_produto`
--
ALTER TABLE `tb_produto`
  MODIFY `id_produto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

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
  MODIFY `id_variacao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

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
