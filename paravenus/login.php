<?php
/**
 * Página de login e cadastro. Tudo é feito pelo PHP no servidor:
 * o formulário envia (POST) para esta mesma página, o PHP consulta o banco
 * e, se o usuário existir, abre a sessão (session_start) e manda para index.php.
 * Não usa JavaScript para falar com o servidor.
 */
require_once __DIR__ . '/inc/sessao.php';
require_once __DIR__ . '/inc/conexao.php';
require_once __DIR__ . '/inc/esquema.php';
require_once __DIR__ . '/inc/perfil.php';

header('Cache-Control: no-store');

if (usuario_logado()) {            // já logada: vai direto para o site
    header('Location: index.php');
    exit;
}

$erro  = '';
$aba   = 'entrar';
$email = '';
$nome  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao  = $_POST['acao'] ?? 'entrar';
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $senha = (string)($_POST['senha'] ?? '');

    try {
        $db = conectar();
        garantir_esquema($db);   // cria/ajusta colunas e tabelas, se for o caso

        /* ---------------- ENTRAR ---------------- */
        if ($acao === 'entrar') {
            if (($_SESSION['bloqueio_ate'] ?? 0) > time()) {
                $erro = 'Muitas tentativas. Aguarde ' . ($_SESSION['bloqueio_ate'] - time()) . ' segundos.';
            } elseif ($email === '' || $senha === '') {
                $erro = 'Informe e-mail e senha.';
            } else {
                // pega TODAS as linhas com esse e-mail (a mais nova primeiro) e aceita a que conferir
                $st = $db->prepare('SELECT id_usuario, nome_usuario, senha_usuario FROM tb_usuarios WHERE email_usuario = ? ORDER BY id_usuario DESC');
                $st->execute([$email]);
                $ok = false; $u = null; $defeito = false;
                foreach ($st->fetchAll() as $linha) {
                    $r = conferir_senha($linha['senha_usuario'], $senha);
                    if ($r === -1) { $defeito = true; continue; }
                    if ($r > 0) {
                        $ok = true; $u = $linha;
                        if ($r === 2) {                                    // senha em texto puro: converte para hash
                            $db->prepare('UPDATE tb_usuarios SET senha_usuario = ? WHERE id_usuario = ?')
                               ->execute([password_hash($senha, PASSWORD_DEFAULT), $linha['id_usuario']]);
                        }
                        break;
                    }
                }

                if ($ok) {
                    unset($_SESSION['tentativas'], $_SESSION['bloqueio_ate']);
                    iniciar_sessao_usuario((int)$u['id_usuario'], $u['nome_usuario']);
                    carregar_perfil($db, (int)$u['id_usuario']);
                    header('Location: index.php');
                    exit;
                }

                if ($defeito) {
                    $erro = 'Essa conta foi criada com um erro de gravação da senha. Use a aba "Criar conta" com o mesmo e-mail para refazer a senha.';
                } else {
                    // usuário não existe OU senha errada: mesma mensagem
                    $_SESSION['tentativas'] = ($_SESSION['tentativas'] ?? 0) + 1;
                    if ($_SESSION['tentativas'] >= 5) {
                        $_SESSION['bloqueio_ate'] = time() + 30;
                        $_SESSION['tentativas']   = 0;
                    }
                    $erro = 'E-mail ou senha incorretos.';
                }
            }
        }

        /* ---------------- CRIAR CONTA ---------------- */
        elseif ($acao === 'criar') {
            $aba  = 'criar';
            $nome = trim((string)($_POST['nome'] ?? ''));
            [$perfil, $erroPerfil] = validar_perfil($_POST);
            $erroFoto = validar_foto($_FILES['foto'] ?? null);   // string = erro · null = ok · false = sem foto

            if (mb_strlen($nome) < 2 || mb_strlen($nome) > 50)                $erro = 'Informe seu nome (2 a 50 caracteres).';
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $erro = 'Informe um e-mail válido.';
            elseif (strlen($senha) < 8)                                       $erro = 'A senha precisa ter pelo menos 8 caracteres.';
            elseif (strlen($senha) > 72)                                      $erro = 'A senha pode ter no máximo 72 caracteres.';
            elseif ($senha !== (string)($_POST['senha2'] ?? ''))              $erro = 'As senhas não são iguais.';
            elseif ($erroPerfil)                                              $erro = $erroPerfil;
            elseif (is_string($erroFoto))                                     $erro = $erroFoto;
            else {
                $st = $db->prepare('SELECT id_usuario, senha_usuario FROM tb_usuarios WHERE email_usuario = ? ORDER BY id_usuario DESC');
                $st->execute([$email]);
                $existentes = $st->fetchAll();
                $validas = array_filter($existentes, fn($r) => conferir_senha($r['senha_usuario'], '') !== -1);
                $hash = password_hash($senha, PASSWORD_DEFAULT);

                if ($validas) {
                    $erro = 'Já existe uma conta com esse e-mail.';
                } else {
                    if ($existentes) {
                        // só há contas com senha cortada (defeito antigo): refaz a conta mais nova
                        $id = (int)$existentes[0]['id_usuario'];
                        $db->prepare('UPDATE tb_usuarios SET nome_usuario = ?, senha_usuario = ?, area_atuacao = ?, especialidade = ?, nivel_carreira = ?, objetivo = ?, cidade = ?, linkedin_url = ?, sobre = ? WHERE id_usuario = ?')
                           ->execute([$nome, $hash, ...array_values($perfil), $id]);
                    } else {
                        $db->prepare('INSERT INTO tb_usuarios (nome_usuario, email_usuario, senha_usuario, area_atuacao, especialidade, nivel_carreira, objetivo, cidade, linkedin_url, sobre, data_cadastro)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())')
                           ->execute([$nome, $email, $hash, ...array_values($perfil)]);
                        $id = (int)$db->lastInsertId();
                    }
                    if ($erroFoto === null) {   // havia foto e ela é válida
                        $db->prepare('UPDATE tb_usuarios SET foto_usuario = ? WHERE id_usuario = ?')->execute([salvar_foto($_FILES['foto'], $id), $id]);
                    }
                    iniciar_sessao_usuario($id, $nome);
                    carregar_perfil($db, $id);
                    header('Location: index.php');
                    exit;
                }
            }
        }
    } catch (PDOException $e) {
        error_log('[ParaVênus] ' . $e->getMessage());
        // mostra o motivo real só em ambiente local, para facilitar achar o problema
        $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
        $erro  = 'Não foi possível acessar o banco de dados.' . ($local ? ' (' . $e->getMessage() . ')' : '');
    }
}

