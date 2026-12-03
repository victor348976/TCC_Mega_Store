<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexao.php';

$totalCarrinho = 0;

if (!empty($_SESSION['id_usuario'])) {
    $id_usuario = (int) $_SESSION['id_usuario'];

    $sqlCarrinho = "SELECT COALESCE(SUM(qtd_carrinho), 0) AS total
                    FROM tb_carrinho
                    WHERE id_usuario = ?";

    $stmtCarrinho = mysqli_prepare($con, $sqlCarrinho);

    if ($stmtCarrinho) {
        mysqli_stmt_bind_param($stmtCarrinho, "i", $id_usuario);
        mysqli_stmt_execute($stmtCarrinho);

        $resultadoCarrinho = mysqli_stmt_get_result($stmtCarrinho);
        $dadosCarrinho = mysqli_fetch_assoc($resultadoCarrinho);

        $totalCarrinho = (int) $dadosCarrinho['total'];

        mysqli_stmt_close($stmtCarrinho);
    }
}
$nomeExibicao = '';

if (!empty($_SESSION['id_usuario'])) {
    $id_usuario = (int) $_SESSION['id_usuario'];

    $sqlUsuario = "SELECT nome_usuario, email
                   FROM tb_usuario
                   WHERE id_usuario = ?";

    $stmtUsuario = mysqli_prepare($con, $sqlUsuario);

    if ($stmtUsuario) {
        mysqli_stmt_bind_param($stmtUsuario, "i", $id_usuario);
        mysqli_stmt_execute($stmtUsuario);

        $resultadoUsuario = mysqli_stmt_get_result($stmtUsuario);
        $dadosUsuario = mysqli_fetch_assoc($resultadoUsuario);

        if ($dadosUsuario) {
            if (!empty(trim($dadosUsuario['nome_usuario'] ?? ''))) {
                $partesNome = preg_split('/\s+/', trim($dadosUsuario['nome_usuario']));
                $nomeExibicao = $partesNome[0];
            } else {
                $nomeExibicao = explode('@', $dadosUsuario['email'])[0];
            }
        }

        mysqli_stmt_close($stmtUsuario);
    }
}
$nomeExibicao = mb_substr($nomeExibicao, 0, 10, 'UTF-8');
?>
 <header id='main-header' class='header'>
        <div class='header__inner'>
            <!-- Logo -->
            <a href='../home/Tl_principal.php' class='header__logo' id='logo'>
                <span class='header__logo-text'>MEGA</span>
                <span class='header__logo-sub'>STORE</span>
            </a>

            <!-- Nav Links -->
            <nav class='header__nav' id='main-nav' aria-label='Navegação principal'>
                <ul class='header__nav-list'>
                    <li><a href='../mega-store/masculino.php' class='header__nav-link'>Masculino</a></li>
                    <li><a href='../mega-store/feminino.php' class='header__nav-link'>Feminino</a></li>
                    <li><a href='../mega-store/infantil.php' class='header__nav-link'>Infantil</a></li>
                    <li><a href='../mega-store/calcados.php' class='header__nav-link'>Calçados</a></li>
                    <li><a href='../mega-store/acessorios.php' class='header__nav-link'>Acessórios</a></li>
                </ul>
            </nav>

            <!-- Icons -->
            <div class='header__icons'>
                <a class='header__icon-btn' href='../carrinho/carrinho.php' aria-label='Carrinho'>
                    <svg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'>
                        <path d='M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z'></path>
                        <line x1='3' y1='6' x2='21' y2='6'></line>
                        <path d='M16 10a4 4 0 0 1-8 0'></path>
                    </svg>
                    <span class="header__cart-count" id="cart-count">
                        <?= $totalCarrinho ?>
                    </span>
                </a>

                <a
                    class="header__favorite-link"
                    href="<?= !empty($_SESSION['id_usuario']) ? '../mega-store/favoritos.php' : '../auth/Cadastro_mega_store.php?modo=login' ?>"
                    aria-label="Favoritos"
                    title="Favoritos"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M6 3.75A1.75 1.75 0 0 1 7.75 2h8.5A1.75 1.75 0 0 1 18 3.75V22l-6-4-6 4V3.75Z"></path>
                    </svg>
                </a>

                    <?php if (!empty($_SESSION['id_usuario'])) { ?>
    <a href="../mega-store/perfil.php" class="header__account-link">
        @<?= htmlspecialchars($nomeExibicao ?: 'PERFIL', ENT_QUOTES, 'UTF-8') ?>
    </a>
<?php } else { ?>
    <a href="../auth/Cadastro_mega_store.php" class="header__account-link">
        CADASTRE-SE
    </a>
<?php } ?>
                <button class="header__hamburger" id="header-menu-toggle" type="button"
                        aria-label="Abrir menu" aria-controls="mobile-nav" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
        <!-- Mobile Nav Overlay -->
        <div class='mobile-nav' id='mobile-nav' aria-hidden='true'>
            <ul class='mobile-nav__list'>
                <li><a href='../mega-store/masculino.php' class='mobile-nav__link'>Masculino</a></li>
                <li><a href='../mega-store/feminino.php' class='mobile-nav__link'>Feminino</a></li>
                <li><a href='../mega-store/infantil.php' class='mobile-nav__link'>Infantil</a></li>
                <li><a href='../mega-store/calcados.php' class='mobile-nav__link'>Calçados</a></li>
                <li><a href='../mega-store/acessorios.php' class='mobile-nav__link'>Acessórios</a></li>
                <li><a href="<?= !empty($_SESSION['id_usuario']) ? '../mega-store/favoritos.php' : '../auth/Cadastro_mega_store.php?modo=login' ?>" class="mobile-nav__link">Favoritos</a></li>
                <?php if (!empty($_SESSION['id_usuario'])) { ?>
                    <li><a href="../mega-store/perfil.php" class="mobile-nav__link">Meu perfil</a></li>
                <?php } else { ?>
                    <li><a href="../auth/Cadastro_mega_store.php" class="mobile-nav__link">Cadastre-se</a></li>
                <?php } ?>
            </ul>
        </div>
    </header>
    <script defer src="../geral/js/cabecalho.js"></script>
