<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$paginaAnterior = $_GET['voltar'] ?? 'index.php';
$corInicial = trim($_GET['cor'] ?? '');

// Evita redirecionamentos para endereços externos
if (
    !is_string($paginaAnterior) ||
    !str_starts_with($paginaAnterior, '/') ||
    str_starts_with($paginaAnterior, '//')
) {
    $paginaAnterior = 'index.php';
}
include("../geral/conexao.php");
// Verificar se o produto está salvo
$id_usuario = (int) ($_SESSION['id_usuario'] ?? 0);
$id_produto = isset($_GET['id_produto']) ? (int) $_GET['id_produto'] : 0;

$estaSalvo = false;

if ($id_usuario > 0 && $id_produto > 0) {
    $sqlSalvo = "SELECT id_produto_salvo
                 FROM tb_produto_salvo
                 WHERE id_usuario = ? AND id_produto = ?";

    $stmtSalvo = mysqli_prepare($con, $sqlSalvo);
    mysqli_stmt_bind_param($stmtSalvo, "ii", $id_usuario, $id_produto);
    mysqli_stmt_execute($stmtSalvo);

    $resultadoSalvo = mysqli_stmt_get_result($stmtSalvo);
    $estaSalvo = mysqli_num_rows($resultadoSalvo) > 0;

    mysqli_stmt_close($stmtSalvo);
}

