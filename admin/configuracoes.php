<?php
require_once __DIR__ . '/../inc/layout.php';
exige_admin();

$erro = '';
$ok   = '';
$dir  = __DIR__ . '/../uploads';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();

    // Upload de imagem padrão
    if (!empty($_FILES['imagem_padrao']['tmp_name'])) {
        $tmp  = $_FILES['imagem_padrao']['tmp_name'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if (!$ext || $_FILES['imagem_padrao']['size'] > 3 * 1024 * 1024) {
            $erro = 'Imagem inválida (use JPG, PNG ou WebP até 3 MB).';
        } else {
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $nome = 'default_post.' . $ext;
            // Remove versões antigas com outras extensões
            foreach (['jpg', 'png', 'webp'] as $e2) @unlink("$dir/default_post.$e2");
            move_uploaded_file($tmp, "$dir/$nome");
            cfg_salva('imagem_padrao', $nome);
            $ok = 'Imagem padrão atualizada com sucesso.';
        }
    }

    // Chaves de API
    $campos = ['openai_key', 'anthropic_key', 'ia_principal'];
    foreach ($campos as $c) {
        if (isset($_POST[$c])) cfg_salva($c, trim($_POST[$c]));
    }
    if (!$erro) $ok = $ok ?: 'Configurações salvas com sucesso.';
}

$imgPadrao   = cfg('imagem_padrao');
$openaiKey   = cfg('openai_key');
$anthropicKey= cfg('anthropic_key');
$iaPrincipal = cfg('ia_principal', 'openai');

topo('Configurações', true);
?>
<h1 class="page-h">Configurações gerais</h1>
<?php if ($erro): ?><div class="erro"><?= e($erro) ?></div><?php endif; ?>
<?php if ($ok):   ?><div class="ok"><?= e($ok) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="fm box">
  <?= csrf_campo() ?>

  <h2 class="fm-sec">Imagem padrão de postagem</h2>
  <p class="meta" style="margin:-8px 0 16px">Usada automaticamente em qualquer matéria que não tiver foto — tanto no manual quanto no autopost.</p>

  <?php if ($imgPadrao && file_exists("$dir/$imgPadrao")): ?>
  <div style="margin-bottom:16px">
    <img src="<?= BASE ?>/uploads/<?= e($imgPadrao) ?>" alt="Imagem padrão atual"
         style="max-width:320px;width:100%;border-radius:8px;border:1px solid var(--bd)">
    <p class="meta" style="margin-top:6px">Imagem atual — envie uma nova para substituir.</p>
  </div>
  <?php else: ?>
  <p class="meta" style="margin-bottom:16px">Nenhuma imagem padrão definida ainda.</p>
  <?php endif; ?>

  <label class="gal-drop" for="imagem_padrao_inp" style="margin-bottom:4px">Clique aqui ou arraste a imagem padrão</label>
  <input type="file" name="imagem_padrao" id="imagem_padrao_inp" accept="image/jpeg,image/png,image/webp"
         style="position:absolute;opacity:0;width:0;height:0">
  <small class="meta">JPG, PNG ou WebP · máx. 3 MB · proporção sugerida 16:9</small>

  <hr class="fm-hr">
  <h2 class="fm-sec">Inteligência Artificial</h2>
  <p class="meta" style="margin:-8px 0 16px">Chaves usadas pelo autopost para reescrever matérias.</p>

  <div class="fm2">
    <label>
      <span>Chave OpenAI (GPT)</span>
      <input type="password" name="openai_key" value="<?= e($openaiKey) ?>" placeholder="sk-..." autocomplete="off">
    </label>
    <label>
      <span>Chave Anthropic (Claude)</span>
      <input type="password" name="anthropic_key" value="<?= e($anthropicKey) ?>" placeholder="sk-ant-..." autocomplete="off">
    </label>
  </div>

  <label>
    <span>IA principal</span>
    <select name="ia_principal">
      <option value="openai"    <?= $iaPrincipal === 'openai'    ? 'selected' : '' ?>>OpenAI GPT (principal)</option>
      <option value="anthropic" <?= $iaPrincipal === 'anthropic' ? 'selected' : '' ?>>Anthropic Claude (principal)</option>
    </select>
  </label>
  <small class="meta">Se a IA principal falhar, o sistema tenta a outra automaticamente.</small>

  <hr class="fm-hr">
  <div><button class="btn" type="submit">Salvar configurações</button></div>
</form>

<?php rodape(); ?>
