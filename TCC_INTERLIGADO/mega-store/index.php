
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
        AND p.id_categoria != 13
          AND LOWER(TRIM(p.selo)) IN ('novo', 'exclusivo')
          AND vp.id_variacao = (
              SELECT MIN(vp2.id_variacao)
              FROM tb_variacao_produto vp2
              WHERE vp2.id_produto = p.id_produto
          )
        ORDER BY RAND()
        LIMIT 6";

$r = mysqli_query($con, $sql);
?>

<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#ffffff" />
    <meta
      name="description"
      content="Mega Store: moda contemporânea, tecidos selecionados e peças pensadas para durar."
    />
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Mega Store | A arte da trama, a elegância do vestir</title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="../geral/css/cabecalho.css" />
    <script defer src="js/produtos.js"></script>
    <script defer src="js/script.js"></script>
    <link rel="stylesheet" href="../geral/css/footer.css">
  </head>
  <body data-page="home">


    <?php include __DIR__ . '/../geral/head_col.php'; ?>
    <main id="app-main">
      <section class="hero" aria-label="Coleção Mega Store">
        <img
          src="bannerarte.jpeg"
          alt="Editorial de moda contemporânea em preto e branco"
        />
        <div class="hero-copy">
          <span class="eyebrow">Coleção · Entre formas</span>
          <h1>A arte da trama,<br />a elegância do vestir</h1>
          <p>
            Texturas que contam histórias. Silhuetas que encontram seu próprio
            ritmo.
          </p>
          <a class="button" href="#destaques">Ver coleção</a>
        </div>
      </section>
      <section class="section container" id="colecoes">
        <div class="section-heading">
          <span class="eyebrow">Encontre seu essencial</span>
          <h2>Coleções</h2>
          <p>Uma seleção feita para acompanhar cada momento.</p>
        </div>
        <div class="category-grid">
          <a href="../mega-store/masculino.php" class="category-tile"
            ><img
              src="h1.jpeg"
              alt="Editorial masculino em peças de alfaiataria"
              loading="lazy"
            />
            <div class="category-copy">
              <h2>Masculino</h2>
              <p>
                Descubra roupas que acompanham seu ritmo, elevam sua imagem e
                transformam o simples em marcante.
              </p>
              <span class="text-link">Ver coleção →</span>
            </div></a
          ><a href="../mega-store/feminino.php" class="category-tile"
            ><img
              src="m1c.jpeg"
              alt="Editorial feminino contemporâneo"
              loading="lazy"
            />
            <div class="category-copy">
              <h2>Feminino</h2>
              <p>
                Tecidos refinados, caimentos impecáveis e detalhes que fazem a
                diferença.
              </p>
              <span class="text-link">Ver coleção →</span>
            </div></a
          >
          <a href="../mega-store/calcados.php" class="category-tile"
            ><img
              src="c1c.jpeg"
              alt="Seleção de calçados da Mega Store"
              loading="lazy"
            />
            <div class="category-copy">
              <h2>Calçados</h2>
              <p>Conforto e acabamento para acompanhar cada passo.</p>
              <span class="text-link">Ver coleção →</span>
            </div></a
          ><a href="../mega-store/acessorios.php" class="category-tile"
            ><img
              src="a1c.jpeg"
              alt="Seleção de acessórios da Mega Store"
              loading="lazy"
            />
            <div class="category-copy">
              <h2>Acessórios</h2>
              <p>Bolsas, lentes, joias e detalhes que completam cada look.</p>
              <span class="text-link">Ver coleção →</span>
            </div></a
          >
        </div>
      </section>
      <section class="section container" id="destaques">
        <div class="section-heading">
          <span class="eyebrow">Escolhas da temporada</span>
          <h2 id="featured-title">Destaques</h2>
          <p id="featured-description">Peças exclusivas selecionadas para você.</p>
        </div>
        <div class="product-grid" id="home-products"></div>
        <div class='products__header reveal'>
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
      <section class="kids-banner" id="tecidos">
        <img
          src="crianca.jpeg"
          alt="Moda infantil em um momento de descoberta"
          loading="lazy"
        />
        <div class="editorial-copy">
          <span class="eyebrow">Feito para descobrir</span>
          <h2>Infância em<br />movimento</h2>
          <p>
            Peças feitas para acompanhar o ritmo e a alegria de cada momento.
          </p>
          <a class="button" href="../mega-store/infantil.php">Explorar seção</a>
        </div>
      </section>
      <section class="section container" id="sobre">
        <div class="section-heading">
          <span class="eyebrow">O essencial, com intenção</span>
          <h2>Vestir o tempo</h2>
          <p>
            Design atento, materiais escolhidos e formas que permanecem. Na Mega
            Store, cada peça nasce do encontro entre conforto, qualidade e
            expressão pessoal.
          </p>
        </div>
      </section>
    </main>
    <?php  include('../geral/footer.php'); ?>
  </body>
</html>
