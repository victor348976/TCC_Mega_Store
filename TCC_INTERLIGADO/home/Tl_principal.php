
<?php 
include('../geral/conexao.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$idUsuario = $_SESSION['id_usuario'] ?? null;

// Salvar ou remover produto dos favoritos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_salvar'])) {

    header('Content-Type: application/json; charset=utf-8');

    if (!$idUsuario) {
        echo json_encode([
            'sucesso' => false,
            'login' => false
        ]);
        exit;
    }

    $idProduto = (int) ($_POST['id_produto'] ?? 0);

    $stmt = mysqli_prepare(
        $con,
        'SELECT id_produto_salvo
         FROM tb_produto_salvo
         WHERE id_usuario = ? AND id_produto = ?
         LIMIT 1'
    );

    mysqli_stmt_bind_param($stmt, 'ii', $idUsuario, $idProduto);
    mysqli_stmt_execute($stmt);
    $resultadoSalvo = mysqli_stmt_get_result($stmt);
    $produtoSalvo = mysqli_fetch_assoc($resultadoSalvo);
    mysqli_stmt_close($stmt);

    if ($produtoSalvo) {

        $stmt = mysqli_prepare(
            $con,
            'DELETE FROM tb_produto_salvo
             WHERE id_usuario = ? AND id_produto = ?'
        );

        mysqli_stmt_bind_param($stmt, 'ii', $idUsuario, $idProduto);
        $salvo = false;

    } else {

        $stmt = mysqli_prepare(
            $con,
            'INSERT INTO tb_produto_salvo (id_usuario, id_produto)
             VALUES (?, ?)'
        );

        mysqli_stmt_bind_param($stmt, 'ii', $idUsuario, $idProduto);
        $salvo = true;
    }

    $sucesso = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo json_encode([
        'sucesso' => $sucesso,
        'salvo' => $salvo
    ]);

    exit;
}


// Produtos novos ou exclusivos, escolhidos aleatoriamente
$sql = "SELECT
            p.id_produto,
            p.nome_produto,
            p.preco,
            p.selo,
            ct.nome_categoria,
            ip.caminho_imagem
        FROM tb_produto p
        INNER JOIN tb_categoria ct
            ON ct.id_categoria = p.id_categoria
        INNER JOIN tb_variacao_produto vp
            ON vp.id_produto = p.id_produto
        INNER JOIN tb_imagem_produto ip
            ON ip.id_variacao = vp.id_variacao
        WHERE p.ativo = 1
          AND LOWER(TRIM(p.selo)) IN ('novo', 'exclusivo')
          AND vp.id_variacao = (
              SELECT MIN(vp2.id_variacao)
              FROM tb_variacao_produto vp2
              WHERE vp2.id_produto = p.id_produto
          )
        ORDER BY RAND()
        LIMIT 3";

$r = mysqli_query($con, $sql);
?>

<!DOCTYPE html>
<html lang='pt-BR'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <meta name='description' content='Mega Store — Alta costura, tecidos finos e roupas exclusivas. Descubra a arte da trama e a elegância do vestir.'>
    <title>Mega Store | Alta Costura & Tecidos Finos</title>

    <!-- Google Fonts -->
    <link rel='preconnect' href='https://fonts.googleapis.com'>
    <link rel='preconnect' href='https://fonts.gstatic.com' crossorigin>
    <link href='https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@200;300;400;500;600&display=swap' rel='stylesheet'>

    <link rel='stylesheet' href='Tl_princip.css'>
    <link rel='stylesheet' href='../geral/css/cabecalho.css'>
    <link rel="icon" href="../imagens_design/megastore_icon.png" type="image/png">
    <link rel='stylesheet' href='../geral/css/footer.css'>
    
