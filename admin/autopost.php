<?php
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/autopost.php';
exige_login();
autopost_tabelas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();
    if (!empty($_POST['toggle'])) q("UPDATE autopost_slots SET ativo=1-ativo WHERE id=?", [(int)$_POST['toggle']]);
    if (!empty($_POST['del'])) {
        $id = (int)$_POST['del'];
        q("DELETE FROM autopost_fontes WHERE slot_id=?", [$id]);
        q("DELETE FROM autopost_log   WHERE slot_id=?", [$id]);
        q("DELETE FROM autopost_slots WHERE id=?",      [$id]);
    }
    if (!empty($_POST['dup'])) {
        $orig = (int)$_POST['dup'];
        $s = q("SELECT * FROM autopost_slots WHERE id=?", [$orig])->fetch();
        if ($s) {
            q("INSERT INTO autopost_slots(nome,horario,dias,categoria,modo,ativo,prompt_extra) VALUES(?,?,?,?,?,0,?)",
              [$s['nome'] . ' (cópia)', $s['horario'], $s['dias'], $s['categoria'], $s['modo'], $s['prompt_extra'] ?? '']);
            $novo = (int)q("SELECT LAST_INSERT_ID()")->fetchColumn();
            foreach (q("SELECT * FROM autopost_fontes WHERE slot_id=?", [$orig])->fetchAll() as $f)
                q("INSERT INTO autopost_fontes(slot_id,url,nome) VALUES(?,?,?)", [$novo,$f['url'],$f['nome']]);
            header('Location: autopost_slot.php?id=' . $novo); exit;
        }
    }
    header('Location: autopost.php'); exit;
}