// Adicionar ou remover dos salvos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_salvar'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION['id_usuario'])) {
        echo json_encode([
            'sucesso' => false,
            'login' => false
        ]);
        exit;
    }

    $id_usuario = (int) $_SESSION['id_usuario'];
    $id_produto = (int) ($_POST['id_produto'] ?? 0);

    if ($id_produto <= 0) {
        echo json_encode(['sucesso' => false]);
        exit;
    }

    $sqlVerificar = "SELECT id_produto_salvo
                     FROM tb_produto_salvo
                     WHERE id_usuario = ? AND id_produto = ?";

    $stmtVerificar = mysqli_prepare($con, $sqlVerificar);
    mysqli_stmt_bind_param($stmtVerificar, "ii", $id_usuario, $id_produto);
    mysqli_stmt_execute($stmtVerificar);

    $resultadoVerificar = mysqli_stmt_get_result($stmtVerificar);
    $produtoSalvo = mysqli_fetch_assoc($resultadoVerificar);

    mysqli_stmt_close($stmtVerificar);

    if ($produtoSalvo) {
        $sqlExcluir = "DELETE FROM tb_produto_salvo
                       WHERE id_usuario = ? AND id_produto = ?";

        $stmtExcluir = mysqli_prepare($con, $sqlExcluir);
        mysqli_stmt_bind_param($stmtExcluir, "ii", $id_usuario, $id_produto);
        $sucesso = mysqli_stmt_execute($stmtExcluir);
        mysqli_stmt_close($stmtExcluir);

        echo json_encode([
            'sucesso' => $sucesso,
            'salvo' => false
        ]);
    } else {
        $sqlInserir = "INSERT INTO tb_produto_salvo (id_usuario, id_produto)
                       VALUES (?, ?)";

        $stmtInserir = mysqli_prepare($con, $sqlInserir);
        mysqli_stmt_bind_param($stmtInserir, "ii", $id_usuario, $id_produto);
        $sucesso = mysqli_stmt_execute($stmtInserir);
        mysqli_stmt_close($stmtInserir);

        echo json_encode([
            'sucesso' => $sucesso,
            'salvo' => true
        ]);
    }

    exit;
}
// Adicionar produto ao carrinho
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comprar'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION['id_usuario'])) {
        echo json_encode([
            'sucesso' => false,
            'login' => false
        ]);
        exit;
    }

    $id_usuario = (int) $_SESSION['id_usuario'];
    $id_variacao = (int) ($_POST['id_variacao'] ?? 0);
    $quantidade = (int) ($_POST['quantidade'] ?? 0);

    if ($id_variacao <= 0 || $quantidade <= 0) {
        echo json_encode(['sucesso' => false]);
        exit;
    }

    // Verificar se a variação pertence ao produto e possui estoque
    $sqlEstoque = "SELECT estoque
                   FROM tb_variacao_produto
                   WHERE id_variacao = ? AND id_produto = ?";

    $stmtEstoque = mysqli_prepare($con, $sqlEstoque);
    mysqli_stmt_bind_param($stmtEstoque, "ii", $id_variacao, $id_produto);
    mysqli_stmt_execute($stmtEstoque);

    $resultadoEstoque = mysqli_stmt_get_result($stmtEstoque);
    $variacao = mysqli_fetch_assoc($resultadoEstoque);

    mysqli_stmt_close($stmtEstoque);

    if (!$variacao || $quantidade > (int) $variacao['estoque']) {
        echo json_encode([
            'sucesso' => false,
            'estoque' => false
        ]);
        exit;
    }

    $sqlExistente = "SELECT qtd_carrinho
                     FROM tb_carrinho
                     WHERE id_variacao = ? AND id_usuario = ?
                     LIMIT 1";

    $stmtExistente = mysqli_prepare($con, $sqlExistente);
    mysqli_stmt_bind_param($stmtExistente, "ii", $id_variacao, $id_usuario);
    mysqli_stmt_execute($stmtExistente);

    $resultadoExistente = mysqli_stmt_get_result($stmtExistente);
    $itemExistente = mysqli_fetch_assoc($resultadoExistente);
    mysqli_stmt_close($stmtExistente);

    $quantidadeExistente = $itemExistente ? (int) $itemExistente['qtd_carrinho'] : 0;
    $novaQuantidade = $quantidadeExistente + $quantidade;

    if ($novaQuantidade > (int) $variacao['estoque']) {
        echo json_encode([
            'sucesso' => false,
            'estoque' => false
        ]);
        exit;
    }

    if ($itemExistente) {
        $sqlCarrinho = "UPDATE tb_carrinho
                        SET qtd_carrinho = ?
                        WHERE id_variacao = ? AND id_usuario = ?";
        $stmtCarrinho = mysqli_prepare($con, $sqlCarrinho);
        mysqli_stmt_bind_param($stmtCarrinho, "iii", $novaQuantidade, $id_variacao, $id_usuario);
    } else {
        $sqlCarrinho = "INSERT INTO tb_carrinho
                        (id_variacao, id_usuario, qtd_carrinho)
                        VALUES (?, ?, ?)";
        $stmtCarrinho = mysqli_prepare($con, $sqlCarrinho);
        mysqli_stmt_bind_param($stmtCarrinho, "iii", $id_variacao, $id_usuario, $quantidade);
    }

    $sucesso = mysqli_stmt_execute($stmtCarrinho);
    mysqli_stmt_close($stmtCarrinho);

    if (!$sucesso) {
        echo json_encode(['sucesso' => false]);
        exit;
    }

    // Calcular quantidade total de unidades no carrinho
    $sqlTotal = "SELECT COALESCE(SUM(qtd_carrinho), 0) AS total
                 FROM tb_carrinho
                 WHERE id_usuario = ?";

    $stmtTotal = mysqli_prepare($con, $sqlTotal);
    mysqli_stmt_bind_param($stmtTotal, "i", $id_usuario);
    mysqli_stmt_execute($stmtTotal);

    $resultadoTotal = mysqli_stmt_get_result($stmtTotal);
    $totalCarrinho = mysqli_fetch_assoc($resultadoTotal)['total'];

    mysqli_stmt_close($stmtTotal);

    echo json_encode([
        'sucesso' => true,
        'total' => (int) $totalCarrinho
    ]);

    exit;
}
$id_produto = isset($_GET['id_produto']) ? (int)$_GET['id_produto'] : 0;

$sqlProduto = "SELECT p.*, ct.nome_categoria, gen.nome_genero
               FROM tb_produto p
               LEFT JOIN tb_categoria ct ON ct.id_categoria = p.id_categoria
               LEFT JOIN tb_genero gen ON gen.id_genero = p.id_genero
               WHERE p.id_produto = $id_produto
               LIMIT 1";
$rProduto = mysqli_query($con, $sqlProduto);
$prod = mysqli_fetch_assoc($rProduto);
$isTecido = (int) ($prod['id_categoria'] ?? 0) === 13;

$variacoes = [];
$imagemInicial = '';

