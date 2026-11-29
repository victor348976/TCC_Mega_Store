
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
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
          src="https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=2200&q=90"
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
              src="https://images.unsplash.com/photo-1516257984-b1b4d707412e?auto=format&fit=crop&w=1300&q=85"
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
              src="https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=1300&q=85"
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
              src="../home/img/product-blazer.png"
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
              src="../home/img/product-silk.png"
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
      </section>
      <section class="kids-banner" id="tecidos">
        <img
          src="../imagens_design/pivetes2.png"
          alt="Moda infantil em um momento de descoberta"
          loading="lazy"
        />
        <div class="editorial-copy">
          <span class="eyebrow">Feito para descobrir</span>
          <h2>Infância em<br />movimento</h2>
          <p>
            Peças feitas para acompanhar o ritmo e a alegria de cada momento.
          </p>
          <a class="button" href="../mega-store/infantil.php">Explorar sessão</a>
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