$slots = q("
    SELECT s.*,
        COUNT(DISTINCT f.id) as qtd_fontes,
        (SELECT l.executado_em FROM autopost_log l WHERE l.slot_id=s.id ORDER BY l.id DESC LIMIT 1) as ultimo_em,
        (SELECT l.status       FROM autopost_log l WHERE l.slot_id=s.id ORDER BY l.id DESC LIMIT 1) as ultimo_status
    FROM autopost_slots s
    LEFT JOIN autopost_fontes f ON f.slot_id=s.id
    GROUP BY s.id ORDER BY s.horario
")->fetchAll();

$logs = q("
    SELECT l.*, s.nome as slot_nome FROM autopost_log l
    LEFT JOIN autopost_slots s ON s.id=l.slot_id
    ORDER BY l.id DESC LIMIT 30
")->fetchAll();

// Token para o cron
$token = cfg('autopost_token');
if (!$token) { $token = bin2hex(random_bytes(16)); cfg_salva('autopost_token', $token); }
$proto  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$cronUrl = $proto . '://' . $_SERVER['HTTP_HOST'] . BASE . '/autopost_run.php?token=' . $token;

$diasNome = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];

topo('Autopost', true);
?>
<div style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:20px;flex-wrap:wrap">
  <h1 class="page-h" style="margin:0">Autopost</h1>
  <a class="btn" href="autopost_slot.php">+ Novo slot</a>
</div>

<?php if (!$slots): ?>
<div class="box" style="text-align:center;padding:48px 20px;color:var(--mut)">
  <p style="margin:0 0 16px;font-size:16px">Nenhum slot configurado ainda.</p>
  <a class="btn" href="autopost_slot.php">Criar primeiro slot</a>
</div>
<?php else: ?>
<div class="box" style="overflow-x:auto;margin-bottom:20px">
  <table style="width:100%;border-collapse:collapse;font-size:14px">
    <thead>
      <tr style="border-bottom:2px solid var(--bd);text-align:left">
        <th style="padding:8px 12px">Horário</th>
        <th style="padding:8px 12px">Nome</th>
        <th style="padding:8px 12px">Dias</th>
        <th style="padding:8px 12px">Categoria</th>
        <th style="padding:8px 12px;text-align:center">Fontes</th>
        <th style="padding:8px 12px">Último disparo</th>
        <th style="padding:8px 12px">Modo</th>
        <th style="padding:8px 12px;text-align:center">Ativo</th>
        <th style="padding:8px 12px"></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($slots as $s):
        $dias    = explode(',', $s['dias']);
        $diasStr = implode(' · ', array_map(fn($d) => $diasNome[(int)$d] ?? '?', $dias));
    ?>
    <tr style="border-bottom:1px solid var(--bd)">
      <td style="padding:10px 12px"><b><?= e(substr($s['horario'], 0, 5)) ?></b></td>
      <td style="padding:10px 12px"><?= e($s['nome']) ?></td>
      <td style="padding:10px 12px"><small style="color:var(--mut)"><?= e($diasStr) ?></small></td>
      <td style="padding:10px 12px"><?= e($s['categoria'] ?: '— IA decide') ?></td>
      <td style="padding:10px 12px;text-align:center"><?= (int)$s['qtd_fontes'] ?></td>
      <td style="padding:10px 12px">
        <?php if ($s['ultimo_em']): ?>
          <span class="ap-st ap-st-<?= e($s['ultimo_status']) ?>"><?= e($s['ultimo_status']) ?></span>
          <small style="color:var(--mut)"><?= e(date('d/m H:i', strtotime($s['ultimo_em']))) ?></small>
        <?php else: ?>
          <small style="color:var(--mut)">Nunca</small>
        <?php endif; ?>
      </td>
      <td style="padding:10px 12px">
        <small><?= $s['modo'] === 'publicar' ? '✅ Direto' : '📋 Rascunho' ?></small>
      </td>
      <td style="padding:10px 12px;text-align:center">
        <form method="post" style="display:inline">
          <?= csrf_campo() ?>
          <input type="hidden" name="toggle" value="<?= $s['id'] ?>">
          <button type="submit" class="ap-tog<?= $s['ativo'] ? ' on' : '' ?>" title="<?= $s['ativo'] ? 'Desativar' : 'Ativar' ?>"></button>
        </form>
      </td>
      <td style="padding:10px 12px;white-space:nowrap">
        <a class="btn2" href="autopost_slot.php?id=<?= $s['id'] ?>">Editar</a>
        <form method="post" style="display:inline" title="Duplicar slot">
          <?= csrf_campo() ?>
          <input type="hidden" name="dup" value="<?= $s['id'] ?>">
          <button type="submit" class="btn2">⧉ Duplicar</button>
        </form>
        <form method="post" style="display:inline" data-confirmar="Excluir o slot &quot;<?= e($s['nome']) ?>&quot;?">
          <?= csrf_campo() ?>
          <input type="hidden" name="del" value="<?= $s['id'] ?>">
          <button type="submit" class="btn2" style="color:#c00">Excluir</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<div class="box" style="margin-bottom:20px">
  <h3 style="margin:0 0 8px;font-size:15px;font-weight:700">Configuração do Cron Job (cPanel da Locaweb)</h3>
  <p class="meta" style="margin:0 0 10px">Configure o cron para executar <b>a cada 5 minutos</b> (*/5 * * * *) com o comando:</p>
  <div class="ap-code">curl -s "<?= e($cronUrl) ?>" &gt; /dev/null</div>
  <p class="meta" style="margin:10px 0 0">O sistema verifica automaticamente quais slots estão no horário e executa apenas eles.</p>
</div>

<div class="box">
  <h3 style="margin:0 0 12px;font-size:15px;font-weight:700">Últimas execuções</h3>
  <?php if (!$logs): ?>
  <p class="meta">Nenhuma execução ainda.</p>
  <?php else: ?>
  <table style="width:100%;border-collapse:collapse;font-size:13px">
    <thead>
      <tr style="border-bottom:2px solid var(--bd)">
        <th style="padding:6px 10px;text-align:left">Data/hora</th>
        <th style="padding:6px 10px;text-align:left">Slot</th>
        <th style="padding:6px 10px;text-align:left">Status</th>
        <th style="padding:6px 10px;text-align:left">Mensagem</th>
        <th style="padding:6px 10px">Post</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
    <tr style="border-bottom:1px solid var(--bd)">
      <td style="padding:7px 10px;color:var(--mut)"><?= e(date('d/m/Y H:i', strtotime($l['executado_em']))) ?></td>
      <td style="padding:7px 10px"><?= e($l['slot_nome'] ?? '—') ?></td>
      <td style="padding:7px 10px"><span class="ap-st ap-st-<?= e($l['status']) ?>"><?= e($l['status']) ?></span></td>
      <td style="padding:7px 10px;color:var(--mut)"><?= e(mb_strimwidth($l['mensagem'] ?? '', 0, 80, '…')) ?></td>
      <td style="padding:7px 10px;text-align:center">
        <?php if ($l['post_id']): ?><a href="<?= BASE ?>/noticia.php?id=<?= $l['post_id'] ?>" target="_blank" class="btn2" style="font-size:12px">Ver</a><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php rodape(); ?>
