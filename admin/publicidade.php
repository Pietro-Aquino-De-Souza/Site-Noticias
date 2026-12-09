<?php
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/upload.php';
exige_admin();

$id = (int)($_GET['id'] ?? 0);
$p = $id ? q("SELECT * FROM publicidades WHERE id=?", [$id])->fetch() : null;
if ($id && !$p) { header('Location: publicidade.php'); exit; }

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();
    $acao = $_POST['acao'] ?? 'salvar';
    $pid = (int)($_POST['id'] ?? 0);

    if ($acao === 'excluir') {
        $x = q("SELECT * FROM publicidades WHERE id=?", [$pid])->fetch();
        if ($x) apaga_upload($x['imagem']);
        q("DELETE FROM publicidades WHERE id=?", [$pid]);
        header('Location: publicidade.php'); exit;
    }
    if ($acao === 'ativo') {
        q("UPDATE publicidades SET ativo = 1 - ativo WHERE id=?", [$pid]);
        header('Location: publicidade.php'); exit;
    }

    $titulo = trim($_POST['titulo'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $ordem = (int)($_POST['ordem'] ?? 0);
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $img = $p['imagem'] ?? '';

    if ($titulo === '') $erro = 'Informe o nome do anunciante (usado como texto alternativo da imagem).';
    elseif ($url !== '' && !preg_match('#^https?://#i', $url)) $erro = 'O link precisa começar com http:// ou https://';
    else {
        if ($n = salva_imagem('imagem', 'pub-', 3, $erro)) { apaga_upload($img); $img = $n; }
        if (!$erro && !$img) $erro = 'Envie a imagem do anúncio.';
    }
    if (!$erro) {
        if ($p) q("UPDATE publicidades SET titulo=?,imagem=?,url=?,ordem=?,ativo=? WHERE id=?", [$titulo, $img, $url, $ordem, $ativo, $p['id']]);
        else q("INSERT INTO publicidades(titulo,imagem,url,ordem,ativo) VALUES(?,?,?,?,?)", [$titulo, $img, $url, $ordem, $ativo]);
        header('Location: publicidade.php'); exit;
    }
}
$v = fn($k, $def = '') => $_POST[$k] ?? $p[$k] ?? $def;
$lista = q("SELECT * FROM publicidades ORDER BY ordem ASC, id ASC")->fetchAll();

topo('Publicidade (ADM)', true); ?>
<h1 class="page-h">Publicidade</h1>
<p class="meta" style="margin:-8px 0 18px">Os anúncios ativos aparecem na lateral de cada notícia, abaixo de "Pesquisar": a cada visita, um deles é sorteado.</p>
<?php if ($erro): ?><div class="erro"><?= e($erro) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="fm box">
  <h3><?= $p ? 'Editar anúncio' : 'Novo anúncio' ?></h3>
  <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
  <label>Anunciante<input name="titulo" required value="<?= e($v('titulo')) ?>"></label>
  <label>Link do anunciante (opcional, com https://)<input name="url" value="<?= e($v('url')) ?>" placeholder="https://"></label>
  <label>Imagem do anúncio: recomendado 600 × 600 px (quadrada) ou 600 × 750 px (vertical). JPG, PNG ou WebP até 3 MB<input type="file" name="imagem" accept="image/jpeg,image/png,image/webp"></label>
  <?php if (!empty($p['imagem'])): ?><img src="<?= BASE ?>/uploads/<?= e($p['imagem']) ?>" alt="" style="max-width:100%;width:220px;border-radius:6px"><?php endif; ?>
  <label>Ordem (menor aparece primeiro)<input type="number" name="ordem" value="<?= (int)$v('ordem', 0) ?>"></label>
  <label><input type="checkbox" name="ativo" <?= ($p ? $p['ativo'] : 1) ? 'checked' : '' ?>> Exibir no site</label>
  <div><button class="btn" type="submit">Salvar</button> <?php if ($p): ?><a class="btn2" href="publicidade.php">Cancelar</a><?php endif; ?></div>
</form>

<div class="box" style="overflow-x:auto"><h3>Cadastrados</h3>
  <table class="tb"><tr><th>Anúncio</th><th>Anunciante</th><th>Link</th><th>Ordem</th><th>Status</th><th>Ações</th></tr>
  <?php foreach ($lista as $x): ?>
  <tr>
    <td><img src="<?= BASE ?>/uploads/<?= e($x['imagem']) ?>" alt="" style="width:90px;border-radius:4px;display:block"></td>
    <td><?= e($x['titulo']) ?></td><td><?= e($x['url'] ?: '—') ?></td><td><?= (int)$x['ordem'] ?></td>
    <td><?= $x['ativo'] ? 'Ativo' : 'Oculto' ?></td>
    <td>
      <a class="lk" href="publicidade.php?id=<?= $x['id'] ?>">Editar</a>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button name="acao" value="ativo"><?= $x['ativo'] ? 'Ocultar' : 'Exibir' ?></button></form>
      <form method="post" data-confirmar="Excluir este anúncio?"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button name="acao" value="excluir">Excluir</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$lista): ?><tr><td colspan="6">Nenhum anúncio cadastrado.</td></tr><?php endif; ?>
  </table>
</div>
<?php rodape();
