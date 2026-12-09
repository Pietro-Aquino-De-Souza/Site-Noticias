<?php
require_once __DIR__ . '/inc/layout.php';
track('todas');

$cat = $_GET['cat'] ?? '';
if (!in_array($cat, CATEGORIAS, true)) $cat = '';
$where = $cat ? 'WHERE categoria=?' : '';
$par = $cat ? [$cat] : [];
$total = (int)q("SELECT COUNT(*) FROM posts $where", $par)->fetchColumn();
$pags = max(1, (int)ceil($total / POR_PAGINA));
$pg = min($pags, max(1, (int)($_GET['p'] ?? 1)));
$ps = q("SELECT * FROM posts $where ORDER BY criado_em DESC, id DESC LIMIT " . POR_PAGINA . " OFFSET " . (($pg - 1) * POR_PAGINA), $par)->fetchAll();

topo($cat ?: 'Últimas Notícias');
echo '<h1 class="page-h">' . ($cat ? e($cat) : 'Últimas Notícias') . '</h1>' . chips('noticias.php', $cat) . '<div class="all">';
foreach ($ps as $p) echo card_item($p);
if (!$ps) echo '<p>Nenhuma notícia encontrada.</p>';
echo '</div><div class="pg">';
for ($i = 1; $i <= $pags; $i++) {
    $href = BASE . '/noticias.php?' . http_build_query(array_filter(['cat' => $cat, 'p' => $i > 1 ? $i : null]));
    echo $i === $pg ? '<span class="on">' . $i . '</span>' : '<a href="' . e($href) . '">' . $i . '</a>';
}
echo '</div>';
rodape();
