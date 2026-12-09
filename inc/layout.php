<?php
require_once __DIR__ . '/auth.php';

function dataBr($d): string { return date('d/m/Y', strtotime($d)); }
function url_post($id): string { return BASE . '/noticia.php?id=' . (int)$id; }
function resumo(array $p, int $n = 160): string {
    $t = $p['resumo'] ?: strip_tags($p['conteudo']);
    return mb_strimwidth($t, 0, $n, '…', 'UTF-8');
}
function img(array $p): string {
    if ($p['imagem']) return '<img class="thumb" src="' . BASE . '/uploads/' . e($p['imagem']) . '" alt="" loading="lazy">';
    $pad = cfg('imagem_padrao');
    return $pad ? '<img class="thumb" src="' . BASE . '/uploads/' . e($pad) . '" alt="" loading="lazy">'
                : '<div class="ph"></div>';
}
// Cada tópico tem sua cor (classe c-cidades, c-policial...). Ver "cores dos tópicos" no CSS.
function cat_cls(string $cat): string {
    return 'c-' . strtolower(strtr($cat, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', ' ' => '-']));
}
function tag(string $cat): string { return '<span class="tag ' . cat_cls($cat) . '">' . e($cat) . '</span>'; }
// Exibe o chapéu se preenchido; caso contrário exibe a tag de categoria
function chapeu_tag(array $p): string {
    return !empty($p['chapeu'])
        ? '<span class="tag ' . cat_cls($p['categoria']) . '">' . e($p['chapeu']) . '</span>'
        : tag($p['categoria']);
}

// Converte Markdown simples para HTML (negrito, itálico, link, citação, h2, h3, lista)
function _md_inline(string $s): string {
    $s = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $s = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\)]+)\)/', '<a href="$2" target="_blank" rel="noopener">$1</a>', $s);
    $s = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);
    $s = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $s);
    return $s;
}
function md_simples(string $md): string {
    $md = str_replace(["\r\n", "\r"], "\n", $md);
    $paras = preg_split('/\n{2,}/', trim($md));
    $html  = '';
    foreach ($paras as $bloco) {
        $bloco = trim($bloco);
        if ($bloco === '') continue;
        if (str_starts_with($bloco, '### ')) { $html .= '<h3>' . _md_inline(substr($bloco, 4)) . '</h3>'; continue; }
        if (str_starts_with($bloco, '## '))  { $html .= '<h2>' . _md_inline(substr($bloco, 3)) . '</h2>'; continue; }
        if (str_starts_with($bloco, '> ')) {
            $inner = preg_replace('/^> ?/m', '', $bloco);
            $html .= '<blockquote>' . _md_inline($inner) . '</blockquote>'; continue;
        }
        if (preg_match('/^[-*] /m', $bloco)) {
            $html .= '<ul>';
            foreach (explode("\n", $bloco) as $li)
                $html .= '<li>' . _md_inline(preg_replace('/^[-*] /', '', trim($li))) . '</li>';
            $html .= '</ul>'; continue;
        }
        $html .= '<p>' . nl2br(_md_inline($bloco)) . '</p>';
    }
    return $html;
}

