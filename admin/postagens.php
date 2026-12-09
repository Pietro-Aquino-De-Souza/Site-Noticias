<?php
require_once __DIR__ . '/../inc/layout.php';
exige_login();                         // Editor vê e edita; Destaque e Excluir são só do Administrador
$adm = e_admin();

// Ícones das ações (lápis = Editar, lixeira = Excluir)
const ICO_EDITAR = '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>';
const ICO_EXCLUIR = '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M7 21q-.83 0-1.41-.59T5 19V6H4V4h5V3h6v1h5v2h-1v13q0 .83-.59 1.41T17 21H7zM17 6H7v13h10V6zM9 17h2V8H9v9zm4 0h2V8h-2v9z"/></svg>';

// 3 estrelas = 3 posições da capa. Cheia = a notícia está nessa posição.
// Administrador clica para escolher/tirar; Editor só vê.
function estrelas(array $p, bool $adm): string {
    $nomes = [1 => 'notícia grande', 2 => 'lateral de cima', 3 => 'lateral de baixo'];
    $svg = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>';
    $h = '<span class="estrelas">';
    foreach ($nomes as $n => $nome) {
        $on = (int)$p['destaque'] === $n;
        $tit = 'Posição ' . $n . ' da capa (' . $nome . ')' . ($on ? ' – clique para tirar' : '');
        $in = $svg . '<small>' . $n . '</small>';
        $h .= $adm
            ? '<form method="post" action="acao.php">' . csrf_campo() . '<input type="hidden" name="id" value="' . (int)$p['id'] . '"><input type="hidden" name="pos" value="' . $n . '">'
              . '<button class="est' . ($on ? ' on' : '') . '" name="acao" value="estrela" title="' . e($tit) . '" aria-label="' . e($tit) . '" aria-pressed="' . ($on ? 'true' : 'false') . '">' . $in . '</button></form>'
            : '<span class="est' . ($on ? ' on' : '') . '" title="' . e('Posição ' . $n . ' da capa (' . $nome . ')') . '">' . $in . '</span>';
    }
    return $h . '</span>';
}

// Filtros: ?q= parte do título · ?cat= tópico
$busca = trim($_GET['q'] ?? '');
$cat = $_GET['cat'] ?? '';
if (!in_array($cat, CATEGORIAS, true)) $cat = '';
$cond = []; $par = [];
if ($busca !== '') { $cond[] = 'p.titulo LIKE ?'; $par[] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $busca) . '%'; }
if ($cat !== '') { $cond[] = 'p.categoria=?'; $par[] = $cat; }
$where = $cond ? 'WHERE ' . implode(' AND ', $cond) : '';
$posts = q("SELECT p.*, COALESCE(a.total,0) AS acessos FROM posts p LEFT JOIN acessos a ON a.pagina=CONCAT('post-',p.id) $where ORDER BY p.criado_em DESC, p.id DESC", $par)->fetchAll();

topo('Notícias (ADM)', true); ?>
<div class="hub-top">
  <h1 class="page-h">Notícias</h1>
  <div class="hub-acoes"><a class="btn" href="post.php">+ Nova notícia</a></div>
</div>
<p class="meta" style="margin:-6px 0 16px">As 3 estrelas são as 3 notícias do topo da página inicial: <b>1</b> = notícia grande, <b>2</b> = lateral de cima, <b>3</b> = lateral de baixo. A estrela cheia mostra a posição da notícia.<?= $adm ? ' Clique numa estrela para colocar a notícia nessa posição (a que estava lá sai); clique de novo para tirar. Posição vazia mostra a notícia mais recente.' : '' ?></p>

<form class="filtro box" method="get">
  <input name="q" type="search" placeholder="Procurar pelo título…" value="<?= e($busca) ?>" aria-label="Procurar pelo título">
  <select name="cat" aria-label="Tópico"><option value="">Todos os tópicos</option>
    <?php foreach (CATEGORIAS as $c): ?><option<?= $c === $cat ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filtrar</button>
  <?php if ($busca !== '' || $cat !== ''): ?><a class="btn2" href="postagens.php">Limpar</a><?php endif; ?>
</form>

<div class="box" style="overflow-x:auto">
  <table class="tb tbc">
    <tr><th>Título</th><th>Tópico</th><th>Data</th><th>Acessos</th><th>Ações</th><th>Destaques</th></tr>
    <?php foreach ($posts as $p): ?>
    <tr>
      <td><a href="<?= url_post($p['id']) ?>" target="_blank" rel="noopener"><?= e($p['titulo']) ?></a></td>
      <td><?= tag($p['categoria']) ?></td><td><?= dataBr($p['criado_em']) ?></td><td><?= (int)$p['acessos'] ?></td>
      <td><div class="acoes">
        <a class="ico" href="post.php?id=<?= $p['id'] ?>" title="Editar" aria-label="Editar"><?= ICO_EDITAR ?></a>
        <?php if ($adm): ?>
        <form method="post" action="acao.php" data-confirmar="Excluir esta notícia? Não dá para desfazer."><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="ico del" name="acao" value="excluir" title="Excluir" aria-label="Excluir"><?= ICO_EXCLUIR ?></button></form>
        <?php endif; ?>
      </div></td>
      <td><?= estrelas($p, $adm) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$posts): ?><tr><td colspan="6">Nenhuma notícia encontrada.</td></tr><?php endif; ?>
  </table>
</div>
<?php rodape();
