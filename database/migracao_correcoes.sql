-- Correções de dezembro/2026: cria as colunas e a tabela que o código novo usa.
-- Rode UMA vez no phpMyAdmin › SQL (banco prtlilhagrande).
-- Se aparecer "Duplicate column name" em alguma linha, essa coluna já existe: pode ignorar e rodar as próximas.
USE prtlilhagrande;

-- Nome da pessoa na conta (aparece no painel e como Autor das notícias)
ALTER TABLE usuarios ADD COLUMN nome VARCHAR(100) NOT NULL DEFAULT '';

-- Campos novos das notícias
ALTER TABLE posts ADD COLUMN chapeu VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE posts ADD COLUMN fonte VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE posts ADD COLUMN galeria TEXT;
ALTER TABLE posts ADD COLUMN legenda_imagem VARCHAR(255) NOT NULL DEFAULT '';

-- Configurações gerais do site (ex.: imagem padrão)
CREATE TABLE IF NOT EXISTS configuracoes (
  chave VARCHAR(60) PRIMARY KEY,
  valor TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Administrador mestre: se ainda não houver, o Administrador mais antigo vira Mestre
UPDATE usuarios SET is_admin = 2
WHERE is_admin = 1 AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM usuarios WHERE is_admin = 2) AS m)
ORDER BY id LIMIT 1;
