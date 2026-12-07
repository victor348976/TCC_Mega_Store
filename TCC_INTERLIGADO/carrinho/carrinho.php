<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../geral/conexao.php';

$erro = '';
$logado = !empty($_SESSION['id_usuario']);
$id_usuario = $logado ? (int)$_SESSION['id_usuario'] : 0;

function corDoProdutoParaHex($nomeCor) {
    $nome = mb_strtolower(trim((string)$nomeCor), 'UTF-8');
    $nome = strtr($nome, [
        'á'=>'a', 'à'=>'a', 'â'=>'a', 'ã'=>'a', 'ä'=>'a',
        'é'=>'e', 'è'=>'e', 'ê'=>'e', 'ë'=>'e',
        'í'=>'i', 'ì'=>'i', 'î'=>'i', 'ï'=>'i',
        'ó'=>'o', 'ò'=>'o', 'ô'=>'o', 'õ'=>'o', 'ö'=>'o',
        'ú'=>'u', 'ù'=>'u', 'û'=>'u', 'ü'=>'u',
        'ç'=>'c'
    ]);
    $nome = str_replace(['-', '_'], ' ', $nome);
    $nome = preg_replace('/\s+/', ' ', $nome);

    $cores = [
        'preto' => '#111111', 'branco' => '#ffffff', 'cinza' => '#808080',
        'vermelho' => '#dc3545', 'vinho' => '#722f37', 'rosa' => '#ec4899',
        'laranja' => '#f97316', 'amarelo' => '#facc15', 'bege' => '#d6c7a1',
        'creme' => '#f5e6c8', 'marrom' => '#8b5a2b', 'marrom claro' => '#b68d65',
        'jeans' => '#6f8faf', 'jeans escuro' => '#2f4f6f',
        'verde' => '#22c55e', 'verde claro' => '#86efac', 'verde escuro' => '#166534',
        'verde oliva' => '#808000',
        'azul' => '#2563eb', 'azul claro' => '#60a5fa', 'azul escuro' => '#1e3a8a',
        'azul marinho' => '#001f3f',
        'celeste' => '#38bdf8', 'turquesa' => '#14b8a6',
        'roxo' => '#7c3aed', 'lilas' => '#c4b5fd', 'lila' => '#c4b5fd',
        'dourado' => '#d4af37', 'prata' => '#c0c0c0', 'estampado' => 'transparent'
    ];

    if ($nome === 'lilÃ¡s' || $nome === 'lilas') {
        return '#c4b5fd';
    }

    return $cores[$nome] ?? '#cccccc';
}

// PROCESSAMENTO DAS QUANTIDADES E DA COMPRA
if ($logado && (isset($_POST['atualizar']) || isset($_POST['comprar']))) {

    $quantidades = $_POST['quantidade'] ?? [];
    $selecionados = $_POST['selecionados'] ?? [];

    if (isset($_POST['comprar']) && empty($selecionados)) {
        $erro = "Selecione pelo menos um produto para comprar.";
    } else {

        mysqli_begin_transaction($con);

        try {

            foreach ($quantidades as $id_variacao => $nova_quantidade) {

                $id_variacao = (int)$id_variacao;
                $nova_quantidade = (int)$nova_quantidade;

                if ($id_variacao <= 0 || $nova_quantidade <= 0) {
                    throw new Exception("Quantidade ou variação inválida.");
                }

                $sqlAtual = "SELECT qtd_carrinho
                             FROM tb_carrinho
                             WHERE id_variacao = $id_variacao
                             AND id_usuario = $id_usuario
                             LIMIT 1";

                $rAtual = mysqli_query($con, $sqlAtual);

                if (!$rAtual || mysqli_num_rows($rAtual) == 0) {
                    throw new Exception("Produto não encontrado no carrinho.");
                }

                $atual = mysqli_fetch_assoc($rAtual);
                $quantidade_atual = (int)$atual['qtd_carrinho'];

                $diferenca = $nova_quantidade - $quantidade_atual;

                if ($diferenca > 0) {

                    $sqlEstoque = "UPDATE tb_variacao_produto
                                   SET estoque = estoque - $diferenca
                                   WHERE id_variacao = $id_variacao
                                   AND estoque >= $diferenca";

                    $rEstoque = mysqli_query($con, $sqlEstoque);

                    if (!$rEstoque || mysqli_affected_rows($con) == 0) {
                        throw new Exception("Estoque insuficiente para aumentar a quantidade.");
                    }

                } elseif ($diferenca < 0) {

                    $devolver = abs($diferenca);

                    $sqlEstoque = "UPDATE tb_variacao_produto
                                   SET estoque = estoque + $devolver
                                   WHERE id_variacao = $id_variacao";

                    if (!mysqli_query($con, $sqlEstoque)) {
                        throw new Exception(mysqli_error($con));
                    }
                }

                $sqlUpdate = "UPDATE tb_carrinho
                              SET qtd_carrinho = $nova_quantidade
                              WHERE id_variacao = $id_variacao
                              AND id_usuario = $id_usuario";

                if (!mysqli_query($con, $sqlUpdate)) {
                    throw new Exception(mysqli_error($con));
                }
            }

            mysqli_commit($con);

            if (isset($_POST['comprar'])) {

                $selecionados = array_map('intval', $selecionados);
                $selecionados = array_filter($selecionados);

                $itens = http_build_query([
                    'itens' => array_values($selecionados)
                ]);

                header("Location: finalizar_compra.php?$itens");
                exit;
            }

            header("Location: " . $_SERVER['PHP_SELF']);
            exit;

        } catch (Exception $e) {

            mysqli_rollback($con);
            $erro = $e->getMessage();
        }
    }
}