// Limpa HTML de matérias antigas: mantém só tags de texto seguras e remove scripts,
// eventos (onclick...), estilos e links "javascript:". Evita que um texto rode código no navegador do leitor.
function html_seguro(string $html): string {
    $permitidas = [
        'p' => [], 'br' => [], 'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'u' => [], 's' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'hr' => [], 'span' => [], 'sub' => [], 'sup' => [], 'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'a' => ['href', 'title'], 'img' => ['src', 'alt', 'title', 'width', 'height'],
    ];
    $remover = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea',
                'select', 'svg', 'math', 'link', 'meta', 'base', 'frame', 'frameset', 'template', 'noscript'];
    $urlOk = fn(string $u, bool $img) => (bool)preg_match($img ? '#^(https?://|/)#i' : '#^(https?://|mailto:|/|\#)#i', trim($u));

    $doc = new DOMDocument();
    $ant = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"?><div id="__raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($ant);
    $raiz = $doc->getElementById('__raiz');
    if (!$raiz) return md_simples(strip_tags($html));

    $limpa = function (DOMNode $no) use (&$limpa, $permitidas, $remover, $urlOk, $doc) {
        foreach (iterator_to_array($no->childNodes) as $f) {
            if ($f instanceof DOMElement) {
                $tag = strtolower($f->nodeName);
                if (in_array($tag, $remover, true)) { $no->removeChild($f); continue; }
                $limpa($f);
                if (!isset($permitidas[$tag])) {                 // tag desconhecida: fica só o conteúdo
                    while ($f->firstChild) $no->insertBefore($f->firstChild, $f);
                    $no->removeChild($f);
                    continue;
                }
                foreach (iterator_to_array($f->attributes) as $at) {
                    $nome = strtolower($at->nodeName);
                    if (!in_array($nome, $permitidas[$tag], true)) { $f->removeAttribute($at->nodeName); continue; }
                    if (in_array($nome, ['href', 'src'], true) && !$urlOk($at->nodeValue, $nome === 'src'))
                        $f->removeAttribute($at->nodeName);
                }
                if ($tag === 'a' && $f->hasAttribute('href') && preg_match('#^https?://#i', $f->getAttribute('href'))) {
                    $f->setAttribute('target', '_blank');
                    $f->setAttribute('rel', 'noopener nofollow');
                }
            } elseif ($f instanceof DOMComment || $f instanceof DOMProcessingInstruction || $f instanceof DOMCdataSection) {
                $no->removeChild($f);
            }
        }
    };
    $limpa($raiz);
    $out = '';
    foreach ($raiz->childNodes as $f) $out .= $doc->saveHTML($f);
    return $out;
}

// Botões de tópico ("chips") para filtrar uma lista. $extra = outros parâmetros mantidos no link (ex.: q).
// $cont = quantidade por tópico (opcional), mostrada ao lado do nome.
function chips(string $pagina, string $atual, array $extra = [], ?array $cont = null): string {
    $h = '<nav class="chips" aria-label="Filtrar por tópico">';
    foreach (array_merge([''], CATEGORIAS) as $c) {
        if ($cont !== null && $c !== '' && empty($cont[$c])) continue; // esconde tópico sem resultado
        $href = BASE . '/' . $pagina . '?' . http_build_query(array_filter($extra + ['cat' => $c], 'strlen'));
        $n = $cont !== null ? ' <small>' . (int)($c === '' ? array_sum($cont) : $cont[$c]) . '</small>' : '';
        $h .= '<a class="chip ' . ($c ? cat_cls($c) : '') . ($c === $atual ? ' on' : '') . '" href="' . e(rtrim($href, '?')) . '"'
            . ($c === $atual ? ' aria-current="true"' : '') . '>' . ($c === '' ? 'Todos' : e($c)) . $n . '</a>';
    }
    return $h . '</nav>';
}

function card_g(array $p): string {
    return '<a class="card" href="' . url_post($p['id']) . '"><div class="im">' . img($p) . '</div>' . chapeu_tag($p) . '<h3>' . e($p['titulo']) . '</h3><span class="meta">' . dataBr($p['criado_em']) . '</span></a>';
}
function card_row(array $p): string {
    return '<a class="row" href="' . url_post($p['id']) . '"><div class="im">' . img($p) . '</div><div>' . chapeu_tag($p) . '<h3>' . e($p['titulo']) . '</h3><p>' . e(resumo($p, 100)) . '</p></div></a>';
}
function card_item(array $p, string $h3 = ''): string {
    return '<a class="item" href="' . url_post($p['id']) . '"><div class="im">' . img($p) . '</div><div>' . chapeu_tag($p) . '<h3>' . ($h3 ?: e($p['titulo'])) . '</h3><p>' . e(resumo($p, 220)) . '</p><p class="meta" style="margin-top:8px">' . dataBr($p['criado_em']) . ' · ' . e($p['autor']) . '</p></div></a>';
}

