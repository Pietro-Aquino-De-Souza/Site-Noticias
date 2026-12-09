-- Destaques: cria a tabela "destaques" (igual à de banners) para o carrossel
-- que aparece na página inicial, abaixo de "Últimas notícias".
-- Rode UMA vez no phpMyAdmin › SQL.
USE prtlilhagrande;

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

-- Tira a opção "Estático" dos banners (não é mais usada).
-- Se esta linha der erro "Can't DROP 'estatico'", pode ignorar: a coluna nunca foi criada aí.
ALTER TABLE banners DROP COLUMN estatico;
