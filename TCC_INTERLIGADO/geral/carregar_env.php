<?php
function carregarConfiguracaoEnv($caminhoEnv)
{
    if (!is_file($caminhoEnv)) {
        return;
    }

    $linhas = file($caminhoEnv, FILE_IGNORE_NEW_LINES);
    if ($linhas === false) {
        error_log('Não foi possível ler o arquivo .env.resenha');
        return;
    }

    $variaveisPermitidas = [
        'APP_BASE_URL',
        'SMTP_HOST',
        'SMTP_PORT',
        'SMTP_SECURE',
        'SMTP_USERNAME',
        'SMTP_PASSWORD',
        'SMTP_FROM_EMAIL',
        'SMTP_FROM_NAME',
    ];

    foreach ($linhas as $indice => $linha) {
        if ($indice === 0) {
            $linha = preg_replace('/^\xEF\xBB\xBF/', '', $linha);
        }

        $linha = trim($linha);
        if ($linha === '' || $linha[0] === '#') {
            continue;
        }

        if (!preg_match('/^(?:export\s+)?([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/', $linha, $partes)) {
            error_log('Linha inválida no arquivo .env.resenha: ' . ($indice + 1));
            continue;
        }

        $nome = $partes[1];
        if (!in_array($nome, $variaveisPermitidas, true)) {
            continue;
        }

        $valor = trim($partes[2]);
        if ($valor !== '' && ($valor[0] === '"' || $valor[0] === "'")) {
            $aspas = $valor[0];
            if (substr($valor, -1) !== $aspas) {
                error_log('Valor sem aspas de fechamento no arquivo .env.resenha, linha ' . ($indice + 1));
                continue;
            }
            $valor = substr($valor, 1, -1);
        } else {
            $valor = preg_replace('/\s+#.*$/', '', $valor);
        }

        if (getenv($nome) === false) {
            putenv($nome . '=' . $valor);
            $_ENV[$nome] = $valor;
        }
    }
}

carregarConfiguracaoEnv(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env.resenha');
