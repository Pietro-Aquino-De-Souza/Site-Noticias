<?php
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/autopost.php';
exige_login();
autopost_tabelas();

$id = (int)($_GET['id'] ?? 0);
$s  = $id ? q("SELECT * FROM autopost_slots WHERE id=?", [$id])->fetch() : null;
if ($id && !$s) { http_response_code(404); exit('Slot não encontrado.'); }

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();

    $nome       = trim($_POST['nome']        ?? '');
    $horario    = trim($_POST['horario']     ?? '');
    $dias       = implode(',', array_map('intval', (array)($_POST['dias'] ?? [])));
    $categoria  = trim($_POST['categoria']   ?? '');
    $modo       = in_array($_POST['modo'] ?? '', ['publicar','rascunho']) ? $_POST['modo'] : 'publicar';
    $ativo      = isset($_POST['ativo']) ? 1 : 0;
    $fontes_raw = trim($_POST['fontes']      ?? '');
    $prompt_extra = trim($_POST['prompt_extra'] ?? '');

    if (!$nome)    $erro = 'Preencha o nome do slot.';
    elseif (!$horario) $erro = 'Informe o horário.';
    elseif (!$dias) $erro = 'Selecione ao menos um dia da semana.';

    if (!$erro) {
        if ($s) {
            q("UPDATE autopost_slots SET nome=?,horario=?,dias=?,categoria=?,modo=?,ativo=?,prompt_extra=? WHERE id=?",
              [$nome,$horario,$dias,$categoria,$modo,$ativo,$prompt_extra,$id]);
        } else {
            q("INSERT INTO autopost_slots(nome,horario,dias,categoria,modo,ativo,prompt_extra) VALUES(?,?,?,?,?,?,?)",
              [$nome,$horario,$dias,$categoria,$modo,$ativo,$prompt_extra]);
            $id = (int)q("SELECT LAST_INSERT_ID()")->fetchColumn();
        }

        // Reinsere fontes
        q("DELETE FROM autopost_fontes WHERE slot_id=?", [$id]);
        foreach (explode("\n", $fontes_raw) as $linha) {
            $linha = trim($linha);
            if (!$linha || str_starts_with($linha, '#')) continue;
            [$urlF, $nomeF] = array_pad(explode('|', $linha, 2), 2, '');
            $urlF = trim($urlF); $nomeF = trim($nomeF);
            if ($urlF) q("INSERT INTO autopost_fontes(slot_id,url,nome) VALUES(?,?,?)", [$id,$urlF,$nomeF]);
        }

        header('Location: autopost.php'); exit;
    }
}

$diasOpc = ['0' => 'Dom', '1' => 'Seg', '2' => 'Ter', '3' => 'Qua', '4' => 'Qui', '5' => 'Sex', '6' => 'Sáb'];
$diasSel = $_POST['dias'] ?? ($s ? explode(',', $s['dias']) : ['1','2','3','4','5']);

// Monta texto das fontes existentes
$fontesTxt = '';
if ($id && empty($_POST)) {
    $fRows = q("SELECT * FROM autopost_fontes WHERE slot_id=? ORDER BY id", [$id])->fetchAll();
    $fontesTxt = implode("\n", array_map(fn($f) => $f['url'] . ($f['nome'] ? '|' . $f['nome'] : ''), $fRows));
}

topo($s ? 'Editar slot' : 'Novo slot', true);
?>
<h1 class="page-h"><?= $s ? 'Editar slot de autopost' : 'Novo slot de autopost' ?></h1>
<?php if ($erro): ?><div class="erro"><?= e($erro) ?></div><?php endif; ?>

