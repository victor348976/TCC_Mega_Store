
<?php

include("../geral/conexao.php");
include("../geral/validar_cpf.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../auth/Cadastro_mega_store.php");
    exit;
}

$id_usuario = (int) $_SESSION['id_usuario'];
$mensagem = "";
$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

if ($acao === 'logout') {
    session_unset();
    session_destroy();

    header("Location: ../auth/Cadastro_mega_store.php");
    exit;
}
if ($acao === 'atualizar_usuario') {
    $nome = trim($_POST['nome'] ?? '');
    $cpf = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
    $telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');

    // Recupera o CPF atualmente cadastrado
    $sql = "SELECT cpf FROM tb_usuario WHERE id_usuario = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_usuario);
    mysqli_stmt_execute($stmt);

    $usuarioAtual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $cpfAtual = preg_replace('/\D/', '', $usuarioAtual['cpf'] ?? '');
    $cpfJaCadastrado = validarCPF($cpfAtual);

    if ($nome === '' || !validarCPF($cpf)) {
        $erro = "Informe um nome e um CPF válido.";

    } elseif (!in_array(strlen($telefone), [10, 11])) {
        $erro = "Confira o telefone informado.";

    } elseif ($cpfJaCadastrado && $cpf !== $cpfAtual) {
        $erro = "O CPF já foi validado e não pode ser alterado.";

    } else {
        // Verifica se o CPF pertence a outro usuário
        $sql = "SELECT id_usuario
                FROM tb_usuario
                WHERE REPLACE(REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', ''), '/', '') = ?
                AND id_usuario <> ?
                LIMIT 1";

        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "si", $cpf, $id_usuario);
        mysqli_stmt_execute($stmt);

        $cpfExistente = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($cpfExistente) {
            $erro = "Este CPF já está cadastrado em outra conta.";

        } else {
            // Verifica se o telefone pertence a outro usuário
            $sql = "SELECT id_usuario
                    FROM tb_usuario
                    WHERE REPLACE(REPLACE(REPLACE(REPLACE(numero, '(', ''), ')', ''), '-', ''), ' ', '') = ?
                    AND id_usuario <> ?
                    LIMIT 1";

            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "si", $telefone, $id_usuario);
            mysqli_stmt_execute($stmt);

            $telefoneExistente = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if ($telefoneExistente) {
                $erro = "Este telefone já está cadastrado em outra conta.";

            } else {
                // Atualiza os dados somente se todas as validações passaram
                $sql = "UPDATE tb_usuario
                        SET nome_usuario = ?, cpf = ?, numero = ?
                        WHERE id_usuario = ?";

                $stmt = mysqli_prepare($con, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "sssi", $nome, $cpf, $telefone, $id_usuario);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    $mensagem = "Informações atualizadas com sucesso!";
                } else {
                    $erro = "Não foi possível atualizar seus dados.";
                }
            }
        }
    }
}

    if ($acao === 'adicionar_endereco' || $acao === 'editar_endereco') {
        $rua = trim($_POST['rua'] ?? '');
        $numero = (int) ($_POST['numero'] ?? 0);
        $bairro = trim($_POST['bairro'] ?? '');
        $cidade = trim($_POST['cidade'] ?? '');
        $estado = strtoupper(trim($_POST['estado'] ?? ''));
        $cep = preg_replace('/\D/', '', $_POST['cep'] ?? '');
        $complemento = trim($_POST['complemento'] ?? '');

        if (
            $rua === '' ||
            $numero <= 0 ||
            $bairro === '' ||
            $cidade === '' ||
            strlen($estado) !== 2
        ) {
            $erro = "Confira os dados do endereço.";
        } elseif (strlen($cep) !== 8) {
            $erro = "O CEP deve conter exatamente 8 números.";
        } else {
            if ($acao === 'adicionar_endereco') {
                $sql = "INSERT INTO tb_endereco
                        (id_usuario, rua, numero, bairro, cidade, estado, cep, complemento)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($con, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "isisssss",
                        $id_usuario,
                        $rua,
                        $numero,
                        $bairro,
                        $cidade,
                        $estado,
                        $cep,
                        $complemento
                    );

                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $mensagem = "Endereço cadastrado com sucesso!";
                } else {
                    $erro = "Não foi possível cadastrar o endereço.";
                }
            } else {
                $id_endereco = (int) ($_POST['id_endereco'] ?? 0);

                $sql = "UPDATE tb_endereco
                        SET rua = ?, numero = ?, bairro = ?, cidade = ?,
                            estado = ?, cep = ?, complemento = ?
                        WHERE id_endereco = ? AND id_usuario = ?";

                $stmt = mysqli_prepare($con, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "sisssssii",
                        $rua,
                        $numero,
                        $bairro,
                        $cidade,
                        $estado,
                        $cep,
                        $complemento,
                        $id_endereco,
                        $id_usuario
                    );

                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $mensagem = "Endereço atualizado com sucesso!";
                } else {
                    $erro = "Não foi possível atualizar o endereço.";
                }
            }
        }
    }
}

