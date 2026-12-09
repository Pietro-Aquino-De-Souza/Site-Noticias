<?php
require_once __DIR__ . '/../inc/layout.php';
exige_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$voltar = BASE . '/admin/postagens.php';
$p = $id ? q("SELECT * FROM posts WHERE id=?", [$id])->fetch() : null;
if ($id && !$p) { http_response_code(404); exit('Postagem não encontrada.'); }

foreach ([
    "chapeu VARCHAR(120) NOT NULL DEFAULT ''",
    "fonte VARCHAR(120) NOT NULL DEFAULT ''",
    "galeria TEXT",
    "legenda_imagem VARCHAR(255) NOT NULL DEFAULT ''"
] as $col) {
    try { q("ALTER TABLE posts ADD COLUMN $col"); } catch (Throwable $e) {}
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();
    $chapeu = trim($_POST['chapeu'] ?? '');
    $fonte  = trim($_POST['fonte']  ?? '');
    $t      = trim($_POST['titulo'] ?? '');
    $c      = $_POST['categoria'] ?? '';
    $a      = trim($_POST['autor'] ?? '') ?: 'Redação';
    $r      = trim($_POST['resumo'] ?? '');
    $x      = trim($_POST['conteudo'] ?? '');
    $d      = e_admin() ? max(0, min(3, (int)($_POST['destaque'] ?? 0))) : (int)($p['destaque'] ?? 0);

    // === Galeria de imagens ===
    $galeria = json_decode($p['galeria'] ?? '[]', true);
    if (!is_array($galeria)) $galeria = [];
    // A capa fica em posts.imagem e a galeria salva não a inclui: junta as duas, como o formulário mostra
    if ($id && !empty($p['imagem']) && !in_array($p['imagem'], array_column($galeria, 'file'), true))
        array_unshift($galeria, ['file' => $p['imagem'], 'legenda' => $p['legenda_imagem'] ?? '']);

    $dir = __DIR__ . '/../uploads';

    // Remove imagens marcadas para exclusão
    $remImgs = json_decode($_POST['remover_imgs'] ?? '[]', true);
    if (!is_array($remImgs)) $remImgs = [];
    // Só apaga arquivos que pertencem à galeria desta notícia (ignora qualquer outro nome enviado)
    $arquivosDoPost = array_column($galeria, 'file');
    $remImgs = array_values(array_intersect(array_map(fn($r) => (string)$r, $remImgs), $arquivosDoPost));
    foreach ($remImgs as $rm) { if ($rm !== '' && $rm === basename($rm)) @unlink($dir . '/' . $rm); }
    $galeria = array_values(array_filter($galeria, fn($g) => !in_array($g['file'], $remImgs, true)));

    // Atualiza legendas das imagens existentes
    $legendasEx = $_POST['legenda'] ?? [];
    foreach ($galeria as &$g) {
        if (array_key_exists($g['file'], $legendasEx)) $g['legenda'] = trim($legendasEx[$g['file']]);
    }
    unset($g);

    // Adiciona novas imagens
    $novasImgs = [];
    if (!empty($_FILES['imagens']['tmp_name'])) {
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $legendasNovas = $_POST['legenda_nova'] ?? [];
        foreach ($_FILES['imagens']['tmp_name'] as $i => $tmp) {
            if (!$tmp || $_FILES['imagens']['error'][$i] !== UPLOAD_ERR_OK) continue;
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $ext  = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
            if (!$ext || $_FILES['imagens']['size'][$i] > 3*1024*1024) {
                $erro = 'Imagem inválida (use JPG, PNG ou WebP até 3 MB cada).'; break;
            }
            $novo = bin2hex(random_bytes(8)) . '.' . $ext;
            move_uploaded_file($tmp, "$dir/$novo");
            $novasImgs[$i] = ['file'=>$novo, 'legenda'=>trim($legendasNovas[$i] ?? '')];
            $galeria[] = $novasImgs[$i];
        }
    }

    // Determina a capa
    $destaqueImg  = basename($_POST['destaque_img'] ?? '');
    $destaqueNIdx = (int)($_POST['destaque_nova_idx'] ?? -1);
    $img = '';
    if ($destaqueNIdx >= 0 && isset($novasImgs[$destaqueNIdx])) {
        $img = $novasImgs[$destaqueNIdx]['file'];
    } elseif ($destaqueImg && in_array($destaqueImg, array_column($galeria, 'file'), true)) {
        $img = $destaqueImg;
    } elseif (!empty($galeria)) {
        $img = $galeria[0]['file'];
    }

    // Separa legenda da capa e monta galeria final (sem a capa)
    $legendaImagem = '';
    $galeriaFinal  = [];
    foreach ($galeria as $g) {
        if ($g['file'] === $img) $legendaImagem = $g['legenda'];
        else $galeriaFinal[] = $g;
    }
    $galeriaJson = json_encode($galeriaFinal, JSON_UNESCAPED_UNICODE);

    if (!$erro && ($t === '' || $x === '' || !in_array($c, CATEGORIAS, true)))
        $erro = 'Preencha título, categoria e conteúdo.';

    if (!$erro) {
        if ($d) q("UPDATE posts SET destaque=0 WHERE destaque=? AND id<>?", [$d, $id]);
        if ($p) {
            q("UPDATE posts SET chapeu=?,fonte=?,titulo=?,categoria=?,autor=?,resumo=?,conteudo=?,imagem=?,legenda_imagem=?,galeria=?,destaque=? WHERE id=?",
              [$chapeu,$fonte,$t,$c,$a,$r,$x,$img,$legendaImagem,$galeriaJson,$d,$id]);
        } else {
            q("INSERT INTO posts(chapeu,fonte,titulo,categoria,autor,resumo,conteudo,imagem,legenda_imagem,galeria,destaque,criado_em) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)",
              [$chapeu,$fonte,$t,$c,$a,$r,$x,$img,$legendaImagem,$galeriaJson,$d,date('Y-m-d H:i:s')]);
        }
        header('Location: ' . $voltar); exit;
    }
}

