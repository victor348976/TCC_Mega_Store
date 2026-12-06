   <?php
        include("../geral/conexao.php");
        if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
        $mail = '';
        $tel = '';
        $senha = '';
        $repsenha = '';
        $email = '';
        $mailErro = '';
        $telErro = '';
        $senhaErro = '';
        $repsenhaErro = '';
        $loginEmailErro = '';
        $loginSenhaErro = '';
        $termosErro = '';


        $alerta = array(
            'tipo' => '',
            'texto' => ''
        );
        $modoAtual = (($_GET['modo'] ?? '') === 'login') ? 'login' : 'cadastro';
   ?>
   <?php
   //CADASTRO USUUUUUUUUUUUU
    $data = date('Y/m/d');
    //echo "$data";
     if(isset($_POST["cadastrar"])){
       $user="";//$_POST["user"];
       $mail = isset($_POST["mail"]) ? trim($_POST["mail"]) : '';
       $tel = isset($_POST["tel"]) ? trim($_POST["tel"]) : '';
       $telefone = preg_replace('/\D/', '', $tel);
       $senha = isset($_POST["senha"]) ? $_POST["senha"] : '';
       $repsenha = isset($_POST["repsenha"]) ? $_POST["repsenha"] : '';

       $mailErro = '';
$telErro = '';
$senhaErro = '';
$repsenhaErro = '';
$termosErro = '';

if (!isset($_POST['aceito_termos_cadastro'])) {
    $termosErro = 'Você precisa concordar com os Termos e Condições.';
}

       if($mail == ''){
         $mailErro = 'Digite seu email';
       }
       if($telefone == ''){
         $telErro = 'Digite seu telefone';
       }
       if ($tel !== '' && !in_array(strlen($telefone), [10, 11])) {
         $telErro = 'Digite um telefone válido';
        }
      
       if($senha == ''){
         $senhaErro = 'Digite a senha';
       }
       if($repsenha == ''){
         $repsenhaErro = 'Repita a senha';
       }

       if($senha != $repsenha && $senha != '' && $repsenha != ''){
         $repsenhaErro = 'As senhas não coincidem';
       }

       //variaveis para verificar se a senha é valida
        $tamanhoMinimo = false;
        $temMaiuscula = false;
        $temMinuscula = false;
        $temNumero = false;
        $temEspaco = false;
       for ($i = 0; $i < strlen($senha); $i++) {
          $char = $senha[$i];
          if (strlen($senha) >= 8) {
              $tamanhoMinimo = true;
          }
          if (ctype_upper($char)) {
              $temMaiuscula = true;
          }
          if (ctype_lower($char)) {
              $temMinuscula = true;
          }
          if (ctype_digit($char)) {
              $temNumero = true;
          }
          if ($char == " ") {
              $temEspaco = true;
          }
       }

      if($senha != '' && !$tamanhoMinimo){
        $senhaErro = 'A senha deve ter no mínimo 8 caracteres';
      }
      if($senha != '' && !$temMaiuscula){
        $senhaErro = 'A senha deve ter pelo menos 1 letra maiúscula';
      }
      if($senha != '' && !$temMinuscula){
        $senhaErro = 'A senha deve ter pelo menos 1 letra minúscula';
      }
      if($senha != '' && !$temNumero){
        $senhaErro = 'A senha deve ter pelo menos 1 número';
      }
      if($temEspaco){
        $senhaErro = 'A senha não pode conter espaços';
      }
      

      $sql = "SELECT *
              FROM tb_usuario
              WHERE email = '$mail'";
      $r = mysqli_query($con, $sql);
      if ($mail != '' && mysqli_num_rows($r) > 0) {
        $mailErro = 'Este email já está cadastrado';
      }

       if (
    $mailErro == '' &&
    $telErro == '' &&
    $senhaErro == '' &&
    $repsenhaErro == '' &&
    $termosErro == ''
) {
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        $sql = "INSERT INTO tb_usuario (nome_usuario, email, senha, numero, tipo, data_cadastro, modo_tela) 
                VALUES ('$user', '$mail', '$senha_hash', '$telefone', '0', '$data', '0')";
         $r= mysqli_query($con,$sql);
         $_SESSION['id_usuario'] = mysqli_insert_id($con);
         $_SESSION['usuario_logado'] = true;

         $alerta['tipo'] = 'sucesso';
         $alerta['texto'] = 'Usuario cadastrado com sucesso.';
         header("Location: ../home/Tl_principal.php");
         exit;
       }
     }
     //LOGIN USUUUUUUUUUUUU
     if(isset($_POST["login"])){
        $modoAtual = 'login';
                $email = isset($_POST["loginmail"]) ? trim($_POST["loginmail"]) : '';
                $senha = isset($_POST["loginsenha"]) ? $_POST["loginsenha"] : '';
                $loginEmailErro = '';
                $loginSenhaErro = '';
                $termosErro = '';
                $loginTermosErro = '';

if (!isset($_POST['aceito_termos_login'])) {
    $loginTermosErro = 'Você precisa concordar com os Termos e Condições.';
}
                if($email == ''){
                    $loginEmailErro = 'Digite o email';
                }
                if($senha == ''){
                    $loginSenhaErro = 'Digite a senha';
                }

                if (
    $loginEmailErro == '' &&
    $loginSenhaErro == '' &&
    $loginTermosErro == ''
) {
                    $sql = "SELECT * 
                            FROM tb_usuario 
                            WHERE email = '$email'";
                    $r = mysqli_query($con, $sql);
                    if (mysqli_num_rows($r) > 0) {
                     $usuario = mysqli_fetch_assoc($r);
                        if(password_verify($senha, $usuario["senha"])){  
                            $_SESSION['id_usuario'] = $usuario['id_usuario'];
                            $_SESSION['usuario_logado'] = true;
                            $alerta['tipo'] = 'sucesso';
                            $alerta['texto'] = 'Login realizado com sucesso!';
                            if($usuario['tipo'] == 1){
                                header("Location: ../admin/index.php");
                                exit;
                            }else{
                                header("Location: ../home/Tl_principal.php");
                                exit;
                            }
                            
                        }else{
                            $loginSenhaErro = 'Senha incorreta';
                        }
                    } else {
                        $loginEmailErro = 'Email não encontrado';
                    }
                }

                if($loginEmailErro != '' || $loginSenhaErro != ''){
                    $alerta['tipo'] = 'erro';
                    $alerta['texto'] = $loginEmailErro != '' ? $loginEmailErro : $loginSenhaErro;
                }
             }
    ?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../imagens_design/megastore_icon.png">
    <title>Mega Store - Login e Cadastro</title>
    
    <!-- Importing Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Importing FontAwesome -->
    <script src="https://kit.fontawesome.com/64d58efce2.js" crossorigin="anonymous"></script>
    
    <link rel="stylesheet" href="../mega-store/css/style.css">
    <link rel="stylesheet" href="../geral/css/cabecalho.css">
    <link rel="stylesheet" href="Cadastro_mega_store.css">
    <link rel="stylesheet" href="../geral/css/footer.css">
