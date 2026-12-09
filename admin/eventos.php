<?php
require_once __DIR__ . '/../inc/layout.php';
exige_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();
    if (($_POST['acao'] ?? '') === 'excluir') {
        q("DELETE FROM eventos WHERE id=?", [(int)$_POST['id']]);
    } elseif (trim($_POST['titulo'] ?? '') !== '' && strtotime($_POST['data_hora'] ?? '')) {
        q("INSERT INTO eventos(titulo,local,data_hora,descricao) VALUES(?,?,?,?)",
          [trim($_POST['titulo']), trim($_POST['local'] ?? ''), date('Y-m-d H:i:00', strtotime($_POST['data_hora'])), trim($_POST['descricao'] ?? '')]);
    }
    header('Location: eventos.php');
    exit;
}
$ev = q("SELECT * FROM eventos ORDER BY data_hora DESC")->fetchAll();
topo('Agenda (ADM)', true); ?>
<h1 class="page-h">Agenda</h1>
<form method="post" class="fm box"><h3>Novo evento</h3><?= csrf_campo() ?>
  <label>Título<input name="titulo" required></label>
  <label>Local<input name="local"></label>
  <label>Data e hora<input type="datetime-local" name="data_hora" required></label>
  <label>Descrição<input name="descricao"></label>
  <div><button class="btn" type="submit">Adicionar</button></div>
</form>
<div class="box" style="overflow-x:auto"><table class="tb"><tr><th>Evento</th><th>Quando</th><th></th></tr>
<?php foreach ($ev as $x): ?>
<tr><td><?= e($x['titulo']) ?></td><td><?= date('d/m/Y H:i', strtotime($x['data_hora'])) ?></td>
<td><form method="post" data-confirmar="Excluir este evento?"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button name="acao" value="excluir">Excluir</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php rodape();