$sqlVar = "SELECT vp.id_variacao, vp.cor, vp.tamanho, vp.estoque, ip.caminho_imagem
           FROM tb_variacao_produto vp
           LEFT JOIN tb_imagem_produto ip ON ip.id_variacao = vp.id_variacao
           WHERE vp.id_produto = $id_produto
           ORDER BY vp.id_variacao";

$rVar = mysqli_query($con, $sqlVar);

while ($v = mysqli_fetch_assoc($rVar)) {
    $cor = $v['cor'];
    $tamanho = $v['tamanho'];
    $estoque = (int) $v['estoque'];
    $imagem = $v['caminho_imagem'] ?? '';
    $id_variacao = (int) $v['id_variacao'];

    if (!isset($variacoes[$cor])) {
        $variacoes[$cor] = [
            'imagem' => '',
            'tamanhos' => [],
            'variacao' => null
        ];
    }

    if ($variacoes[$cor]['imagem'] === '' && $imagem !== '') {
        $variacoes[$cor]['imagem'] = $imagem;

        if ($imagemInicial === '') {
            $imagemInicial = $imagem;
        }
    }

    if ($isTecido) {
        $variacoes[$cor]['variacao'] = [
            'estoque' => $estoque,
            'id_variacao' => $id_variacao
        ];
    } else {
        $variacoes[$cor]['tamanhos'][$tamanho] = [
            'estoque' => $estoque,
            'id_variacao' => $id_variacao
        ];
    }
}

$coresDisponiveis = array_keys($variacoes);

if ($imagemInicial === '' && !empty($coresDisponiveis)) {
    $primeiraCor = $coresDisponiveis[0];
    $imagemInicial = $variacoes[$primeiraCor]['imagem'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Card dos produtos</title>
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .color-options,
.size-options {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 12px 0 20px;
}

.color-option,
.size-btn {
    cursor: pointer;
}

.color-option input {
    display: none;
}

.color-option span,
.tamanho-btn {
    display: inline-block;
    padding: 10px 16px;
    border: 1px solid var(--line);
    background: var(--white);
    color: var(--black);
    cursor: pointer;
}

.color-option input:checked + span,
.tamanho-btn.ativo {
    background: var(--black);
    color: var(--white);
    border-color: var(--black);
}

.tamanho-btn.indisponivel {
    opacity: 0.4;
    cursor: not-allowed;
    text-decoration: line-through;
}

#estoque-disponivel {
    display: block;
    margin-top: 8px;
    color: var(--gray);
}
    .product-card__image-wrapper {
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    background: var(--gray-50);
    margin-bottom: 16px;
}
    .product-card__image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.7s var(--ease-silk), opacity 0.5s ease;
}

.product-card:hover .product-card__image {
    transform: scale(1.04);
}
.category-card__image-wrapper {
    position: absolute;
    inset: 0;
    overflow: hidden;
}

.category-card__image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.8s var(--ease-silk), filter 0.8s var(--ease-silk);
    filter: brightness(0.85);
}

.category-card:hover .category-card__image {
    transform: scale(1.05);
    filter: brightness(0.7);
}
    .product-page {
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: start;
    gap: 40px;
    width: 100%;
    max-width: 1150px;
    margin: 50px auto;
    padding: 0 20px;
    box-sizing: border-box;
}

.product-gallery {
    width: 100%;
    display: flex;
    justify-content: center;
}

.product-card__image-wrapper {
    position: relative;
    width: 100%;
    max-width: 520px;
    aspect-ratio: 3 / 4;
    overflow: hidden;
    margin: 0;
}

.product-details {
    width: 100%;
    max-width: 520px;
    margin: 0 auto;
}

.product-details {
    width: 100%;
    max-width: 520px;
    margin: 0 auto;
    transform: translate(30px, 60px);
}

@media (max-width: 960px) {
    .product-details {
        transform: none;
    }
}

