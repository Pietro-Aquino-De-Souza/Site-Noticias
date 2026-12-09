<?php
require_once __DIR__ . '/inc/layout.php';
track('destaque');

$ps = q("SELECT * FROM posts WHERE categoria='Destaque' ORDER BY criado_em DESC, id DESC LIMIT 13")->fetchAll();
topo('Destaque');
echo '<h1 class="page-h">Destaque</h1>';
if (!$ps) {
    echo '<p>Nenhuma notícia em destaque ainda.</p>';
} else {
    $f = array_shift($ps); ?>
    <a class="big solo" href="<?= url_post($f['id']) ?>"><div class="im"><?= img($f) ?></div>
      <div class="tx"><?= tag('Destaque') ?><h1><?= e($f['titulo']) ?></h1><p><?= e(resumo($f, 200)) ?></p>
      <p class="meta"><?= dataBr($f['criado_em']) ?> · <?= e($f['autor']) ?></p></div></a>
    <div class="g6" style="margin-top:20px">
    <?php foreach ($ps as $p): ?>
      <a class="sm" href="<?= url_post($p['id']) ?>"><div class="im"><?= img($p) ?></div><h3><?= e($p['titulo']) ?></h3><p><?= e(resumo($p, 110)) ?></p><span class="meta"><?= dataBr($p['criado_em']) ?></span></a>
    <?php endforeach; ?>
    </div>
<?php }
rodape();
