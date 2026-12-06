<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/../geral/conexao.php';

$redirecionar = static function ($status) {
    header('Location: usuarios.php?tipo_status=' . rawurlencode($status));
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $redirecionar('invalido');
}

if (!$con) {
    error_log('Falha de conexão ao alterar o tipo de usuário.');
    $redirecionar('erro');
}

$idAdmin = (int) ($_SESSION['id_usuario'] ?? 0);
if ($idAdmin < 1) {
    header('Location: ../auth/Cadastro_mega_store.php?modo=login');
    exit;
}

$stmtAdmin = mysqli_prepare($con, 'SELECT tipo FROM tb_usuario WHERE id_usuario = ? LIMIT 1');
if (
    !$stmtAdmin ||
    !mysqli_stmt_bind_param($stmtAdmin, 'i', $idAdmin) ||
    !mysqli_stmt_execute($stmtAdmin)
) {
    error_log('Falha ao validar permissão para alterar tipo de usuário.');
    $redirecionar('erro');
}
$adminResult = mysqli_stmt_get_result($stmtAdmin);
if (!$adminResult) {
    mysqli_stmt_close($stmtAdmin);
    error_log('Falha ao carregar perfil para validar alteração de tipo de usuário.');
    $redirecionar('erro');
}
$admin = mysqli_fetch_assoc($adminResult);
mysqli_stmt_close($stmtAdmin);
if ((int) ($admin['tipo'] ?? 0) !== 1) {
    header('Location: ../auth/Cadastro_mega_store.php?modo=login');
    exit;
}

$tokenEnviado = $_POST['csrf_token'] ?? '';
$tokenSessao = $_SESSION['admin_user_type_token'] ?? '';
if (
    !is_string($tokenEnviado) ||
    !is_string($tokenSessao) ||
    $tokenSessao === '' ||
    !hash_equals($tokenSessao, $tokenEnviado)
) {
    $redirecionar('expirado');
}

$idUsuario = filter_var($_POST['id_usuario'] ?? null, FILTER_VALIDATE_INT);
$tipoRecebido = $_POST['tipo'] ?? null;
if (
    $idUsuario === false ||
    $idUsuario < 1 ||
    !is_string($tipoRecebido) ||
    !in_array($tipoRecebido, ['0', '1'], true)
) {
    $redirecionar('invalido');
}

$tipoDesejado = (int) $tipoRecebido;
if ($idUsuario === $idAdmin && $tipoDesejado === 0) {
    $redirecionar('propria_conta');
}

if (!mysqli_begin_transaction($con)) {
    error_log('Falha ao iniciar transação para alterar tipo de usuário.');
    $redirecionar('erro');
}

$stmtAlvo = mysqli_prepare(
    $con,
    'SELECT tipo FROM tb_usuario WHERE id_usuario = ? FOR UPDATE'
);
if (
    !$stmtAlvo ||
    !mysqli_stmt_bind_param($stmtAlvo, 'i', $idUsuario) ||
    !mysqli_stmt_execute($stmtAlvo)
) {
    mysqli_rollback($con);
    error_log('Falha ao localizar usuário para alteração de tipo.');
    $redirecionar('erro');
}
$alvoResult = mysqli_stmt_get_result($stmtAlvo);
if (!$alvoResult) {
    mysqli_stmt_close($stmtAlvo);
    mysqli_rollback($con);
    error_log('Falha ao carregar o usuário para alteração de tipo.');
    $redirecionar('erro');
}
$usuarioAlvo = mysqli_fetch_assoc($alvoResult);
mysqli_stmt_close($stmtAlvo);
if (!$usuarioAlvo) {
    mysqli_rollback($con);
    $redirecionar('nao_encontrado');
}

$tipoAtual = (int) $usuarioAlvo['tipo'];
if ($tipoAtual === 1 && $tipoDesejado === 0) {
    $stmtAdmins = mysqli_prepare($con, 'SELECT id_usuario FROM tb_usuario WHERE tipo = 1 FOR UPDATE');
    if (!$stmtAdmins || !mysqli_stmt_execute($stmtAdmins)) {
        mysqli_rollback($con);
        error_log('Falha ao verificar os administradores antes do rebaixamento.');
        $redirecionar('erro');
    }
    $adminsResult = mysqli_stmt_get_result($stmtAdmins);
    if (!$adminsResult) {
        mysqli_stmt_close($stmtAdmins);
        mysqli_rollback($con);
        error_log('Falha ao carregar administradores antes do rebaixamento.');
        $redirecionar('erro');
    }
    $totalAdministradores = mysqli_num_rows($adminsResult);
    mysqli_stmt_close($stmtAdmins);
    if ($totalAdministradores <= 1) {
        mysqli_rollback($con);
        $redirecionar('ultimo_admin');
    }
}

$stmtAtualizar = mysqli_prepare(
    $con,
    'UPDATE tb_usuario SET tipo = ? WHERE id_usuario = ?'
);
if (
    !$stmtAtualizar ||
    !mysqli_stmt_bind_param($stmtAtualizar, 'ii', $tipoDesejado, $idUsuario) ||
    !mysqli_stmt_execute($stmtAtualizar)
) {
    mysqli_rollback($con);
    error_log('Falha ao atualizar tipo do usuário.');
    $redirecionar('erro');
}
mysqli_stmt_close($stmtAtualizar);

if (!mysqli_commit($con)) {
    mysqli_rollback($con);
    error_log('Falha ao confirmar a alteração de tipo do usuário.');
    $redirecionar('erro');
}

$redirecionar('sucesso');