@media (max-width: 768px) {
    .product-page {
        grid-template-columns: 1fr;
        gap: 24px;
        margin: 20px auto;
        padding: 0 16px 48px;
    }

    .product-gallery,
    .product-details {
        max-width: 100%;
        transform: none;
    }

    .product-card__image-wrapper {
        max-width: 100%;
    }
}
.product-title-area {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.product-title-area h1 {
    margin: 0;
    color: var(--black);
    font-family: var(--serif);
    font-size: clamp(30px, 3vw, 42px);
    font-weight: 400;
    line-height: 1.2;
}

.salvar-produto {
    position: relative;
    z-index: 5;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 42px;
    height: 42px;
    padding: 8px;
    border: none;
    background: transparent;
    cursor: pointer;
}

.salvar-produto__icon {
    width: 100%;
    height: 100%;
    fill: transparent;
    stroke: currentColor;
    stroke-width: 1.6;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.salvar-produto[data-salvo="1"] .salvar-produto__icon {
    fill: currentColor;
}
.notificacao-carrinho {
    position: fixed;
    top: 25px;
    right: 25px;
    z-index: 9999;
    display: flex;
    align-items: center;
    gap: 14px;
    width: 350px;
    max-width: calc(100% - 40px);
    padding: 18px;
    background: var(--white);
    color: var(--black);
    border: 1px solid var(--line);
    border-left: 4px solid var(--black);
    border-radius: 8px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    opacity: 0;
    visibility: hidden;
    transform: translateX(30px);
    transition: opacity 0.3s ease, transform 0.3s ease, visibility 0.3s;
}

.notificacao-carrinho.ativa {
    opacity: 1;
    visibility: visible;
    transform: translateX(0);
}

.notificacao-icone {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    background: var(--black);
    color: var(--white);
    border-radius: 50%;
    font-size: 18px;
}

.notificacao-conteudo {
    flex: 1;
}

.notificacao-conteudo strong {
    display: block;
    margin-bottom: 5px;
    color: var(--black);
    font-size: 14px;
}

.notificacao-conteudo p {
    margin: 0;
    color: var(--gray);
    font-size: 12px;
    line-height: 1.5;
}

#fechar-notificacao {
    align-self: flex-start;
    padding: 0;
    border: none;
    background: transparent;
    color: var(--gray);
    font-size: 22px;
    cursor: pointer;
}

#fechar-notificacao:hover {
    color: var(--black);
}

/* Seleção de quantidade */
.quantity-section {
    margin: 25px 0;
}

.quantity-section .field-title {
    display: block;
    margin-bottom: 12px;
    color: var(--black);
    font-size: 13px;
    font-weight: 600;
}

.quantity-control {
    display: flex;
    align-items: center;
    width: 150px;
    height: 46px;
    border: 1px solid var(--line);
    border-radius: 5px;
    overflow: hidden;
    background: var(--white);
}

.quantity-control button {
    width: 42px;
    height: 100%;
    border: none;
    background: var(--gray-50);
    color: var(--black);
    font-size: 20px;
    cursor: pointer;
    transition: background 0.2s;
}

.quantity-control button:hover:not(:disabled) {
    background: var(--gray-100);
}

.quantity-control button:disabled {
    color: var(--gray-400);
    cursor: not-allowed;
}

.quantity-control input {
    width: 64px;
    height: 100%;
    padding: 0;
    border: none;
    outline: none;
    background: var(--white);
    color: var(--black);
    text-align: center;
    font-size: 14px;
    font-weight: 500;
    appearance: textfield;
    -moz-appearance: textfield;
}

.quantity-control input::-webkit-inner-spin-button,
.quantity-control input::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.estoque-info {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-top: 11px;
}

.estoque-indicador {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--gray-500);
}

#estoque-disponivel {
    color: var(--gray);
    font-size: 12px;
}

/* Notificações */
.notificacao-carrinho.erro {
    border-left-color: #a33b3b;
}

.notificacao-carrinho.erro .notificacao-icone {
    background: #a33b3b;
}

.notificacao-carrinho.sucesso {
    border-left-color: var(--black);
}

.notificacao-carrinho.sucesso .notificacao-icone {
    background: var(--black);
}
.product-actions {
    display: flex;
    gap: 12px;
    margin-top: 20px;
}

.product-actions button {
    flex: 1;
    min-height: 48px;
    cursor: pointer;
}

.button-buy-now {
    background: var(--white);
    color: var(--black);
    border: 1px solid var(--black);
    transition: 0.3s;
}

.button-buy-now:hover {
    background: var(--black);
    color: var(--white);
}

