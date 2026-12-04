<?php
/** Leitura de vagas e empresas no banco (usada por vagas.php e empresa.php). */
require_once __DIR__ . '/conexao.php';

/** Código usado nas páginas (empresa.php?id=vt) para cada id_empresa do banco, igual ao de site.js. */
const EMPRESA_SLUG = [1 => 'vt', 2 => 'nc', 3 => 'bf', 4 => 'ch', 5 => 'qd', 6 => 'nx'];

/** Vagas abertas, da mais recente para a mais antiga. Se $idEmpresa vier, só dessa empresa. */
function vagas_abertas(PDO $db, ?int $idEmpresa = null): array
{
    $sql = "SELECT v.id_vaga AS id, v.id_empresa, e.nome_empresa AS empresa, v.titulo_vaga AS titulo, v.descr_vaga AS descricao,
                   v.area_vaga AS area, v.localizacao_vaga AS `local`, v.modalidade, v.nivel_vaga AS nivel, v.salario_vaga AS salario,
                   DATE(v.data_publicacao) AS publicada, DATEDIFF(CURDATE(), DATE(v.data_publicacao)) AS dias
            FROM tb_vaga v JOIN tb_empresas e ON e.id_empresa = v.id_empresa
            WHERE v.status_vaga = 'aberta'" . ($idEmpresa ? ' AND v.id_empresa = :e' : '') . '
            ORDER BY v.data_publicacao DESC, v.id_vaga DESC';
    $st = $db->prepare($sql);
    $st->execute($idEmpresa ? ['e' => $idEmpresa] : []);
    $linhas = $st->fetchAll();
    foreach ($linhas as &$l) {
        $l['id'] = (int)$l['id'];
        $l['salario'] = $l['salario'] === null ? null : (int)$l['salario'];
        $l['dias'] = max(0, (int)$l['dias']);
        $l['slug'] = EMPRESA_SLUG[(int)$l['id_empresa']] ?? 'vt';
    }
    return $linhas;
}

function empresas_do_banco(PDO $db): array
{
    $linhas = $db->query('SELECT id_empresa, nome_empresa AS nome, setor_empresa AS setor, localizacao_empresa AS `local` FROM tb_empresas ORDER BY nome_empresa')->fetchAll();
    foreach ($linhas as &$l) $l['slug'] = EMPRESA_SLUG[(int)$l['id_empresa']] ?? null;
    return $linhas;
}

function json_js($dados): string
{
    return json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