/** Valor anterior de um campo do cadastro (para não perder o que a pessoa digitou quando há erro). */
function antigo(string $campo): string { return $GLOBALS['aba'] === 'criar' ? h($_POST[$campo] ?? '') : ''; }
/** <option> de uma lista, marcando a escolhida antes. */
function opcoes(array $lista, string $campo): string
{
    $atual = $GLOBALS['aba'] === 'criar' ? (string)($_POST[$campo] ?? '') : '';
    $html  = '<option value="">Selecione</option>';
    foreach ($lista as $o) $html .= '<option' . ($o === $atual ? ' selected' : '') . '>' . h($o) . '</option>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Entrar: ParaVênus</title>
  <meta name="robots" content="noindex">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="login.css">
</head>
<body class="pg-login">
  <!-- Sem cabeçalho, sem rodapé, sem site.js: nenhum link para o resto do site. -->
  <main id="main" class="login">

    <section class="marca" aria-labelledby="t-marca">
      <div class="logo-fixo">Para<b>Vênus</b></div>
      <h1 id="t-marca">Saiba como é trabalhar em tecnologia antes de aceitar a vaga</h1>
      <p>Notas, relatos e selos feitos por mulheres que trabalham ou já trabalharam nas empresas. Entre para ver o ranking e as vagas abertas.</p>
    </section>

    <section class="cartao" aria-label="Acesso">
      <div class="abas-login" role="tablist" aria-label="Escolha uma opção">
        <button type="button" role="tab" id="aba-entrar" aria-controls="painel-entrar" aria-selected="<?= $aba === 'entrar' ? 'true' : 'false' ?>">Entrar</button>
        <button type="button" role="tab" id="aba-criar" aria-controls="painel-criar" aria-selected="<?= $aba === 'criar' ? 'true' : 'false' ?>">Criar conta</button>
      </div>

      <!-- ENTRAR -->
      <form id="painel-entrar" method="post" action="login.php" role="tabpanel" aria-labelledby="aba-entrar" <?= $aba !== 'entrar' ? 'hidden' : '' ?>>
        <input type="hidden" name="acao" value="entrar">
        <h2>Bem-vinda de volta</h2>

        <label for="l-email">E-mail</label>
        <input id="l-email" name="email" type="email" autocomplete="email" required value="<?= $aba === 'entrar' ? h($email) : '' ?>">

        <label for="l-senha">Senha</label>
        <div class="campo-senha">
          <input id="l-senha" name="senha" type="password" autocomplete="current-password" required>
          <button type="button" class="ver-senha" aria-pressed="false" aria-controls="l-senha">Mostrar</button>
        </div>

        <?php if ($erro && $aba === 'entrar'): ?><p class="erro" role="alert"><?= h($erro) ?></p><?php endif; ?>
        <button class="btn enviar" type="submit">Entrar</button>
      </form>

      <!-- CRIAR CONTA -->
      <form id="painel-criar" method="post" action="login.php" enctype="multipart/form-data" role="tabpanel" aria-labelledby="aba-criar" <?= $aba !== 'criar' ? 'hidden' : '' ?>>
        <input type="hidden" name="acao" value="criar">
        <h2>Crie sua conta</h2>

        <label for="c-nome">Nome</label>
        <input id="c-nome" name="nome" autocomplete="name" maxlength="50" required value="<?= h($nome) ?>">

        <label for="c-email">E-mail</label>
        <input id="c-email" name="email" type="email" autocomplete="email" required value="<?= antigo('email') ?>">

        <div class="duas">
          <div>
            <label for="c-senha">Senha</label>
            <div class="campo-senha">
              <input id="c-senha" name="senha" type="password" autocomplete="new-password" minlength="8" maxlength="72" required aria-describedby="c-dica">
              <button type="button" class="ver-senha" aria-pressed="false" aria-controls="c-senha">Mostrar</button>
            </div>
          </div>
          <div>
            <label for="c-senha2">Repita a senha</label>
            <input id="c-senha2" name="senha2" type="password" autocomplete="new-password" required>
          </div>
        </div>
        <p id="c-dica" class="dica">Mínimo de 8 caracteres.</p>

        <fieldset class="perfil-campos">
          <legend>Seu perfil profissional</legend>
          <p class="dica">Essas informações aparecem no seu perfil dentro do ParaVênus.</p>

          <div class="duas">
            <div>
              <label for="c-area">Área de atuação</label>
              <select id="c-area" name="area" required><?= opcoes(AREAS, 'area') ?></select>
            </div>
            <div>
              <label for="c-nivel">Momento de carreira</label>
              <select id="c-nivel" name="nivel" required><?= opcoes(NIVEIS, 'nivel') ?></select>
            </div>
          </div>

          <label for="c-esp">Especialidade</label>
          <input id="c-esp" name="especialidade" maxlength="100" required placeholder="Ex.: Front-end com React, Engenharia de dados..." value="<?= antigo('especialidade') ?>">

          <label for="c-obj">O que você procura aqui</label>
          <select id="c-obj" name="objetivo" required><?= opcoes(OBJETIVOS, 'objetivo') ?></select>

          <div class="duas">
            <div>
              <label for="c-cidade">Cidade e estado <span class="opc">(opcional)</span></label>
              <input id="c-cidade" name="cidade" maxlength="80" autocomplete="address-level2" placeholder="Ex.: Recife, PE" value="<?= antigo('cidade') ?>">
            </div>
            <div>
              <label for="c-in">LinkedIn <span class="opc">(opcional)</span></label>
              <input id="c-in" name="linkedin" maxlength="255" inputmode="url" placeholder="linkedin.com/in/seu-nome" value="<?= antigo('linkedin') ?>">
            </div>
          </div>

          <label for="c-sobre">Sobre você <span class="opc">(opcional)</span></label>
          <textarea id="c-sobre" name="sobre" rows="3" maxlength="300" placeholder="Em até 300 caracteres: sua trajetória, o que busca, o que gosta de fazer."><?= antigo('sobre') ?></textarea>

          <label for="c-foto">Foto de perfil <span class="opc">(opcional, JPG, PNG ou WebP até 3 MB)</span></label>
          <input id="c-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
        </fieldset>

        <?php if ($erro && $aba === 'criar'): ?><p class="erro" role="alert"><?= h($erro) ?></p><?php endif; ?>
        <button class="btn enviar" type="submit">Criar conta e entrar</button>
      </form>
    </section>
  </main>
  <script src="login.js"></script>
</body>
</html>
