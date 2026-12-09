-- Para quem JÁ importou o schema.sql antes: cria a tabela de Publicidade.
-- A antiga tabela "patrocinadores" não é mais usada pelo site. Ela pode ficar no banco
-- ou ser apagada depois (DROP TABLE patrocinadores;), se você não precisar mais dos dados.
USE prtlilhagrande;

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
