<?php
/**
 * Perfil profissional da usuária: listas de opções, validação (usada no cadastro e na edição),
 * leitura do perfil e upload de foto.
 */
require_once __DIR__ . '/sessao.php';
require_once __DIR__ . '/conexao.php';

const AREAS = [
    'Desenvolvimento', 'Dados e IA', 'Design e UX', 'Infraestrutura e Cloud', 'Segurança da informação',
    'QA e Testes', 'Produto e Projetos', 'Suporte e TI', 'Liderança e Gestão', 'Outra',
];
const NIVEIS = ['Estudante', 'Em transição de carreira', 'Júnior', 'Pleno', 'Sênior', 'Liderança'];
const OBJETIVOS = [
    'Primeira oportunidade', 'Recolocação', 'Mudança de área', 'Crescer na empresa atual',
    'Mentoria e networking', 'Apenas conhecer as empresas',
];

const FOTO_MAX_BYTES = 3 * 1024 * 1024;
const FOTO_PASTA     = __DIR__ . '/../uploads/fotos/';

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/**
 * Valida os campos de perfil vindos de um formulário.
 * Retorna [dados limpos, mensagem de erro ou null].
 */
function validar_perfil(array $in): array
{
    $d = [
        'area_atuacao'   => trim((string)($in['area'] ?? '')),
        'especialidade'  => trim((string)($in['especialidade'] ?? '')),
        'nivel_carreira' => trim((string)($in['nivel'] ?? '')),
        'objetivo'       => trim((string)($in['objetivo'] ?? '')),
        'cidade'         => trim((string)($in['cidade'] ?? '')),
        'linkedin_url'   => trim((string)($in['linkedin'] ?? '')),
        'sobre'          => trim((string)($in['sobre'] ?? '')),
    ];
    $erro = null;
    if (!in_array($d['area_atuacao'], AREAS, true))            $erro = 'Escolha sua área de atuação.';
    elseif (mb_strlen($d['especialidade']) < 2 || mb_strlen($d['especialidade']) > 100)
                                                               $erro = 'Informe sua especialidade (por exemplo: Front-end com React).';
    elseif (!in_array($d['nivel_carreira'], NIVEIS, true))     $erro = 'Escolha seu momento de carreira.';
    elseif (!in_array($d['objetivo'], OBJETIVOS, true))        $erro = 'Escolha o que você procura no ParaVênus.';
    elseif (mb_strlen($d['cidade']) > 80)                      $erro = 'A cidade está muito longa.';
    elseif (mb_strlen($d['sobre']) > 300)                      $erro = 'O texto "Sobre você" pode ter no máximo 300 caracteres.';
    elseif ($d['linkedin_url'] !== '') {
        if (!preg_match('~^https?://~i', $d['linkedin_url'])) $d['linkedin_url'] = 'https://' . $d['linkedin_url'];
        $host = strtolower((string)parse_url($d['linkedin_url'], PHP_URL_HOST));
        if (!filter_var($d['linkedin_url'], FILTER_VALIDATE_URL) || !preg_match('~(^|\.)linkedin\.com$~', $host) || strlen($d['linkedin_url']) > 255)
            $erro = 'O link do LinkedIn não parece válido (exemplo: linkedin.com/in/seu-nome).';
    }
    foreach (['cidade', 'linkedin_url', 'sobre'] as $k) if ($d[$k] === '') $d[$k] = null;
    return [$d, $erro];
}

/** Perfil completo da usuária no banco (e guarda na sessão). */
function carregar_perfil(PDO $db, int $id): ?array
{
    $st = $db->prepare('SELECT id_usuario, nome_usuario AS nome, email_usuario AS email, area_atuacao AS area, especialidade,
                               nivel_carreira AS nivel, objetivo, cidade, linkedin_url AS linkedin, sobre, foto_usuario AS foto
                        FROM tb_usuarios WHERE id_usuario = ?');
    $st->execute([$id]);
    $p = $st->fetch() ?: null;
    if ($p) $_SESSION['perfil'] = $p;
    return $p;
}

/** Perfil da usuária logada: usa a sessão e só vai ao banco se ainda não estiver lá. */
function perfil_atual(): array
{
    if (!usuario_logado()) return [];
    if (empty($_SESSION['perfil'])) {
        try { carregar_perfil(conectar(), (int)$_SESSION['id_usuario']); } catch (Throwable $e) { error_log('[ParaVênus] ' . $e->getMessage()); }
    }
    return $_SESSION['perfil'] ?? ['nome' => $_SESSION['nome'] ?? '', 'email' => '', 'area' => null, 'especialidade' => null, 'foto' => null];
}

/** Endereço público da foto (relativo à raiz do site) ou null. */
function foto_url(?string $arquivo): ?string
{
    return ($arquivo && preg_match('/^[A-Za-z0-9_.-]+$/', $arquivo)) ? 'uploads/fotos/' . $arquivo : null;
}

/** Confere o arquivo enviado SEM gravar. Retorna mensagem de erro, null se está ok, ou false se nenhum arquivo foi enviado. */
function validar_foto(?array $f): string|null|false
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return false;
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return 'A foto é grande demais (máximo de 3 MB).';
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']))          return 'Não foi possível receber a foto. Tente novamente.';
    if ($f['size'] > FOTO_MAX_BYTES)                                                   return 'A foto é grande demais (máximo de 3 MB).';
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return 'Use uma foto JPG, PNG ou WebP.';
    if ($info[0] > 8000 || $info[1] > 8000)                                            return 'A foto tem dimensões grandes demais.';
    return null;
}

/**
 * Grava a foto (já validada) como quadrado 320×320 em JPG e devolve o nome do arquivo.
 * Sem a extensão GD, guarda o arquivo original com extensão segura.
 */
function salvar_foto(array $f, int $idUsuario): string
{
    if (!is_dir(FOTO_PASTA)) mkdir(FOTO_PASTA, 0755, true);
    $info = getimagesize($f['tmp_name']);
    $base = 'u' . $idUsuario . '_' . bin2hex(random_bytes(8));

    if (function_exists('imagecreatefromstring')) {
        $src = @imagecreatefromstring(file_get_contents($f['tmp_name']));
        if ($src) {
            [$w, $h] = [imagesx($src), imagesy($src)];
            $lado = min($w, $h);
            $dst  = imagecreatetruecolor(320, 320);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // fundo branco para PNG transparente
            imagecopyresampled($dst, $src, 0, 0, intdiv($w - $lado, 2), intdiv($h - $lado, 2), 320, 320, $lado, $lado);
            $nome = $base . '.jpg';
            imagejpeg($dst, FOTO_PASTA . $nome, 88);
            imagedestroy($src); imagedestroy($dst);
            return $nome;
        }
    }
    $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]];
    $nome = $base . '.' . $ext;
    move_uploaded_file($f['tmp_name'], FOTO_PASTA . $nome);
    return $nome;
}

function apagar_foto(?string $arquivo): void
{
    if ($arquivo && preg_match('/^[A-Za-z0-9_.-]+$/', $arquivo) && is_file(FOTO_PASTA . $arquivo)) @unlink(FOTO_PASTA . $arquivo);
}
