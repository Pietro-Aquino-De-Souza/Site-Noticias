<?php
require_once __DIR__ . '/../inc/layout.php';
exige_admin();

const TIPOS = [MESTRE => 'Administrador mestre', 1 => 'Administrador', 0 => 'Editor'];
$meuId = (int)$_SESSION['uid'];
$souMestre = e_mestre();

try { q("ALTER TABLE usuarios ADD COLUMN nome VARCHAR(100) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}

// Regras:
// - Só o Mestre muda o tipo de conta dos outros e cria Administradores.
// - Um Administrador comum só edita a própria conta e as contas de Editor (e só remove Editores).
// - O Mestre não pode ser removido nem rebaixado por esta tela.
function pode_editar(array $alvo, int $meuId, bool $souMestre): bool {
    return $souMestre || (int)$alvo['id'] === $meuId || (int)$alvo['is_admin'] < 1;
}
function pode_remover(array $alvo, int $meuId, bool $souMestre): bool {
    if ((int)$alvo['id'] === $meuId || (int)$alvo['is_admin'] === MESTRE) return false;
    return $souMestre || (int)$alvo['is_admin'] < 1;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();
    $acao = $_POST['acao'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $alvo = $id ? q("SELECT id,is_admin FROM usuarios WHERE id=?", [$id])->fetch() : null;

    if (in_array($acao, ['excluir', 'editar'], true) && !$alvo) {
        $msg = 'Conta não encontrada.';
    } elseif ($acao === 'excluir') {
        if ($id === $meuId) $msg = 'Você não pode remover a sua própria conta.';
        elseif (!pode_remover($alvo, $meuId, $souMestre)) $msg = 'Só o Administrador mestre pode remover essa conta.';
        else q("DELETE FROM usuarios WHERE id=?", [$id]);
    } elseif ($acao === 'editar') {
        $nome  = trim($_POST['nome'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $senha = $_POST['senha'] ?? '';
        // Tipo só muda se quem edita for o Mestre, a conta não for a própria e o alvo não for o Mestre
        $tipo = (int)$alvo['is_admin'];
        if ($souMestre && $id !== $meuId && $tipo !== MESTRE) $tipo = ($_POST['tipo'] ?? '0') === '1' ? 1 : 0;

        if (!pode_editar($alvo, $meuId, $souMestre)) { $msg = 'Só o Administrador mestre pode editar a conta de outro Administrador.'; }
        elseif ($nome === '') { $msg = 'Informe o nome.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $msg = 'E-mail inválido.'; }
        elseif ($senha !== '' && strlen($senha) < 8) { $msg = 'A nova senha precisa ter ao menos 8 caracteres.'; }
        elseif (q("SELECT 1 FROM usuarios WHERE email=? AND id<>?", [$email, $id])->fetch()) { $msg = 'Esse e-mail já está em uso.'; }
        else {
            if ($senha !== '') {
                q("UPDATE usuarios SET nome=?,email=?,is_admin=?,senha=? WHERE id=?", [$nome, $email, $tipo, password_hash($senha, PASSWORD_DEFAULT), $id]);
            } else {
                q("UPDATE usuarios SET nome=?,email=?,is_admin=? WHERE id=?", [$nome, $email, $tipo, $id]);
            }
        }
    } else {
        $nome  = trim($_POST['nome'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $senha = $_POST['senha'] ?? '';
        $tipo  = $souMestre && ($_POST['tipo'] ?? '0') === '1' ? 1 : 0;   // Administrador comum só cria Editores
        if ($nome === '') { $msg = 'Informe o nome da pessoa.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 8) { $msg = 'Informe um e-mail válido e senha de pelo menos 8 caracteres.'; }
        elseif (q("SELECT 1 FROM usuarios WHERE email=?", [$email])->fetch()) { $msg = 'Esse e-mail já está cadastrado.'; }
        else { q("INSERT INTO usuarios(nome,email,senha,is_admin) VALUES(?,?,?,?)", [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $tipo]); }
    }
    if (!$msg) { header('Location: usuarios.php'); exit; }
}

$editId = (int)($_GET['editar'] ?? 0);
$edit = $editId ? q("SELECT id,nome,email,is_admin FROM usuarios WHERE id=?", [$editId])->fetch() : null;
if ($edit && !pode_editar($edit, $meuId, $souMestre)) { $edit = null; $msg = $msg ?: 'Só o Administrador mestre pode editar a conta de outro Administrador.'; }

$us = q("SELECT id,nome,email,is_admin FROM usuarios ORDER BY is_admin DESC, email")->fetchAll();
topo('Contas', true); ?>
<h1 class="page-h">Contas</h1>
<?php if ($msg): ?><div class="erro"><?= e($msg) ?></div><?php endif; ?>
<?php if (!$souMestre): ?><p class="meta">Só o Administrador mestre muda o tipo das contas e edita outros Administradores.</p><?php endif; ?>

<?php if ($edit): ?>
<div class="box" style="border-left:4px solid var(--ac)">
  <h3 style="margin:0 0 16px">Editar conta</h3>
  <form method="post" class="fm"><?= csrf_campo() ?>
    <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="fm2">
      <label><span>Nome</span><input type="text" name="nome" required value="<?= e($edit['nome']) ?>"></label>
      <label><span>E-mail</span><input type="email" name="email" required value="<?= e($edit['email']) ?>"></label>
      <label><span>Nova senha <small class="meta">(deixe em branco para manter)</small></span><input type="password" name="senha" minlength="8" placeholder="········"></label>
      <?php if ($souMestre && (int)$edit['id'] !== $meuId && (int)$edit['is_admin'] !== MESTRE): ?>
      <label><span>Tipo de conta</span><select name="tipo">
        <option value="0" <?= (int)$edit['is_admin'] < 1 ? 'selected' : '' ?>>Editor</option>
        <option value="1" <?= (int)$edit['is_admin'] >= 1 ? 'selected' : '' ?>>Administrador</option>
      </select></label>
      <?php endif; ?>
    </div>
    <div>
      <button class="btn" name="acao" value="editar">Salvar</button>
      <a class="btn2" href="usuarios.php">Cancelar</a>
    </div>
  </form>
</div>
<?php else: ?>
<form method="post" class="fm box"><h3>Nova conta</h3><?= csrf_campo() ?>
  <div class="fm2">
    <label><span>Nome</span><input type="text" name="nome" required placeholder="Nome completo"></label>
    <label><span>E-mail</span><input type="email" name="email" required placeholder="email@exemplo.com"></label>
    <label><span>Senha <small class="meta">(mín. 8 caracteres)</small></span><input type="password" name="senha" required minlength="8"></label>
    <?php if ($souMestre): ?>
    <label><span>Tipo de conta</span><select name="tipo">
      <option value="0">Editor</option>
      <option value="1">Administrador</option>
    </select></label>
    <?php else: ?>
    <label><span>Tipo de conta</span><input type="text" value="Editor" readonly style="cursor:default;opacity:.7"></label>
    <?php endif; ?>
  </div>
  <div><button class="btn" type="submit">Adicionar</button></div>
</form>
<?php endif; ?>

<div class="box" style="overflow-x:auto"><table class="tb">
  <tr><th>Nome</th><th>E-mail</th><th>Tipo</th><th></th></tr>
  <?php foreach ($us as $u):
      $eu = (int)$u['id'] === $meuId;
      $t = (int)$u['is_admin'] === MESTRE ? MESTRE : ((int)$u['is_admin'] >= 1 ? 1 : 0); ?>
  <tr>
    <td><?= e($u['nome']) ?></td>
    <td><?= e($u['email']) ?><?= $eu ? ' <span class="meta">(você)</span>' : '' ?></td>
    <td><span class="tpill<?= $t === MESTRE ? ' mestre' : ($t ? ' adm' : '') ?>"><?= TIPOS[$t] ?></span></td>
    <td>
      <?php if (pode_editar($u, $meuId, $souMestre)): ?>
      <a class="btn2" href="usuarios.php?editar=<?= (int)$u['id'] ?>">Editar</a>
      <?php endif; ?>
      <?php if (pode_remover($u, $meuId, $souMestre)): ?>
      <form method="post" style="display:inline" data-confirmar="Remover esta conta?"><?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <button name="acao" value="excluir">Remover</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php rodape();
