-- ParaVênus: migração do banco db_paravenus (login, perfil profissional e vagas)
-- Para o banco que você já tem. Phpmyadmin > db_paravenus > aba SQL > colar > Executar.
-- Pensado para o MariaDB do XAMPP (usa IF NOT EXISTS) e seguro para rodar mais de uma vez.
-- Não é obrigatório: o site aplica estas mesmas mudanças sozinho no primeiro login (inc/esquema.php).
-- Faça um backup (Exportar) antes.

USE `db_paravenus`;

/* 1) USUÁRIOS --------------------------------------------------------------
   senha_usuario varchar(50) CORTA o hash da senha (60 caracteres) e o login nunca confere.
   data_nascimento e linkedin_url eram INT, o que não serve para data nem para link. */
ALTER TABLE `tb_usuarios` MODIFY `data_nascimento` int NULL, MODIFY `linkedin_url` int NULL;
UPDATE `tb_usuarios` SET `data_nascimento` = NULL, `linkedin_url` = NULL;
ALTER TABLE `tb_usuarios`
  MODIFY `email_usuario`   varchar(100) NOT NULL,
  MODIFY `senha_usuario`   varchar(255) NOT NULL,
  MODIFY `data_nascimento` date NULL DEFAULT NULL,
  MODIFY `linkedin_url`    varchar(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `area_atuacao`   varchar(60)  NULL,
  ADD COLUMN IF NOT EXISTS `especialidade`  varchar(100) NULL,
  ADD COLUMN IF NOT EXISTS `nivel_carreira` varchar(30)  NULL,
  ADD COLUMN IF NOT EXISTS `objetivo`       varchar(40)  NULL,
  ADD COLUMN IF NOT EXISTS `cidade`         varchar(80)  NULL,
  ADD COLUMN IF NOT EXISTS `sobre`          varchar(300) NULL,
  ADD COLUMN IF NOT EXISTS `foto_usuario`   varchar(255) NULL,
  ADD UNIQUE KEY IF NOT EXISTS `uq_email_usuario` (`email_usuario`);
-- Se o UNIQUE falhar, há e-mails repetidos: apague as linhas repetidas e rode de novo.

/* 2) AVALIAÇÕES ------------------------------------------------------------
   comentario varchar(14) não comporta um relato; nota precisa aceitar 7,5. */
ALTER TABLE `tb_avaliacao`
  MODIFY `nota`       decimal(3,1) NOT NULL,
  MODIFY `comentario` text NOT NULL,
  ADD COLUMN IF NOT EXISTS `cargo`      varchar(100) NULL AFTER `comentario`,
  ADD COLUMN IF NOT EXISTS `verificado` tinyint(1) NOT NULL DEFAULT 0 AFTER `cargo`,
  ADD CONSTRAINT `tb_avaliacao_ibfk_2` FOREIGN KEY IF NOT EXISTS (`id_usuario`) REFERENCES `tb_usuarios` (`id_usuario`);

/* 3) VAGAS -----------------------------------------------------------------
   descr_vaga varchar(50) e area_vaga varchar(14) eram pequenos demais.
   Novas colunas: modalidade (Remoto, Híbrido, Presencial) e nivel_vaga.
   A data da publicação já existe em data_publicacao; o local, em localizacao_vaga. */
ALTER TABLE `tb_vaga`
  MODIFY `descr_vaga`      text NOT NULL,
  MODIFY `area_vaga`       varchar(60) NOT NULL,
  MODIFY `salario_vaga`    int NULL DEFAULT NULL,
  MODIFY `status_vaga`     varchar(50) NOT NULL DEFAULT 'aberta',
  MODIFY `data_publicacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `modalidade` varchar(20) NOT NULL DEFAULT 'Presencial',
  ADD COLUMN IF NOT EXISTS `nivel_vaga` varchar(30) NULL,
  ADD INDEX IF NOT EXISTS `idx_vaga_status_data` (`status_vaga`, `data_publicacao`);

/* 4) EMPRESAS E VAGAS DE DEMONSTRAÇÃO (as mesmas de site.js; CNPJs e e-mails fictícios) */
INSERT IGNORE INTO `tb_empresas`
 (`id_empresa`,`nome_empresa`,`email_empresa`,`senha_email`,`cnpj_empresa`,`descr_empresa`,`setor_empresa`,`localizacao_empresa`,`data_cadastro`) VALUES
 (1,'Vênus Tech',       'contato1@demo.example','','00000000000001','Empresa fictícia de demonstração','Software B2B',         'São Paulo, SP',     NOW()),
 (2,'Nimbus Cloud',     'contato2@demo.example','','00000000000002','Empresa fictícia de demonstração','Infraestrutura cloud', 'Campinas, SP',      NOW()),
 (3,'ByteForge Labs',   'contato3@demo.example','','00000000000003','Empresa fictícia de demonstração','Consultoria de TI',    'Belo Horizonte, MG',NOW()),
 (4,'CodeHive',         'contato4@demo.example','','00000000000004','Empresa fictícia de demonstração','Startup fintech',      'Florianópolis, SC', NOW()),
 (5,'Quantum Dynamics', 'contato5@demo.example','','00000000000005','Empresa fictícia de demonstração','Hardware e IoT',       'Curitiba, PR',      NOW()),
 (6,'NexTech Solutions','contato6@demo.example','','00000000000006','Empresa fictícia de demonstração','Sistemas legados',     'Recife, PE',        NOW());

-- só insere as vagas se a tabela estiver vazia
INSERT INTO `tb_vaga` (`id_empresa`,`titulo_vaga`,`descr_vaga`,`area_vaga`,`localizacao_vaga`,`modalidade`,`nivel_vaga`,`salario_vaga`,`data_publicacao`,`status_vaga`)
SELECT * FROM (
 SELECT 1 a,'Engenheira de software pleno' b,'Desenvolva APIs e serviços da plataforma B2B em um squad pequeno, com revisão de código e mentoria.' c,'Desenvolvimento' d,'São Paulo, SP' e,'Híbrido' f,'Pleno' g,14500 h,NOW() - INTERVAL 2 DAY i,'aberta' j
 UNION ALL SELECT 1,'Analista de dados júnior','Monte painéis e análises de produto com apoio de uma pessoa sênior durante todo o primeiro ano.','Dados e IA','Remoto, Brasil','Remoto','Júnior',6500,NOW() - INTERVAL 5 DAY,'aberta'
 UNION ALL SELECT 1,'Product designer','Pesquise, prototipe e teste fluxos junto com engenharia e produto.','Design e UX','Remoto, Brasil','Remoto','Pleno',11000,NOW() - INTERVAL 9 DAY,'aberta'
 UNION ALL SELECT 2,'SRE pleno','Cuide da confiabilidade da infraestrutura cloud: observabilidade, automação e resposta a incidentes.','Infraestrutura e Cloud','Campinas, SP','Híbrido','Pleno',15000,NOW() - INTERVAL 1 DAY,'aberta'
 UNION ALL SELECT 2,'Analista de segurança','Atue em monitoramento, análise de vulnerabilidades e boas práticas de segurança com os times de produto.','Segurança da informação','Remoto, Brasil','Remoto','Pleno',13000,NOW() - INTERVAL 12 DAY,'aberta'
 UNION ALL SELECT 3,'Desenvolvedora Java pleno','Projetos de consultoria para clientes de grande porte, com participação nas decisões técnicas.','Desenvolvimento','Belo Horizonte, MG','Híbrido','Pleno',12000,NOW() - INTERVAL 20 DAY,'aberta'
 UNION ALL SELECT 4,'Dev back-end júnior','Primeira ou segunda oportunidade em back-end, em uma fintech com time pequeno e acompanhamento próximo.','Desenvolvimento','Florianópolis, SC','Presencial','Júnior',6000,NOW() - INTERVAL 3 DAY,'aberta'
 UNION ALL SELECT 4,'QA','Planeje e automatize testes de pagamentos e conta digital, junto com o time de desenvolvimento.','QA e Testes','Florianópolis, SC','Híbrido','Pleno',8500,NOW() - INTERVAL 35 DAY,'aberta'
) AS demo
WHERE (SELECT COUNT(*) FROM `tb_vaga`) = 0;