</head>

<body>
    <?php include ('../geral/head.php'); ?>
    <div class="container<?= $modoAtual === 'login' ? ' sign-in-mode' : '' ?>" id="container">
        <!-- lado esquerdo: area de cadastro -->
        <div class="form-container">
            <div class="forms-wrapper">

                <!-- Cadastro Form -->
                <form method="POST" action="" class="account-form sign-up-form" id="formcad">
                    
                    <h2 class="title">Criar nova conta</h2>
                    <p class="subtitle">Junte-se à Mega Store e aproveite ofertas exclusivas.</p>

                    <div class="input-wrap">
                        <div class="input-field">
                            <i class="fas fa-envelope"></i>
                            <input type="email" placeholder="Email" name="mail" id="mailcad" value="<?= htmlspecialchars($mail ?? '') ?>" />
                        </div>
                        <?php if (!empty($mailErro)): ?>
                            <div class="zara-field-error" role="alert"><?= htmlspecialchars($mailErro) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="input-wrap">
    <div class="input-field">
        <i class="fas fa-lock"></i>
        <input type="password" placeholder="Senha" name="senha" id="senhaCadastro" value="<?= htmlspecialchars($senha ?? '') ?>" />

        <button type="button" class="toggle-password" data-target="senhaCadastro" aria-label="Mostrar senha">
            <img src="olho_fx.png" alt="Mostrar senha">
        </button>
    </div>
    <?php if (!empty($senhaErro)): ?>
        <div class="zara-field-error" role="alert"><?= htmlspecialchars($senhaErro) ?></div>
    <?php endif; ?>
