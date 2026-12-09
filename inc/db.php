<?php
require_once __DIR__ . '/config.php';

function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $ex) {
        http_response_code(500);
        // Mostra só o código do erro e uma dica (nunca o usuário ou a senha)
        $cod = (int)($ex->errorInfo[1] ?? $ex->getCode());
        $dica = [
            2002 => 'não deu para chegar ao servidor do banco. Confira DB_HOST (na hospedagem quase nunca é "localhost") e DB_PORT (deve ser 3306).',
            2005 => 'o endereço do servidor do banco está errado. Confira DB_HOST.',
            1045 => 'usuário ou senha do banco incorretos. Confira DB_USER e DB_PASS.',
            1044 => 'esse usuário não tem permissão nesse banco. Confira DB_USER e DB_NAME.',
            1049 => 'o banco com esse nome não existe. Confira DB_NAME.',
        ][$cod] ?? 'confira DB_HOST, DB_NAME, DB_USER e DB_PASS em inc/config.php.';
        // Detalhe técnico do erro de rede (ex.: "Connection refused", "timed out"), sem senha
        $det = $cod === 2002 ? ' Detalhe: ' . htmlspecialchars(trim(preg_replace('/^.*\]\s*/', '', $ex->getMessage())), ENT_QUOTES, 'UTF-8') : '';
        exit('Não foi possível conectar ao banco de dados (erro ' . $cod . '): ' . $dica . $det);
    }
    // Primeiro administrador, já como Mestre (criado só quando a tabela de usuários está vazia)
    if ((int)$pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn() === 0) {
        $pdo->prepare("INSERT INTO usuarios(email,senha,is_admin) VALUES(?,?,2)")
            ->execute([strtolower(ADMIN_EMAIL), password_hash(ADMIN_SENHA_INICIAL, PASSWORD_DEFAULT)]);
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

// Conta um acesso na página (ex.: 'home', 'post-12'). Não conta quando o admin está logado.
function track(string $pagina): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!empty($_SESSION['admin'])) return;
    q("INSERT INTO acessos(pagina,total) VALUES(?,1) ON DUPLICATE KEY UPDATE total=total+1", [$pagina]);
}
