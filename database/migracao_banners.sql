-- Para quem JÁ importou o schema.sql antes: cria só a tabela de banners.
USE prtlilhagrande;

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
