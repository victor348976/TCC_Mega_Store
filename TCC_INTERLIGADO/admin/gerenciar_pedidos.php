<?php
mysqli_report(MYSQLI_REPORT_OFF);
include __DIR__ . '/../geral/conexao.php';

$pedidos = [];
$erroConsulta = '';
$sucessoConsulta = isset($_GET['sucesso']);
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
$pedidosSql = mysqli_query(
    $con,
    "SELECT v.id_venda, v.data_pedido, v.status_venda, v.valor_total,
            u.nome_usuario, COALESCE(SUM(pv.quantidade), 0) AS quantidade_itens
     FROM tb_venda AS v
     LEFT JOIN tb_usuario AS u ON u.id_usuario = v.id_usuario
     LEFT JOIN tb_produto_venda AS pv ON pv.id_venda = v.id_venda
     GROUP BY v.id_venda, v.data_pedido, v.status_venda, v.valor_total, u.nome_usuario
     ORDER BY v.data_pedido DESC, v.id_venda DESC
     LIMIT 100"
);
if ($pedidosSql) {
    $pedidos = mysqli_fetch_all($pedidosSql, MYSQLI_ASSOC);
} else {
    $erroConsulta = 'Não foi possível carregar os pedidos.';
    error_log('Falha ao consultar pedidos no painel administrativo.');
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
  <link rel="icon" href="../imagens_design/megastore_icon.png" type="image/png">
  <title>Pedidos | Mega Store</title>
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
    <h1>Pedidos</h1>
    <p class="sub">Acompanhe os pedidos realizados na Mega Store.</p>
    <div class="divider"></div>

    <?php if ($erroConsulta !== ''): ?>
      <div class="alert-box error" role="alert"><?= htmlspecialchars($erroConsulta, ENT_QUOTES, 'UTF-8') ?></div>
        <?php elseif (isset($_GET['erro'])): ?>
          <div class="alert-box error" role="alert">Não foi possível atualizar o pedido.</div>
        <?php elseif ($sucessoConsulta): ?>
          <div class="alert-box success" role="status">Status do pedido atualizado com sucesso.</div>
    <?php else: ?>
      <section class="card">
        <h2>Pedidos recentes</h2>
        <?php if ($pedidos): ?>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Pedido</th>
                  <th>Cliente</th>
                  <th>Data</th>
                  <th>Itens</th>
                  <th>Total</th>
                  <th>Status</th>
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
                        <input type="hidden" name="origem" value="gerenciar_pedidos.php">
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
    <?php endif; ?>
  </main>
</body>
</html>
