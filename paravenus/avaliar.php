<?php
require __DIR__ . '/inc/protege.php';
require_once __DIR__ . '/inc/conexao.php';
require_once __DIR__ . '/inc/esquema.php';
require_once __DIR__ . '/inc/perfil.php';


$erro = '';
$v = ['emp' => '', 'cargo' => '', 'nota' => '', 'rel' => '', 'vc' => ''];
$empresas = [];

try {
    $db = conectar();
    garantir_esquema($db);
    $empresas = $db->query('SELECT id_empresa, nome_empresa FROM tb_empresas ORDER BY nome_empresa')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $v = [
            'emp'   => (string)($_POST['emp'] ?? ''),
            'cargo' => trim((string)($_POST['cargo'] ?? '')),
            'nota'  => (string)($_POST['nota'] ?? ''),
            'rel'   => trim((string)($_POST['rel'] ?? '')),
            'vc'    => !empty($_POST['vc']) ? '1' : '',
        ];
        $ids = array_column($empresas, 'id_empresa');

        if (!in_array((int)$v['emp'], array_map('intval', $ids), true))   $erro = 'Selecione a empresa.';
        elseif ($v['cargo'] === '' || mb_strlen($v['cargo']) > 100)       $erro = 'Informe seu cargo.';
        elseif (!is_numeric($v['nota']) || $v['nota'] < 0 || $v['nota'] > 10) $erro = 'A nota deve ficar entre 0 e 10.';
        elseif (mb_strlen($v['rel']) < 40)                                $erro = 'O relato precisa ter pelo menos 40 caracteres.';
        elseif (mb_strlen($v['rel']) > 5000)                              $erro = 'O relato está muito longo.';
        else {
            // o id do usuário vem da SESSÃO, nunca do formulário
            $db->prepare('INSERT INTO tb_avaliacao (id_usuario, id_empresa, nota, comentario, cargo, verificado, data)
                          VALUES (?, ?, ?, ?, ?, ?, CURDATE())')
               ->execute([$_SESSION['id_usuario'], (int)$v['emp'], round((float)$v['nota'], 1), $v['rel'], $v['cargo'], $v['vc'] ? 1 : 0]);
            header('Location: avaliar.php?enviado=1');
            exit;
        }
    }
} catch (PDOException $e) {
    error_log('[ParaVênus] ' . $e->getMessage());
    $erro = 'Não foi possível acessar o banco de dados. Tente novamente em instantes.';
}
$enviado = isset($_GET['enviado']);
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Avaliar empresa: ParaVênus</title><link rel="stylesheet" href="style.css"></head>
<body><main id="main" class="wrap estreito" style="padding-block:40px"><h1>Avalie uma empresa</h1>
<p>Seu relato ajuda outras mulheres a escolher onde trabalhar. Ele passa por moderação e a empresa não pode removê-lo. Veja as <a href="sobre.php#moderacao">regras de moderação</a>.</p>
<?php if ($enviado): ?><p class="ok" role="status">Relato recebido. Ele entra no ar depois da moderação, sem o seu nome.</p><?php endif; ?>
<?php if ($erro): ?><p class="ok erro" role="alert"><?= h($erro) ?></p><?php endif; ?>
<form id="f" class="painel" method="post" action="avaliar.php"><label for="emp">Empresa</label><select id="emp" name="emp" required>
<option value="">Selecione</option>
<?php foreach ($empresas as $e): ?><option value="<?= (int)$e['id_empresa'] ?>"<?= (string)$e['id_empresa'] === $v['emp'] ? ' selected' : '' ?>><?= h($e['nome_empresa']) ?></option>
<?php endforeach; ?></select>
<label for="cargo">Seu cargo</label><input id="cargo" name="cargo" required maxlength="100" value="<?= h($v['cargo']) ?>">
<label for="nota">Nota geral, de 0 a 10</label><input id="nota" name="nota" type="number" min="0" max="10" step="0.5" required value="<?= h($v['nota']) ?>">
<label for="rel">Seu relato</label><textarea id="rel" name="rel" rows="6" minlength="40" required aria-describedby="d1"><?= h($v['rel']) ?></textarea><p id="d1" class="dica">Conte o que viveu, sem citar nomes de pessoas. Mínimo de 40 caracteres.</p>
<label class="chk" style="margin-top:16px"><input type="checkbox" id="vc" name="vc" value="1"<?= $v['vc'] ? ' checked' : '' ?>>Marcar meu relato como verificável (e-mail corporativo)</label>
<p><button class="btn" type="submit" style="margin-top:20px">Enviar relato</button></p></form></main>
<?php include __DIR__ . '/inc/usuario_js.php'; ?>
<script src="site.js"></script>
<script>
/* só interface: ?id=vt (vindo da página da empresa) pré-seleciona a empresa pelo nome */
const demo=D.find(x=>x.id==new URLSearchParams(location.search).get('id'));
const emp=document.getElementById('emp');
if(demo&&!emp.value)[...emp.options].forEach(o=>{if(o.text==demo.n)emp.value=o.value});
</script></body></html>
