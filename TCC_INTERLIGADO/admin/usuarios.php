<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_OFF);
include __DIR__ . '/../geral/conexao.php';

$idUsuarioSessao = (int) ($_SESSION['id_usuario'] ?? 0);
if ($idUsuarioSessao < 1) {
    header('Location: ../auth/Cadastro_mega_store.php?modo=login');
    exit;
}
if (!$con) {
    error_log('Falha de conexão ao validar acesso ao painel de usuários.');
    http_response_code(500);
    exit('Não foi possível validar o acesso ao painel.');
}

$stmtAdmin = mysqli_prepare($con, 'SELECT tipo FROM tb_usuario WHERE id_usuario = ? LIMIT 1');
if (
    !$stmtAdmin ||
    !mysqli_stmt_bind_param($stmtAdmin, 'i', $idUsuarioSessao) ||
    !mysqli_stmt_execute($stmtAdmin)
) {
    error_log('Falha ao validar acesso ao painel de usuários.');
    http_response_code(500);
    exit('Não foi possível validar o acesso ao painel.');
}
$adminResult = mysqli_stmt_get_result($stmtAdmin);
if (!$adminResult) {
    mysqli_stmt_close($stmtAdmin);
    error_log('Falha ao carregar o perfil do usuário no painel administrativo.');
    http_response_code(500);
    exit('Não foi possível validar o acesso ao painel.');
}
$usuarioSessao = mysqli_fetch_assoc($adminResult);
mysqli_stmt_close($stmtAdmin);
if ((int) ($usuarioSessao['tipo'] ?? 0) !== 1) {
    header('Location: ../auth/Cadastro_mega_store.php?modo=login');
    exit;
}

if (empty($_SESSION['admin_user_type_token'])) {
    $_SESSION['admin_user_type_token'] = bin2hex(random_bytes(32));
}
$tokenTipoUsuario = $_SESSION['admin_user_type_token'];

$usuarios = [];
$pedidos = [];
$erroUsuarios = '';
$erroPedidos = '';
$sucessoPedidos = isset($_GET['sucesso']);
$mensagensTipoUsuario = [
    'sucesso' => ['Tipo de usuário atualizado com sucesso.', 'success'],
    'erro' => ['Não foi possível alterar o tipo do usuário.', 'error'],
    'invalido' => ['Os dados enviados são inválidos.', 'error'],
    'expirado' => ['A solicitação expirou. Atualize a página e tente novamente.', 'error'],
    'propria_conta' => ['Você não pode rebaixar sua própria conta.', 'error'],
    'ultimo_admin' => ['O último administrador não pode ser rebaixado.', 'error'],
    'nao_encontrado' => ['Usuário não encontrado.', 'error'],
];
$tipoUsuarioStatus = isset($_GET['tipo_status']) && is_string($_GET['tipo_status'])
    ? ($_GET['tipo_status'])
    : '';
$mensagemTipoUsuario = $mensagensTipoUsuario[$tipoUsuarioStatus] ?? null;
$statusPermitidos = [
    'Pendente',
    'Aguardando pagamento',
    'Pago',
    'Enviado',
    'Entregue',
    'Cancelado',
];
$statusBadge = static function ($status) {
    $status = mb_strtoupper(trim((string) $status), 'UTF-8');
    if ($status === 'PAGO' || $status === 'ENVIADO' || $status === 'ENTREGUE') {
        return 'badge--ok';
    }
    if ($status === 'CANCELADO') {
        return 'badge--cancelled';
    }
    return 'badge--muted';
};
$usuariosSql = mysqli_query(
    $con,
    'SELECT id_usuario, nome_usuario, email, numero, tipo, data_cadastro
     FROM tb_usuario
     ORDER BY id_usuario DESC'
);
$pedidosSql = mysqli_query(
    $con,
    'SELECT v.id_venda, v.data_pedido, v.status_venda, v.valor_total,
            u.nome_usuario, COALESCE(SUM(pv.quantidade), 0) AS quantidade_itens
     FROM tb_venda AS v
     LEFT JOIN tb_usuario AS u ON u.id_usuario = v.id_usuario
     LEFT JOIN tb_produto_venda AS pv ON pv.id_venda = v.id_venda
     GROUP BY v.id_venda, v.data_pedido, v.status_venda, v.valor_total, u.nome_usuario
     ORDER BY v.data_pedido DESC, v.id_venda DESC
     LIMIT 100'
);

if ($usuariosSql) {
    $usuarios = mysqli_fetch_all($usuariosSql, MYSQLI_ASSOC);
    $totalAdministradores = count(array_filter(
        $usuarios,
        static fn ($usuario) => (int) $usuario['tipo'] === 1
    ));
} else {
    $totalAdministradores = 0;
    $erroUsuarios = 'Não foi possível carregar os usuários.';
    error_log('Falha ao consultar usuários no painel administrativo.');
}

