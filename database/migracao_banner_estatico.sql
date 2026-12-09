-- Banner estático: adiciona a coluna "estatico" na tabela de banners.
-- 1 = o banner fica fixo na página inicial, abaixo de "Últimas notícias" (só um por vez)
--     e não entra no carrossel do topo.
-- Rode UMA vez no banco que já existe (phpMyAdmin > banco > SQL > colar e Executar).
USE prtlilhagrande;

ALTER TABLE banners ADD COLUMN estatico TINYINT(1) NOT NULL DEFAULT 0 AFTER ativo;
