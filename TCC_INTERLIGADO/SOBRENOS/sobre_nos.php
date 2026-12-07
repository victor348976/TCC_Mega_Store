
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="icon" href="../imagens_design/megastore_icon.png">
<title>Sobre nós | Mega Store</title>

<link rel="stylesheet" href="../mega-store/css/style.css">
<link rel="stylesheet" href="../geral/css/cabecalho.css">
<link rel="stylesheet" href="../geral/css/footer.css">

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@400;500;600&display=swap');

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    background:var(--white);
    color:var(--black);
    font-family:'Inter',Arial,sans-serif;
}

/* HERO */

.hero{
    width:100%;
    min-height:90vh;
    position:relative;
    display:flex;
    justify-content:center;
    align-items:center;
    text-align:center;
    color:white;
    overflow:hidden;
}

.hero > img{
    position:absolute;
    inset:0;
    width:100%;
    height:100%;
    object-fit:cover;
    object-position:center;
}

.hero::before{
    content:'';
    position:absolute;
    inset:0;
    background:linear-gradient(
        to bottom,
        rgba(0,0,0,.25),
        rgba(0,0,0,.55)
    );
    z-index:1;
}

.hero-content{
    position:relative;
    z-index:2;
    max-width:900px;
    padding:30px;
}

.hero-content span{
    display:block;
    font-size:.7rem;
    letter-spacing:4px;
    text-transform:uppercase;
    margin-bottom:20px;
    color:#e0e0e0;
    font-weight:400;
}

.hero-content h1{
    font-family:'Playfair Display',serif;
    font-size:clamp(3rem,5.5vw,5rem);
    font-weight:400;
    letter-spacing:1px;
    margin-bottom:20px;
}

.hero-content p{
    font-size:1.1rem;
    font-weight:300;
    letter-spacing:1px;
    line-height:1.8;
}

/* INTRODUÇÃO */

.about-intro{
    padding:110px 20px 90px;
    text-align:center;
}

.about-intro span{
    font-size:.75rem;
    text-transform:uppercase;
    letter-spacing:4px;
    color:var(--gray-500);
}

.about-intro h2{
    font-family:'Playfair Display',serif;
    font-weight:400;
    font-size:clamp(2rem,4vw,3.5rem);
    margin-top:25px;
}

.about-intro p{
    max-width:650px;
    margin:25px auto 0;
    font-size:.95rem;
    color:var(--gray-600);
    line-height:1.9;
}

/* HISTÓRIA */

.about-section{
    display:flex;
    width:100%;
    min-height:650px;
}

.about-section.reverse{
    flex-direction:row-reverse;
}

.about-image{
    width:50%;
    overflow:hidden;
    position:relative;
}

.about-image img{
    width:100%;
    height:100%;
    min-height:650px;
    object-fit:cover;
    display:block;
    transition:transform .8s ease;
}

.about-image:hover img{
    transform:scale(1.035);
}

.about-text{
    width:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    padding:90px 8%;
    background:var(--off-white);
}

.about-section.reverse .about-text{
    background:var(--white);
}

.about-content{
    max-width:520px;
}

.about-number{
    display:block;
    font-size:.75rem;
    letter-spacing:4px;
    color:var(--gray-500);
    margin-bottom:30px;
}

.about-content h2{
    font-family:'Playfair Display',serif;
    font-size:clamp(2rem,3vw,3.2rem);
    font-weight:400;
    line-height:1.25;
    margin-bottom:30px;
}

.about-content h2::after{
    content:'';
    display:block;
    width:55px;
    height:1px;
    background:var(--black);
    margin-top:30px;
}

.about-content p{
    line-height:2;
    color:var(--gray-600);
    font-size:.95rem;
    font-weight:300;
    text-align:justify;
}

/* ENCERRAMENTO */

.about-end{
    padding:75px 20px;
    text-align:center;
    background: #0c0c0c;
    color:white;
}

.about-end span{
    display:block;
    text-transform:uppercase;
    letter-spacing:3px;
    font-size:.65rem;
    color:#aaa;
    margin-bottom:18px;
}

.about-end h2{
    font-family:'Playfair Display',serif;
    font-weight:400;
    font-size:clamp(2rem,3.5vw,3rem);
    margin-bottom:18px;
}

.about-end p{
    max-width:500px;
    margin:auto;
    font-size:.85rem;
    line-height:1.8;
    color:#ccc;
    font-weight:300;
}

/* RESPONSIVIDADE */

@media(max-width:900px){

    .about-section,
    .about-section.reverse{
        flex-direction:column;
    }

    .about-image,
    .about-text{
        width:100%;
    }

    .about-image img{
        min-height:0;
        height:500px;
    }

    .about-text{
        padding:70px 8%;
    }

    .hero{
        min-height:75vh;
    }
}

@media(max-width:600px){

    .hero{
        min-height:65vh;
    }

    .hero-content h1{
        font-size:3rem;
    }

    .hero-content p{
        font-size:.95rem;
    }

    .about-intro{
        padding:75px 25px;
    }

    .about-image img{
        height:380px;
    }

    .about-text{
        padding:55px 25px;
    }

    .about-content h2{
        font-size:2.3rem;
    }

    .about-content p{
        font-size:.9rem;
    }

    .about-end{
        padding:85px 25px;
    }
}

