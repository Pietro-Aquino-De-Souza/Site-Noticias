<?php
require_once __DIR__ . '/db.php';

function sessao(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf(): string {
    sessao();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_campo(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function exige_post(): void {
    sessao();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['csrf'], $_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(400);
        exit('Requisição inválida.');
    }
}
// Tipos de conta (coluna usuarios.is_admin):
//   2 = Administrador mestre (só uma conta; único que muda o tipo e os dados de outros Administradores)
//   1 = Administrador (acesso total)   0 = Editor (acesso limitado)
// Páginas que o Editor pode abrir: hub, nova notícia, agenda e acessos.
const MESTRE = 2;
function perfil_de($isAdmin): string {
    $v = (int)$isAdmin;
    return $v === MESTRE ? 'mestre' : ($v >= 1 ? 'admin' : 'editor');
}
// Se ainda não houver Mestre, o Administrador mais antigo vira Mestre
function garante_mestre(): void {
    try {
        if (!q("SELECT 1 FROM usuarios WHERE is_admin=?", [MESTRE])->fetch())
            q("UPDATE usuarios SET is_admin=? WHERE is_admin=1 ORDER BY id LIMIT 1", [MESTRE]);
    } catch (Throwable $e) {}
}

// Exige qualquer conta logada (admin ou editor). Relê o tipo no banco a cada página,
// assim uma conta removida ou rebaixada perde o acesso na hora.
function exige_login(): void {
    sessao();
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $uid = (int)$_SESSION['uid'];
        try {
            $u = q("SELECT is_admin,nome FROM usuarios WHERE id=?", [$uid])->fetch();
        } catch (Throwable $e) {
            // Coluna "nome" ainda não criada (migração não rodada): segue sem o nome
            $u = q("SELECT is_admin,'' AS nome FROM usuarios WHERE id=?", [$uid])->fetch();
        }
    }
    if (!$u) {
        $_SESSION = [];
        header('Location: ' . BASE . '/admin/login.php');
        exit;
    }
    $_SESSION['admin'] = true;                       // "está logado" (também evita contar acesso)
    $_SESSION['perfil'] = perfil_de($u['is_admin']);
    $_SESSION['nome']   = (string)$u['nome'];
}
function e_admin(): bool { return in_array($_SESSION['perfil'] ?? '', ['admin', 'mestre'], true); }
function e_mestre(): bool { return ($_SESSION['perfil'] ?? '') === 'mestre'; }

// Exige conta de Administrador; o Editor volta ao painel com aviso
function exige_admin(): void {
    exige_login();
    if (!e_admin()) {
        $_SESSION['aviso'] = 'Sua conta de Editor não tem acesso a essa área.';
        header('Location: ' . BASE . '/admin/');
        exit;
    }
}