/* Dados do usuário */
$sql = "SELECT nome_usuario, email, cpf, numero, tipo
        FROM tb_usuario
        WHERE id_usuario = ?";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_usuario);
mysqli_stmt_execute($stmt);
$usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$isAdmin = (int) ($usuario['tipo'] ?? 0) === 1;

/* Endereços */
$sql = "SELECT *
        FROM tb_endereco
        WHERE id_usuario = ?
        ORDER BY id_endereco ASC";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_usuario);
mysqli_stmt_execute($stmt);
$enderecos = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

/* Pedidos recentes */
$sql = "SELECT
            v.id_venda,
            v.data_pedido,
            v.status_venda,
            v.valor_total,
            pv.quantidade,
            pv.preco_unitario,
            p.nome_produto,
            vp.cor,
            vp.tamanho
        FROM tb_venda v
        LEFT JOIN tb_produto_venda pv
            ON pv.id_venda = v.id_venda
        LEFT JOIN tb_variacao_produto vp
            ON vp.id_variacao = pv.id_variacao
        LEFT JOIN tb_produto p
            ON p.id_produto = vp.id_produto
        WHERE v.id_usuario = ?
        ORDER BY v.id_venda DESC
        LIMIT 50";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_usuario);
mysqli_stmt_execute($stmt);
$resultadoPedidos = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$notificacoes = [];

if ($isAdmin) {
    $sqlNotificacoes = "SELECT v.id_venda, v.data_pedido, v.status_venda,
                                v.valor_total, u.nome_usuario
                        FROM tb_venda v
                        LEFT JOIN tb_usuario u ON u.id_usuario = v.id_usuario
                        ORDER BY v.id_venda DESC
                        LIMIT 10";
    $resultadoNotificacoes = mysqli_query($con, $sqlNotificacoes);

    if ($resultadoNotificacoes) {
        $notificacoes = mysqli_fetch_all($resultadoNotificacoes, MYSQLI_ASSOC);
    }
}

$pedidos = [];

