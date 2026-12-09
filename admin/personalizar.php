<?php
require_once __DIR__ . '/../inc/layout.php';
exige_admin();

$aba = $_GET['aba'] ?? 'cor';
$abas = [
    'cor'    => 'Cor padrão',
    'topo'   => 'Topo',
    'rodape' => 'Rodapé',
];

$erro = ''; $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();
    if ($aba === 'cor') {
        $cor = trim($_POST['cor_padrao'] ?? '');
        if ($cor === '') {
            cfg_salva('cor_padrao', '');
            $ok = 'Cor restaurada para o padrão do sistema.';
        } elseif (preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) {
            cfg_salva('cor_padrao', $cor);
            $ok = 'Cor salva com sucesso!';
        } else {
            $erro = 'Cor inválida.';
        }
    }
}

$corAtual = cfg('cor_padrao', '#0c80d9');

$presets = [
    '#0c80d9' => 'Azul (padrão)',
    '#1e40af' => 'Azul escuro',
    '#0f766e' => 'Verde-azul',
    '#15803d' => 'Verde',
    '#c8102e' => 'Vermelho',
    '#be185d' => 'Rosa',
    '#7c3aed' => 'Roxo',
    '#b45309' => 'Laranja',
    '#374151' => 'Cinza escuro',
    '#000000' => 'Preto',
];

topo('Personalizar – ADM', true); ?>

<h1 class="page-h">Personalizar layout</h1>

<nav class="pers-abas">
<?php foreach ($abas as $k => $nome): ?>
  <a href="?aba=<?= $k ?>"<?= $k === $aba ? ' class="on"' : '' ?>><?= e($nome) ?></a>
<?php endforeach; ?>
</nav>

<?php if ($ok):   ?><div class="okmsg" style="margin-bottom:16px"><?= e($ok)   ?></div><?php endif; ?>
<?php if ($erro): ?><div class="erro"  style="margin-bottom:16px"><?= e($erro) ?></div><?php endif; ?>

<?php if ($aba === 'cor'): ?>

<div class="box" style="max-width:640px">
  <h3 style="margin:0 0 6px">Cor padrão do site</h3>
  <p class="meta" style="margin:0 0 24px">Aplicada em botões, links, o logo e todos os elementos de destaque. As cores individuais dos tópicos (Policial, Cidades etc.) não são afetadas.</p>

  <p style="font-weight:700;margin:0 0 12px;font-size:14px">Cores predefinidas</p>
  <div class="pers-presets">
    <?php foreach ($presets as $hex => $nome): ?>
    <button type="button" class="pers-preset<?= $corAtual === $hex ? ' on' : '' ?>"
            style="background:<?= $hex ?>" data-cor="<?= $hex ?>"
            title="<?= e($nome) ?>" aria-label="<?= e($nome) ?>"></button>
    <?php endforeach; ?>
  </div>

  <div style="margin-top:24px">
    <p style="font-weight:700;margin:0 0 12px;font-size:14px">Cor personalizada</p>
    <form method="post" id="form-cor" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
      <?= csrf_campo() ?>
      <input type="color" name="cor_padrao" id="cor_input" value="<?= e($corAtual) ?>"
             style="width:54px;height:44px;padding:3px 4px;border:1px solid var(--bd);border-radius:8px;cursor:pointer;background:none">
      <button class="btn" type="submit">Aplicar cor</button>
    </form>
  </div>

  <div style="margin-top:24px">
    <p style="font-weight:700;margin:0 0 12px;font-size:14px">Pré-visualização</p>
    <div class="pers-prev">
      <span class="btn" id="pv-btn" style="background:<?= e($corAtual) ?>;pointer-events:none">Botão de exemplo</span>
      <span id="pv-link" style="color:<?= e($corAtual) ?>;font-weight:700;font-size:15px">Link de exemplo</span>
      <span id="pv-tag" class="tag" style="color:<?= e($corAtual) ?>">Categoria</span>
    </div>
  </div>

  <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--bd)">
    <form method="post">
      <?= csrf_campo() ?>
      <input type="hidden" name="cor_padrao" value="">
      <button class="btn2" type="submit">↩ Restaurar cor padrão do sistema</button>
    </form>
  </div>
</div>

<script>
(function(){
  var inp    = document.getElementById('cor_input');
  var pvBtn  = document.getElementById('pv-btn');
  var pvLink = document.getElementById('pv-link');
  var pvTag  = document.getElementById('pv-tag');
  var swatches = document.querySelectorAll('.pers-preset');

  function atualiza(cor) {
    if (pvBtn)  pvBtn.style.background = cor;
    if (pvLink) pvLink.style.color = cor;
    if (pvTag)  pvTag.style.color  = cor;
    if (inp)    inp.value = cor;
    swatches.forEach(function(b){ b.classList.toggle('on', b.dataset.cor === cor); });
  }

  if (inp) inp.addEventListener('input', function(){ atualiza(inp.value); });

  swatches.forEach(function(b){
    b.addEventListener('click', function(){
      atualiza(b.dataset.cor);
      document.getElementById('form-cor').submit();
    });
  });
})();
</script>

<?php elseif ($aba === 'topo'): ?>
<div class="box" style="max-width:640px">
  <h3 style="margin:0 0 8px">Topo</h3>
  <p class="meta">Em breve: personalizar o cabeçalho e logo do site.</p>
</div>

<?php elseif ($aba === 'rodape'): ?>
<div class="box" style="max-width:640px">
  <h3 style="margin:0 0 8px">Rodapé</h3>
  <p class="meta">Em breve: editar os dados do rodapé sem precisar mexer no arquivo <code>inc/config.php</code>.</p>
</div>
<?php endif; ?>

<?php rodape();