</div>

                    <div class="input-wrap">
    <div class="input-field">
        <i class="fas fa-lock"></i>
        <input type="password" placeholder="Confirmar Senha" name="repsenha" id="repsenhaCadastro" value="<?= htmlspecialchars($repsenha ?? '') ?>" />

        <button type="button" class="toggle-password" data-target="repsenhaCadastro" aria-label="Mostrar senha">
            <img src="olho_fx.png" alt="Mostrar senha">
        </button>
    </div>
    <?php if (!empty($repsenhaErro)): ?>
        <div class="zara-field-error" role="alert"><?= htmlspecialchars($repsenhaErro) ?></div>
    <?php endif; ?>
</div>

                    <div class="input-wrap">
                        <div class="input-field">
                            <i class="fas fa-phone"></i>
                            <input type="varchar" placeholder="Telefone" id="telefone" name="tel" MAXLENGTH="15" value="<?= htmlspecialchars($tel ?? '') ?>" />
                        </div>
                        <?php if (!empty($telErro)): ?>
                            <div class="zara-field-error" role="alert"><?= htmlspecialchars($telErro) ?></div>
                        <?php endif; ?>
                    </div>

<div class="termos-aceite">
    <label for="aceitoTermosCadastro">
        <input
            type="checkbox"
            id="aceitoTermosCadastro"
            name="aceito_termos_cadastro"
            value="1"
            disabled
        >

        <span>
            Li e concordo com os
            <a href="#" id="abrirTermos">
                Termos e Condições
            </a>
            da Mega Store.
        </span>
    </label>

    <span id="statusTermos" class="status-termos">
        Para se cadastrar, abra e leia os termos até o final.
    </span>

    <?php if (!empty($termosErro)): ?>
        <div class="zara-field-error" role="alert">
            <?= htmlspecialchars($termosErro) ?>
        </div>
    <?php endif; ?>
</div>

                    <button type="submit" class="btn solid" name="cadastrar">Cadastrar-se</button>

                    <div class="divider">
                        <span>Já possui uma conta?</span>
                    </div>

                    <button type="button" class="btn outline" id="sign-in-btn">Fazer Login</button>
                    
                    
                </form>

                <!-- Login Form -->
                <form method="POST" action="" class="account-form sign-in-form" id="formlogin">
                    
                    <h2 class="title">Bem-vindo de volta!</h2>
                    <p class="subtitle">Acesse sua conta e continue comprando com a gente.</p>

                    <div class="input-wrap">
                        <div class="input-field">
                            <i class="fas fa-envelope"></i>
                            <input type="email" placeholder="Email" name="loginmail" value="<?= htmlspecialchars($email ?? '') ?>" />
                        </div>
                        <?php if (!empty($loginEmailErro)): ?>
                            <div class="zara-field-error" role="alert"><?= htmlspecialchars($loginEmailErro) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="input-wrap">
    <div class="input-field">
        <i class="fas fa-lock"></i>
        <input type="password" placeholder="Senha" name="loginsenha" id="senhaLogin" />

        <button type="button" class="toggle-password" data-target="senhaLogin" aria-label="Mostrar senha">
            <img src="olho_fx.png" alt="Mostrar senha">
        </button>
    </div>
    <?php if (!empty($loginSenhaErro)): ?>
        <div class="zara-field-error" role="alert"><?= htmlspecialchars($loginSenhaErro) ?></div>
    <?php endif; ?>
