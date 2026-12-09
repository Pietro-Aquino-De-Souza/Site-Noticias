<?php
require_once __DIR__ . '/../inc/auth.php';
exige_admin();
exige_post();

$id = (int)($_POST['id'] ?? 0);
$acao = $_POST['acao'] ?? '';

if ($acao === 'estrela') {
    // Estrela 1, 2 ou 3 = posição da notícia na capa da home. Clicar na estrela já marcada tira a notícia da capa.
    $pos = (int)($_POST['pos'] ?? 0);
    if ($pos >= 1 && $pos <= 3) {
        $atual = (int)q("SELECT destaque FROM posts WHERE id=?", [$id])->fetchColumn();
        if ($atual === $pos) {
            q("UPDATE posts SET destaque=0 WHERE id=?", [$id]);
        } else {
            q("UPDATE posts SET destaque=0 WHERE destaque=?", [$pos]);   // libera a posição
            q("UPDATE posts SET destaque=? WHERE id=?", [$pos, $id]);
        }
    }
} elseif ($acao === 'excluir') {
    $img = q("SELECT imagem FROM posts WHERE id=?", [$id])->fetchColumn();
    if ($img) @unlink(__DIR__ . '/../uploads/' . basename($img));
    q("DELETE FROM posts WHERE id=?", [$id]);
    q("DELETE FROM acessos WHERE pagina=?", ['post-' . $id]);
}
// Volta para a lista mantendo o filtro que estava aberto
$volta = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY);
header('Location: ' . BASE . '/admin/postagens.php' . ($volta ? '?' . $volta : ''));
