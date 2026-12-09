<?php
// =====================================================================
// DIAGNÓSTICO TEMPORÁRIO — mostra por que o site fica em branco.
// Funciona em qualquer versão do PHP (até as bem antigas).
// APAGUE ESTE ARQUIVO DO SERVIDOR assim que mandar o resultado.
// =====================================================================
@ini_set('display_errors', '1');
@ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
@header('Content-Type: text/plain; charset=utf-8');
while (ob_get_level() > 0) @ob_end_flush();

function diag_linha($txt) { echo $txt . "\n"; @flush(); }

function diag_fim() {
    $e = error_get_last();
    if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR))) {
        echo "\n>>> ERRO FATAL: " . $e['message'] . "\n";
        echo "    arquivo: " . basename(dirname($e['file'])) . '/' . basename($e['file']) . "  linha " . $e['line'] . "\n";
    }
    echo "\n=== FIM DO DIAGNÓSTICO ===\n";
}
register_shutdown_function('diag_fim');

diag_linha('=== DIAGNÓSTICO DO PORTAL ===');
diag_linha('Data: ' . date('d/m/Y H:i:s'));
diag_linha('');

// 1) Versão do PHP
diag_linha('1) PHP ' . PHP_VERSION . (version_compare(PHP_VERSION, '8.0.0', '<') ? '   <-- PROBLEMA: o site precisa de PHP 8.0 ou mais novo' : '   ok'));
diag_linha('');

// 2) Módulos
diag_linha('2) Módulos do PHP');
$mods = array('pdo_mysql', 'mbstring', 'dom', 'libxml', 'fileinfo', 'json', 'session', 'curl');
foreach ($mods as $m) diag_linha('   ' . str_pad($m, 10) . (extension_loaded($m) ? 'ok' : 'FALTANDO'));
diag_linha('');

// 3) Arquivos
diag_linha('3) Arquivos enviados');
$arqs = array('inc/config.php', 'inc/db.php', 'inc/auth.php', 'inc/layout.php', 'index.php', 'noticia.php',
              'admin/post.php', 'admin/usuarios.php', 'admin/configuracoes.php', 'admin/login.php', 'assets/css/style.css');
foreach ($arqs as $f) {
    $c = @file_get_contents(__DIR__ . '/' . $f);
    if ($c === false) { diag_linha('   ' . str_pad($f, 26) . 'NÃO ENCONTRADO'); continue; }
    $obs = '';
    if (substr($f, -4) === '.php' && substr($c, 0, 3) === "\xEF\xBB\xBF") $obs .= '  (COM BOM!)';
    if (substr($f, -4) === '.php' && strpos($c, '<?php') === false) $obs .= '  (SEM <?php — arquivo estragado?)';
    diag_linha('   ' . str_pad($f, 26) . str_pad(strlen($c) . ' bytes', 14) . date('d/m H:i', filemtime(__DIR__ . '/' . $f)) . $obs);
}
diag_linha('');

if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    diag_linha('Parando aqui: com PHP abaixo de 8.0 o restante do site não roda.');
    diag_linha('Troque a versão do PHP no painel da Locaweb para 8.1 ou mais novo.');
    exit;
}

// 4) Carregar o código do site
diag_linha('4) Carregando inc/layout.php (e config, db, auth)...');
require_once __DIR__ . '/inc/layout.php';
diag_linha('   ok');
diag_linha('');

// 5) Banco de dados
diag_linha('5) Banco de dados');
try { q('SELECT 1'); diag_linha('   conexão ok'); }
catch (Exception $t) { diag_linha('   ERRO: ' . $t->getMessage()); }
$testes = array(
    'coluna usuarios.nome'            => 'SELECT nome FROM usuarios LIMIT 1',
    'colunas novas de posts'          => 'SELECT chapeu,fonte,galeria,legenda_imagem FROM posts LIMIT 1',
    'tabela configuracoes'            => 'SELECT 1 FROM configuracoes LIMIT 1',
    'tabela banners'                  => 'SELECT 1 FROM banners LIMIT 1',
    'tabela destaques'                => 'SELECT 1 FROM destaques LIMIT 1',
    'tabela publicidades'             => 'SELECT 1 FROM publicidades LIMIT 1',
);
foreach ($testes as $nome => $sql) {
    try { q($sql); diag_linha('   ok     ' . $nome); }
    catch (Exception $t) { diag_linha('   FALTA  ' . $nome . '  (rode database/migracao_correcoes.sql)'); }
}
diag_linha('');

// 6) Funções novas
diag_linha('6) Limpeza de HTML das matérias');
try {
    $r = html_seguro('<p>teste</p><script>x</script>');
    diag_linha($r === '<p>teste</p>' ? '   ok' : '   resultado diferente: ' . $r);
} catch (Exception $t) { diag_linha('   ERRO: ' . $t->getMessage()); }
diag_linha('');

// 7) Montar as páginas de verdade
foreach (array('index.php' => array(), 'noticias.php' => array()) as $pag => $get) {
    diag_linha('7) Montando ' . $pag . '...');
    $_GET = $get;
    ob_start();
    try {
        include __DIR__ . '/' . $pag;
        $html = ob_get_clean();
        diag_linha('   ok, ' . strlen($html) . ' bytes');
    } catch (Exception $t) {
        ob_end_clean();
        diag_linha('   ERRO: ' . $t->getMessage());
        diag_linha('   arquivo: ' . basename(dirname($t->getFile())) . '/' . basename($t->getFile()) . '  linha ' . $t->getLine());
    } catch (Error $t) {
        ob_end_clean();
        diag_linha('   ERRO: ' . $t->getMessage());
        diag_linha('   arquivo: ' . basename(dirname($t->getFile())) . '/' . basename($t->getFile()) . '  linha ' . $t->getLine());
    }
    diag_linha('');
}