</div>
<div class="termos-aceite">
    <label for="aceitoTermosLogin">
        <input
            type="checkbox"
            id="aceitoTermosLogin"
            name="aceito_termos_login"
            value="1"
        >

        <span>
            Li e concordo com os
            <a href="#" id="abrirTermosLogin">
    Termos e Condições
</a>
            da Mega Store.
        </span>
    </label>

    <?php if (!empty($loginTermosErro)): ?>
        <div class="zara-field-error" role="alert">
            <?= htmlspecialchars($loginTermosErro) ?>
        </div>
    <?php endif; ?>
</div>
                    <button type="submit" class="btn solid" name="login">Fazer Login</button>
                    <a href="esquece_senha.php" style="text-decoration: underline;">Esqueceu sua senha?</a>

                    <div class="divider">
                        <span>Não possui uma conta?</span>
                    </div>

                    <button type="button" class="btn outline" id="sign-up-btn">Cadastrar-se</button>
                </form>

            </div>
        </div>

        <!-- Lado das imagens -->
<div class="carousel-container">
    <div class="carousel-content">
        <div class="carousel-overlay"></div>

        <!-- Imagem do cadastro -->
        <div class="auth-image auth-image-cadastro">
            <div class="carousel-text">
                <h2>Descubra as<br>Melhores Ofertas</h2>
                <p>Qualidade, segurança e tudo que você precisa em um só lugar.</p>
            </div>
        </div>

        <!-- Imagem do login -->
        <div class="auth-image auth-image-login">
            <div class="carousel-text">
                <h2>Bem-vindo<br>de volta</h2>
                <p>Seu estilo, suas escolhas, sua Mega Store.</p>
            </div>
        </div>
    </div>
</div>
    </div>