foreach ($resultadoPedidos as $pedido) {
    $id = $pedido['id_venda'];

    if (!isset($pedidos[$id])) {
        $pedidos[$id] = [
            'id_venda' => $pedido['id_venda'],
            'data_pedido' => $pedido['data_pedido'],
            'status_venda' => $pedido['status_venda'],
            'valor_total' => $pedido['valor_total'],
            'produtos' => []
        ];
    }

    if ($pedido['nome_produto'] !== null) {
        $pedidos[$id]['produtos'][] = [
            'nome' => $pedido['nome_produto'],
            'cor' => $pedido['cor'],
            'tamanho' => $pedido['tamanho'],
            'quantidade' => $pedido['quantidade'],
            'preco' => $pedido['preco_unitario']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Minha conta | Mega Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../home/Tl_princip.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
    <link rel="stylesheet" href="perfil.css">
    <link rel="stylesheet" href="../geral/css/footer.css">
    <?php if ($isAdmin): ?>
    <link rel="stylesheet" href="../admin/admin.css">
    <?php endif; ?>

</head>
<body class="profile-body">
<?php
if ($isAdmin) {
    $paginaAdminAtiva = '';
    include __DIR__ . '/../admin/header.php';
} else {
    include __DIR__ . '/../geral/head_col.php';
}
?>
<div class="profile-page">
    <header class="profile-intro">
        <span class="profile-intro__label"><?= $isAdmin ? 'Área administrativa' : 'Área do cliente' ?></span>
        <h1>Minha conta</h1>
        <p><?= $isAdmin ? 'Gerencie seus dados e acompanhe as atividades da loja.' : 'Consulte seus dados, endereços e pedidos da Mega Store.' ?></p>
    </header>

    <div class="perfil-container">

    <aside class="sidebar">
        <h2>Minha conta</h2>

        <nav aria-label="Navegação da conta">
            <button type="button" class="nav-item ativo" onclick="mostrarSecao('informacoes', this)">
                Informações
            </button>

            <?php if ($isAdmin): ?>
                <button type="button" class="nav-item" onclick="mostrarSecao('notificacoes', this)">
                    Notificações
                </button>
            <?php else: ?>
                <button type="button" class="nav-item" onclick="mostrarSecao('enderecos', this)">
                    Endereços
                </button>

                <button type="button" class="nav-item" onclick="mostrarSecao('pedidos', this)">
                    Pedidos recentes
                </button>
            <?php endif; ?>

            <button type="button" class="nav-item" onclick="mostrarSecao('tema', this)">
                Tema atual
            </button>
        </nav>

        <a href="<?= $isAdmin ? '../admin/index.php' : 'index.php' ?>" class="voltar"><?= $isAdmin ? 'Voltar ao painel' : 'Voltar à loja' ?></a>
    </aside>

    <main class="conteudo">

        <?php if ($mensagem !== ''): ?>
            <div class="mensagem sucesso">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <?php if ($erro !== ''): ?>
            <div class="mensagem erro">
                <?= htmlspecialchars($erro) ?>
            </div>
        <?php endif; ?>

        <!-- INFORMAÇÕES -->
        <section id="informacoes" class="secao ativa">

            <div class="cabecalho">
                <h1>Informações pessoais</h1>
                <p>Gerencie os dados da sua conta.</p>
            </div>

            <form method="POST" class="card informacoes-card" novalidate>
                <input type="hidden" name="acao" value="atualizar_usuario">

                <div class="campo">
                    <label for="nome">Nome completo</label>
                    <input id="nome" type="text" name="nome"
                        value="<?= htmlspecialchars($usuario['nome_usuario'] ?? '') ?>"
                        required>
                </div>

                <div class="campo">
                    <label for="email">E-mail</label>
                    <input id="email" type="email"
                        value="<?= htmlspecialchars($usuario['email'] ?? '') ?>"
                        disabled>
                    <small>O e-mail não pode ser alterado por esta página.</small>
                </div>

                <div class="campo">
                    <label for="cpf">CPF</label>
                    <input id="cpf" type="text" name="cpf"
                        value="<?= htmlspecialchars($usuario['cpf'] ?? '') ?>"
                        maxlength="11"
                        placeholder="Somente números"
                        <?= validarCPF($usuario['cpf'] ?? '') ? 'readonly' : '' ?>
                        required>
                    <?php if (validarCPF($usuario['cpf'] ?? '')): ?>
                        <small>O CPF já foi validado e não pode mais ser alterado.</small>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="telefone">Telefone</label>
                    <input id="telefone" type="text" name="telefone"
                        value="<?= htmlspecialchars($usuario['numero'] ?? '') ?>"
                        maxlength="11" placeholder="Somente números" required>
                </div>

                <div class="botoes-perfil">
                    <button type="submit" class="btn">Salvar alterações</button>
                </div>
            </form>

            <form method="POST" class="logout-form">
                <input type="hidden" name="acao" value="logout">
                <button type="button" class="btn btn-sair" data-confirmar-saida>Sair da conta</button>
            </form>
        </section>

        <section id="tema" class="secao">
            <div class="cabecalho">
                <h1>Tema atual</h1>
                <p>Consulte ou altere a aparência da loja.</p>
            </div>

            <div class="card theme-settings">
                <div>
                    <span class="theme-settings__label">Tema selecionado</span>
                    <strong data-current-theme>Claro</strong>
                </div>
                <button type="button" class="btn" data-profile-theme-toggle>Alterar tema</button>
            </div>
        </section>

        <?php if (!$isAdmin): ?>
        <!-- ENDEREÇOS -->
        <section id="enderecos" class="secao">

            <div class="cabecalho">
                <h1>Meus endereços</h1>
                <p>Visualize e atualize seus endereços de entrega.</p>
            </div>

            <?php foreach ($enderecos as $indice => $endereco): ?>
                <form method="POST" class="card endereco-card" novalidate>
                    <input type="hidden" name="acao" value="editar_endereco">
                    <input type="hidden" name="id_endereco"
                        value="<?= (int) $endereco['id_endereco'] ?>">

                    <h3>Endereço #<?= $indice + 1 ?></h3>

                    <div class="form-grid">

    <div class="campo">
        <label>CEP</label>
        <input type="text" name="cep" data-campo="cep"
            value="<?= htmlspecialchars($endereco['cep']) ?>"
            maxlength="8" required>
    </div>

    <div class="campo">
        <label>Rua</label>
        <input type="text" name="rua" data-campo="rua"
            value="<?= htmlspecialchars($endereco['rua']) ?>" required>
    </div>

    <div class="campo">
        <label>Número</label>
        <input type="number" name="numero"
            value="<?= htmlspecialchars((string) $endereco['numero']) ?>"
            min="1" required>
    </div>

    <div class="campo">
        <label>Bairro</label>
        <input type="text" name="bairro" data-campo="bairro"
            value="<?= htmlspecialchars($endereco['bairro']) ?>" required>
    </div>

    <div class="campo">
        <label>Cidade</label>
        <input type="text" name="cidade" data-campo="cidade"
            value="<?= htmlspecialchars($endereco['cidade']) ?>" required>
    </div>

    <div class="campo">
        <label>Estado</label>
        <input type="text" name="estado" data-campo="estado"
            value="<?= htmlspecialchars($endereco['estado']) ?>"
            maxlength="2" required>
    </div>

    <div class="campo completo">
        <label>Complemento</label>
        <input type="text" name="complemento"
            value="<?= htmlspecialchars($endereco['complemento'] ?? '') ?>">
    </div>

</div>

                    <button type="submit" class="btn">Salvar endereço</button>
                </form>
            <?php endforeach; ?>

            <form method="POST" class="card" novalidate>
                <input type="hidden" name="acao" value="adicionar_endereco">

                <h3>Adicionar novo endereço</h3>

                <div class="form-grid">

    <div class="campo">
        <label>CEP</label>
        <input type="text" name="cep" data-campo="cep"
            maxlength="8" placeholder="00000000" required>
    </div>

    <div class="campo completo">
        <label>Rua</label>
        <input type="text" name="rua" data-campo="rua" required>
    </div>

    <div class="campo">
        <label>Número</label>
        <input type="number" name="numero" min="1" required>
    </div>

    <div class="campo">
        <label>Bairro</label>
        <input type="text" name="bairro" data-campo="bairro" required>
    </div>

    <div class="campo">
        <label>Cidade</label>
        <input type="text" name="cidade" data-campo="cidade" required>
    </div>

    <div class="campo">
        <label>Estado</label>
        <input type="text" name="estado" data-campo="estado"
            maxlength="2" required>
    </div>

    <div class="campo completo">
        <label>Complemento</label>
        <input type="text" name="complemento">
    </div>

</div>
                <button type="submit" class="btn">Cadastrar endereço</button>
            </form>

        </section>

        <?php endif; ?>

        <?php if ($isAdmin): ?>
        <!-- NOTIFICACOES -->
        <section id="notificacoes" class="secao">
            <div class="cabecalho">
                <h1>Notificações</h1>
                <p>Acompanhe as atividades recentes dos pedidos.</p>
            </div>

            <?php if (empty($notificacoes)): ?>
                <div class="card">
                    <p>Não há notificações recentes.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notificacoes as $notificacao): ?>
                    <?php
                    $statusNotificacao = trim((string) $notificacao['status_venda']);
                    $nomeCliente = trim((string) ($notificacao['nome_usuario'] ?? ''));
                    ?>
                    <article class="card notification-card">
                        <div class="notification-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                                <path d="M10 21h4"></path>
                            </svg>
                        </div>
                        <div class="notification-card__content">
                            <h3>Pedido #<?= (int) $notificacao['id_venda'] ?></h3>
                            <p>
                                <?= htmlspecialchars($nomeCliente !== '' ? $nomeCliente : 'Cliente', ENT_QUOTES, 'UTF-8') ?>
                                realizou uma compra no valor de
                                R$ <?= number_format((float) $notificacao['valor_total'], 2, ',', '.') ?>.
                            </p>
                            <small>
                                <?= !empty($notificacao['data_pedido']) ? date('d/m/Y', strtotime($notificacao['data_pedido'])) : '' ?>
                                <?php if ($statusNotificacao !== ''): ?>
                                    · <?= htmlspecialchars($statusNotificacao, ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </small>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if (!$isAdmin): ?>
        <!-- PEDIDOS -->
        <section id="pedidos" class="secao">

            <div class="cabecalho">
                <h1>Pedidos recentes</h1>
                <p>Acompanhe suas compras realizadas na Mega Store.</p>
            </div>

            <?php if (empty($pedidos)): ?>
                <div class="card">
                    <p>Você ainda não realizou nenhuma compra.</p>
                </div>
            <?php else: ?>

                <?php foreach ($pedidos as $pedido): ?>
                    <div class="card pedido">

                        <div class="pedido-topo">
                            <div>
                                <h3>Nº do pedido #<?= (int) $pedido['id_venda'] ?></h3>
                                <small>
                                    <?= date('d/m/Y', strtotime($pedido['data_pedido'])) ?>
                                </small>
                            </div>

                            <span class="status">
                                <?= htmlspecialchars($pedido['status_venda']) ?>
                            </span>
                        </div>

                        <?php foreach ($pedido['produtos'] as $produto): ?>
                            <div class="pedido-produto">
                                <div>
                                    <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                    <p>
                                        Cor: <?= htmlspecialchars($produto['cor']) ?> |
                                        Tamanho: <?= htmlspecialchars($produto['tamanho']) ?>
                                    </p>
                                    <p>Quantidade: <?= (int) $produto['quantidade'] ?></p>
                                </div>

                                <span>
                                    R$ <?= number_format(
                                        $produto['preco'] * $produto['quantidade'],
                                        2, ',', '.'
                                    ) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>

                        <div class="pedido-total">
                            Total: R$ <?= number_format($pedido['valor_total'], 2, ',', '.') ?>
                        </div>

                    </div>
                <?php endforeach; ?>

            <?php endif; ?>

        </section>
        <?php endif; ?>

    </main>
    </div>
</div>

<div class="logout-modal" data-modal-saida aria-hidden="true">
    <div class="logout-modal__backdrop" data-fechar-saida></div>
    <div class="logout-modal__card" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title">
        <button type="button" class="logout-modal__close" data-fechar-saida aria-label="Fechar confirmação">
            <span aria-hidden="true">&times;</span>
        </button>
        <div class="logout-modal__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24">
                <path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5"></path>
                <path d="M15 16l4-4-4-4"></path>
                <path d="M19 12H8"></path>
            </svg>
        </div>
        <span class="logout-modal__label">Encerrar sessão</span>
        <h2 id="logout-modal-title">Deseja sair da sua conta?</h2>
        <p>Você precisará entrar novamente para acessar seus pedidos e dados.</p>
        <div class="logout-modal__actions">
            <button type="button" class="logout-modal__cancel" data-fechar-saida>Cancelar</button>
            <button type="button" class="logout-modal__confirm" data-confirmar-saida-final>
                Sair da conta
            </button>
        </div>
    </div>
</div>

<script>
function mostrarSecao(id, botao) {
    document.querySelectorAll('.secao').forEach(secao => {
        secao.classList.remove('ativa');
    });

    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('ativo');
    });

    document.getElementById(id).classList.add('ativa');
    botao.classList.add('ativo');
}
function mostrarSecao(id, botao) {
    document.querySelectorAll('.secao').forEach(secao => {
        secao.classList.remove('ativa');
    });

    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('ativo');
    });

    document.getElementById(id).classList.add('ativa');
    botao.classList.add('ativo');
}