<form method="post" class="fm box">
  <?= csrf_campo() ?>

  <div class="slot-top">
    <label class="slot-nome">
      <span>Nome do slot</span>
      <input name="nome" required placeholder="ex.: Notícias locais manhã"
             value="<?= e($_POST['nome'] ?? $s['nome'] ?? '') ?>">
    </label>

    <?php
      $hv = $_POST['horario'] ?? (isset($s['horario']) ? substr($s['horario'], 0, 5) : '08:00');
      [$hh, $hm] = explode(':', $hv . ':00');
    ?>
    <div class="slot-tp">
      <span class="fm-lbl">Horário</span>
      <div class="tp" data-h="<?= e(str_pad((int)$hh,2,'0',STR_PAD_LEFT)) ?>" data-m="<?= e(str_pad((int)$hm,2,'0',STR_PAD_LEFT)) ?>">
        <div class="tp-col">
          <button type="button" class="tp-btn" data-tp="h" data-dir="1">▲</button>
          <span class="tp-val" data-tp-h><?= e(str_pad((int)$hh,2,'0',STR_PAD_LEFT)) ?></span>
          <button type="button" class="tp-btn" data-tp="h" data-dir="-1">▼</button>
        </div>
        <span class="tp-sep">:</span>
        <div class="tp-col">
          <button type="button" class="tp-btn" data-tp="m" data-dir="1">▲</button>
          <span class="tp-val" data-tp-m><?= e(str_pad((int)$hm,2,'0',STR_PAD_LEFT)) ?></span>
          <button type="button" class="tp-btn" data-tp="m" data-dir="-1">▼</button>
        </div>
        <input type="hidden" name="horario" value="<?= e($hv) ?>:00">
      </div>
    </div>

    <div class="slot-dias">
      <span class="fm-lbl">Dias da semana</span>
      <div class="slot-dias-chk">
        <?php foreach ($diasOpc as $val => $nome): ?>
        <label class="slot-dia-lbl">
          <input type="checkbox" name="dias[]" value="<?= $val ?>"
                 <?= in_array((string)$val, (array)$diasSel) ? 'checked' : '' ?>>
          <span><?= e($nome) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="fm2">
    <label>
      <span>Categoria padrão <small class="meta">(sobrepõe a decisão da IA)</small></span>
      <select name="categoria">
        <option value="">— Deixar a IA decidir —</option>
        <?php foreach (CATEGORIAS as $c): ?>
        <option value="<?= e($c) ?>" <?= ($_POST['categoria'] ?? $s['categoria'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span>Modo de publicação</span>
      <select name="modo">
        <option value="publicar"  <?= ($_POST['modo'] ?? $s['modo'] ?? 'publicar') === 'publicar'  ? 'selected' : '' ?>>Publicar direto no ar</option>
        <option value="rascunho"  <?= ($_POST['modo'] ?? $s['modo'] ?? '') === 'rascunho' ? 'selected' : '' ?>>Salvar como rascunho</option>
      </select>
    </label>
  </div>

  <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:4px">
    <input type="checkbox" name="ativo" <?= ($_POST['ativo'] ?? $s['ativo'] ?? '1') ? 'checked' : '' ?>>
    <span>Slot ativo</span>
  </label>

  <hr class="fm-hr">

  <div class="fm-field">
    <label>
      <span>Fontes <small class="meta">(uma por linha · formato: URL ou URL|Nome)</small></span>
      <textarea name="fontes" rows="8"
        placeholder="https://www.oesteguaira.com.br/|Oeste de Guaíra&#10;https://portalguaira.com/|Portal Guaíra&#10;https://g1.globo.com/pr/oeste-sudoeste/|G1 Oeste PR&#10;# Linhas começando com # são ignoradas"><?= e($_POST['fontes'] ?? $fontesTxt) ?></textarea>
    </label>
    <small class="meta" style="margin-top:4px;display:block">
      O sistema detecta o feed RSS automaticamente. Se o site não tiver RSS, faz scraping da página.
      Quando não houver matéria nova em nenhuma fonte, o sistema busca automaticamente em portais nacionais (G1, BBC).
    </small>
  </div>

  <div class="fm-field">
    <label>
      <span>Instruções para a IA <small class="meta">(opcional — estilo editorial deste slot)</small></span>
      <textarea name="prompt_extra" rows="4"
        placeholder="ex.: Escreva com linguagem popular, parágrafos curtos de 2-3 linhas.&#10;ex.: Texto mais aprofundado, mínimo 5 parágrafos, cite contexto histórico.&#10;ex.: Foco em impacto econômico local, sempre mencione comerciantes e trabalhadores."><?= e($_POST['prompt_extra'] ?? $s['prompt_extra'] ?? '') ?></textarea>
    </label>
    <small class="meta" style="margin-top:4px;display:block">
      Essas instruções são adicionadas ao prompt base da IA. Deixe em branco para usar o estilo padrão.
    </small>
  </div>

  <div>
    <button class="btn" type="submit">Salvar slot</button>
    <a class="btn2" href="autopost.php">Cancelar</a>
  </div>
</form>

<?php rodape(); ?>
