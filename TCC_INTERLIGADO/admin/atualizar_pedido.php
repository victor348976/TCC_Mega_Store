<?php
mysqli_report(MYSQLI_REPORT_OFF);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../geral/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: gerenciar_pedidos.php');
    exit;
}

$idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
$tipoUsuario = 0;

if ($idUsuario > 0) {
    $sqlUsuario = 'SELECT tipo FROM tb_usuario WHERE id_usuario = ? LIMIT 1';
    $stmtUsuario = mysqli_prepare($con, $sqlUsuario);
    mysqli_stmt_bind_param($stmtUsuario, 'i', $idUsuario);
    mysqli_stmt_execute($stmtUsuario);
    $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtUsuario));
    mysqli_stmt_close($stmtUsuario);
    $tipoUsuario = (int) ($usuario['tipo'] ?? 0);
}

if ($tipoUsuario !== 1) {
    header('Location: ../auth/Cadastro_mega_store.php');
    exit;
}

$idVenda = (int) ($_POST['id_venda'] ?? 0);
$statusVenda = trim((string) ($_POST['status_venda'] ?? ''));
$origem = ($_POST['origem'] ?? '') === 'usuarios.php'
    ? 'usuarios.php'
    : 'gerenciar_pedidos.php';

$statusPermitidos = [
    'Pendente',
    'Aguardando pagamento',
    'Pago',
    'Enviado',
    'Entregue',
    'Cancelado',
];

if ($idVenda <= 0 || !in_array($statusVenda, $statusPermitidos, true)) {
    header('Location: ' . $origem . '?erro=1');
    exit;
}

mysqli_begin_transaction($con);

try {
    $sqlVenda = 'UPDATE tb_venda SET status_venda = ? WHERE id_venda = ?';
    $stmtVenda = mysqli_prepare($con, $sqlVenda);
    mysqli_stmt_bind_param($stmtVenda, 'si', $statusVenda, $idVenda);

    if (!mysqli_stmt_execute($stmtVenda)) {
        throw new RuntimeException('Não foi possível atualizar o pedido.');
    }
    mysqli_stmt_close($stmtVenda);

    $sqlExistencia = 'SELECT id_venda FROM tb_venda WHERE id_venda = ? LIMIT 1';
    $stmtExistencia = mysqli_prepare($con, $sqlExistencia);
    mysqli_stmt_bind_param($stmtExistencia, 'i', $idVenda);
    mysqli_stmt_execute($stmtExistencia);
    $pedidoExiste = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtExistencia));
    mysqli_stmt_close($stmtExistencia);

    if (!$pedidoExiste) {
        throw new RuntimeException('Pedido não encontrado.');
    }

    $pagamentoConfirmado = in_array($statusVenda, ['Pago', 'Enviado', 'Entregue'], true);
    $statusPagamento = $pagamentoConfirmado ? 1 : 0;
    $dataPagamento = $pagamentoConfirmado ? date('Y-m-d') : null;

    $sqlPagamento = 'UPDATE tb_pagamento
                     SET status_pagamento = ?,
                         data_pagamento = CASE
                             WHEN ? = 1 AND (data_pagamento IS NULL OR data_pagamento = "")
                             THEN ?
                             ELSE data_pagamento
                         END
                     WHERE id_venda = ?';
    $stmtPagamento = mysqli_prepare($con, $sqlPagamento);
    mysqli_stmt_bind_param(
        $stmtPagamento,
        'issi',
        $statusPagamento,
        $statusPagamento,
        $dataPagamento,
        $idVenda
    );

    if (!mysqli_stmt_execute($stmtPagamento)) {
        throw new RuntimeException('Não foi possível atualizar o pagamento.');
    }
    mysqli_stmt_close($stmtPagamento);

    mysqli_commit($con);
    header('Location: ' . $origem . '?sucesso=1');
    exit;
} catch (Throwable $e) {
    mysqli_rollback($con);
    error_log('Erro ao atualizar pedido: ' . $e->getMessage());
    header('Location: ' . $origem . '?erro=1');
    exit;
}