// Validação personalizada dos formulários
document.querySelectorAll('form[novalidate]').forEach(form => {

    const campos = form.querySelectorAll('input[required]');

    function validarCampo(campo) {
        const valor = campo.value.trim();
        const numero = valor.replace(/\D/g, '');
        let erro = '';

        if (valor === '') {
            const mensagens = {
                nome: 'Preencha seu nome.',
                cpf: 'Preencha o CPF.',
                telefone: 'Preencha o telefone.',
                rua: 'Preencha a rua.',
                numero: 'Informe o número.',
                bairro: 'Preencha o bairro.',
                cidade: 'Preencha a cidade.',
                estado: 'Informe o estado.',
                cep: 'Preencha o CEP.'
            };

            erro = mensagens[campo.name] || 'Preencha este campo.';

        } else if (campo.name === 'cpf' && numero.length !== 11) {
            erro = 'O CPF deve conter 11 números.';

        } else if (campo.name === 'telefone' && ![10, 11].includes(numero.length)) {
            erro = 'Informe um telefone válido.';

        } else if (campo.name === 'cep' && numero.length !== 8) {
            erro = 'O CEP deve conter exatamente 8 números.';

        } else if (campo.name === 'estado' && valor.length !== 2) {
            erro = 'Informe a sigla do estado.';

        } else if (campo.name === 'numero' && Number(valor) <= 0) {
            erro = 'Informe um número válido.';
        }

        let mensagem = campo.parentElement.querySelector('.erro-campo');

        if (!mensagem) {
            mensagem = document.createElement('small');
            mensagem.className = 'erro-campo';
            campo.insertAdjacentElement('afterend', mensagem);
        }

        mensagem.textContent = erro;
        mensagem.style.display = erro ? 'block' : 'none';

        campo.classList.toggle('campo-invalido', erro !== '');

        return erro === '';
    }

    campos.forEach(campo => {

        campo.addEventListener('blur', () => {
            validarCampo(campo);
        });

        campo.addEventListener('input', () => {
            validarCampo(campo);
        });

    });

    form.addEventListener('submit', function(event) {
        let valido = true;

        campos.forEach(campo => {
            if (!validarCampo(campo)) {
                valido = false;
            }
        });

        if (!valido) {
            event.preventDefault();
        }
    });

});
// Busca automática de endereço pelo CEP
document.querySelectorAll('.endereco-card, form[novalidate]').forEach(form => {

    if (!form.querySelector('[data-campo="cep"]')) {
        return;
    }

    const campoCEP = form.querySelector('[data-campo="cep"]');

    campoCEP.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 8);
    });

    campoCEP.addEventListener('blur', async function() {

        const cep = this.value.replace(/\D/g, '');

        if (cep.length !== 8) {
            return;
        }

        try {
            const resposta = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
            const dados = await resposta.json();

            if (dados.erro) {
                alert('CEP não encontrado.');
                return;
            }

            form.querySelector('[data-campo="rua"]').value = dados.logradouro || '';
            form.querySelector('[data-campo="bairro"]').value = dados.bairro || '';
            form.querySelector('[data-campo="cidade"]').value = dados.localidade || '';
            form.querySelector('[data-campo="estado"]').value = dados.uf || '';

        } catch (erro) {
            alert('Não foi possível consultar o CEP. Tente novamente.');
        }

    });

});

