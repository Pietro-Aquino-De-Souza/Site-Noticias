<?php
require_once __DIR__ . '/../inc/layout.php';
sessao();
if (!empty($_SESSION['admin'])) { header('Location: ' . BASE . '/admin/'); exit; }

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exige_post();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $u = q("SELECT * FROM usuarios WHERE email=?", [$email])->fetch();
    // Administradores e editores entram; o que cada um vê é decidido em exige_login()/exige_admin()
    if ($u && password_verify($_POST['senha'] ?? '', $u['senha'])) {
        session_regenerate_id(true);
        garante_mestre();   // se ainda não houver Mestre, o Administrador mais antigo vira Mestre
        $u = q("SELECT * FROM usuarios WHERE id=?", [$u['id']])->fetch();
        $_SESSION['uid'] = $u['id'];
        $_SESSION['admin'] = true;
        $_SESSION['perfil'] = perfil_de($u['is_admin']);
        header('Location: ' . BASE . '/admin/');
        exit;
    }
    sleep(1);
    $erro = 'E-mail ou senha inválidos.';
}
topo('Entrar'); ?>
<div class="login box">
  <h3>Acesso ADM</h3>
  <?php if ($erro): ?><div class="erro"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" class="fm">
    <?= csrf_campo() ?>
    <label>E-mail<input type="email" name="email" required autofocus></label>
    <label>Senha<input type="password" name="senha" required></label>
    <button class="btn" type="submit">Entrar</button>
  </form>
</div>
<?php rodape();