<!-- POP-UP DOS TERMOS -->
<div class="modal-termos" id="modalTermos">
    <div class="modal-termos-conteudo">
        <div class="modal-termos-cabecalho">
            <div>
                <h2>Termos e Condições</h2>
                <p>Mega Store | Condições de utilização</p>
            </div>

            <button type="button" id="fecharTermos" aria-label="Fechar">
                &times;
            </button>
        </div>

        <div class="modal-termos-texto" id="textoTermos">

            <h3>1. Apresentação</h3>
            <p>
                Bem-vindo à Mega Store! Estes Termos e Condições estabelecem
                as regras básicas para utilização da nossa plataforma,
                realização de compras e acesso aos serviços disponibilizados.
                Ao criar uma conta, o usuário declara estar ciente das
                condições apresentadas neste documento.
            </p>

            <h3>2. Cadastro e responsabilidade do usuário</h3>
            <p>
                Para utilizar determinadas funcionalidades, é necessário
                realizar um cadastro. O usuário compromete-se a fornecer
                informações verdadeiras, completas e atualizadas, sendo
                responsável pela utilização de sua conta e pela manutenção
                da confidencialidade de sua senha.
            </p>
            <p>
                Cada usuário deve utilizar seus próprios dados de acesso
                e comunicar à equipe da Mega Store caso identifique
                qualquer utilização não autorizada de sua conta.
            </p>

            <h3>3. Produtos e informações</h3>
            <p>
                A Mega Store disponibiliza produtos de diferentes categorias,
                incluindo roupas, acessórios, calçados e tecidos.
                As imagens, descrições, cores, tamanhos e demais características
                são apresentados para auxiliar o consumidor na escolha.
            </p>
            <p>
                As tonalidades exibidas podem apresentar pequenas diferenças
                em relação ao produto físico, dependendo das configurações
                de tela utilizadas pelo consumidor.
            </p>
            <p>
                Os tecidos são comercializados por metro, enquanto os demais
                produtos seguem suas respectivas unidades e variações.
            </p>

            <h3>4. Preços, carrinho e pedidos</h3>
            <p>
                Os valores apresentados na plataforma correspondem aos preços
                informados para cada produto. O usuário pode adicionar,
                remover e alterar quantidades de produtos no carrinho antes
                de concluir a compra.
            </p>
            <p>
                A inclusão de um produto no carrinho ou na lista de favoritos
                não representa, por si só, a conclusão de uma compra
                ou a reserva definitiva do produto.
            </p>
            <p>
                Após a finalização, as informações do pedido poderão ser
                consultadas na área de perfil do usuário.
            </p>

            <h3>5. Formas de pagamento</h3>
            <p>
                A plataforma apresenta opções de pagamento como PIX,
                boleto bancário e cartões de débito e crédito.
                As condições de parcelamento, quando disponíveis,
                serão apresentadas durante a finalização da compra.
            </p>
            <p>
                O usuário deve conferir os dados informados antes de
                confirmar seu pedido.
            </p>

            <h3>6. Entrega</h3>
            <p>
                As informações de entrega são calculadas com base nos dados
                fornecidos pelo usuário e nas condições apresentadas
                durante a compra. É responsabilidade do consumidor informar
                corretamente o endereço de destino.
            </p>
            <p>
                O andamento do pedido poderá ser acompanhado pela área
                de pedidos da conta.
            </p>

            <h3>7. Privacidade e proteção de dados</h3>
            <p>
                As informações fornecidas durante o cadastro e a utilização
                da plataforma são utilizadas para permitir o funcionamento
                dos serviços, a identificação do usuário, o processamento
                de pedidos e a comunicação relacionada às compras.
            </p>
            <p>
                O tratamento de dados pessoais deve respeitar a legislação
                aplicável, especialmente a Lei Geral de Proteção de Dados
                Pessoais (LGPD), e as condições descritas na Política
                de Privacidade da Mega Store.
            </p>

            <h3>8. Segurança da conta</h3>
            <p>
                O usuário é responsável por manter seus dados de acesso
                protegidos e não compartilhar sua senha com terceiros.
                A Mega Store poderá adotar medidas para proteger a plataforma
                e prevenir acessos indevidos.
            </p>

            <h3>9. Utilização adequada</h3>
            <p>
                O usuário compromete-se a utilizar a plataforma de maneira
                legítima, sem tentar comprometer seu funcionamento,
                acessar informações de terceiros sem autorização
                ou realizar atividades que prejudiquem outros usuários.
            </p>

            <h3>10. Alterações nos termos</h3>
            <p>
                Estes Termos e Condições poderão ser atualizados para
                acompanhar mudanças nos serviços, funcionalidades
                ou exigências legais. A versão vigente deverá estar
                disponível para consulta na plataforma.
            </p>

            <h3>11. Contato</h3>
            <p>
                Em caso de dúvidas, solicitações ou problemas relacionados
                à utilização da plataforma, o usuário poderá entrar em
                contato com a equipe da Mega Store por meio dos canais
                disponibilizados na página de contato.
            </p>

            <h3>12. Concordância</h3>
            <p>
                Ao marcar a opção de concordância e concluir o cadastro,
                o usuário declara que teve acesso a estes Termos e Condições,
                que leu seu conteúdo e que concorda com as condições
                apresentadas.
            </p>

            <p class="termos-final">
                Obrigado por escolher a Mega Store!
            </p>
        </div>

        <div class="modal-termos-rodape">
    <p id="avisoLeitura">
        Leia até o final do documento para liberar a concordância.
    </p>

    <button type="button" id="confirmarTermos">
        Fechar termos
    </button>
</div>
    </div>
</div>


<script>
    const signInBtn = document.querySelector("#sign-in-btn");
    const signUpBtn = document.querySelector("#sign-up-btn");
    const container = document.querySelector("#container");

    signInBtn.addEventListener("click", () => {
        container.classList.add("sign-in-mode");
    });

    signUpBtn.addEventListener("click", () => {
        container.classList.remove("sign-in-mode");
    });
