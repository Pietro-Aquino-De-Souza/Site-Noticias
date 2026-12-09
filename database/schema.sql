-- Portal Notícias – estrutura do banco de dados (MySQL 5.7+ / MariaDB 10.3+)
-- Importe este arquivo primeiro (phpMyAdmin > Importar, ou: mysql -u root -p < database/schema.sql)

CREATE DATABASE IF NOT EXISTS prtlilhagrande CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE prtlilhagrande;

CREATE TABLE IF NOT EXISTS posts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chapeu     VARCHAR(120)  NOT NULL DEFAULT '',
  titulo     VARCHAR(255)  NOT NULL,
  categoria  VARCHAR(40)   NOT NULL,
  autor      VARCHAR(100)  NOT NULL DEFAULT 'Redação',
  resumo     VARCHAR(500)  NOT NULL DEFAULT '',
  conteudo   MEDIUMTEXT    NOT NULL,
  fonte      VARCHAR(120)  NOT NULL DEFAULT '',
  imagem     VARCHAR(100)  NOT NULL DEFAULT '',
  legenda_imagem VARCHAR(255) NOT NULL DEFAULT '',
  galeria    TEXT,
  destaque   TINYINT(1)    NOT NULL DEFAULT 0,
  criado_em  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_categoria_data (categoria, criado_em),
  INDEX idx_data (criado_em)
) ENGINE=InnoDB;

-- Contador de acessos por página: 'home', 'todas', 'agenda', 'post-12' ...
CREATE TABLE IF NOT EXISTS acessos (
  pagina VARCHAR(100) PRIMARY KEY,
  total  INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuarios (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome      VARCHAR(100) NOT NULL DEFAULT '',
  email     VARCHAR(190) NOT NULL UNIQUE,
  senha     VARCHAR(255) NOT NULL,
  is_admin  TINYINT(1)   NOT NULL DEFAULT 0,  -- 2 = Mestre, 1 = Administrador, 0 = Editor
  criado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS eventos (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo    VARCHAR(255) NOT NULL,
  `local`   VARCHAR(255) NOT NULL DEFAULT '',
  data_hora DATETIME     NOT NULL,
  descricao VARCHAR(500) NOT NULL DEFAULT '',
  INDEX idx_data_hora (data_hora)
) ENGINE=InnoDB;

-- Publicidade: anúncios quadrados na lateral dos tópicos da home (um por tópico, pela ordem)
CREATE TABLE IF NOT EXISTS publicidades (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo    VARCHAR(150) NOT NULL,
  imagem    VARCHAR(100) NOT NULL,
  url       VARCHAR(255) NOT NULL DEFAULT '',
  ordem     INT          NOT NULL DEFAULT 0,
  ativo     TINYINT(1)   NOT NULL DEFAULT 1,
  criado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ativo_ordem (ativo, ordem)
) ENGINE=InnoDB;

-- Banners de publicidade (carrossel grande abaixo do menu, na home e nas matérias)
CREATE TABLE IF NOT EXISTS banners (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo        VARCHAR(150) NOT NULL,
  imagem        VARCHAR(100) NOT NULL,
  imagem_mobile VARCHAR(100) NOT NULL DEFAULT '',
  url           VARCHAR(255) NOT NULL DEFAULT '',
  ordem         INT          NOT NULL DEFAULT 0,
  ativo         TINYINT(1)   NOT NULL DEFAULT 1,
  criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ativo_ordem (ativo, ordem)
) ENGINE=InnoDB;

-- Configurações gerais do site (chave–valor; ex.: imagem padrão)
CREATE TABLE IF NOT EXISTS configuracoes (
  chave VARCHAR(60) PRIMARY KEY,
  valor TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Destaques (carrossel na home, abaixo de "Últimas notícias"); mesma estrutura dos banners
CREATE TABLE IF NOT EXISTS destaques (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo        VARCHAR(150) NOT NULL,
  imagem        VARCHAR(100) NOT NULL,
  imagem_mobile VARCHAR(100) NOT NULL DEFAULT '',
  url           VARCHAR(255) NOT NULL DEFAULT '',
  ordem         INT          NOT NULL DEFAULT 0,
  ativo         TINYINT(1)   NOT NULL DEFAULT 1,
  criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ativo_ordem (ativo, ordem)
) ENGINE=InnoDB;