@media(max-width:420px){
    .hero-content{
        padding:20px;
    }

    .hero-content h1{
        font-size:2.3rem;
    }

    .about-image img{
        height:280px;
    }

    .about-text{
        padding:42px 20px;
    }

    .about-content p{
        text-align:left;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/../geral/head.php'; ?>

<!-- HERO -->

<section class="hero">
    <img src="m1.jpeg" alt="Mega Store">
    <div class="hero-content">
        <span>Desde 2007</span>
        <h1>Nossa História</h1>
        <p>Seja o seu próprio tipo de beleza.</p>
    </div>
</section>

<!-- INTRODUÇÃO -->

<section class="about-intro">
    <span>Mais do que uma loja</span>
    <h2>Uma história construída com dedicação</h2>
    <p>
        Cada etapa da nossa trajetória representa sonhos, trabalho,
        transformação e a vontade de oferecer algo especial.
        Conheça o caminho que nos trouxe até aqui.
    </p>
</section>

<!-- BLOCO 1 -->

<section class="about-section">

    <div class="about-image">
        <img src="f1.jpeg" alt="Origem da Mega Store">
    </div>

    <div class="about-text">
        <div class="about-content">
            <span class="about-number">01 — ORIGENS</span>
            <h2>O Legado e a Fundação</h2>
            <p>
                A história da Mega Store não começa apenas com um CNPJ,
                mas com um legado familiar de mais de duas décadas no varejo.
                Em 2007, sob o olhar atento e a experiência da genitora
                — que já trilhava um caminho de sucesso em outra cidade —
                a loja foi inaugurada. O primeiro ano foi um período de
                mentoria e transição, onde a estrutura foi montada para
                ser o alicerce da própria jornada empreendedora, contando
                com o apoio indispensável de quem já conhecia os segredos
                do mercado.
            </p>
        </div>
    </div>

</section>

<!-- BLOCO 2 -->

<section class="about-section reverse">

    <div class="about-image">
        <img src="f2.jpeg" alt="Primeiros passos da loja">
    </div>

    <div class="about-text">
        <div class="about-content">
            <span class="about-number">02 — INDEPENDÊNCIA</span>
            <h2>Os Primeiros Passos e a Independência</h2>
            <p>
                O ano de 2008 foi quando, a atual gestora, assumiu oficialmente
                a responsabilidade total pela empresa, que passou a levar o
                seu nome e a exigir um olhar estratégico. Durante quatro
                anos, foi cultivado as raízes da empresa no primeiro ponto
                comercial, um espaço preparado com carinho que serviu de
                escola para entender os desejos dos clientes e os desafios
                da gestão diária.
            </p>
        </div>
    </div>

</section>

<!-- BLOCO 3 -->

<section class="about-section">

    <div class="about-image">
        <img src="f3.jpeg" alt="A evolução da Mega Modas">
    </div>

    <div class="about-text">
        <div class="about-content">
            <span class="about-number">03 — EVOLUÇÃO</span>
            <h2>Crescimento e a Identidade "Mega Modas"</h2>
            <p>
                Com o amadurecimento da empresa, a expansão tornou-se
                inevitável. A loja mudou-se para um novo endereço, onde
                operou por cinco anos sob a bandeira Mega Modas. Foi nesta
                fase que a marca consolidou sua presença no mercado e
                construiu uma história própria, conquistando um espaço de
                relevância e fidelizando um público que acompanhava de perto
                a evolução e a dedicação depositadas em cada detalhe do
                atendimento.
            </p>
        </div>
    </div>

</section>

<!-- BLOCO 4 -->

<section class="about-section reverse">

    <div class="about-image">
        <img src="ms.png" alt="Sede própria da Mega Store">
    </div>

    <div class="about-text">
        <div class="about-content">
            <span class="about-number">04 — CONSOLIDAÇÃO</span>
            <h2>A Consolidação e o Nascimento da Mega Store</h2>
            <p>
                O ápice dessa trajetória ocorreu em 2017, com a realização
                do sonho da sede própria. Ao adquirir o terreno e construir
                um espaço planejado do zero, a empresa deixou de ser apenas
                um comércio para se tornar um destino. Esse novo capítulo
                exigiu uma identidade que refletisse tamanha transformação:
                a Mega Modas evoluiu para Mega Store. Hoje, a loja é a
                materialização de um percurso que une o respeito às origens
                e a força de uma gestão que soube construir seu próprio
                patrimônio e identidade.
            </p>
        </div>
    </div>

</section>

<!-- ENCERRAMENTO -->

<section class="about-end">
    <span>Uma história que continua</span>
    <h2>O futuro é feito de escolhas.</h2>
    <p>
        E seguimos construindo nossa história, mantendo a essência que nos
        trouxe até aqui e buscando sempre novos caminhos para fazer parte
        da sua.
    </p>
</section>

<?php include('../geral/footer.php'); ?>

</body>
</html>
