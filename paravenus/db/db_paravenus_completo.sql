-- ParaVênus: banco db_paravenus COMPLETO, para instalar do zero (banco novo e vazio).
-- phpMyAdmin > Importar > escolher este arquivo. Já traz o formato final de todas as tabelas
-- e as empresas e vagas de demonstração. Se você já tem o banco em uso, use db/migracao_v2.sql.
--
-- Tabelas:
--   tb_usuarios     contas (senha em hash) + perfil profissional (área, especialidade, nível, objetivo, cidade, sobre, foto)
--   tb_empresas     empresas listadas no site
--   tb_vaga         vagas de cada empresa (local, modalidade, nível, salário, data de publicação, status)
--   tb_avaliacao    notas e relatos das usuárias sobre as empresas
--   tb_candidatura  candidaturas (usuária x vaga)         [estrutura pronta, ainda sem tela]
--   tb_curriculo    currículos salvos                     [estrutura pronta, ainda sem tela]
--   tb_denuncia     denúncias                             [estrutura pronta, ainda sem tela]
--   tb_administrador administradores                      [estrutura pronta, ainda sem tela]

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `db_paravenus` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_paravenus`;
SET FOREIGN_KEY_CHECKS = 0;   -- as tabelas se referenciam entre si; a checagem volta no fim

CREATE TABLE IF NOT EXISTS `tb_administrador` (
  `id_admin` int(11) NOT NULL AUTO_INCREMENT,
  `nome_admin` varchar(50) NOT NULL,
  `email_admin` varchar(50) NOT NULL,
  `senha_admin` text NOT NULL,
  PRIMARY KEY (`id_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `tb_avaliacao` (
  `id_avaliacao` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(50) NOT NULL,
  `id_empresa` int(50) NOT NULL,
  `nota` decimal(3,1) NOT NULL,
  `comentario` text NOT NULL,
  `cargo` varchar(100) DEFAULT NULL,
  `verificado` tinyint(1) NOT NULL DEFAULT 0,
  `tipo` varchar(50) DEFAULT NULL,
  `data` date NOT NULL,
  PRIMARY KEY (`id_avaliacao`),
  KEY `id_usuario` (`id_usuario`),
  KEY `tb_avaliacao_ibfk_1` (`id_empresa`),
  CONSTRAINT `tb_avaliacao_ibfk_1` FOREIGN KEY (`id_empresa`) REFERENCES `tb_empresas` (`id_empresa`),
  CONSTRAINT `tb_avaliacao_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `tb_candidatura` (
  `id_candidatura` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_vaga` int(11) NOT NULL,
  `data` date NOT NULL,
  `status` varchar(500) NOT NULL,
  PRIMARY KEY (`id_candidatura`),
  KEY `id_usuario` (`id_usuario`),
  KEY `id_vaga` (`id_vaga`),
  CONSTRAINT `tb_candidatura_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios` (`id_usuario`),
  CONSTRAINT `tb_candidatura_ibfk_2` FOREIGN KEY (`id_vaga`) REFERENCES `tb_vaga` (`id_vaga`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `tb_curriculo` (
  `id_curriculo` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `titulo` varchar(50) NOT NULL,
  `linkedin_url` varchar(500) NOT NULL,
  `data_atualizacao` date NOT NULL,
  PRIMARY KEY (`id_curriculo`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `tb_curriculo_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `tb_denuncia` (
  `id_denuncia` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_empresa` int(11) NOT NULL,
  `descricao` varchar(500) NOT NULL,
  `status` varchar(50) NOT NULL,
  `data` date NOT NULL,
  PRIMARY KEY (`id_denuncia`),
  KEY `id_empresa` (`id_empresa`),
  KEY `tb_denuncia_ibfk_1` (`id_usuario`),
  CONSTRAINT `tb_denuncia_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `tb_empresas` (
  `id_empresa` int(11) NOT NULL AUTO_INCREMENT,
  `nome_empresa` varchar(50) NOT NULL,
  `email_empresa` varchar(50) NOT NULL,
  `senha_email` varchar(50) NOT NULL,
  `cnpj_empresa` varchar(14) NOT NULL,
  `descr_empresa` varchar(255) NOT NULL,
  `setor_empresa` varchar(50) NOT NULL,
  `localizacao_empresa` varchar(50) NOT NULL,
  `data_cadastro` datetime NOT NULL,
  PRIMARY KEY (`id_empresa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `tb_usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nome_usuario` varchar(50) NOT NULL,
  `email_usuario` varchar(100) NOT NULL,
  `senha_usuario` varchar(255) NOT NULL,
  `data_nascimento` date DEFAULT NULL,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `data_cadastro` datetime NOT NULL,
  `area_atuacao` varchar(60) DEFAULT NULL,
  `especialidade` varchar(100) DEFAULT NULL,
  `nivel_carreira` varchar(30) DEFAULT NULL,
  `objetivo` varchar(40) DEFAULT NULL,
  `cidade` varchar(80) DEFAULT NULL,
  `sobre` varchar(300) DEFAULT NULL,
  `foto_usuario` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_email_usuario` (`email_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `tb_vaga` (
  `id_vaga` int(11) NOT NULL AUTO_INCREMENT,
  `id_empresa` int(11) NOT NULL,
  `titulo_vaga` varchar(50) NOT NULL,
  `descr_vaga` text NOT NULL,
  `area_vaga` varchar(60) NOT NULL,
  `localizacao_vaga` varchar(255) NOT NULL,
  `salario_vaga` int(11) DEFAULT NULL,
  `data_publicacao` datetime NOT NULL DEFAULT current_timestamp(),
  `status_vaga` varchar(50) NOT NULL DEFAULT 'aberta',
  `modalidade` varchar(20) NOT NULL DEFAULT 'Presencial',
  `nivel_vaga` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id_vaga`),
  KEY `id_empresa` (`id_empresa`),
  KEY `idx_vaga_status_data` (`status_vaga`,`data_publicacao`),
  CONSTRAINT `tb_vaga_ibfk_1` FOREIGN KEY (`id_empresa`) REFERENCES `tb_empresas` (`id_empresa`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;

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