</head>
<body>
   

    <!-- ═══════════════ HEADER / NAVBAR ═══════════════ -->
    <?php include('../geral/head.php'); ?>
        
    
    <section class='hero' id='hero'>
        <div class='hero__image-wrapper'>
            <img src='img/hero.png' alt='Mega Store — Alta costura e elegância' class='hero__image' id='hero-image'>
            <div class='hero__overlay'></div>
        </div>
        <div class='hero__content reveal'>
            <p class='hero__subtitle'>Alta Costura & Tecidos Finos</p>
            <h1 class='hero__title'>A Arte da Trama,<br>a Elegância do Vestir</h1>
            <div class='hero__divider'></div>
            <a href='../mega-store' class='hero__cta' id='hero-cta'>Explorar Coleções</a>
        </div>
    </section>

   
    <section class='categories' id='colecoes'>
        <div class='categories__grid'>
            <!-- Card 1: Tecidos Nobres -->
            <a href='../mega-store/tecidos.php' class='category-card reveal' id='card-tecidos'>
                <div class='category-card__image-wrapper'>
                    <img src='img/tecidos-nobres.png' alt='Tecidos nobres — seda, cashmere e linho' class='category-card__image'>
                </div>
                <div class='category-card__content'>
                    <span class='category-card__label'>Descubra</span>
                    <h2 class='category-card__title'>Tecidos</h2>
                    <p class='category-card__desc'>Seda italiana, cashmere mongol e linho belga — matérias-primas selecionadas com rigor artesanal.</p>
                    <span class='category-card__link'>Ver Tecidos &rarr;</span>
                </div>
            </a>

            <!-- Card 2: Ready-to-Wear -->
            <a href='../mega-store/' class='category-card reveal' id='card-rtw'>
                <div class='category-card__image-wrapper'>
                    <img src='img/colecoes.jpeg' alt='Coleções Ready-to-Wear' class='category-card__image'>
                </div>
                <div class='category-card__content'>
                    <span class='category-card__label'>Explore</span>
                    <h2 class='category-card__title'>Coleções</h2>
                    <p class='category-card__desc'>Peças feitas para você. Explore nossas coleções e encontre o estilo ideal para cada momento da sua vida.</p>
                    <span class='category-card__link'>Ver Coleções &rarr;</span>
                </div>
            </a>
        </div>
    </section>

    <div class='marquee' aria-hidden='true'>
        <div class='marquee__track'>
            <span>SEDA &nbsp;◆&nbsp; CASHMERE &nbsp;◆&nbsp; LINHO &nbsp;◆&nbsp; ALGODÃO EGÍPCIO &nbsp;◆&nbsp; LÃ MERINO &nbsp;◆&nbsp; ALTA COSTURA &nbsp;◆&nbsp; EXCLUSIVIDADE &nbsp;◆&nbsp; ELEGÂNCIA &nbsp;◆&nbsp;</span>
            <span>SEDA &nbsp;◆&nbsp; CASHMERE &nbsp;◆&nbsp; LINHO &nbsp;◆&nbsp; ALGODÃO EGÍPCIO &nbsp;◆&nbsp; LÃ MERINO &nbsp;◆&nbsp; ALTA COSTURA &nbsp;◆&nbsp; EXCLUSIVIDADE &nbsp;◆&nbsp; ELEGÂNCIA &nbsp;◆&nbsp;</span>
        </div>
    </div>

    <section class='products' id='destaques'>
        <div class='products__header reveal'>
            <h2 class='products__title'>Produtos em Destaque</h2>
            <p class='products__subtitle'>Peças selecionadas que definem a estação.</p>
        </div>

        <div class='products__grid'>

    <?php while ($x = mysqli_fetch_assoc($r)):

        $idProduto = (int) $x['id_produto'];
        

        $selo = strtolower(trim($x['selo']));
    ?>

        <article class='product-card reveal'>

            <div class='product-card__image-wrapper'>

                <a href='../mega-store/tela_produto.php?id_produto=<?= $idProduto ?>'>
                    <img
                        src='../produtos/uploads/<?= htmlspecialchars($x['caminho_imagem']) ?>'
                        alt='<?= htmlspecialchars($x['nome_produto']) ?>'
                        class='product-card__image'
                    >
                </a>

                <span class='product-card__badge'>
                    <?= ucfirst($selo) ?>
                </span>

                <button
    type='button'
    class='salvar-produto'
    data-id='<?= $idProduto ?>'
    data-salvo='0'
    aria-label='Salvar produto'
>
    <svg class='salvar-produto__icon' viewBox='0 0 24 24' aria-hidden='true'>
        <path d='M6 3.75A1.75 1.75 0 0 1 7.75 2h8.5A1.75 1.75 0 0 1 18 3.75V22l-6-4-6 4V3.75Z'/>
    </svg>
</button>

            </div>

            <a
                href='../mega-store/tela_produto.php?id_produto=<?= $idProduto ?>'
                class='product-card__info'
            >
                <h3 class='product-card__name'>
                    <?= htmlspecialchars($x['nome_produto']) ?>
                </h3>

                <p class='product-card__category'>
                    <?= htmlspecialchars($x['nome_categoria']) ?>
                </p>

                <p class='product-card__price'>
                    R$ <?= number_format((float) $x['preco'], 2, ',', '.') ?>
                </p>
            </a>

        </article>

    <?php endwhile; ?>

</div>
    </section>

    <!-- ═══════════════ ABOUT / STORY ═══════════════ -->
    <section class='story' id='sobre'>
        <div class='story__inner'>
            <div class='story__text reveal'>
                <span class='story__label'>Nossa Essência</span>
                <h2 class='story__title'>Tradição, Artesania<br>& Inovação</h2>
                <p class='story__desc'>Desde 2007, a Mega Store cultiva a arte de vestir com excelência. Cada peça é dedicada especialmente a você, trazendo o equilíbrio perfeito entre elegância, conforto e design contemporâneo. Nossos tecidos são selecionados nas melhores tecelagens para oferecer uma experiência sensorial única.</p>
                <a href="../SOBRENOS/sobre_nos.php" '#contato' class='story__cta'>Conheça Nossa História &rarr;</a>
            </div>
            <div class='story__visual reveal'>
                <div class='story__image-frame'>
                    <img src='img/product-dress.png' alt='Ateliê Mega Store' class='story__image'>
                </div>
                </div>
        </div>
    </section>

 <!-- POPUP DE FAVORITOS -->
<div class="popup-favorito" id="popupFavorito">
    <div class="popup-favorito__conteudo">
        <div class="popup-favorito__icone" id="popupFavoritoIcone">
            !
        </div>

        <h3 id="popupFavoritoTitulo">Atenção</h3>

        <p id="popupFavoritoMensagem"></p>

        <button type="button" id="fecharPopupFavorito">
            Entendi
        </button>
    </div>
</div> 
    <?php
        include('../geral/footer.php');
    ?>

    <script src='Tl_princip.js'>
        
    </script>
</body>
</html>