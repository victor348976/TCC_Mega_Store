<?php
include("../geral/conexao.php");

$sql = "SELECT p.*, ip.*, ct.*, gen.*, vp.*
                    FROM  tb_produto p, 
                          tb_imagem_produto ip, 
                          tb_categoria ct, 
                          tb_genero gen, 
                          tb_variacao_produto vp
                    WHERE p.id_produto = vp.id_produto 
                      AND vp.id_variacao = ip.id_variacao 
                      AND gen.id_genero = p.id_genero 
                      AND gen.id_genero IN (1, 4)
                      AND ct.id_categoria = p.id_categoria
                      -- filtramos apenas a primeira variação encontrada
                      AND vp.id_variacao = (
                         SELECT MIN(id_variacao) 
                         FROM tb_variacao_produto 
                         WHERE id_produto = p.id_produto
                     )
                    GROUP BY p.id_produto;
                    ";
          

$resultado = mysqli_query($con, $sql);

?>


<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="Explore a coleção masculina Mega Store."/>
    <title>Masculino | Mega Store</title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="../geral/css/cabecalho.css" />
    
    <script defer src="js/produtos.js"></script>
    <script defer src="js/script.js"></script>
    
  </head>
  <body data-page="masculino">

    <?php include __DIR__ . '/../geral/head_col.php'; ?>
    <main>
      <section class="hero">
        <img
          src="https://images.unsplash.com/photo-1516257984-b1b4d707412e?auto=format&fit=crop&w=2100&q=90"
          alt="Editorial masculino com alfaiataria contemporânea"
        />
        <div class="hero-copy">
          <span class="eyebrow">Mega Store · Coleção</span>
          <h1>Sessão<br />masculina</h1>
          <p>Atitude, conforto e a arte de se vestir bem.</p>
          <a class="button" href="#produtos">Explorar sessão</a>
        </div>
      </section>
       <section class="container" id="produtos">
        <div class="catalog-intro">
          <span class="eyebrow">A coleção</span>
          <h1>Masculino</h1> 
          <p>
            Peças essenciais e detalhes precisos para uma elegância que
            acompanha seu ritmo.
          </p>
        </div>
        <div class="filter-row">;~ç.
          <span>Seleção masculina</span><span id="product-count"></span>
        </div>
        <div class='products__grid'>
    <?php
while($x = mysqli_fetch_assoc($resultado)) {
  if($x['ativo'] == 1) {
    echo"<form method='get' action='../mega-store/tela_produto.php'>
                    <input type='hidden' name='id_produto' value='".$x['id_produto']."'>
                    <button type='submit' class='button-produto' style='background: none; border: none; padding: 0; cursor: pointer;'>
                    <article class='product-card reveal' id='product-1'>
                <div class='product-card__image-wrapper'>
                    <img src='../produtos/uploads/".$x['caminho_imagem']."' alt='Vestido Noir Éternel' class='product-card__image'>
                    <span class='product-card__badge'>Novo</span>
                </div>
                <div class='product-card__info'>
                    <h3 class='product-card__name'>".$x['nome_produto']."</h3>
                    <p class='product-card__category'>".$x['nome_categoria']."</p>
                    <p class='product-card__price'>R$ ".$x['preco']."</p>
                </div>
            </article>
            </button>
                    </form>
                    ";
                }else{
                  
                }
              }
             ?>
             </div>
      </section>
      <section class="section">
        <div class="editorial">
          <img
            src="https://images.unsplash.com/photo-1618354691373-d851c5c3a990?auto=format&fit=crop&w=2000&q=85"
            alt="Detalhes de um look masculino em alfaiataria"
            loading="lazy"
          />
          <div class="editorial-copy">
            <span class="eyebrow">Matéria & movimento</span>
            <h2>O valor está<br />nos detalhes</h2>
            <p>
              Texturas naturais, proporções equilibradas e acabamentos que
              revelam cuidado em cada escolha.
            </p>
            <a href="index.php#destaques" class="text-link"
              >Descobrir destaques →</a
            >
          </div>
        </div>
      </section>
    </main>
    <?php include __DIR__ . '/../geral/footer.php'; ?>
  </body>
</html>
