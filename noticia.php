<?php
require_once __DIR__ . '/inc/layout.php';

$p = q("SELECT * FROM posts WHERE id=?", [(int)($_GET['id'] ?? 0)])->fetch();
if (!$p) {
    http_response_code(404);
    topo('Não encontrada');
    echo '<h1 class="page-h">Matéria não encontrada</h1><a class="btn" href="' . BASE . '/">Voltar ao início</a>';
    rodape();
    exit;
}
track('post-' . $p['id']);

$rel = q("SELECT * FROM posts WHERE categoria=? AND id<>? ORDER BY criado_em DESC LIMIT 3", [$p['categoria'], $p['id']])->fetchAll();
$mais = mais_lidas(5);
$url = urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);

topo($p['titulo']); ?>
<?php $linkCat = $p['categoria'] === 'Destaque' ? BASE . '/destaque.php' : BASE . '/noticias.php?cat=' . urlencode($p['categoria']); ?>
<div class="crumb"><a href="<?= BASE ?>/">Início</a> › <a href="<?= BASE ?>/noticias.php">Notícias</a> › <a href="<?= e($linkCat) ?>"><?= e($p['categoria']) ?></a></div>
<div class="art-wrap">
  <div>
    <article class="art <?= cat_cls($p['categoria']) ?>">
      <a href="<?= e($linkCat) ?>"><?= chapeu_tag($p) ?></a>
      <h1><?= e($p['titulo']) ?></h1>
      <?php if ($p['resumo']): ?><p class="sub"><?= e($p['resumo']) ?></p><?php endif; ?>
      <div class="byline"><span>Por <b><?= e($p['autor']) ?></b></span><span>Publicado em <?= dataBr($p['criado_em']) ?></span></div>
      <?php if ($p['imagem']): ?><span class="art-capa-lbx" data-src="<?= BASE ?>/uploads/<?= e($p['imagem']) ?>" data-leg="<?= e($p['legenda_imagem'] ?? '') ?>"><?= img($p) ?></span><?php else: ?><?= img($p) ?><?php endif; ?>
      <?php if (!empty($p['legenda_imagem'])): ?>
      <p style="font-size:15px;color:var(--mut);margin:6px 0 20px;line-height:1.4;text-align:left"><?= e($p['legenda_imagem']) ?></p>
      <?php endif; ?>
      <div class="body" style="margin-top:22px">
        <?php
        $conteudo = $p['conteudo'];
        if (mb_strpos($conteudo, '<') !== false) {
            // Conteúdo HTML (salvo pelo editor antigo): converte linhas "> texto" em <blockquote>
            $conteudo = str_replace(["\r\n", "\r"], "\n", $conteudo);
            echo html_seguro(preg_replace('/^> (.+)$/mu', '<blockquote>$1</blockquote>', $conteudo));
        } else {
            echo md_simples($conteudo);
        }
        ?>
      </div>
      <?php if (!empty($p['fonte'])): ?>
      <p class="art-fonte">Fonte: <?= e($p['fonte']) ?></p>
      <?php endif; ?>
      <?php $galeria = json_decode($p['galeria'] ?? '[]', true) ?: []; if (!empty($galeria)): ?>
      <div class="art-galeria">
        <h3>Galeria de fotos</h3>
        <div class="glr">
          <?php foreach ($galeria as $gi): ?>
          <figure class="glr-item" data-src="<?= BASE ?>/uploads/<?= e($gi['file']) ?>" data-leg="<?= e($gi['legenda'] ?? '') ?>">
            <img src="<?= BASE ?>/uploads/<?= e($gi['file']) ?>" alt="<?= e($gi['legenda'] ?? '') ?>" loading="lazy">
            <?php if (!empty($gi['legenda'])): ?><figcaption class="glr-legenda"><?= e($gi['legenda']) ?></figcaption><?php endif; ?>
          </figure>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="lbx" id="lbx" role="dialog" aria-modal="true" aria-label="Galeria ampliada">
        <button class="lbx-close" id="lbx-close" aria-label="Fechar">&#x2715;</button>
        <button class="lbx-nav lbx-prev" id="lbx-prev" aria-label="Anterior">&#x2039;</button>
        <img id="lbx-img" src="" alt="">
        <p class="lbx-leg" id="lbx-leg"></p>
        <button class="lbx-nav lbx-next" id="lbx-next" aria-label="Pr&#xF3;xima">&#x203A;</button>
      </div>
      <?php endif; ?>
      <div class="share">
        <span>Compartilhe:</span>
        <a class="share-btn share-wa" href="https://wa.me/?text=<?= $url ?>" target="_blank" rel="noopener" title="WhatsApp" aria-label="Compartilhar no WhatsApp">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.127.558 4.126 1.533 5.86L.057 23.57a.5.5 0 0 0 .614.612l5.807-1.457A11.945 11.945 0 0 0 12 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.818a9.818 9.818 0 0 1-5.015-1.374l-.36-.214-3.724.934.999-3.631-.234-.374A9.818 9.818 0 0 1 2.182 12C2.182 6.57 6.57 2.182 12 2.182S21.818 6.57 21.818 12 17.43 21.818 12 21.818z"/></svg>
        </a>
        <a class="share-btn share-fb" href="https://www.facebook.com/sharer/sharer.php?u=<?= $url ?>" target="_blank" rel="noopener" title="Facebook" aria-label="Compartilhar no Facebook">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.267h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg>
        </a>
        <button class="share-btn share-cp" type="button" data-copiar title="Copiar link" aria-label="Copiar link">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
        </button>
      </div>
    </article>
    <?php if ($rel): ?>
    <section class="rel"><h3>Leia também</h3><div class="g6"><?php foreach ($rel as $r) echo card_g($r); ?></div></section>
    <?php endif; ?>
  </div>
  <aside>
    <?= mais_lidas_box($mais) ?>
    <div class="box"><h3>Pesquisar</h3>
      <form class="mini-busca" action="<?= BASE ?>/busca.php" method="get" role="search">
        <input name="q" type="search" placeholder="Buscar em <?= e($p['categoria']) ?>…" aria-label="Pesquisar">
        <input type="hidden" name="cat" value="<?= e($p['categoria']) ?>"><button class="btn" type="submit">Buscar</button>
      </form>
    </div>
    <?= pub_box() ?>
  </aside>
</div>
<?php rodape();

