<?php
require_once __DIR__ . '/../inc/layout.php';
exige_login();

$total = (int)q("SELECT COALESCE(SUM(total),0) FROM acessos")->fetchColumn();
$home = (int)q("SELECT COALESCE(SUM(total),0) FROM acessos WHERE pagina='home'")->fetchColumn();
$noticias = (int)q("SELECT COALESCE(SUM(total),0) FROM acessos WHERE pagina LIKE 'post-%'")->fetchColumn();
$paginas = q("SELECT pagina,total FROM acessos WHERE pagina NOT LIKE 'post-%' ORDER BY total DESC")->fetchAll();
$top = q("SELECT p.id,p.titulo,p.categoria,a.total FROM acessos a JOIN posts p ON a.pagina=CONCAT('post-',p.id) ORDER BY a.total DESC LIMIT 10")->fetchAll();
$nomes = ['home' => 'Página inicial', 'todas' => 'Últimas Notícias', 'agenda' => 'Agenda', 'destaque' => 'Destaque', 'busca' => 'Pesquisa'];

topo('Acessos (ADM)', true); ?>
<h1 class="page-h">Acessos</h1>
<p class="meta" style="margin:-6px 0 16px">Contagem de visitas desde o início do site. Visitas feitas com o painel aberto (administrador logado) não contam.</p>
<div class="stats">
  <div class="box"><h3>Total de visitas</h3><b><?= $total ?></b></div>
  <div class="box"><h3>Página inicial</h3><b><?= $home ?></b></div>
  <div class="box"><h3>Nas notícias</h3><b><?= $noticias ?></b></div>
</div>
<div class="hub-info">
  <div class="box" style="overflow-x:auto"><h3>Notícias mais lidas</h3>
    <table class="tb"><tr><th>#</th><th>Notícia</th><th>Visitas</th></tr>
    <?php foreach ($top as $i => $t): ?><tr><td><?= $i + 1 ?></td><td><?= tag($t['categoria']) ?> <a href="<?= url_post($t['id']) ?>" target="_blank" rel="noopener"><?= e($t['titulo']) ?></a></td><td><?= (int)$t['total'] ?></td></tr><?php endforeach; ?>
    <?php if (!$top): ?><tr><td colspan="3">Nenhuma visita registrada ainda.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="box"><h3>Visitas por página</h3>
    <table class="tb"><tr><th>Página</th><th>Visitas</th></tr>
    <?php foreach ($paginas as $x): ?><tr><td><?= e($nomes[$x['pagina']] ?? $x['pagina']) ?></td><td><?= (int)$x['total'] ?></td></tr><?php endforeach; ?>
    <?php if (!$paginas): ?><tr><td colspan="2">Nenhuma visita registrada ainda.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
<?php rodape();
