<?php
require __DIR__ . '/inc/protege.php';
require_once __DIR__ . '/inc/esquema.php';
require_once __DIR__ . '/inc/perfil.php';

$erro = '';
$id   = (int)$_SESSION['id_usuario'];

try {
    $db = conectar();
    garantir_esquema($db);
    $p = carregar_perfil($db, $id);
    if (!$p) { header('Location: logout.php'); exit; }   // conta não existe mais

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nome = trim((string)($_POST['nome'] ?? ''));
        [$dados, $erroPerfil] = validar_perfil($_POST);
        $erroFoto = validar_foto($_FILES['foto'] ?? null);

        if (mb_strlen($nome) < 2 || mb_strlen($nome) > 50) $erro = 'Informe seu nome (2 a 50 caracteres).';
        elseif ($erroPerfil)                               $erro = $erroPerfil;
        elseif (is_string($erroFoto))                      $erro = $erroFoto;
        else {
            $foto = $p['foto'];
            if ($erroFoto === null) {                       // enviou uma foto nova
                $foto = salvar_foto($_FILES['foto'], $id);
                apagar_foto($p['foto']);
            } elseif (!empty($_POST['remover_foto'])) {
                apagar_foto($p['foto']);
                $foto = null;
            }
            $db->prepare('UPDATE tb_usuarios SET nome_usuario = ?, area_atuacao = ?, especialidade = ?, nivel_carreira = ?, objetivo = ?, cidade = ?, linkedin_url = ?, sobre = ?, foto_usuario = ? WHERE id_usuario = ?')
               ->execute([$nome, ...array_values($dados), $foto, $id]);
            $_SESSION['nome'] = $nome;
            carregar_perfil($db, $id);
            header('Location: perfil.php?salvo=1');
            exit;
        }
        // erro: mostra de volta o que a pessoa digitou
        $p = array_merge($p, ['nome' => $nome, 'area' => $dados['area_atuacao'], 'especialidade' => $dados['especialidade'],
            'nivel' => $dados['nivel_carreira'], 'objetivo' => $dados['objetivo'], 'cidade' => $dados['cidade'],
            'linkedin' => $dados['linkedin_url'], 'sobre' => $dados['sobre']]);
    }
} catch (PDOException $e) {
    error_log('[ParaVênus] ' . $e->getMessage());
    $erro = 'Não foi possível acessar o banco de dados. Tente novamente em instantes.';
    $p = perfil_atual();
}

$salvo = isset($_GET['salvo']);
$foto  = foto_url($p['foto'] ?? null);
$opts  = function (array $lista, ?string $atual): string {
    $h = '';
    foreach ($lista as $o) $h .= '<option' . ($o === $atual ? ' selected' : '') . '>' . h($o) . '</option>';
    return $h;
};
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Meu perfil: ParaVênus</title><link rel="stylesheet" href="style.css"></head>
<body><main id="main" class="wrap pag">
<h1>Meu perfil</h1>
<?php if ($salvo): ?><p class="ok" role="status">Perfil atualizado.</p><?php endif; ?>
<?php if ($erro): ?><p class="ok erro" role="alert"><?= h($erro) ?></p><?php endif; ?>

<section class="painel perfil-resumo" aria-label="Resumo do perfil">
  <span class="foto-perfil">
    <?php if ($foto): ?><img src="<?= h($foto) ?>" alt="Foto de <?= h($p['nome']) ?>">
    <?php else: ?><svg viewBox="0 0 24 24" role="img" aria-label="Sem foto de perfil"><circle cx="12" cy="9" r="4.2"/><path d="M3.5 21c.7-4.4 4.2-6.6 8.5-6.6s7.8 2.2 8.5 6.6z"/></svg><?php endif; ?>
  </span>
  <div>
    <h2><?= h($p['nome']) ?></h2>
    <dl class="dados">
      <div><dt>E-mail</dt><dd><?= h($p['email']) ?></dd></div>
      <div><dt>Área</dt><dd><?= h($p['area'] ?: 'Não informada') ?></dd></div>
      <div><dt>Especialidade</dt><dd><?= h($p['especialidade'] ?: 'Não informada') ?></dd></div>
      <div><dt>Momento de carreira</dt><dd><?= h($p['nivel'] ?: 'Não informado') ?></dd></div>
      <div><dt>Procura no ParaVênus</dt><dd><?= h($p['objetivo'] ?: 'Não informado') ?></dd></div>
      <?php if (!empty($p['cidade'])): ?><div><dt>Cidade</dt><dd><?= h($p['cidade']) ?></dd></div><?php endif; ?>
      <?php if (!empty($p['linkedin'])): ?><div><dt>LinkedIn</dt><dd><a href="<?= h($p['linkedin']) ?>" target="_blank" rel="noopener noreferrer"><?= h(preg_replace('~^https?://(www\.)?~i', '', $p['linkedin'])) ?></a></dd></div><?php endif; ?>
    </dl>
    <?php if (!empty($p['sobre'])): ?><p class="sobre-mim"><?= nl2br(h($p['sobre'])) ?></p><?php endif; ?>
  </div>
</section>

<form class="painel" method="post" action="perfil.php" enctype="multipart/form-data">
  <h2>Editar perfil</h2>
  <label for="nome">Nome</label>
  <input id="nome" name="nome" maxlength="50" required value="<?= h($p['nome']) ?>">

  <label for="email">E-mail</label>
  <input id="email" value="<?= h($p['email']) ?>" disabled aria-describedby="d-email">
  <p id="d-email" class="dica">O e-mail é o seu acesso e não pode ser alterado aqui.</p>

  <div class="duas">
    <div><label for="area">Área de atuação</label>
      <select id="area" name="area" required><?= $opts(AREAS, $p['area'] ?? null) ?></select></div>
    <div><label for="nivel">Momento de carreira</label>
      <select id="nivel" name="nivel" required><?= $opts(NIVEIS, $p['nivel'] ?? null) ?></select></div>
  </div>
  <label for="especialidade">Especialidade</label>
  <input id="especialidade" name="especialidade" maxlength="100" required value="<?= h($p['especialidade']) ?>">
  <label for="objetivo">O que você procura aqui</label>
  <select id="objetivo" name="objetivo" required><?= $opts(OBJETIVOS, $p['objetivo'] ?? null) ?></select>

  <div class="duas">
    <div><label for="cidade">Cidade e estado</label><input id="cidade" name="cidade" maxlength="80" value="<?= h($p['cidade']) ?>"></div>
    <div><label for="linkedin">LinkedIn</label><input id="linkedin" name="linkedin" maxlength="255" inputmode="url" value="<?= h($p['linkedin']) ?>"></div>
  </div>
  <label for="sobre">Sobre você</label>
  <textarea id="sobre" name="sobre" rows="4" maxlength="300"><?= h($p['sobre']) ?></textarea>
  <p class="dica">Até 300 caracteres.</p>

  <label for="foto">Foto de perfil</label>
  <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="d-foto">
  <p id="d-foto" class="dica">JPG, PNG ou WebP, até 3 MB. A foto é recortada em quadrado.</p>
  <?php if ($foto): ?><label class="chk"><input type="checkbox" name="remover_foto" value="1">Remover minha foto atual</label><?php endif; ?>

  <div class="acoes"><button class="btn" type="submit">Salvar alterações</button><a class="btn sec" href="index.php">Voltar ao ranking</a></div>
</form>
</main>
<?php include __DIR__ . '/inc/usuario_js.php'; ?>
<script src="site.js"></script>
</body></html>
