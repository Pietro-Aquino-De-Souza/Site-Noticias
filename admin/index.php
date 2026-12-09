<?php
require_once __DIR__ . '/../inc/layout.php';
exige_login();
$adm = e_admin();

$aviso   = $_SESSION['aviso']    ?? '';
$avisoOk = $_SESSION['aviso_ok'] ?? '';
unset($_SESSION['aviso'], $_SESSION['aviso_ok']);

// Cards de resumo
$nTotal   = (int)q("SELECT COUNT(*) FROM posts")->fetchColumn();
$nHoje    = (int)q("SELECT COUNT(*) FROM posts WHERE DATE(criado_em)=CURDATE()")->fetchColumn();
$nAcessos = (int)q("SELECT COALESCE(SUM(total),0) FROM acessos")->fetchColumn();
$nEventos = (int)q("SELECT COUNT(*) FROM eventos WHERE data_hora >= NOW()")->fetchColumn();

// Listas e detalhes
$destaque  = q("SELECT id,titulo FROM posts WHERE destaque=1 LIMIT 1")->fetch();
$ultimas   = q("SELECT id,titulo,categoria,criado_em FROM posts ORDER BY criado_em DESC, id DESC LIMIT 6")->fetchAll();
$maisLidas = mais_lidas(5);

// Resumo rápido (tabelas opcionais)
$nBanners  = conta("SELECT COUNT(*) FROM banners WHERE ativo=1");
$nPubs     = conta("SELECT COUNT(*) FROM publicidades WHERE ativo=1");
$nUsuarios = $adm ? conta("SELECT COUNT(*) FROM usuarios") : null;

topo('Painel ADM', true); ?>

<h1 class="page-h" style="margin-bottom:24px">Painel de administração</h1>

<?php if ($aviso):   ?><div class="erro"  style="margin-bottom:16px"><?= e($aviso)   ?></div><?php endif; ?>
<?php if ($avisoOk): ?><div class="okmsg" style="margin-bottom:16px"><?= e($avisoOk) ?></div><?php endif; ?>

<!-- Cards de resumo -->
<div class="dash-cards">
  <div class="dash-card" style="--dc:#0c80d9">
    <div class="dash-icon"><svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 6h16M4 10h16M4 14h10"/><rect x="3" y="3" width="18" height="18" rx="2"/></svg></div>
    <div>
      <div class="dash-num"><?= number_format($nTotal, 0, ',', '.') ?></div>
      <div class="dash-label">Notícias publicadas</div>
    </div>
  </div>
  <div class="dash-card" style="--dc:#15803d">
    <div class="dash-icon"><svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
    <div>
      <div class="dash-num"><?= $nHoje ?></div>
      <div class="dash-label">Publicadas hoje</div>
    </div>
  </div>
  <div class="dash-card" style="--dc:#7c3aed">
    <div class="dash-icon"><svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div>
    <div>
      <div class="dash-num"><?= number_format($nAcessos, 0, ',', '.') ?></div>
      <div class="dash-label">Visitas no total</div>
    </div>
  </div>
  <div class="dash-card" style="--dc:#b45309">
    <div class="dash-icon"><svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
    <div>
      <div class="dash-num"><?= $nEventos ?></div>
      <div class="dash-label">Próximos eventos</div>
    </div>
  </div>
</div>

<!-- Conteúdo em 2 colunas -->
<div class="dash-grid">

  <!-- Coluna principal: últimas notícias -->
  <div class="box">
    <div class="hub-top" style="margin-bottom:16px">
      <h3 style="margin:0;font-size:17px">Últimas publicações</h3>
      <a class="btn" href="post.php">+ Nova notícia</a>
    </div>
    <?php if (!$ultimas): ?>
      <p class="meta">Nenhuma notícia ainda. <a class="lk2" href="post.php">Escreva a primeira</a>.</p>
    <?php else: ?>
      <ul class="hlist">
        <?php foreach ($ultimas as $u): ?>
        <li>
          <span><?= tag($u['categoria']) ?> <a href="<?= url_post($u['id']) ?>" target="_blank" rel="noopener"><?= e($u['titulo']) ?></a></span>
          <span class="meta"><?= dataBr($u['criado_em']) ?> · <a class="lk2" href="post.php?id=<?= (int)$u['id'] ?>">Editar</a></span>
        </li>
        <?php endforeach; ?>
      </ul>
      <p style="margin-top:16px"><a class="lk2" href="postagens.php">Ver todas as notícias →</a></p>
    <?php endif; ?>
  </div>

  <!-- Coluna lateral: mais lidas + resumo -->
  <div class="dash-side">

    <div class="box">
      <h3 style="margin:0 0 14px;font-size:17px">Mais lidas</h3>
      <?php if (!$maisLidas): ?>
        <p class="meta">Sem dados de acesso ainda.</p>
      <?php else: ?>
        <ol class="dash-mais">
          <?php foreach ($maisLidas as $m): ?>
          <li>
            <a href="<?= url_post($m['id']) ?>" target="_blank" rel="noopener"><?= e($m['titulo']) ?></a>
            <?= tag($m['categoria']) ?>
          </li>
          <?php endforeach; ?>
        </ol>
        <p style="margin-top:14px"><a class="lk2" href="acessos.php">Ver todos os acessos →</a></p>
      <?php endif; ?>
    </div>

    <div class="box">
      <h3 style="margin:0 0 14px;font-size:17px">Resumo rápido</h3>
      <ul class="dash-resumo">
        <li>
          <span>Destaque da home (★1)</span>
          <span><?= $destaque
            ? '<a class="lk2" href="post.php?id=' . (int)$destaque['id'] . '">' . e(mb_strimwidth($destaque['titulo'], 0, 38, '…', 'UTF-8')) . '</a>'
            : '<span class="meta">Nenhum escolhido</span>' ?></span>
        </li>
        <?php if ($nBanners !== null): ?>
        <li>
          <span>Banners ativos</span>
          <span><a class="lk2" href="banners.php"><?= $nBanners ?> banner<?= $nBanners != 1 ? 's' : '' ?></a></span>
        </li>
        <?php endif; ?>
        <?php if ($nPubs !== null): ?>
        <li>
          <span>Publicidade ativa</span>
          <span><a class="lk2" href="publicidade.php"><?= $nPubs ?> anúncio<?= $nPubs != 1 ? 's' : '' ?></a></span>
        </li>
        <?php endif; ?>
        <?php if ($nUsuarios !== null): ?>
        <li>
          <span>Contas com acesso</span>
          <span><a class="lk2" href="usuarios.php"><?= $nUsuarios ?> conta<?= $nUsuarios != 1 ? 's' : '' ?></a></span>
        </li>
        <?php endif; ?>
        <?php if ($adm && ($nBanners === null || $nPubs === null)): ?>
        <li style="color:#b45309">
          <span>⚠ Migração pendente</span>
          <span class="meta"><?= $nBanners === null ? 'migracao_banners.sql ' : '' ?><?= $nPubs === null ? 'migracao_publicidade.sql' : '' ?></span>
        </li>
        <?php endif; ?>
      </ul>
    </div>

  </div>
</div>

<?php rodape();