function publicidades(): array {
    try {
        return q("SELECT * FROM publicidades WHERE ativo=1 ORDER BY ordem ASC, id ASC")->fetchAll();
    } catch (Throwable $e) {
        return []; // tabela ainda não criada
    }
}
// As notícias mais acessadas (contagem da tabela acessos), usadas na home e na lateral da notícia
function mais_lidas(int $n = 5): array {
    return q("SELECT p.* FROM posts p LEFT JOIN acessos a ON a.pagina=CONCAT('post-',p.id) ORDER BY COALESCE(a.total,0) DESC, p.criado_em DESC LIMIT " . max(1, $n))->fetchAll();
}
// Caixa "Mais lidas": lista numerada 1, 2, 3…
function mais_lidas_box(array $mais): string {
    $h = '<div class="box mais"><h3>Mais lidas</h3>';
    foreach ($mais as $i => $m) {
        $cat = !empty($m['categoria']) ? '<span class="tag ' . cat_cls($m['categoria']) . '">' . e($m['categoria']) . '</span>' : '';
        $h .= '<a href="' . url_post($m['id']) . '"><b>' . ($i + 1) . '</b><div>' . $cat . '<h4>' . e($m['titulo']) . '</h4></div></a>';
    }
    return $h . '</div>';
}

// Um anúncio ativo sorteado a cada vez que a página abre (null se não houver nenhum)
function pub_aleatoria(): ?array {
    try {
        return q("SELECT * FROM publicidades WHERE ativo=1 ORDER BY RAND() LIMIT 1")->fetch() ?: null;
    } catch (Throwable $e) {
        return null; // tabela ainda não criada
    }
}
// Caixa "Publicidade" da lateral da notícia: mostra o anúncio sorteado ou um convite para anunciar
function pub_box(): string {
    $p = pub_aleatoria();
    if ($p) {
        $im = '<img src="' . BASE . '/uploads/' . e($p['imagem']) . '" alt="' . e($p['titulo']) . '" loading="lazy">';
        $in = $p['url'] ? '<a href="' . e($p['url']) . '" target="_blank" rel="noopener sponsored">' . $im . '</a>' : $im;
    } else {
        $in = '<a class="pubvazio" href="mailto:' . e(JORNAL_EMAIL_COMERCIAL) . '">Anuncie aqui<small>' . e(JORNAL_EMAIL_COMERCIAL) . '</small></a>';
    }
    return '<div class="pub pubbox"><span class="publabel">Publicidade</span>' . $in . '</div>';
}
// Espaço de anúncio com a etiqueta "Publicidade" em cima
function pub_html(array $p): string {
    $im = '<img src="' . BASE . '/uploads/' . e($p['imagem']) . '" alt="' . e($p['titulo']) . '" loading="lazy">';
    $in = $p['url'] ? '<a href="' . e($p['url']) . '" target="_blank" rel="noopener sponsored">' . $im . '</a>' : $im;
    return '<aside class="pub"><span class="publabel">Publicidade</span>' . $in . '</aside>';
}

// Tabelas de carrossel: banners = carrossel do topo (home e matérias); destaques = carrossel abaixo de "Últimas notícias"
const TABELAS_CARROSSEL = ['banners', 'destaques'];

