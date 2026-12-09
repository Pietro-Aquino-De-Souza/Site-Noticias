<?php
// ===== CONFIGURAÇÃO =====
const SITE_NOME = 'Portal Notícias';
const SITE_CIDADE = 'Guaíra – PR';                // aparece na barra do topo
const ADMIN_EMAIL = 'admin@exemplo.com';        // e-mail do primeiro administrador
const ADMIN_SENHA_INICIAL = 'trocar123';        // TROQUE depois do primeiro login
const CATEGORIAS = ['Cidades', 'Policial', 'Política', 'Brasil', 'Geral', 'Destaque'];
const POR_PAGINA = 5;

// Caminho web da pasta do projeto (funciona em subpasta ou na raiz)
define('BASE', rtrim(str_replace('\\', '/', substr(realpath(__DIR__ . '/..'), strlen(realpath($_SERVER['DOCUMENT_ROOT'])))), '/'));

// ===== BANCO DE DADOS (MySQL) =====  importe database/schema.sql antes
// O site escolhe sozinho: no seu computador (XAMPP) usa o bloco LOCAL; na hospedagem, o bloco LOCAWEB.
// Assim o mesmo arquivo funciona nos dois lugares e não precisa ser editado a cada envio.
// A porta do MySQL é sempre 3306 (a 21 é a do FTP/FileZilla, não serve aqui).
$hostAtual = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? 'localhost')[0]);
if (in_array($hostAtual, ['localhost', '127.0.0.1', '::1'], true) || substr($hostAtual, -10) === '.localhost' || PHP_SAPI === 'cli') {
    // LOCAL (XAMPP)
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'prtlilhagrande');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // LOCAWEB (Painel > Bancos de dados)
    define('DB_HOST', 'prtlilhagrande.mysql.dbaas.com.br');
    define('DB_PORT', '3306');
    define('DB_NAME', 'prtlilhagrande');
    define('DB_USER', 'prtlilhagrande');
    define('DB_PASS', 'Jig#154206!');
}
unset($hostAtual);

// ===== DADOS DO JORNAL (aparecem no rodapé de todas as páginas) =====
const JORNAL_SOBRE = 'Informação local com credibilidade: política, cidades, segurança e tudo o que acontece na nossa região.';
const JORNAL_ENDERECO = 'Rua Exemplo, 123 – Centro';
const JORNAL_CIDADE = 'Sua Cidade – UF · CEP 00000-000';
const JORNAL_CNPJ = '00.000.000/0001-00';
const JORNAL_TELEFONE = '(00) 0000-0000';
const JORNAL_WHATSAPP = '(00) 90000-0000';
const JORNAL_EMAIL = 'redacao@exemplo.com.br';
const JORNAL_EMAIL_COMERCIAL = 'comercial@exemplo.com.br';
const JORNAL_HORARIO = 'Segunda a sexta, das 8h às 18h';
const JORNAL_FACEBOOK = 'https://facebook.com/';
const JORNAL_INSTAGRAM = 'https://instagram.com/';
const JORNAL_YOUTUBE = 'https://youtube.com/';