@media (max-width: 480px) {
    .product-actions {
        flex-direction: column;
    }
}
.modal-login {
    position: fixed;
    inset: 0;
    z-index: 10000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(0, 0, 0, 0.55);
    backdrop-filter: blur(3px);
}

.modal-login.ativa {
    display: flex;
}

.modal-login-conteudo {
    width: 100%;
    max-width: 430px;
    padding: 35px;
    background: var(--white);
    color: var(--black);
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
    animation: aparecerModal 0.25s ease;
}

.modal-login-icone {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    margin: 0 auto 18px;
    border: 1px solid var(--line);
    border-radius: 50%;
    font-size: 25px;
}

.modal-login-conteudo h2 {
    margin-bottom: 12px;
    color: var(--black);
    font-size: 22px;
}

.modal-login-conteudo p {
    color: var(--gray);
    font-size: 14px;
    line-height: 1.7;
}

.modal-login-acoes {
    display: flex;
    gap: 10px;
    margin-top: 25px;
}

.modal-login-acoes button {
    flex: 1;
    min-height: 44px;
    padding: 10px;
    border: 1px solid var(--black);
    background: var(--white);
    color: var(--black);
    cursor: pointer;
    transition: 0.2s;
}

.modal-login-acoes #confirmar-login {
    background: var(--black);
    color: var(--white);
}

.modal-login-acoes button:hover {
    opacity: 0.8;
}

@keyframes aparecerModal {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 480px) {
    .product-title-area h1 {
        font-size: clamp(26px, 7vw, 34px);
    }

    .notificacao-carrinho {
        top: 12px;
        right: 12px;
        left: 12px;
        width: auto;
        max-width: none;
        padding: 14px;
    }

    .modal-login-conteudo {
        padding: 26px 20px;
    }

    .modal-login-acoes {
        flex-direction: column;
    }
}
    </style>
    <link rel="stylesheet" href="../geral/css/footer.css">
      
</head>
<body>
    <div id="notificacao-carrinho" class="notificacao-carrinho">
    <span class="notificacao-icone" id="notificacao-icone">✓</span>

    <div class="notificacao-conteudo">
        <strong id="notificacao-titulo"></strong>
        <p id="notificacao-mensagem"></p>
    </div>

    <button type="button" id="fechar-notificacao" aria-label="Fechar">
        &times;
    </button>
</div>
<div class="modal-login" id="modal-login">
    <div class="modal-login-conteudo">
        <span class="modal-login-icone">!</span>

        <h2>Login necessário</h2>

        <p>
            Para realizar uma compra, você precisa estar logado.
            Por isso, vamos direcionar você para a tela de login,
            onde poderá entrar na sua conta ou realizar um cadastro.
        </p>

        <div class="modal-login-acoes">
            <button type="button" id="cancelar-login">
                Cancelar
            </button>

            <button type="button" id="confirmar-login">
                Entrar ou cadastrar
            </button>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../geral/head_col.php'; ?>

<main class="product-page">
    <section class="product-gallery" aria-label="Imagens do produto">
        <div class="product-card__image-wrapper">
    <img
        id="imagem-produto"
        src="../produtos/uploads/<?= htmlspecialchars($imagemInicial, ENT_QUOTES, 'UTF-8') ?>"
        alt="Imagem do produto"
        class='category-card__image'
    >
</div>
    </section>

    <section class="product-details ">
        
        <span class="eyebrow"><?= htmlspecialchars($prod['nome_categoria'], ENT_QUOTES, 'UTF-8') ?></span>

        <div class="product-title-area">
    <h1><?= htmlspecialchars($prod['nome_produto'], ENT_QUOTES, 'UTF-8') ?></h1>

    <button
        type="button"
        class="salvar-produto"
        id="botao-salvar"
        data-id="<?= (int) $prod['id_produto'] ?>"
        data-salvo="<?= $estaSalvo ? '1' : '0' ?>"
        aria-label="<?= $estaSalvo ? 'Remover dos salvos' : 'Salvar produto' ?>"
    >
        <svg class="salvar-produto__icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M6 3.75A1.75 1.75 0 0 1 7.75 2h8.5A1.75 1.75 0 0 1 18 3.75V22l-6-4-6 4V3.75Z"/>
        </svg>
    </button>
</div>

<p class="product-price">
    R$ <?= number_format((float) $prod['preco'], 2, ',', '.') ?>