// Itens ativos na ordem do carrossel: primeiro os de ordem maior que 0 (1, 2, 3…),
// depois os de ordem 0 em ordem sorteada a cada carregamento da página.
function banners(string $tabela = 'banners'): array {
    if (!in_array($tabela, TABELAS_CARROSSEL, true)) return [];
    try {
        $todos = q("SELECT * FROM $tabela WHERE ativo=1 ORDER BY ordem ASC, id ASC")->fetchAll();
    } catch (Throwable $e) {
        return []; // tabela ainda não criada
    }
    $fixos = array_values(array_filter($todos, fn($b) => (int)$b['ordem'] > 0));
    $soltos = array_values(array_filter($todos, fn($b) => (int)$b['ordem'] <= 0));
    shuffle($soltos);
    return array_merge($fixos, $soltos);
}
// Carrossel pronto (troca sozinho a cada 10s pelo app.js); '' se a lista estiver vazia
function carrossel_html(array $bs): string {
    if (!$bs) return '';
    // a imagem de celular só é usada quando TODOS têm uma (senão a altura do carrossel pularia)
    $usaM = count(array_filter($bs, fn($b) => $b['imagem_mobile'] !== '')) === count($bs);
    $h = '<div class="bcar' . ($usaM ? ' bm' : '') . '"><div class="bview">';
    foreach ($bs as $i => $b) $h .= banner_html($b, $i, $usaM);
    return $h . '</div></div>';
}
function banner_html(array $b, int $i, bool $usaMobile): string {
    $pic = '<picture>'
        . ($usaMobile ? '<source media="(max-width:600px)" srcset="' . BASE . '/uploads/' . e($b['imagem_mobile']) . '">' : '')
        . '<img src="' . BASE . '/uploads/' . e($b['imagem']) . '" alt="' . e($b['titulo']) . '"' . ($i ? ' loading="lazy"' : '') . '></picture>';
    $in = $b['url'] ? '<a href="' . e($b['url']) . '" target="_blank" rel="noopener sponsored">' . $pic . '</a>' : $pic;
    return '<div class="bslide' . ($i === 0 ? ' on' : '') . '">' . $in . '</div>';
}

// Conta registros sem quebrar a página se uma tabela ainda não existir (ex.: migração não rodada)
function conta(string $sql): ?int {
    try { return (int)q($sql)->fetchColumn(); } catch (Throwable $e) { return null; }
}

