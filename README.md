# Portal Notícias (PHP + MySQL)

Requisitos: PHP 8.0+ com `pdo_mysql` e `fileinfo`, e MySQL 5.7+ ou MariaDB 10.3+.

## 1. Banco de dados
Importe os arquivos da pasta `database/` (phpMyAdmin > Importar, ou pelo terminal):

    mysql -u root -p < database/schema.sql
    mysql -u root -p < database/seed.sql     # opcional: notícias e eventos de exemplo (lorem ipsum)
    mysql -u root -p --default-character-set=utf8mb4 < database/noticias_exemplo.sql   # opcional: 20 notícias fictícias com texto em português
    mysql -u root -p --default-character-set=utf8mb4 < database/imagens_exemplo.sql    # opcional: liga as fotos uploads/exemplo-01..20.jpg a essas notícias

As notícias de `noticias_exemplo.sql` são fictícias, só para testar o visual. O fim do arquivo
traz um comando DELETE (comentado) para apagá-las antes de o site ir ao ar. As fotos de exemplo
vêm do Unsplash (licença livre); a origem de cada uma está em `database/creditos_imagens.txt`.
Ao apagar as notícias, apague também os arquivos `uploads/exemplo-*.jpg`.

Se você já tinha importado o banco antes, importe só as migrações que ainda não rodou:
`database/migracao_banners.sql` (carrossel grande abaixo do menu),
`database/migracao_publicidade.sql` (anúncios na lateral de cada notícia) e
`database/migracao_destaques.sql` (tabela `destaques`: carrossel abaixo de "Últimas notícias"; também tira a antiga coluna `estatico` dos banners).
A antiga tabela `patrocinadores` não é mais usada e pode ser apagada.

Se sua hospedagem já fornece um banco pronto, remova as duas primeiras linhas
(CREATE DATABASE / USE) do schema.sql e importe dentro do banco que ela criou.

## 2. Configuração
Edite `inc/config.php`: credenciais do MySQL (DB_*), e-mail/senha do primeiro administrador
e os dados do jornal que aparecem no rodapé (endereço, telefone, e-mails, redes sociais, horário).
Os banners grandes ficam em ADM > Banners (carrossel no topo da home e de cada matéria). ADM > Destaques
cadastra o carrossel que fica na home abaixo de "Últimas notícias" (as duas páginas usam `inc/carrossel_admin.php`). Os anúncios quadrados ficam em ADM > Publicidade: cada
anúncio ativo aparece ao lado de um tópico da home, pela ordem (Policial, Cidades, Política, Brasil, Destaque).

A cidade da barra do topo fica em `SITE_CIDADE`. As cores de cada tópico (Cidades verde,
Policial vermelho, Política azul, Brasil laranja, Geral cinza, Destaque roxo) ficam no início
de `assets/css/style.css`, na parte "cores dos tópicos".

## Pesquisa
`busca.php?q=termo&cat=Tópico`. A pesquisa procura no título, na linha fina e no texto, e pode
ser limitada a um tópico pelo seletor ao lado do campo de busca (topo do site) ou pelos botões
de tópico na página de resultados. Escolher só o tópico, sem palavra, lista todas as notícias dele.

## 3. Rodar localmente
    php -S localhost:8000
Site: http://localhost:8000 · Painel: http://localhost:8000/admin/login.php

No primeiro acesso entre com ADMIN_EMAIL / ADMIN_SENHA_INICIAL, cadastre seu e-mail
definitivo em "Contas" (tipo Administrador) e remova o inicial.

## Tipos de conta (Painel ADM › Contas)
- **Administrador mestre** (só uma conta): tudo, e é o único que muda o tipo das contas
  (Editor ↔ Administrador) e que remove contas de Administrador. Pode passar o cargo para
  outra conta pelo botão "Tornar Mestre" (ele vira Administrador comum).
- **Administrador**: todas as permissões (notícias, destaque, banners, publicidade…); em Contas
  só cria e remove contas de Editor.
- **Editor**: cria, vê e edita notícias, cuida da Agenda, vê os Acessos e, no hub, as últimas
  notícias e o resumo. Não exclui notícias e não escolhe o destaque.
- O tipo fica na coluna `usuarios.is_admin` (2 = Mestre, 1 = Administrador, 0 = Editor), que já existia.
  Se não houver Mestre, o Administrador mais antigo vira Mestre no próximo login
  (ou rode `database/migracao_mestre.sql`).

## Estrutura
- `database/` – schema.sql (tabelas) e seed.sql (dados de exemplo)
- `index.php`, `noticias.php`, `noticia.php`, `destaque.php`, `agenda.php`, `busca.php` – páginas públicas
- `admin/` – login; `index.php` é a página inicial do painel (últimas notícias e resumo); o menu lateral com todos os atalhos é montado em `inc/layout.php` (`menu_admin()`) e aparece em todas as páginas do painel; `postagens.php` (lista de notícias),
  `post.php` (escrever/editar), `eventos.php`, `banners.php`, `destaques.php`, `publicidade.php`, `acessos.php`, `usuarios.php`
- `inc/` – configuração, conexão MySQL, login e layout (topo e rodapé)
- `assets/css/style.css`, `assets/js/app.js` – estilo e JavaScript
- `uploads/` – imagens enviadas pelo painel (precisa de permissão de escrita)

Em Apache o `.htaccess` já bloqueia `inc/` e a execução de PHP em `uploads/`; em Nginx, bloqueie isso na configuração.
