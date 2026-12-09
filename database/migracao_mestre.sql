-- Administrador mestre: usa a coluna que já existe (usuarios.is_admin), com um valor novo:
--   2 = Administrador mestre (só uma conta), 1 = Administrador, 0 = Editor
-- Este comando torna Mestre o Administrador mais antigo, se ainda não houver um.
-- (Opcional: o site faz isso sozinho no próximo login de um Administrador.)
-- Rode UMA vez no phpMyAdmin › SQL.
USE prtlilhagrande;

UPDATE usuarios SET is_admin = 2
WHERE is_admin = 1 AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM usuarios WHERE is_admin = 2) AS m)
ORDER BY id LIMIT 1;

-- Para escolher outra conta como Mestre, troque o e-mail e rode:
-- UPDATE usuarios SET is_admin = 1 WHERE is_admin = 2;
-- UPDATE usuarios SET is_admin = 2 WHERE email = 'email@do-mestre.com.br';
