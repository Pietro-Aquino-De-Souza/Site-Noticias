<?php
// Página do painel para cadastrar os itens de um carrossel.
// Usada por admin/banners.php (tabela banners) e admin/destaques.php (tabela destaques).
// Antes de incluir, defina $CAR = ['tabela' => ..., 'pagina' => ..., 'titulo' => ..., 'nome' => ..., 'onde' => ..., 'prefixo' => ..., 'migracao' => ...]
if (!isset($CAR)) exit;   // não abre sozinho, só pelas páginas do painel
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/upload.php';
exige_admin();

$tab = $CAR['tabela'];
if (!in_array($tab, TABELAS_CARROSSEL, true)) exit;   // o nome da tabela entra no SQL: só os nomes conhecidos
$pg = $CAR['pagina'];

$temTabela = conta("SELECT COUNT(*) FROM $tab") !== null;   // false até rodar a migração
$id = (int)($_GET['id'] ?? 0);
$p = ($id && $temTabela) ? q("SELECT * FROM $tab WHERE id=?", [$id])->fetch() : null;
if ($id && !$p) { header("Location: $pg"); exit; }

$erro = '';
if ($temTabela && $_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();
    $acao = $_POST['acao'] ?? 'salvar';
    $bid = (int)($_POST['id'] ?? 0);

    if ($acao === 'excluir') {
        $b = q("SELECT * FROM $tab WHERE id=?", [$bid])->fetch();
        if ($b) { apaga_upload($b['imagem']); apaga_upload($b['imagem_mobile']); }
        q("DELETE FROM $tab WHERE id=?", [$bid]);
        header("Location: $pg"); exit;
    }
    if ($acao === 'ativo') {
        q("UPDATE $tab SET ativo = 1 - ativo WHERE id=?", [$bid]);
        header("Location: $pg"); exit;
    }

    $titulo = trim($_POST['titulo'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $ordem = (int)($_POST['ordem'] ?? 0);
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $img = $p['imagem'] ?? '';
    $mob = $p['imagem_mobile'] ?? '';

    if ($titulo === '') $erro = 'Informe um título (usado como texto alternativo da imagem).';
    elseif ($url !== '' && !preg_match('#^https?://#i', $url)) $erro = 'O link precisa começar com http:// ou https://';
    else {
        if ($n = salva_imagem('imagem', $CAR['prefixo'] . '-', 4, $erro)) { apaga_upload($img); $img = $n; }
        if (!$erro && ($n = salva_imagem('imagem_mobile', $CAR['prefixo'] . 'm-', 3, $erro))) { apaga_upload($mob); $mob = $n; }
        if (!$erro && isset($_POST['remover_mobile'])) { apaga_upload($mob); $mob = ''; }
        if (!$erro && !$img) $erro = 'Envie a imagem.';
    }
    if (!$erro) {
        if ($p) q("UPDATE $tab SET titulo=?,imagem=?,imagem_mobile=?,url=?,ordem=?,ativo=? WHERE id=?", [$titulo, $img, $mob, $url, $ordem, $ativo, $p['id']]);
        else q("INSERT INTO $tab(titulo,imagem,imagem_mobile,url,ordem,ativo) VALUES(?,?,?,?,?,?)", [$titulo, $img, $mob, $url, $ordem, $ativo]);
        header("Location: $pg"); exit;
    }
}
$v = fn($k, $def = '') => $_POST[$k] ?? $p[$k] ?? $def;
// Lista na mesma lógica do site: ordem 1, 2, 3… primeiro; os de ordem 0 (sorteados) no fim
$lista = $temTabela ? q("SELECT * FROM $tab ORDER BY ordem<=0, ordem ASC, id ASC")->fetchAll() : [];

topo($CAR['titulo'] . ' (ADM)', true); ?>
<h1 class="page-h"><?= e($CAR['titulo']) ?></h1>
<p class="meta" style="margin:-6px 0 16px"><?= e($CAR['onde']) ?></p>
<?php if (!$temTabela): ?><div class="erro">Para usar esta página, rode uma vez o arquivo <code><?= e($CAR['migracao']) ?></code> no banco (phpMyAdmin › SQL).</div><?php rodape(); return; endif; ?>
<?php if ($erro): ?><div class="erro"><?= e($erro) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="fm box">
  <h3><?= $p ? 'Editar ' : 'Novo ' ?><?= e($CAR['nome']) ?></h3>
  <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
  <label>Título / anunciante<input name="titulo" required value="<?= e($v('titulo')) ?>"></label>
  <label>Link (opcional, com https://)<input name="url" value="<?= e($v('url')) ?>" placeholder="https://"></label>
  <label>Imagem — recomendado 1920 × 480 px (proporção 4:1), JPG, PNG ou WebP até 4 MB<input type="file" name="imagem" accept="image/jpeg,image/png,image/webp"></label>
  <?php if (!empty($p['imagem'])): ?><img src="<?= BASE ?>/uploads/<?= e($p['imagem']) ?>" alt="" style="max-width:100%;width:420px;border-radius:6px"><?php endif; ?>
  <label>Imagem para celular (opcional) — recomendado 1080 × 608 px (16:9), até 3 MB. Só é usada quando TODOS os itens ativos têm imagem de celular<input type="file" name="imagem_mobile" accept="image/jpeg,image/png,image/webp"></label>
  <?php if (!empty($p['imagem_mobile'])): ?>
    <img src="<?= BASE ?>/uploads/<?= e($p['imagem_mobile']) ?>" alt="" style="max-width:100%;width:240px;border-radius:6px">
    <label><input type="checkbox" name="remover_mobile"> Remover imagem de celular</label>
  <?php endif; ?>
  <label>Ordem no carrossel (1, 2, 3… aparecem primeiro, nessa ordem; 0 = posição sorteada depois deles)<input type="number" name="ordem" value="<?= (int)$v('ordem', 0) ?>"></label>
  <label><input type="checkbox" name="ativo" <?= ($p ? $p['ativo'] : 1) ? 'checked' : '' ?>> Exibir no site</label>
  <div><button class="btn" type="submit">Salvar</button> <?php if ($p): ?><a class="btn2" href="<?= e($pg) ?>">Cancelar</a><?php endif; ?></div>
</form>

<div class="box" style="overflow-x:auto"><h3>Cadastrados</h3>
  <table class="tb"><tr><th>Imagem</th><th>Título</th><th>Link</th><th>Ordem</th><th>Status</th><th>Ações</th></tr>
  <?php foreach ($lista as $x): ?>
  <tr>
    <td><img src="<?= BASE ?>/uploads/<?= e($x['imagem']) ?>" alt="" style="width:160px;border-radius:4px;display:block"></td>
    <td><?= e($x['titulo']) ?></td><td><?= e($x['url'] ?: '—') ?></td><td><?= (int)$x['ordem'] ?></td>
    <td><?= $x['ativo'] ? 'Ativo' : 'Oculto' ?></td>
    <td>
      <a class="lk" href="<?= e($pg) ?>?id=<?= $x['id'] ?>">Editar</a>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button name="acao" value="ativo"><?= $x['ativo'] ? 'Ocultar' : 'Exibir' ?></button></form>
      <form method="post" data-confirmar="Excluir este item?"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button name="acao" value="excluir">Excluir</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$lista): ?><tr><td colspan="6">Nada cadastrado ainda.</td></tr><?php endif; ?>
  </table>
</div>
<?php rodape();