// REMOVER PRODUTO DO CARRINHO
if ($logado && isset($_POST['remover'])) {

    $id_variacao = (int)$_POST['remover'];

    if ($id_variacao > 0) {
        mysqli_begin_transaction($con);

        try {
            $sqlItem = "SELECT qtd_carrinho
                         FROM tb_carrinho
                         WHERE id_variacao = ?
                           AND id_usuario = ?
                         LIMIT 1";
            $stmtItem = mysqli_prepare($con, $sqlItem);
            mysqli_stmt_bind_param($stmtItem, "ii", $id_variacao, $id_usuario);
            mysqli_stmt_execute($stmtItem);
            $resultadoItem = mysqli_stmt_get_result($stmtItem);
            $item = mysqli_fetch_assoc($resultadoItem);
            mysqli_stmt_close($stmtItem);

            if (!$item) {
                throw new Exception("Produto não encontrado no carrinho.");
            }

            $quantidade = (int)$item['qtd_carrinho'];

            $sqlEstoque = "UPDATE tb_variacao_produto
                           SET estoque = estoque + ?
                           WHERE id_variacao = ?";
            $stmtEstoque = mysqli_prepare($con, $sqlEstoque);
            mysqli_stmt_bind_param($stmtEstoque, "ii", $quantidade, $id_variacao);

            if (!mysqli_stmt_execute($stmtEstoque)) {
                mysqli_stmt_close($stmtEstoque);
                throw new Exception("Não foi possível devolver o produto ao estoque.");
            }
            mysqli_stmt_close($stmtEstoque);

            $sqlExcluir = "DELETE FROM tb_carrinho
                           WHERE id_variacao = ?
                             AND id_usuario = ?";
            $stmtExcluir = mysqli_prepare($con, $sqlExcluir);
            mysqli_stmt_bind_param($stmtExcluir, "ii", $id_variacao, $id_usuario);

            if (!mysqli_stmt_execute($stmtExcluir)) {
                mysqli_stmt_close($stmtExcluir);
                throw new Exception("Não foi possível remover o produto do carrinho.");
            }
            mysqli_stmt_close($stmtExcluir);

            mysqli_commit($con);

        } catch (Exception $e) {
            mysqli_rollback($con);
            $erro = $e->getMessage();
        }
    }

    if ($erro === '') {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// BUSCA OS PRODUTOS DO CARRINHO
$produtos = [];

if ($logado) {

$sql = "SELECT
            p.id_produto,
            p.id_categoria,
            p.nome_produto,
            p.preco,
            ct.nome_categoria,
            gen.nome_genero,
            vp.id_variacao,
            vp.cor,
            vp.tamanho,
            vp.estoque,
            c.qtd_carrinho,
            (
                SELECT ip.caminho_imagem
                FROM tb_imagem_produto ip
                WHERE ip.id_variacao = vp.id_variacao
                LIMIT 1
            ) AS imagem_variacao
        FROM tb_carrinho c
        INNER JOIN tb_variacao_produto vp
            ON vp.id_variacao = c.id_variacao
        INNER JOIN tb_produto p
            ON p.id_produto = vp.id_produto
        LEFT JOIN tb_categoria ct
            ON ct.id_categoria = p.id_categoria
        LEFT JOIN tb_genero gen
            ON gen.id_genero = p.id_genero
        WHERE c.id_usuario = $id_usuario";

$resultado = mysqli_query($con, $sql);

if (!$resultado) {
    die("Erro na consulta: " . mysqli_error($con));
}

$produtos = [];

while ($x = mysqli_fetch_assoc($resultado)) {
    $produtos[] = $x;
}

}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Seu carrinho | Mega Store</title>
    <link rel="stylesheet" href="carrinho.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
    <script defer src="js/produtos.js"></script>
    <script defer src="js/script.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        .cart-container {
            max-width: 1250px;
            margin: auto;
            padding: 48px 24px;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.7fr) minmax(280px, 0.8fr);
            gap: 32px;
            align-items: start;
            margin-top: 35px;
        }

        .cart-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .cart-card {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 16px;
            border: 1px solid var(--line);
            background: var(--white);
            position: relative;
        }

        .cart-card__image {
            width: 115px;
            height: 145px;
            object-fit: cover;
            flex-shrink: 0;
            background: var(--soft);
        }

        .cart-card__info {
            flex: 1;
            min-width: 0;
        }

        .cart-card__name {
            font-size: 17px;
            margin: 0 0 8px;
        }

        .cart-card__details {
            color: var(--gray);
            font-size: 13px;
            line-height: 1.8;
        }

        .cart-card__price {
            font-weight: 600;
            margin-top: 10px;
        }

        .cart-card__quantity {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 12px;
        }

        .cart-card__quantity input {
            width: 65px;
            padding: 8px;
            border: 1px solid var(--line);
            background: var(--white);
            color: var(--black);
        }

        .cart-card__select {
            width: 19px;
            height: 19px;
            cursor: pointer;
            flex-shrink: 0;
        }

        .cart-summary {
            border: 1px solid var(--line);
            padding: 25px;
            background: var(--paper);
            position: sticky;
            top: 25px;
        }

        .cart-summary h2 {
            font-size: 20px;
            margin: 0 0 25px;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 15px 0;
            font-size: 14px;
        }

        .summary-total {
            border-top: 1px solid var(--line);
            padding-top: 18px;
            margin-top: 20px;
            font-size: 18px;
            font-weight: 600;
        }

        .cart-button {
            display: block;
            width: 100%;
            padding: 14px;
            margin-top: 15px;
            border: 1px solid var(--black);
            background: var(--black);
            color: var(--white);
            cursor: pointer;
            text-align: center;
            font-size: 13px;
            text-decoration: none;
        }

        .cart-button--outline {
            background: transparent;
            color: var(--black);
        }

        .cart-button:hover {
            opacity: .8;
        }

        .cart-select-all {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .cart-error {
            padding: 12px;
            margin: 20px 0;
            background: var(--error-bg);
            color: var(--error-color);
        }

        .cart-empty:not(.cart-empty--logged) {
    max-width: 850px;
    margin: 55px auto;
    padding: 75px 45px;
    text-align: center;
    border: 1px solid var(--line);
    background: var(--white);
}

.cart-empty:not(.cart-empty--logged) .eyebrow {
    display: block;
    margin-bottom: 22px;
    font-size: 12px;
    letter-spacing: 4px;
    color: var(--gray);
}

.cart-empty:not(.cart-empty--logged) h2 {
    font-family: var(--serif);
    font-size: clamp(27px, 3vw, 36px);
    font-weight: 500;
    margin-bottom: 20px;
    color: var(--black);
}

.cart-empty:not(.cart-empty--logged) p {
    max-width: 560px;
    margin: 0 auto 30px;
    font-size: 15px;
    line-height: 1.9;
    color: var(--gray);
}

.cart-login-button {
    display: inline-block;
    width: auto;
    min-width: 215px;
    padding: 15px 28px;
    margin: 8px 7px;
    font-size: 13px;
    letter-spacing: 1px;
}

.cart-remove-modal {
            width: min(420px, calc(100% - 32px));
            padding: 0;
            border: 0;
            border-radius: 2px;
            box-shadow: 0 24px 70px rgba(0, 0, 0, 0.22);
            background: var(--white);
            color: var(--black);
        }

        .cart-remove-modal::backdrop {
            background: rgba(0, 0, 0, 0.48);
            backdrop-filter: blur(3px);
        }

        .cart-remove-modal__content {
            padding: 38px 36px 30px;
            text-align: center;
        }

        .cart-remove-modal__icon {
            width: 52px;
            height: 52px;
            margin: 0 auto 18px;
            display: grid;
            place-items: center;
            border: 1px solid var(--line);
            border-radius: 50%;
        }

        .cart-remove-modal__title {
            margin: 0 0 10px;
            font-family: var(--serif);
            font-size: 27px;
            font-weight: 500;
        }

        .cart-remove-modal__text {
            margin: 0;
            color: var(--gray);
            font-size: 14px;
            line-height: 1.7;
        }

        .cart-remove-modal__actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 28px;
        }

        .cart-remove-modal__actions button {
            min-height: 46px;
            border: 1px solid var(--black);
            background: var(--white);
            color: var(--black);
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        .cart-remove-modal__actions .cart-remove-modal__confirm {
            background: var(--black);
            color: var(--white);
        }

        @media (max-width: 480px) {
            .cart-remove-modal__content {
                padding: 32px 22px 24px;
            }

            .cart-remove-modal__actions {
                grid-template-columns: 1fr;
            }
        }

@media (max-width: 600px) {
    .cart-empty:not(.cart-empty--logged) {
        margin: 30px auto;
        padding: 50px 22px;
    }

    .cart-empty:not(.cart-empty--logged) h2 {
        font-size: 26px;
    }

    .cart-empty:not(.cart-empty--logged) p {
        font-size: 14px;
    }

    .cart-login-button {
        display: block;
        width: 100%;
        margin: 12px auto;
    }
}

        .cart-color {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .cart-color__icon {
            width: 14px;
            height: 14px;
            flex: 0 0 14px;
            border: 1px solid rgba(0, 0, 0, 0.18);
            border-radius: 50%;
            box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.8);
        }

        .cart-card__name {
            padding-right: 36px;
        }

        .cart-card__remove {
            position: absolute;
            top: 14px;
            right: 14px;
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
        }

        @media (max-width: 860px) {
            .cart-layout {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .cart-summary {
                position: static;
            }
        }

        @media (max-width: 560px) {
            .cart-container {
                padding: 28px 16px;
            }

            .cart-card {
                flex-wrap: wrap;
                align-items: flex-start;
                gap: 14px;
                padding: 14px;
            }

            .cart-card__select {
                margin-top: 4px;
            }

            .cart-card__image {
                width: 84px;
                height: 108px;
            }

            .cart-card__info {
                flex: 1 1 160px;
            }

            .cart-card__quantity {
                flex-wrap: wrap;
                gap: 8px;
            }

            .cart-summary {
                padding: 20px 16px;
            }
        }
    </style>
    <link rel="stylesheet" href="../geral/css/footer.css">
</head>

<body data-page="carrinho">

<?php include ('../geral/head.php'); ?>
<br><br>
<main class="cart-container<?= $logado ? ' cart-container--logged' : '' ?>">
    <?php if (!$logado): ?>

    <section class="cart-empty">
        <span class="eyebrow">MEGA STORE</span>

        <h2>Sua próxima escolha começa aqui.</h2>

        <p>
            Para acessar seu carrinho e finalizar suas compras,
            entre em sua conta ou crie seu cadastro.
        </p>

        <a href="../auth/Cadastro_mega_store.php?modo=login"
   class="cart-button cart-login-button">
    Entrar na minha conta
</a>

<a href="../auth/Cadastro_mega_store.php"
   class="cart-button cart-button--outline cart-login-button">
    Criar minha conta
</a>
    </section>

<?php else: ?>
    <header class="cart-heading">
        <span class="eyebrow">Sua seleção</span>
        <h1>Seu carrinho</h1>
        <p>Confira suas peças antes de finalizar a compra.</p>
    </header>

    <?php if ($erro != ''): ?>
        <div class="cart-error">
            <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (count($produtos) > 0): ?>

    <form method="POST" id="cartForm">

        <div class="cart-layout">

            <!-- LISTA DE PRODUTOS -->
            <section>

                <label class="cart-select-all">
                    <input type="checkbox" id="selecionarTodos" checked>
                    Selecionar todos os produtos
                </label>

                <div class="cart-list">

                    <?php foreach ($produtos as $x):

                        $idVariacao = (int)$x['id_variacao'];
                        $preco = (float)$x['preco'];
                        $quantidade = (int)$x['qtd_carrinho'];
                        $subtotal = $preco * $quantidade;

                        $imagem = !empty($x['imagem_variacao'])
                            ? "../produtos/uploads/" . $x['imagem_variacao']
                            : "";

                    ?>

                    <article class="cart-card">

                        <input
                            type="checkbox"
                            class="cart-card__select selecionar-produto"
                            name="selecionados[]"
                            value="<?= $idVariacao ?>"
                            checked
                            aria-label="Selecionar <?= htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <?php if ($imagem != ''): ?>
                            <img
                                src="<?= htmlspecialchars($imagem, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8') ?>"
                                class="cart-card__image"
                            >
                        <?php else: ?>
                            <div class="cart-card__image"></div>
                        <?php endif; ?>

                        <div class="cart-card__info">

    <?php $isTecido = (int)$x['id_categoria'] === 13; ?>

    <h3 class="cart-card__name">
        <?= htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8') ?>
    </h3>

    <button
        type="button"
        class="cart-card__remove"
        data-remove-id="<?= $idVariacao ?>"
        data-product-name="<?= htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8') ?>"
        aria-label="Remover <?= htmlspecialchars($x['nome_produto'], ENT_QUOTES, 'UTF-8') ?> do carrinho"
        title="Remover do carrinho"
    >
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 6h18"></path>
            <path d="M8 6V4h8v2"></path>
            <path d="M19 6l-1 14H6L5 6"></path>
            <path d="M10 11v5"></path>
            <path d="M14 11v5"></path>
        </svg>
    </button>

    <div class="cart-card__details">
        Categoria: <?= htmlspecialchars($x['nome_categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?><br>
        
        Cor:
        <span class="cart-color">
            <?= htmlspecialchars($x['cor'], ENT_QUOTES, 'UTF-8') ?>
            <span class="cart-color__icon" style="background: <?= corDoProdutoParaHex($x['cor']) ?>;"></span>
        </span><br>

        <?php if (!$isTecido): ?>
            Tamanho: <?= htmlspecialchars($x['tamanho'], ENT_QUOTES, 'UTF-8') ?>
        <?php endif; ?>
    </div>

    <p class="cart-card__price">
        R$ <?= number_format($preco, 2, ',', '.') ?>
        <?= $isTecido ? '/ metro' : '' ?>
    </p>

    <div class="cart-card__quantity">
        <label for="qtd<?= $idVariacao ?>">
            <?= $isTecido ? 'Metragem (metros):' : 'Quantidade:' ?>
        </label>

        <input
            type="number"
            id="qtd<?= $idVariacao ?>"
            name="quantidade[<?= $idVariacao ?>]"
            class="quantidade-produto"
            min="1"
            value="<?= $quantidade ?>"
        >
    </div>

    <p>
        Subtotal:
        <strong class="subtotal-produto"
            data-preco="<?= $preco ?>"
        >
            R$ <?= number_format($subtotal, 2, ',', '.') ?>
        </strong>
    </p>

</div>
                    </article>

                    <?php endforeach; ?>

                </div>

                <button
                    type="button"
                    class="cart-button cart-button--outline"
                    onclick="window.location.href='../mega-store/index.php'"
                >
                    Continuar comprando
                </button>

            </section>

            <!-- RESUMO DA COMPRA -->
            <aside class="cart-summary">

                <h2>Resumo do pedido</h2>

                <div class="summary-line">
                    <span>Produtos selecionados</span>
                    <strong id="totalItens">0</strong>
                </div>

                <div class="summary-line">
                    <span>Subtotal</span>
                    <strong id="subtotalGeral">R$ 0,00</strong>
                </div>

                <div class="summary-line summary-total">
                    <span>Total</span>
                    <strong id="totalGeral">R$ 0,00</strong>
                </div>

                <button
                    type="submit"
                    name="comprar"
                    class="cart-button"
                >
                    Fazer compra
                </button>

            </aside>

        </div>

    </form>

    <?php else: ?>

        <div class="cart-empty cart-empty--logged">
            <div>
                <span class="eyebrow">Carrinho vazio</span>
                <h2>Seu carrinho está vazio</h2>
                <p>Explore as coleções e encontre sua próxima peça favorita.</p>
                <a href="../mega-store/index.php#destaques" class="button button-dark">Ver coleção</a>
            </div>
        </div>

    <?php endif; ?>
<?php endif; ?>
</main>

<?php include __DIR__ . '/../geral/footer.php'; ?>

<script>
const selecionarTodos = document.getElementById('selecionarTodos');
const seletores = document.querySelectorAll('.selecionar-produto');
const quantidades = document.querySelectorAll('.quantidade-produto');

function formatarMoeda(valor) {
    return valor.toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    });
}

function atualizarResumo() {

    let total = 0;
    let quantidadeItens = 0;

    document.querySelectorAll('.cart-card').forEach(card => {

        const checkbox = card.querySelector('.selecionar-produto');
        const campoQuantidade = card.querySelector('.quantidade-produto');
        const subtotalElemento = card.querySelector('.subtotal-produto');

        const preco = parseFloat(subtotalElemento.dataset.preco);
        const quantidade = Math.max(1, parseInt(campoQuantidade.value) || 1);
        const subtotal = preco * quantidade;

        subtotalElemento.textContent = formatarMoeda(subtotal);

        if (checkbox.checked) {
            total += subtotal;
            quantidadeItens += quantidade;
        }
    });

    document.getElementById('totalItens').textContent = quantidadeItens;
    document.getElementById('subtotalGeral').textContent = formatarMoeda(total);
    document.getElementById('totalGeral').textContent = formatarMoeda(total);

    selecionarTodos.checked =
        seletores.length > 0 &&
        [...seletores].every(c => c.checked);

    selecionarTodos.indeterminate =
        [...seletores].some(c => c.checked) &&
        ![...seletores].every(c => c.checked);
}

selecionarTodos?.addEventListener('change', function() {
    seletores.forEach(c => {
        c.checked = this.checked;
    });

    atualizarResumo();
});

seletores.forEach(c => {
    c.addEventListener('change', atualizarResumo);
});

quantidades.forEach(c => {
    c.addEventListener('input', atualizarResumo);
});

atualizarResumo();
</script>

<!-- Modal de Remoção -->
<dialog class="cart-remove-modal" id="cartRemoveModal">
    <div class="cart-remove-modal__content">
        <div class="cart-remove-modal__icon" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 6h18"></path>
                <path d="M8 6V4h8v2"></path>
                <path d="M19 6l-1 14H6L5 6"></path>
                <path d="M10 11v5"></path>
                <path d="M14 11v5"></path>
            </svg>
        </div>
        <h2 class="cart-remove-modal__title">Remover produto?</h2>
        <p class="cart-remove-modal__text" id="cartRemoveMessage">
            Deseja remover este item do seu carrinho?
        </p>
        <div class="cart-remove-modal__actions">
            <button type="button" id="cartRemoveCancel">Manter item</button>
            <button type="button" class="cart-remove-modal__confirm" id="cartRemoveConfirm">Remover</button>
        </div>
    </div>
</dialog>

<form method="POST" id="cartRemoveForm">
    <input type="hidden" name="remover" id="cartRemoveInput">
</form>

<script>
document.querySelectorAll('.cart-card__remove').forEach(button => {
    button.addEventListener('click', function() {
        const id = this.dataset.removeId;
        const nomeProduto = this.dataset.productName;

        const modal = document.getElementById('cartRemoveModal');
        const confirmButton = document.getElementById('cartRemoveConfirm');
        const cancelButton = document.getElementById('cartRemoveCancel');
        const messageElement = document.getElementById('cartRemoveMessage');

        messageElement.textContent = `Deseja remover "${nomeProduto}" do seu carrinho?`;

        modal.showModal();

        confirmButton.onclick = function() {
            document.getElementById('cartRemoveInput').value = id;
            document.getElementById('cartRemoveForm').submit();
        };

        cancelButton.onclick = function() {
            modal.close();
        };
    });
});

document.addEventListener('click', function(event) {
    const modal = document.getElementById('cartRemoveModal');

    if (event.target === modal) {
        modal.close();
    }
});
</script>

</body>
</html>