</script>
<script>
  const inputTelefone = document.getElementById('telefone');

  inputTelefone.addEventListener('input', (e) => {
    let valor = e.target.value.replace(/\D/g, ''); // Remove tudo que não for número
    valor = valor.replace(/^(\d{2})(\d)/g, '($1) $2'); // Coloca parênteses no DDD
    valor = valor.replace(/(\d)(\d{4})$/, '$1-$2'); // Coloca o hífen antes dos últimos 4 dígitos
    e.target.value = valor;
  });
</script>
<script>
    const modalTermos = document.getElementById('modalTermos');

    const abrirTermosCadastro = document.getElementById('abrirTermos');
    const abrirTermosLogin = document.getElementById('abrirTermosLogin');
    const fecharTermos = document.getElementById('fecharTermos');

    const textoTermos = document.getElementById('textoTermos');
    const checkboxCadastro = document.getElementById('aceitoTermosCadastro');
    const checkboxLogin = document.getElementById('aceitoTermosLogin');

    const confirmarTermos = document.getElementById('confirmarTermos');
    const avisoLeitura = document.getElementById('avisoLeitura');
    const statusTermos = document.getElementById('statusTermos');

    let termosLidos = false;

    // Abre o mesmo pop-up pelo cadastro ou pelo login
    function abrirModalTermos(event) {
        event.preventDefault();

        modalTermos.classList.add('ativo');
        document.body.style.overflow = 'hidden';
    }

    abrirTermosCadastro.addEventListener('click', abrirModalTermos);
    abrirTermosLogin.addEventListener('click', abrirModalTermos);

    // Fecha o pop-up
    function fecharModalTermos() {
        modalTermos.classList.remove('ativo');
        document.body.style.overflow = '';
    }

    fecharTermos.addEventListener('click', fecharModalTermos);
    confirmarTermos.addEventListener('click', fecharModalTermos);

    // Permite fechar com ESC
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modalTermos.classList.contains('ativo')) {
            fecharModalTermos();
        }
    });

    // Somente a caixa do cadastro depende da leitura até o final
    textoTermos.addEventListener('scroll', () => {
        const chegouAoFinal =
            textoTermos.scrollTop + textoTermos.clientHeight >=
            textoTermos.scrollHeight - 10;

        if (chegouAoFinal && !termosLidos) {
            termosLidos = true;

            checkboxCadastro.disabled = false;

            avisoLeitura.textContent =
                'Leitura concluída! A concordância já está liberada para o cadastro.';

            avisoLeitura.style.color = '#315d3b';
        }
    });

    // Atualiza o status do cadastro
    checkboxCadastro.addEventListener('change', () => {
        if (checkboxCadastro.checked) {
            statusTermos.textContent = '✓ Termos lidos e aceitos.';
            statusTermos.classList.add('aceito');
        } else {
            statusTermos.textContent =
                'Para se cadastrar, abra e leia os termos até o final.';

            statusTermos.classList.remove('aceito');
        }
    });
</script>
<script>
    document.querySelectorAll('.toggle-password').forEach(botao => {
        botao.addEventListener('click', () => {
            const idInput = botao.dataset.target;
            const input = document.getElementById(idInput);
            const imagem = botao.querySelector('img');

            if (!input) return;

            const mostrandoSenha = input.type === 'password';

            input.type = mostrandoSenha ? 'text' : 'password';

            imagem.src = mostrandoSenha ? 'olho_ab.png' : 'olho_fx.png';

            imagem.alt = mostrandoSenha ? 'Ocultar senha' : 'Mostrar senha';

            botao.setAttribute(
                'aria-label',
                mostrandoSenha ? 'Ocultar senha' : 'Mostrar senha'
            );
        });
    });
</script>
<?php include __DIR__ . '/../geral/footer.php'; ?>
</body>
</html>