$v = fn($k, $def = '') => $_POST[$k] ?? $p[$k] ?? $def;

// Prepara imagens para o formulário
$formImagens = [];
$coverFile   = $p['imagem'] ?? '';
if ($p) {
    if (!empty($p['imagem']))
        $formImagens[] = ['file'=>$p['imagem'], 'legenda'=>$p['legenda_imagem']??''];
    foreach (json_decode($p['galeria']??'[]', true) ?: [] as $gi)
        if (!empty($gi['file'])) $formImagens[] = ['file'=>$gi['file'], 'legenda'=>$gi['legenda']??''];
}

topo($p ? 'Editar notícia' : 'Nova notícia', true);
?>
<h1 class="page-h"><?= $p ? 'Editar notícia' : 'Nova notícia' ?></h1>
<?php if ($erro): ?><div class="erro"><?= e($erro) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="fm box">
  <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="fm3">
    <label><span>Autor</span><input name="autor" value="<?= e($v('autor') ?: ($_SESSION['nome'] ?? '')) ?>" readonly style="cursor:default;opacity:.7"></label>
    <label><span>Categoria</span><select name="categoria">
      <?php foreach (CATEGORIAS as $c): ?><option <?= $v('categoria') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select></label>
    <label><span>Destaque <small class="meta">(posição na capa)</small></span><select name="destaque"<?= !e_admin() ? ' disabled' : '' ?>>
      <?php foreach ([0 => 'Nenhum', 1 => '★ 1 – grande', 2 => '★ 2 – lateral cima', 3 => '★ 3 – lateral baixo'] as $n => $nome): ?>
      <option value="<?= $n ?>" <?= (int)$v('destaque', 0) === $n ? 'selected' : '' ?>><?= e($nome) ?></option>
      <?php endforeach; ?>
    </select><?= !e_admin() ? '<input type="hidden" name="destaque" value="' . (int)($p['destaque'] ?? 0) . '">' : '' ?></label>
  </div>
  <div class="fm2">
    <label><span>Chapéu <small class="meta">(aparece acima do título)</small></span><input name="chapeu" value="<?= e($v('chapeu')) ?>" placeholder="ex.: Exclusivo, Urgente…"></label>
    <label><span>Fonte <small class="meta">(origem da informação)</small></span><input name="fonte" value="<?= e($v('fonte')) ?>" placeholder="ex.: Prefeitura, Redação…"></label>
  </div>
  <hr class="fm-hr">
  <label><span>Título</span><input name="titulo" required value="<?= e($v('titulo')) ?>" placeholder="Título da matéria"></label>
  <label><span>Resumo <small class="meta">(linha fina abaixo do título)</small></span><input name="resumo" value="<?= e($v('resumo')) ?>" placeholder="Frase curta de apresentação"></label>
  <div class="fm-field">
    <label><span>Conteúdo</span></label>
    <div class="md-bar">
      <button type="button" title="Negrito"   data-md-fmt="**|**"><b>N</b></button>
      <button type="button" title="Itálico"   data-md-fmt="*|*"><i>I</i></button>
      <button type="button" title="Link"      data-md-link><b>🔗</b></button>
      <button type="button" title="Citação"   data-md-cit>❝</button>
      <button type="button" title="Título H2" data-md-pfx="## ">H2</button>
      <button type="button" title="Título H3" data-md-pfx="### ">H3</button>
      <button type="button" title="Lista"     data-md-pfx="- ">≡</button>
    </div>
    <textarea name="conteudo" id="conteudo" placeholder="Digite o conteúdo da matéria…"><?= e($v('conteudo')) ?></textarea>
    <small class="meta" style="margin-top:4px;display:block">**negrito** · *itálico* · [texto](url) · &gt; citação</small>
  </div>
  <hr class="fm-hr">
  <div class="fm-field">
    <label><span>Fotos <small class="meta">(JPG, PNG ou WebP · máx. 3 MB cada · pode selecionar várias)</small></span></label>
    <label class="gal-drop" for="imagens-inp">Clique aqui ou arraste fotos para adicionar</label>
    <input type="file" name="imagens[]" id="imagens-inp" accept="image/jpeg,image/png,image/webp" multiple style="position:absolute;opacity:0;width:0;height:0">
    <div class="gal-thumbs" id="gal-thumbs">
      <?php foreach ($formImagens as $gi): ?>
      <div class="gal-item<?= $gi['file'] === $coverFile ? ' is-capa' : '' ?>" data-file="<?= e($gi['file']) ?>" data-existing="1">
        <div class="gal-img-wrap">
          <img src="<?= BASE ?>/uploads/<?= e($gi['file']) ?>" alt="">
          <span class="gal-capa-badge"<?= $gi['file'] === $coverFile ? '' : ' hidden' ?>>Capa</span>
          <button type="button" class="gal-star-btn" data-gal-action="capa" title="Definir como capa">★</button>
        </div>
        <input type="text" class="gal-legenda-inp" name="legenda[<?= e($gi['file']) ?>]" value="<?= e($gi['legenda']) ?>" placeholder="Legenda da foto…">
        <div class="gal-del-wrap">
          <button type="button" class="gal-del-btn" data-gal-action="del" title="Remover foto">
            <svg width="10" height="10" viewBox="0 0 10 10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M1 1l8 8M9 1L1 9"/></svg>
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (empty($formImagens)): ?>
    <small class="meta" style="margin-top:4px;display:block">A primeira foto adicionada vira a capa. Clique em ★ para trocar.</small>
    <?php endif; ?>
    <input type="hidden" name="destaque_img"      id="destaque_img"      value="<?= e($coverFile) ?>">
    <input type="hidden" name="destaque_nova_idx" id="destaque_nova_idx" value="-1">
    <input type="hidden" name="remover_imgs"      id="remover_imgs"      value="[]">
  </div>
  <div><button class="btn" type="submit">Salvar</button> <a class="btn2" href="<?= e($voltar) ?>">Cancelar</a></div>
</form>
<?php rodape();
