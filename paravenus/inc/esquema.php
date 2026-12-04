<?php
/**
 * Mantém as tabelas no formato que o site precisa. Roda uma vez por sessão e só altera o que falta
 * (é seguro rodar várias vezes). Equivale ao db/migracao_v2.sql, que faz o mesmo à mão.
 * Precisa de permissão ALTER/INSERT (o root do XAMPP tem). Falhas ficam no log e não derrubam o site.
 *
 * Também corrige o problema antigo: senha_usuario varchar(50) CORTA o hash da senha (60 caracteres).
 */
const ESQUEMA_VERSAO = 'v2';

function garantir_esquema(PDO $db): void
{
    if (($_SESSION['esquema_ok'] ?? '') === ESQUEMA_VERSAO) return;

    $rodar = function (string $sql, array $p = []) use ($db): void {
        try { $db->prepare($sql)->execute($p); } catch (PDOException $e) { error_log('[ParaVênus esquema] ' . $e->getMessage()); }
    };
    $colunas = function (string $tabela) use ($db): array {
        $st = $db->prepare('SELECT COLUMN_NAME n, DATA_TYPE t, CHARACTER_MAXIMUM_LENGTH l, IS_NULLABLE nul, COLUMN_DEFAULT d FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $st->execute([$tabela]);
        $r = [];
        foreach ($st->fetchAll() as $c) $r[$c['n']] = $c;
        return $r;
    };
    $tem_indice = fn(string $tabela, string $nome): bool =>
        (bool)$db->query("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$tabela' AND INDEX_NAME = '$nome' LIMIT 1")->fetchColumn();

    try {
        /* ---------- tb_usuarios ---------- */
        $u = $colunas('tb_usuarios');
        if ($u) {
            if (($u['senha_usuario']['l'] ?? 0) < 255 || ($u['senha_usuario']['t'] ?? '') !== 'varchar')
                $rodar('ALTER TABLE tb_usuarios MODIFY senha_usuario varchar(255) NOT NULL');
            if (($u['email_usuario']['l'] ?? 0) < 100)
                $rodar('ALTER TABLE tb_usuarios MODIFY email_usuario varchar(100) NOT NULL');
            if (($u['data_nascimento']['t'] ?? 'date') !== 'date') {
                $rodar('ALTER TABLE tb_usuarios MODIFY data_nascimento int NULL');
                $rodar('UPDATE tb_usuarios SET data_nascimento = NULL');
                $rodar('ALTER TABLE tb_usuarios MODIFY data_nascimento date NULL DEFAULT NULL');
            }
            if (($u['linkedin_url']['t'] ?? 'varchar') !== 'varchar') {
                $rodar('ALTER TABLE tb_usuarios MODIFY linkedin_url int NULL');
                $rodar('UPDATE tb_usuarios SET linkedin_url = NULL');
                $rodar('ALTER TABLE tb_usuarios MODIFY linkedin_url varchar(255) NULL DEFAULT NULL');
            }
            // perfil profissional
            $novas = [
                'area_atuacao'   => 'varchar(60) NULL',
                'especialidade'  => 'varchar(100) NULL',
                'nivel_carreira' => 'varchar(30) NULL',
                'objetivo'       => 'varchar(40) NULL',
                'cidade'         => 'varchar(80) NULL',
                'sobre'          => 'varchar(300) NULL',
                'foto_usuario'   => 'varchar(255) NULL',
            ];
            foreach ($novas as $col => $def) {
                if (!isset($u[$col])) $rodar("ALTER TABLE tb_usuarios ADD $col $def");
            }
            if (!$tem_indice('tb_usuarios', 'uq_email_usuario'))
                $rodar('ALTER TABLE tb_usuarios ADD UNIQUE KEY uq_email_usuario (email_usuario)'); // falha se houver e-mails repetidos; o login lida com isso
        }

        /* ---------- tb_avaliacao ---------- */
        $a = $colunas('tb_avaliacao');
        if ($a) {
            if (($a['comentario']['t'] ?? 'text') === 'varchar') $rodar('ALTER TABLE tb_avaliacao MODIFY comentario text NOT NULL');
            if (($a['nota']['t'] ?? 'decimal') !== 'decimal')    $rodar('ALTER TABLE tb_avaliacao MODIFY nota decimal(3,1) NOT NULL');
            if (!isset($a['cargo']))      $rodar('ALTER TABLE tb_avaliacao ADD cargo varchar(100) NULL AFTER comentario');
            if (!isset($a['verificado'])) $rodar('ALTER TABLE tb_avaliacao ADD verificado tinyint(1) NOT NULL DEFAULT 0 AFTER cargo');
            $fk = $db->query("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_avaliacao' AND CONSTRAINT_NAME = 'tb_avaliacao_ibfk_2'")->fetchColumn();
            if (!$fk) $rodar('ALTER TABLE tb_avaliacao ADD CONSTRAINT tb_avaliacao_ibfk_2 FOREIGN KEY (id_usuario) REFERENCES tb_usuarios (id_usuario)');
        }

        /* ---------- tb_vaga ---------- */
        $v = $colunas('tb_vaga');
        if ($v) {
            if (($v['descr_vaga']['t'] ?? 'text') === 'varchar')  $rodar('ALTER TABLE tb_vaga MODIFY descr_vaga text NOT NULL');
            if (($v['area_vaga']['l'] ?? 99) < 60)                $rodar('ALTER TABLE tb_vaga MODIFY area_vaga varchar(60) NOT NULL');
            if (($v['salario_vaga']['nul'] ?? 'YES') === 'NO')    $rodar('ALTER TABLE tb_vaga MODIFY salario_vaga int NULL DEFAULT NULL');
            if (($v['status_vaga']['d'] ?? null) === null)      $rodar("ALTER TABLE tb_vaga MODIFY status_vaga varchar(50) NOT NULL DEFAULT 'aberta'");
            if (($v['data_publicacao']['d'] ?? null) === null)  $rodar('ALTER TABLE tb_vaga MODIFY data_publicacao datetime NOT NULL DEFAULT CURRENT_TIMESTAMP');
            if (!isset($v['modalidade'])) $rodar("ALTER TABLE tb_vaga ADD modalidade varchar(20) NOT NULL DEFAULT 'Presencial'");
            if (!isset($v['nivel_vaga'])) $rodar('ALTER TABLE tb_vaga ADD nivel_vaga varchar(30) NULL');
            if (!$tem_indice('tb_vaga', 'idx_vaga_status_data'))
                $rodar('ALTER TABLE tb_vaga ADD INDEX idx_vaga_status_data (status_vaga, data_publicacao)');
        }

        /* ---------- tb_empresas (demonstração, as mesmas de site.js) ---------- */
        if ($colunas('tb_empresas')) {
            $empresas = [
                1 => ['Vênus Tech',        'Software B2B',         'São Paulo, SP'],
                2 => ['Nimbus Cloud',      'Infraestrutura cloud', 'Campinas, SP'],
                3 => ['ByteForge Labs',    'Consultoria de TI',    'Belo Horizonte, MG'],
                4 => ['CodeHive',          'Startup fintech',      'Florianópolis, SC'],
                5 => ['Quantum Dynamics',  'Hardware e IoT',       'Curitiba, PR'],
                6 => ['NexTech Solutions', 'Sistemas legados',     'Recife, PE'],
            ];
            foreach ($empresas as $id => [$nome, $setor, $local]) {
                $rodar("INSERT IGNORE INTO tb_empresas (id_empresa, nome_empresa, email_empresa, senha_email, cnpj_empresa, descr_empresa, setor_empresa, localizacao_empresa, data_cadastro)
                        VALUES (?, ?, ?, '', ?, 'Empresa fictícia de demonstração', ?, ?, NOW())",
                       [$id, $nome, "contato$id@demo.example", str_pad((string)$id, 14, '0', STR_PAD_LEFT), $setor, $local]);
                // acerta setor e local das empresas criadas pela versão anterior
                $rodar("UPDATE tb_empresas SET setor_empresa = ?, localizacao_empresa = ? WHERE id_empresa = ? AND setor_empresa IN ('Demonstração') ", [$setor, $local, $id]);
            }
        }

        /* ---------- vagas de demonstração (só se a tabela estiver vazia) ---------- */
        if ($v && (int)$db->query('SELECT COUNT(*) FROM tb_vaga')->fetchColumn() === 0 && $colunas('tb_empresas')) {
            foreach (vagas_demo() as $x) {
                $rodar("INSERT INTO tb_vaga (id_empresa, titulo_vaga, descr_vaga, area_vaga, localizacao_vaga, modalidade, nivel_vaga, salario_vaga, data_publicacao, status_vaga)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW() - INTERVAL ? DAY, 'aberta')",
                       [$x[0], $x[1], $x[2], $x[3], $x[4], $x[5], $x[6], $x[7], $x[8]]);
            }
        }
        $_SESSION['esquema_ok'] = ESQUEMA_VERSAO;
    } catch (PDOException $e) {
        error_log('[ParaVênus esquema] ' . $e->getMessage());
    }
}

/** [id_empresa, título, descrição, área, local, modalidade, nível, salário, publicada há N dias] */
function vagas_demo(): array
{
    return [
        [1, 'Engenheira de software pleno', 'Desenvolva APIs e serviços da plataforma B2B em um squad pequeno, com revisão de código e mentoria.', 'Desenvolvimento', 'São Paulo, SP', 'Híbrido', 'Pleno', 14500, 2],
        [1, 'Analista de dados júnior', 'Monte painéis e análises de produto com apoio de uma pessoa sênior durante todo o primeiro ano.', 'Dados e IA', 'Remoto, Brasil', 'Remoto', 'Júnior', 6500, 5],
        [1, 'Product designer', 'Pesquise, prototipe e teste fluxos junto com engenharia e produto.', 'Design e UX', 'Remoto, Brasil', 'Remoto', 'Pleno', 11000, 9],
        [2, 'SRE pleno', 'Cuide da confiabilidade da infraestrutura cloud: observabilidade, automação e resposta a incidentes.', 'Infraestrutura e Cloud', 'Campinas, SP', 'Híbrido', 'Pleno', 15000, 1],
        [2, 'Analista de segurança', 'Atue em monitoramento, análise de vulnerabilidades e boas práticas de segurança com os times de produto.', 'Segurança da informação', 'Remoto, Brasil', 'Remoto', 'Pleno', 13000, 12],
        [3, 'Desenvolvedora Java pleno', 'Projetos de consultoria para clientes de grande porte, com participação nas decisões técnicas.', 'Desenvolvimento', 'Belo Horizonte, MG', 'Híbrido', 'Pleno', 12000, 20],
        [4, 'Dev back-end júnior', 'Primeira ou segunda oportunidade em back-end, em uma fintech com time pequeno e acompanhamento próximo.', 'Desenvolvimento', 'Florianópolis, SC', 'Presencial', 'Júnior', 6000, 3],
        [4, 'QA', 'Planeje e automatize testes de pagamentos e conta digital, junto com o time de desenvolvimento.', 'QA e Testes', 'Florianópolis, SC', 'Híbrido', 'Pleno', 8500, 35],
    ];
}

/**
 * Confere a senha digitada com a guardada no banco.
 * Retorna: 1 = confere (hash) · 2 = confere (estava em texto puro, deve virar hash)
 *          0 = não confere · -1 = hash cortado pelo banco (conta com defeito)
 */
function conferir_senha(string $guardada, string $digitada): int
{
    if (str_starts_with($guardada, '$2y$') || str_starts_with($guardada, '$argon')) {
        if (str_starts_with($guardada, '$2y$') && strlen($guardada) < 60) return -1;
        return password_verify($digitada, $guardada) ? 1 : 0;
    }
    return hash_equals($guardada, $digitada) ? 2 : 0;
}
