<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Entre em contato com a Mega Store.">
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Contato | Mega Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
    <style>
        .contact-page {
            min-height: 730px;
            padding: 110px 5% 120px;
            background: var(--off-white);
        }

        .contact-heading {
            margin: 0 auto 65px;
            text-align: center;
        }

        .contact-heading .eyebrow {
            display: block;
            margin-bottom: 48px;
            color: var(--gray-700);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: .22em;
            text-transform: uppercase;
        }

        .contact-heading h1 {
            margin: 0;
            font: 400 clamp(38px, 7vw, 78px)/1.1 var(--serif);
        }

        .contact-heading::after {
            display: block;
            width: 44px;
            height: 1px;
            margin: 19px auto 0;
            background: var(--black);
            content: "";
        }

        .contact-cards {
            display: grid;
            width: min(100%, 1000px);
            margin: 0 auto;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .contact-card {
            display: flex;
            min-height: 250px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 35px 22px;
            border: 1px solid var(--gray-200);
            background: var(--white);
            color: var(--black);
            box-shadow: 0 14px 35px #17130b08;
            text-align: center;
            transition: transform .25s ease, box-shadow .25s ease;
        }

        .contact-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 38px #17130b12;
        }

        .contact-icon {
            display: grid;
            width: 52px;
            height: 52px;
            margin-bottom: 27px;
            place-items: center;
            border-radius: 50%;
            background: #191919;
            color: #fff;
        }

        .contact-icon svg {
            width: 19px;
            height: 19px;
            fill: none;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 1.5;
        }

        .contact-label {
            margin: 0 0 12px;
            color: var(--gray-500);
            font-size: 9px;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        .contact-value {
            margin: 0;
            font: 400 clamp(17px, 2vw, 20px)/1.5 var(--serif);
            overflow-wrap: anywhere;
        }

        .contact-card:first-child .contact-value {
            font-family: var(--sans);
            font-size: clamp(14px, 1.6vw, 17px);
            letter-spacing: -.03em;
        }

        @media (max-width: 650px) {
            .contact-page {
                min-height: auto;
                padding: 82px 6% 90px;
            }

            .contact-heading {
                margin-bottom: 42px;
            }

            .contact-heading .eyebrow {
                margin-bottom: 34px;
            }

            .contact-cards {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .contact-card {
                min-height: 220px;
            }
        }
    </style>
    <link rel="stylesheet" href="../geral/css/footer.css">
</head>
<body>
    <?php include __DIR__ . '/../geral/head.php'; ?>
    <main class="contact-page">
        <div class="contact-heading">
            <span class="eyebrow">Mega Store · Atendimento</span>
            <h1>Contato</h1>
        </div>
        <div class="contact-cards">
            <a
    class="contact-card"
    href="https://mail.google.com/mail/?view=cm&to=megastore.comunication@gmail.com"
    target="_blank"
    rel="noopener noreferrer"
    aria-label="Enviar e-mail para a Mega Store pelo Gmail"
>
                <span class="contact-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="5" width="18" height="14" rx="1"></rect>
                        <path d="m4 7 8 6 8-6"></path>
                    </svg>
                </span>
                <p class="contact-label">E-mail</p>
                <p class="contact-value">megastore.comunication@gmail.com</p>
            </a>
            <a class="contact-card" href="https://wa.me/5514998991118?text=Ol%C3%A1!%20Tudo%20bem%3F%0A%0AEncontrei%20seu%20contato%20pelo%20site%20e%20gostaria%20de%20obter%20mais%20informa%C3%A7%C3%B5es%20sobre%20seus%20produtos%20e%20servi%C3%A7os.%0A%0APoderia%20me%20ajudar%2C%20por%20favor%3F%0A%0AAguardo%20seu%20retorno.%20Obrigado(a)!" target="_blank" rel="noopener noreferrer">
                <span class="contact-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M7 3h3l2 5-2.2 1.8a15 15 0 0 0 4.4 4.4L16 12l5 2v3c0 1.1-.9 2-2 2C10.7 19 5 13.3 5 6c0-1.7.7-3 2-3Z"></path>
                    </svg>
                </span>
                <p class="contact-label">WhatsApp</p>
                <p class="contact-value">+55 14 99899-1118</p>
                
            </a>
        </div>
    </main>
    <?php  include('../geral/footer.php'); ?>
</body>
</html>
