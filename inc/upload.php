<?php
// Salva uma imagem enviada (JPG, PNG ou WebP) em uploads/ e devolve o nome do arquivo.
// Devolve null se nenhum arquivo foi enviado ou se for inválido (e preenche $erro).
function salva_imagem(string $campo, string $prefixo, int $maxMb, string &$erro): ?string {
    if (empty($_FILES[$campo]['tmp_name']) || $_FILES[$campo]['error'] !== UPLOAD_ERR_OK) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$campo]['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || $_FILES[$campo]['size'] > $maxMb * 1048576) {
        $erro = "Imagem inválida (use JPG, PNG ou WebP até {$maxMb} MB).";
        return null;
    }
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $nome = $prefixo . bin2hex(random_bytes(8)) . '.' . $ext;
    move_uploaded_file($_FILES[$campo]['tmp_name'], "$dir/$nome");
    return $nome;
}
function apaga_upload(string $arq): void {
    if ($arq) @unlink(__DIR__ . '/../uploads/' . basename($arq));
}