if ($pedidosSql) {
    $pedidos = mysqli_fetch_all($pedidosSql, MYSQLI_ASSOC);
} else {
    $erroPedidos = 'Não foi possível carregar os pedidos.';
    error_log('Falha ao consultar pedidos no painel administrativo.');
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="../imagens_design/megastore_icon.png" type="image/png">
  <title>Pedidos e usuários | Mega Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <?php
  $paginaAdminAtiva = 'pedidos';
  include __DIR__ . '/header.php';
  ?>

  <main class="page">
    <span class="label">Administração</span>
    <h1>Pedidos e usuários</h1>
    <p class="sub">Consulte os pedidos recentes e os usuários cadastrados na Mega Store.</p>
    <div class="divider"></div>

    <section class="card">
      <h2>Pedidos recentes</h2>
      <?php if (isset($_GET['erro'])): ?>
        <div class="alert-box error" role="alert">Não foi possível atualizar o pedido.</div>
      <?php elseif ($sucessoPedidos): ?>
        <div class="alert-box success" role="status">Status do pedido atualizado com sucesso.</div>
      <?php elseif ($erroPedidos !== ''): ?>
        <div class="alert-box error" role="alert"><?= htmlspecialchars($erroPedidos, ENT_QUOTES, 'UTF-8') ?></div>
      <?php elseif ($pedidos): ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Pedido</th>
                <th>Cliente</th>
                <th>Data</th>
                <th>Itens</th>
                <th>Total</th>
                <th>Alterar status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pedidos as $pedido): ?>
                <?php $status = trim((string) $pedido['status_venda']); ?>
                <tr>
                  <td>#<?= (int) $pedido['id_venda'] ?></td>
                  <td><?= htmlspecialchars((string) ($pedido['nome_usuario'] ?? 'Usuário indisponível'), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= !empty($pedido['data_pedido']) ? date('d/m/Y', strtotime($pedido['data_pedido'])) : '—' ?></td>
                  <td><?= (int) $pedido['quantidade_itens'] ?></td>
                  <td>R$ <?= number_format((float) $pedido['valor_total'], 2, ',', '.') ?></td>
                  <td>
                    <span class="badge <?= $statusBadge($status) ?>"><?= htmlspecialchars($status !== '' ? $status : 'Sem status', ENT_QUOTES, 'UTF-8') ?></span>
                    <form class="status-form" action="atualizar_pedido.php" method="post">
                      <input type="hidden" name="id_venda" value="<?= (int) $pedido['id_venda'] ?>">
                      <input type="hidden" name="origem" value="usuarios.php">
                      <select name="status_venda" aria-label="Novo status do pedido #<?= (int) $pedido['id_venda'] ?>">
                        <?php foreach ($statusPermitidos as $statusOpcao): ?>
                          <option value="<?= htmlspecialchars($statusOpcao, ENT_QUOTES, 'UTF-8') ?>"<?= $status === $statusOpcao ? ' selected' : '' ?>><?= htmlspecialchars($statusOpcao, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button class="btn btn--o" type="submit">Salvar</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="muted table-note">Exibindo até 100 pedidos mais recentes.</p>
      <?php else: ?>
        <div class="empty-state">Ainda não há pedidos cadastrados.</div>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Usuários cadastrados</h2>
      <?php if ($mensagemTipoUsuario !== null): ?>
        <div class="alert-box <?= htmlspecialchars($mensagemTipoUsuario[1], ENT_QUOTES, 'UTF-8') ?>" role="<?= $mensagemTipoUsuario[1] === 'error' ? 'alert' : 'status' ?>">
          <?= htmlspecialchars($mensagemTipoUsuario[0], ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>
      <?php if ($erroUsuarios !== ''): ?>
        <div class="alert-box error" role="alert"><?= htmlspecialchars($erroUsuarios, ENT_QUOTES, 'UTF-8') ?></div>
      <?php elseif ($usuarios): ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Nome</th>
                <th>E-mail</th>
                <th>Telefone</th>
                <th>Tipo</th>
                <th>Alterar tipo</th>
                <th>Cadastro</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usuarios as $usuario): ?>
                <tr>
                  <td>#<?= (int) $usuario['id_usuario'] ?></td>
                  <td><?= htmlspecialchars((string) $usuario['nome_usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string) $usuario['email'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string) $usuario['numero'], ENT_QUOTES, 'UTF-8') ?></td>
                  <?php $tipoAtual = (int) $usuario['tipo']; ?>
                  <td><?= $tipoAtual === 1 ? 'Admin' : 'Cliente' ?></td>
                  <td>
                    <?php if ((int) $usuario['id_usuario'] === $idUsuarioSessao): ?>
                      <span class="muted">Sua conta</span>
                    <?php else: ?>
                      <form class="role-form" action="atualizar_tipo_usuario.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenTipoUsuario, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id_usuario" value="<?= (int) $usuario['id_usuario'] ?>">
                        <select name="tipo" aria-label="Tipo de <?= htmlspecialchars((string) $usuario['nome_usuario'], ENT_QUOTES, 'UTF-8') ?>">
                          <option value="0"<?= $tipoAtual === 0 ? ' selected' : '' ?><?= $tipoAtual === 1 && $totalAdministradores <= 1 ? ' disabled' : '' ?>>Usuário comum</option>
                          <option value="1"<?= $tipoAtual === 1 ? ' selected' : '' ?>>Administrador</option>
                        </select>
                        <button class="btn btn--o" type="submit">Salvar</button>
                      </form>
                    <?php endif; ?>
                  </td>
                  <td><?= !empty($usuario['data_cadastro']) ? date('d/m/Y', strtotime($usuario['data_cadastro'])) : '—' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">Ainda não há usuários cadastrados.</div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
