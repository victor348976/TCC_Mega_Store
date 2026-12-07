<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurações que podem ser definidas antes do include
$tituloPagamento = $tituloPagamento ?? 'Pagamento';
$urlVoltarPagamento = $urlVoltarPagamento ?? 'javascript:history.back()';
?>

<header class="header-pagamento">
    <div class="header-pagamento__inner">

        <!-- Voltar -->
        <a href="<?= htmlspecialchars($urlVoltarPagamento, ENT_QUOTES, 'UTF-8') ?>"
           class="header-pagamento__voltar">

            <svg xmlns="http://www.w3.org/2000/svg"
                 width="20" height="20"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.6"
                 stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="M19 12H5"></path>
                <path d="M12 19l-7-7 7-7"></path>
            </svg>

            <span>Voltar</span>
        </a>

        <!-- Meio de pagamento -->
        <div class="header-pagamento__titulo">
            <?= htmlspecialchars($tituloPagamento, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <!-- Logo -->
        <a href="../home/Tl_principal.php"
           class="header-pagamento__logo">

            <span class="header-pagamento__logo-text">MEGA</span>
            <span class="header-pagamento__logo-sub">STORE</span>

        </a>

    </div>
</header>

<style>
.header-pagamento {
    width: 100%;
    height: 82px;
    background: rgba(255, 255, 255, 0.96);
    border-bottom: 1px solid #eaeaea;
    position: relative;
    z-index: 1000;
    font-family: 'Inter', sans-serif;
}

.header-pagamento__inner {
    width: 100%;
    max-width: 1440px;
    height: 100%;
    margin: 0 auto;
    padding: 0 5%;
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    align-items: center;
}

/* Voltar */
.header-pagamento__voltar {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    width: fit-content;
    color: #333;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    transition: opacity 0.2s ease;
}

.header-pagamento__voltar:hover {
    opacity: 0.55;
}

/* Título central */
.header-pagamento__titulo {
    text-align: center;
    color: #171717;
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    font-weight: 500;
    letter-spacing: 0.3px;
}

/* Logo */
.header-pagamento__logo {
    justify-self: end;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-decoration: none;
    color: #111;
    line-height: 1;
}

.header-pagamento__logo-text {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: 2px;
}

.header-pagamento__logo-sub {
    font-size: 9px;
    font-weight: 500;
    letter-spacing: 4px;
    margin-top: 4px;
}

/* Responsividade */
@media (max-width: 600px) {
    .header-pagamento {
        height: 70px;
    }

    .header-pagamento__inner {
        grid-template-columns: auto 1fr auto;
        gap: 10px;
        padding: 0 14px;
    }

    .header-pagamento__voltar {
        gap: 5px;
        font-size: 12px;
    }

    .header-pagamento__voltar svg {
        width: 17px;
    }

    .header-pagamento__titulo {
        font-size: 14px;
        line-height: 1.25;
    }

    .header-pagamento__logo-text {
        font-size: 17px;
    }

    .header-pagamento__logo-sub {
        font-size: 7px;
        letter-spacing: 3px;
    }
}

@media (max-width: 380px) {
    .header-pagamento__voltar span {
        display: none;
    }
}
</style>