// Lê e salva configurações globais do site (tabela chave–valor criada automaticamente no primeiro uso)
function cfg(string $k, string $padrao = ''): string {
    try {
        $v = q("SELECT valor FROM configuracoes WHERE chave=?", [$k])->fetchColumn();
        return $v !== false ? (string)$v : $padrao;
    } catch (Throwable $e) { return $padrao; }
}
function cfg_salva(string $k, string $v): void {
    try {
        q("INSERT INTO configuracoes(chave,valor) VALUES(?,?) ON DUPLICATE KEY UPDATE valor=?", [$k,$v,$v]);
    } catch (Throwable $e) {
        try {
            q("CREATE TABLE IF NOT EXISTS configuracoes(chave VARCHAR(60) PRIMARY KEY,valor TEXT NOT NULL)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            q("INSERT INTO configuracoes(chave,valor) VALUES(?,?) ON DUPLICATE KEY UPDATE valor=?", [$k,$v,$v]);
        } catch (Throwable $e2) {}
    }
}

// Menu lateral do painel ADM (aparece em todas as páginas do painel).
// Itens: [arquivo, nome, número, legenda do número, só para Administrador?, subitens[]?]
function menu_admin(string $pag): string {
    $adm = e_admin();
    $itens = [
        ['index.php', 'Início', null, '', false],
        ['personalizar.php', 'Personalizar', null, '', true],
        ['postagens.php', 'Notícias', null, '', false, [
            ['post.php', 'Cadastrar', null, '', false],
            ['postagens.php', 'Listar', null, '', false],
        ]],
        ['eventos.php', 'Agenda', null, '', false],
        ['banners.php', 'Banners', null, '', true],
        ['destaques.php', 'Destaques', null, '', true],
        ['publicidade.php', 'Publicidade', null, '', true],
        ['acessos.php', 'Acessos', null, '', false],
        ['usuarios.php', 'Contas', null, '', true],
        ['autopost.php', 'Autopost', null, '', true],
        ['configuracoes.php', 'Configurações', null, '', true],
    ];
    // Editar notícia (post.php?id=…) acende "Notícias"; cadastrar (sem id) acende "Cadastrar"
    $atual = ($pag === 'post.php' && !empty($_GET['id'])) ? 'postagens.php' : $pag;
    $h = '<aside class="admside"><a class="admlogo" href="' . BASE . '/admin/">' . e(SITE_NOME) . '<small>Painel ADM</small></a>'
       . '<span class="perfil">' . (e_mestre() ? 'Administrador mestre' : ($adm ? 'Administrador' : 'Editor')) . '</span><nav aria-label="Menu do painel">';
    foreach ($itens as $item) {
        [$arq, $nome, $num, $leg, $soAdm] = $item;
        $subs = $item[5] ?? [];
        if ($soAdm && !$adm) continue;
        $filhos = array_column($subs, 0);
        $href = BASE . '/admin/' . ($arq === 'index.php' ? '' : $arq);
        if ($subs) {
            $filhoAtivo = in_array($atual, $filhos, true);
            $h .= '<div class="admgrp">';
            $h .= '<button class="admgrp-btn' . ($filhoAtivo ? ' on' : '') . '" aria-expanded="' . ($filhoAtivo ? 'true' : 'false') . '">'
                . '<span>' . e($nome) . '</span>'
                . ($num !== null ? '<b title="' . e($num . ' ' . $leg) . '">' . $num . '</b>' : '')
                . '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>'
                . '</button>';
            $h .= '<div class="admsub"' . ($filhoAtivo ? '' : ' hidden') . '>';
            foreach ($subs as [$sarq, $snome, $snum, $sleg, $ssoAdm]) {
                if ($ssoAdm && !$adm) continue;
                $son = $sarq === $atual;
                $h .= '<a href="' . BASE . '/admin/' . $sarq . '"' . ($son ? ' class="on" aria-current="page"' : '') . '>'
                    . '<span>' . e($snome) . '</span>' . ($snum !== null ? '<b title="' . e($snum . ' ' . $sleg) . '">' . $snum . '</b>' : '') . '</a>';
            }
            $h .= '</div></div>';
        } else {
            $h .= '<a href="' . $href . '"' . ($arq === $atual ? ' class="on" aria-current="page"' : '') . '>'
                . '<span>' . e($nome) . '</span>' . ($num !== null ? '<b title="' . e($num . ' ' . $leg) . '">' . $num . '</b>' : '') . '</a>';
        }
    }
    return $h . '</nav><a class="admsite" href="' . BASE . '/" target="_blank" rel="noopener">Ver o site ↗</a></aside>';
}

function topo(string $titulo = '', bool $admin = false): void {
    sessao();
    $t = $titulo ? e($titulo) . ' – ' . e(SITE_NOME) : e(SITE_NOME);
    ?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= $t ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap">
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
<?php $corPadrao = cfg('cor_padrao'); if ($corPadrao && preg_match('/^#[0-9a-fA-F]{6}$/', $corPadrao)) echo '<style>:root{--ac:' . $corPadrao . '}</style>'; ?>
</head>
<body<?= $admin ? ' class="painel"' : '' ?>>
<?php
    $pag = basename($_SERVER['SCRIPT_NAME']);
    $menu = ['/' => 'Início', '/noticias.php' => 'Últimas Notícias', '/destaque.php' => 'Destaque', '/agenda.php' => 'Agenda'];
    // Qual item do menu está aberto agora (fica sublinhado)
    $ativo = ['index.php' => '/', 'noticias.php' => '/noticias.php', 'noticia.php' => '/noticias.php', 'destaque.php' => '/destaque.php', 'agenda.php' => '/agenda.php'][$pag] ?? '';
?>
<div class="top"><div class="wrap"><span id="data"></span><span><?= $admin ? '' : '📍 ' ?><?= e(SITE_CIDADE) ?></span></div></div>
<?php $noPainel = $admin || basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin'; ?>
<header class="brand"><div class="wrap hrow<?= $noPainel ? ' centro' : '' ?>">
  <a class="logo" href="<?= BASE ?>/"><?= e(SITE_NOME) ?></a>
  <?php if (!$noPainel): // a pesquisa não aparece nas páginas do painel (nem no login); lá o nome fica centralizado ?>
  <a class="lupa" href="<?= BASE ?>/busca.php" title="Pesquisar notícias" aria-label="Pesquisar notícias"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10" cy="10" r="6.5"/><line x1="15" y1="15" x2="21" y2="21"/></svg></a>
  <?php endif; ?>
</div></header>
<?php if ($admin): // painel: título à esquerda e "Sair" à direita; a navegação fica no menu lateral ?>
<nav class="menu adm"><div class="wrap">
  <span class="admtit">Painel ADM</span>
  <a class="btn bsair" href="<?= BASE ?>/admin/logout.php">Sair</a>
</div></nav>
<?php else: ?>
<nav class="menu"><div class="wrap">
<?php foreach ($menu as $href => $nome): ?>
  <a href="<?= BASE . $href ?>"<?= $href === $ativo ? ' class="on" aria-current="page"' : '' ?>><?= e($nome) ?></a>
<?php endforeach; ?>
</div></nav>
<?php endif; ?>
<?php // Carrossel de banners: na página inicial e dentro de cada matéria (não no login, painel ou outras páginas)
$comBanner = !$noPainel && in_array($pag, ['index.php', 'noticia.php'], true);
if ($comBanner && ($c = carrossel_html(banners()))): ?>
<section class="bfaixa" aria-label="Publicidade"><div class="wrap"><?= $c ?></div></section>
<?php endif; ?>
<main id="conteudo"><div class="wrap<?= $admin ? ' admgrid' : '' ?>">
<?php if ($admin): $GLOBALS['painel_aberto'] = true; echo menu_admin($pag); ?><div class="admmain">
<?php endif; }

function tel(string $n): string { return preg_replace('/\D+/', '', $n); }

function rodape(): void {
    $mapa = 'https://www.google.com/maps/search/?api=1&query=' . urlencode(JORNAL_ENDERECO . ', ' . JORNAL_CIDADE);
?>
<?php if (!empty($GLOBALS['painel_aberto'])) echo '</div>'; // fecha .admmain do painel ?>
</div></main>
<footer class="rodape">
  <div class="wrap fgrid">
    <div>
      <p class="fmarca"><?= e(SITE_NOME) ?></p>
      <p><?= e(JORNAL_SOBRE) ?></p>
      <p class="fmeta">CNPJ: <?= e(JORNAL_CNPJ) ?></p>
    </div>
    <div>
      <h4>Onde fica</h4>
      <p><?= e(SITE_NOME) ?><br><?= e(JORNAL_ENDERECO) ?><br><?= e(JORNAL_CIDADE) ?></p>
      <p><?= e(JORNAL_HORARIO) ?></p>
      <p><a href="<?= e($mapa) ?>" target="_blank" rel="noopener">Ver no mapa</a></p>
    </div>
    <div>
      <h4>Contato</h4>
      <p><a href="mailto:<?= e(JORNAL_EMAIL) ?>"><?= e(JORNAL_EMAIL) ?></a><br>
      <a href="mailto:<?= e(JORNAL_EMAIL_COMERCIAL) ?>"><?= e(JORNAL_EMAIL_COMERCIAL) ?></a><br>
      <a href="tel:+55<?= tel(JORNAL_TELEFONE) ?>"><?= e(JORNAL_TELEFONE) ?></a><br>
      <a href="https://wa.me/55<?= tel(JORNAL_WHATSAPP) ?>" target="_blank" rel="noopener">WhatsApp: <?= e(JORNAL_WHATSAPP) ?></a></p>
      <p class="fsocial"><a href="<?= e(JORNAL_INSTAGRAM) ?>" target="_blank" rel="noopener">Instagram</a><a href="<?= e(JORNAL_FACEBOOK) ?>" target="_blank" rel="noopener">Facebook</a><a href="<?= e(JORNAL_YOUTUBE) ?>" target="_blank" rel="noopener">YouTube</a></p>
    </div>
  </div>
  <div class="wrap fbase">
    <span>© <?= date('Y') ?> <?= e(SITE_NOME) ?>. Todos os direitos reservados.</span>
    <a href="<?= BASE ?>/admin/">Acesso ADM</a>
  </div>
</footer>
<button type="button" class="totop" id="totop" aria-label="Voltar ao topo" hidden><svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M4 12l1.41 1.41L11 7.83V20h2V7.83l5.58 5.59L20 12l-8-8-8 8z"/></svg></button>
<script src="<?= BASE ?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
<?php }