const botaoAbrirSaida = document.querySelector('[data-confirmar-saida]');
const modalSaida = document.querySelector('[data-modal-saida]');
const botaoConfirmarSaida = document.querySelector('[data-confirmar-saida-final]');
const botoesFecharSaida = document.querySelectorAll('[data-fechar-saida]');
const formularioSaida = document.querySelector('.logout-form');
const botaoTemaPerfil = document.querySelector('[data-profile-theme-toggle]');

function abrirModalSaida() {
    if (!modalSaida) return;
    modalSaida.classList.add('is-open');
    modalSaida.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');

    const botaoCancelar = modalSaida.querySelector('.logout-modal__cancel');
    if (botaoCancelar) botaoCancelar.focus();
}

function fecharModalSaida() {
    if (!modalSaida) return;
    modalSaida.classList.remove('is-open');
    modalSaida.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');

    if (botaoAbrirSaida) botaoAbrirSaida.focus();
}

if (botaoAbrirSaida) {
    botaoAbrirSaida.addEventListener('click', abrirModalSaida);
}

botoesFecharSaida.forEach((botao) => {
    botao.addEventListener('click', fecharModalSaida);
});

if (botaoConfirmarSaida && formularioSaida) {
    botaoConfirmarSaida.addEventListener('click', () => {
        formularioSaida.submit();
    });
}

document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape' && modalSaida && modalSaida.classList.contains('is-open')) {
        fecharModalSaida();
    }
});

if (botaoTemaPerfil) {
    botaoTemaPerfil.addEventListener('click', () => {
        const alternadorCabecalho = document.querySelector('[data-theme-toggle]');
        if (alternadorCabecalho) alternadorCabecalho.click();
    });
}
</script>
<?php include('../geral/footer.php'); ?>
</body>
</html>
