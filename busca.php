<?php
require_once __DIR__ . '/inc/layout.php';
track('busca');

// ?q= termo pesquisado · ?cat= tópico (opcional) · ?p= página
$termo = mb_substr(trim($_GET['q'] ?? ''), 0, 100);
$cat = $_GET['cat'] ?? '';
if (!in_array($cat, CATEGORIAS, true)) $cat = '';

// Monta o filtro do termo (o tópico entra separado, para contar os resultados de cada um)
$condT = '1=1';
$parT = [];
if ($termo !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $termo) . '%';
    $condT = '(titulo LIKE ? OR resumo LIKE ? OR conteudo LIKE ?)';
    $parT = [$like, $like, $like];
}
$buscou = $termo !== '' || $cat !== '';
$ps = []; $cont = []; $total = 0; $pags = 1; $pg = 1;
if ($buscou) {
    foreach (q("SELECT categoria, COUNT(*) n FROM posts WHERE $condT GROUP BY categoria", $parT)->fetchAll() as $r) $cont[$r['categoria']] = (int)$r['n'];
    $total = $cat ? ($cont[$cat] ?? 0) : array_sum($cont);
    $pags = max(1, (int)ceil($total / POR_PAGINA));
    $pg = min($pags, max(1, (int)($_GET['p'] ?? 1)));
    $where = $condT . ($cat ? ' AND categoria=?' : '');
    $par = $cat ? array_merge($parT, [$cat]) : $parT;
    $ps = q("SELECT * FROM posts WHERE $where ORDER BY criado_em DESC, id DESC LIMIT " . POR_PAGINA . " OFFSET " . (($pg - 1) * POR_PAGINA), $par)->fetchAll();
}

// Destaca o termo pesquisado no título
function marca(string $titulo, string $termo): string {
    if ($termo === '') return e($titulo);
    $partes = preg_split('/(' . preg_quote($termo, '/') . ')/iu', $titulo, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$titulo];
    $h = '';
    foreach ($partes as $i => $pt) $h .= $i % 2 ? '<mark>' . e($pt) . '</mark>' : e($pt); // ímpar = trecho encontrado
    return $h;
}

topo($termo !== '' ? 'Pesquisa: ' . $termo : 'Pesquisa'); ?>
<h1 class="page-h">Pesquisar</h1>
<form class="bbox" action="<?= BASE ?>/busca.php" method="get" role="search">
  <label class="sr" for="bq">O que você procura?</label>
  <input id="bq" name="q" type="search" placeholder="Digite uma palavra: nome, bairro, assunto…" value="<?= e($termo) ?>"<?= $termo === '' ? ' autofocus' : '' ?>>
  <label class="sr" for="bc">Tópico</label>
  <select id="bc" name="cat">
    <option value="">Todos os tópicos</option>
    <?php foreach (CATEGORIAS as $c): ?><option<?= $c === $cat ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Pesquisar</button>
</form>
<?php
if (!$buscou) {
    echo '<p class="meta">Digite uma palavra ou escolha um tópico para ver as notícias:</p>' . chips('busca.php', '');
} else {
    echo chips('busca.php', $cat, ['q' => $termo], $termo !== '' ? $cont : null);
    echo '<p class="resumo-busca">';
    echo $total === 0 ? 'Nenhuma notícia encontrada' : '<b>' . $total . '</b> ' . ($total === 1 ? 'notícia encontrada' : 'notícias encontradas');
    if ($termo !== '') echo ' para “<b>' . e($termo) . '</b>”';
    if ($cat !== '') echo ' em <b>' . e($cat) . '</b>';
    echo '.</p>';
    if (!$ps) {
        echo '<div class="vazio"><p>Dicas: confira se a palavra está escrita certo, tente uma palavra mais curta ou pesquise em <b>todos os tópicos</b>.</p>'
           . '<a class="btn2" href="' . BASE . '/noticias.php">Ver as últimas notícias</a></div>';
    }
    echo '<div class="all">';
    foreach ($ps as $p) echo card_item($p, marca($p['titulo'], $termo));
    echo '</div>';
    if ($pags > 1) {
        echo '<div class="pg">';
        for ($i = 1; $i <= $pags; $i++) {
            $href = BASE . '/busca.php?' . http_build_query(array_filter(['q' => $termo, 'cat' => $cat, 'p' => $i > 1 ? $i : null]));
            echo $i === $pg ? '<span class="on">' . $i . '</span>' : '<a href="' . e($href) . '">' . $i . '</a>';
        }
        echo '</div>';
    }
}
rodape();