</p>

        <p class="product-description">
            <?= htmlspecialchars($prod['descricao_produto'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <form method="POST" action="" id="form-carrinho">
    <div class="color-section">
        <h2 class="field-title">Selecione a cor</h2>

        <div class="color-options">
            <?php foreach ($variacoes as $cor => $dados): ?>
                <label class="color-option">
                    <input
                        type="radio"
                        name="cor"
                        value="<?= htmlspecialchars($cor, ENT_QUOTES, 'UTF-8') ?>"
                        data-img="../produtos/uploads/<?= htmlspecialchars($dados['imagem'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <span><?= htmlspecialchars($cor, ENT_QUOTES, 'UTF-8') ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$isTecido): ?>
    <div class="size-section">
        <h2 class="field-title">Selecione o tamanho</h2>
        <div class="size-options" id="lista-tamanhos"></div>
    </div>
<?php endif; ?>

    <div class="quantity-section" id="area-quantidade" style="display: none;">

    <label class="field-title" for="quantidade">
    <?= $isTecido ? 'Metragem (metros)' : 'Quantidade' ?>
</label>

    <div class="quantity-control">
        <button type="button" id="diminuir-quantidade" aria-label="Diminuir quantidade">
            −
        </button>

        <input
            id="quantidade"
            name="quantidade"
            type="number"
            min="1"
            value="1"
            required
        >

        <button type="button" id="aumentar-quantidade" aria-label="Aumentar quantidade">
            +
        </button>
    </div>

    <div class="estoque-info">
        <span class="estoque-indicador"></span>
        <small id="estoque-disponivel"></small>
    </div>

</div>

    <input type="hidden" name="id_variacao" id="id_variacao">

    <div class="product-actions">
    <button type="submit" class="button button-dark add-to-cart" name="comprar">
        Adicionar ao carrinho
    </button>

    <button type="submit" class="button button-buy-now" name="comprar_agora">
        Comprar agora
    </button>
</div>
</form>
                <?php echo"\n"?>
                <small>
    <a href="<?= htmlspecialchars($paginaAnterior, ENT_QUOTES, 'UTF-8') ?>">
        Continuar comprando
    </a>
</small>
    </section>
</main>
    
  <?php include __DIR__ . '/../geral/footer.php'; ?>

<script>
const variacoes = <?= json_encode($variacoes, JSON_UNESCAPED_UNICODE) ?>;
const isTecido = <?= json_encode($isTecido) ?>;

let corSelecionada = null;
let tamanhoSelecionado = null;

function selecionarCor(el) {
    corSelecionada = el.value;
    tamanhoSelecionado = null;

    document.getElementById("id_variacao").value = "";

    const novaImagem = el.getAttribute("data-img");

    if (novaImagem) {
        document.getElementById("imagem-produto").src = novaImagem;
    }

    if (isTecido) {
        selecionarTecido(corSelecionada);
    } else {
        renderTamanhos(corSelecionada);
    }
}

function renderTamanhos(cor) {
    const container = document.getElementById("lista-tamanhos");
    const areaQuantidade = document.getElementById("area-quantidade");

    areaQuantidade.style.display = "none";
    container.innerHTML = "";

    if (!cor || !variacoes[cor]) {
        return;
    }

    const tamanhos = variacoes[cor].tamanhos;

    for (const [tamanho, dados] of Object.entries(tamanhos)) {
        const disponivel = dados.estoque > 0;
        const botao = document.createElement("button");

        botao.type = "button";
        botao.className = "tamanho-btn";
        botao.textContent = tamanho;

        if (disponivel) {
            botao.classList.add("disponivel");

            botao.addEventListener("click", function() {
                selecionarTamanho(this, dados);
            });
        } else {
            botao.classList.add("indisponivel");
            botao.disabled = true;
        }

        container.appendChild(botao);
    }
}

function selecionarTecido(cor) {
    const dados = variacoes[cor]?.variacao;
    const areaQuantidade = document.getElementById("area-quantidade");

    areaQuantidade.style.display = "none";

    if (!dados) {
        return;
    }

    document.getElementById("id_variacao").value = dados.id_variacao;

    const campoQuantidade = document.getElementById("quantidade");
    const textoEstoque = document.getElementById("estoque-disponivel");

    campoQuantidade.value = 1;
    campoQuantidade.min = 1;
    campoQuantidade.max = dados.estoque;

    textoEstoque.textContent = dados.estoque > 0
        ? dados.estoque + (dados.estoque === 1 ? " metro disponível" : " metros disponíveis")
        : "Sem metragem disponível";

    areaQuantidade.style.display = dados.estoque > 0 ? "block" : "none";

    if (dados.estoque > 0) {
        window.atualizarBotoesQuantidade();
    }
}

function selecionarTamanho(el, dados) {
    document.querySelectorAll(".tamanho-btn").forEach(botao => {
        botao.classList.remove("ativo");
    });

    el.classList.add("ativo");

    tamanhoSelecionado = el.textContent;

    document.getElementById("id_variacao").value = dados.id_variacao;

    const campoQuantidade = document.getElementById("quantidade");
    const areaQuantidade = document.getElementById("area-quantidade");
    const textoEstoque = document.getElementById("estoque-disponivel");

    campoQuantidade.value = 1;
    campoQuantidade.min = 1;
    campoQuantidade.max = dados.estoque;

    textoEstoque.textContent = dados.estoque + (
        dados.estoque === 1 ? " unidade disponível" : " unidades disponíveis"
    );

    areaQuantidade.style.display = "block";

    window.atualizarBotoesQuantidade();
}

document.addEventListener("DOMContentLoaded", function() {
    const formularioCarrinho = document.getElementById("form-carrinho");
    const campoQuantidade = document.getElementById("quantidade");
    const botaoDiminuir = document.getElementById("diminuir-quantidade");
    const botaoAumentar = document.getElementById("aumentar-quantidade");

    function atualizarBotoesQuantidade() {
        const quantidade = parseInt(campoQuantidade.value) || 0;
        const estoque = parseInt(campoQuantidade.max) || 0;

        botaoDiminuir.disabled = quantidade <= 1;
        botaoAumentar.disabled = quantidade >= estoque;
    }

    window.atualizarBotoesQuantidade = atualizarBotoesQuantidade;

    botaoDiminuir.addEventListener("click", function() {
        const quantidade = parseInt(campoQuantidade.value) || 1;

        if (quantidade > 1) {
            campoQuantidade.value = quantidade - 1;
            atualizarBotoesQuantidade();
        }
    });

    botaoAumentar.addEventListener("click", function() {
        const quantidade = parseInt(campoQuantidade.value) || 1;
        const estoque = parseInt(campoQuantidade.max) || 0;

        if (quantidade < estoque) {
            campoQuantidade.value = quantidade + 1;
            atualizarBotoesQuantidade();
        }
    });

    campoQuantidade.addEventListener("input", atualizarBotoesQuantidade);

    // Notificações
    let tempoNotificacao;

    function mostrarNotificacao(titulo, mensagem, tipo = "sucesso") {
        const notificacao = document.getElementById("notificacao-carrinho");
        const icone = document.getElementById("notificacao-icone");

        document.getElementById("notificacao-titulo").textContent = titulo;
        document.getElementById("notificacao-mensagem").textContent = mensagem;

        notificacao.classList.remove("sucesso", "erro", "ativa");
        notificacao.classList.add(tipo);

        icone.textContent = tipo === "sucesso" ? "✓" : "!";

        clearTimeout(tempoNotificacao);

        void notificacao.offsetWidth;

        notificacao.classList.add("ativa");

        tempoNotificacao = setTimeout(() => {
            notificacao.classList.remove("ativa");
        }, 4000);
    }

    document.getElementById("fechar-notificacao").addEventListener("click", function() {
        document.getElementById("notificacao-carrinho").classList.remove("ativa");
        clearTimeout(tempoNotificacao);
    });

    // Seleção de cor
    document.querySelectorAll('input[name="cor"]').forEach(radio => {
        radio.addEventListener("change", function() {
            selecionarCor(this);
        });
    });

    const corInicial = <?= json_encode($corInicial, JSON_UNESCAPED_UNICODE) ?>;

const primeiraCor = document.querySelector(
    'input[name="cor"][value="' + CSS.escape(corInicial) + '"]'
);

const corPadrao = primeiraCor || document.querySelector('input[name="cor"]');

if (corPadrao) {
    corPadrao.checked = true;
    selecionarCor(corPadrao);
}

    // Adicionar ao carrinho
   formularioCarrinho.addEventListener("submit", function(event) {
    event.preventDefault();

    const comprarAgora = event.submitter?.name === "comprar_agora";
    const idVariacao = document.getElementById("id_variacao").value;
    const quantidade = parseInt(campoQuantidade.value);
    const estoque = parseInt(campoQuantidade.max);

    if (!corSelecionada || (!isTecido && !tamanhoSelecionado) || !idVariacao) {
        mostrarNotificacao(
            "Seleção incompleta",
            isTecido
                ? "Selecione uma cor disponível."
                : "Selecione uma cor e um tamanho disponível.",
            "erro"
        );
        return;
    }

    if (isNaN(quantidade) || quantidade < 1 || quantidade > estoque) {
        mostrarNotificacao(
            "Quantidade inválida",
            isTecido
                ? "Informe uma metragem entre 1 e " + estoque + " metros."
                : "Informe uma quantidade entre 1 e " + estoque + " unidades.",
            "erro"
        );
        return;
    }

    const dados = new FormData(formularioCarrinho);
    dados.append("comprar", "1");

    if (comprarAgora) {
        dados.append("comprar_agora", "1");
    }

    fetch(window.location.href, {
        method: "POST",
        body: dados
    })
    .then(response => response.json())
    .then(data => {
        if (data.login === false) {
            if (comprarAgora) {
                document.getElementById("modal-login").classList.add("ativa");
            } else {
                window.location.href = "../auth/Cadastro_mega_store.php?modo=login";
            }
            return;
        }

        if (data.estoque === false) {
            mostrarNotificacao(
                "Estoque insuficiente",
                "A quantidade solicitada não está disponível.",
                "erro"
            );
            return;
        }

        if (!data.sucesso) {
            mostrarNotificacao(
                "Não foi possível adicionar",
                "Ocorreu um problema ao adicionar o produto ao carrinho.",
                "erro"
            );
            return;
        }

        const contadorCarrinho = document.getElementById("cart-count");

        if (contadorCarrinho) {
            contadorCarrinho.textContent = data.total;
        }

        if (comprarAgora) {
    window.location.href =
        "../carrinho/finalizar_compra.php?itens[]=" + encodeURIComponent(idVariacao);
    return;
}

        mostrarNotificacao(
            "Produto adicionado!",
            isTecido
                ? "A metragem escolhida foi adicionada ao carrinho."
                : "Seu produto foi adicionado ao carrinho com sucesso."
        );
    })
    .catch(() => {
        mostrarNotificacao(
            "Erro inesperado",
            "Não foi possível concluir a operação. Tente novamente.",
            "erro"
        );
    });
});

    // Controles do modal de login
    const modalLogin = document.getElementById("modal-login");
    const cancelarLogin = document.getElementById("cancelar-login");
    const confirmarLogin = document.getElementById("confirmar-login");

    cancelarLogin.addEventListener("click", function() {
        modalLogin.classList.remove("ativa");
    });

    confirmarLogin.addEventListener("click", function() {
        window.location.href = "../auth/Cadastro_mega_store.php?modo=login";
    });

});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const botao = document.getElementById('botao-salvar');

    if (!botao) return;

    botao.addEventListener('click', function () {
        const idProduto = botao.dataset.id;
        const dados = new FormData();
        dados.append('acao_salvar', '1');
        dados.append('id_produto', idProduto);

        fetch(window.location.href, {
            method: 'POST',
            body: dados
        })
        .then(response => response.json())
        .then(data => {
            if (data.login === false) {
                window.location.href = '../auth/Cadastro_mega_store.php?modo=login';
                return;
            }

            if (!data.sucesso) {
                alert('Não foi possível atualizar os produtos salvos.');
                return;
            }

            botao.dataset.salvo = data.salvo ? '1' : '0';

            botao.setAttribute(
                'aria-label',
                data.salvo ? 'Remover dos salvos' : 'Salvar produto'
            );
        })
        .catch(() => {
            alert('Ocorreu um erro ao atualizar os produtos salvos.');
        });
    });
});
</script>
</body>
</html>