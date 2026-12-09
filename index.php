<?php
require_once __DIR__ . '/inc/layout.php';
track('home');

// Pseudo-cron: dispara autopost em background a cada visita (fire-and-forget, max 300ms)
(function () {
    $lock = sys_get_temp_dir() . '/ap_last.txt';
    if (file_exists($lock) && time() - filemtime($lock) < 240) return; // throttle: 4 min
    touch($lock);
    $token = cfg('autopost_token');
    if (!$token) return;
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $url = $proto . '://127.0.0.1/autopost_run.php?token=' . $token;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT_MS     => 300,
        CURLOPT_HTTPHEADER     => ['Host: ' . $_SERVER['HTTP_HOST']],
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    @curl_exec($ch);
    curl_close($ch);
})();

// Monta um tópico da home. Pega o próximo anúncio da lista $pubs (se houver) para a lateral direita.
function secao(string $titulo, string $cat, string $tipo, array &$pubs): void {
    $n = ['g6' => 6, 'row4' => 4, 'mix' => 3, 'g3' => 6][$tipo]; // mix = 1 grande + 2 ao lado · g3 = grade 3×2 (foto, data, título)
    $ps = q("SELECT * FROM posts WHERE categoria=? ORDER BY criado_em DESC, id DESC LIMIT $n", [$cat])->fetchAll();
    if (!$ps) return; // tópico vazio não aparece nem gasta anúncio
    $pub = array_shift($pubs);
    $link = $cat === 'Destaque' ? BASE . '/destaque.php' : BASE . '/noticias.php?cat=' . urlencode($cat);
    echo '<section class="sec ' . cat_cls($cat) . ($pub ? ' compub' : '') . '"><div class="sec-h"><h2>' . e($titulo) . '</h2>'
       . '<a class="sec-mais" href="' . $link . '">Veja mais <span aria-hidden="true">›</span></a></div>';
    if ($pub) echo '<div class="secgrid"><div class="secmain">';
    if ($tipo === 'g6') {
        echo '<div class="g6">'; foreach ($ps as $p) echo card_g($p); echo '</div>';
    } elseif ($tipo === 'g3') {
        // Grade de 3 colunas: foto em cima, data na cor do tópico, título em negrito e uma linha fina
        echo '<div class="g3">';
        foreach ($ps as $p) echo '<a class="gi" href="' . url_post($p['id']) . '"><div class="im">' . img($p) . '</div>'
            . '<span class="gdata">' . dataBr($p['criado_em']) . '</span><h3>' . e($p['titulo']) . '</h3><p>' . e(resumo($p, 90)) . '</p></a>';
        echo '</div>';
    } elseif ($tipo === 'row4') {
        echo '<div class="g4">'; foreach ($ps as $p) echo card_row($p); echo '</div>';
    } else {
        $l = array_shift($ps);
        echo '<div class="mix"><a class="lead card" href="' . url_post($l['id']) . '"><div class="im">' . img($l) . '</div>' . chapeu_tag($l) . '<h3>' . e($l['titulo']) . '</h3><p>' . e(resumo($l, 140)) . '</p></a><div class="mside">';
        foreach ($ps as $p) echo '<a class="sm smp" href="' . url_post($p['id']) . '"><div class="im">' . img($p) . '</div>' . chapeu_tag($p) . '<h3>' . e($p['titulo']) . '</h3><p>' . e(resumo($p, 110)) . '</p><span class="meta">' . dataBr($p['criado_em']) . '</span></a>';
        echo '</div></div>';
    }
    echo '<div class="more"><a class="btn2" href="' . $link . '">Veja mais notícias de ' . e($titulo) . '</a></div>';
    if ($pub) echo '</div>' . pub_html($pub) . '</div>';
    echo '</section>';
}

// "Últimas notícias" de todos os tópicos (sem repetir as 3 do topo) com a caixa "Mais lidas" ao lado
function ultimas(array $naCapa): void {
    $ps = array_values(array_filter(q("SELECT * FROM posts ORDER BY criado_em DESC, id DESC LIMIT 9")->fetchAll(), fn($p) => !in_array((int)$p['id'], $naCapa, true)));
    $ps = array_slice($ps, 0, 6);
    if (!$ps) return;
    $link = BASE . '/noticias.php';
    echo '<section class="sec"><div class="sec-h"><h2>Últimas notícias</h2><a class="sec-mais" href="' . $link . '">Veja mais <span aria-hidden="true">›</span></a></div>'
       . '<div class="secgrid"><div class="secmain"><div class="g6">';
    foreach ($ps as $p) echo card_g($p);
    echo '</div><div class="more"><a class="btn2" href="' . $link . '">Veja todas as últimas notícias</a></div></div>'
       . '<aside>' . mais_lidas_box(mais_lidas(6)) . '</aside></div></section>';
    // Carrossel de Destaques (ADM > Destaques), logo abaixo
    if ($c = carrossel_html(banners('destaques'))) echo '<section class="bdest" aria-label="Destaques">' . $c . '</section>';
}

// Capa da home: 3 posições escolhidas no painel pelas estrelas (posts.destaque = 1 grande, 2 lateral de cima, 3 lateral de baixo).
// Posição vazia recebe a notícia mais recente que ainda não está na capa.
function capa(): array {
    $pos = [];
    foreach (q("SELECT * FROM posts WHERE destaque BETWEEN 1 AND 3")->fetchAll() as $p) $pos[(int)$p['destaque']] = $p;
    $usados = array_map(fn($p) => (int)$p['id'], $pos);
    $livres = array_values(array_filter(q("SELECT * FROM posts ORDER BY criado_em DESC, id DESC LIMIT 6")->fetchAll(), fn($p) => !in_array((int)$p['id'], $usados, true)));
    $capa = [];
    for ($n = 1; $n <= 3; $n++) $capa[$n] = $pos[$n] ?? array_shift($livres);
    return array_values(array_filter($capa));
}
$capa = capa();
$feat = $capa[0] ?? null;

topo();
if (!$feat) {
    echo '<p>Nenhuma notícia publicada ainda.</p>';
} else {
    $rest = array_slice($capa, 1, 2);
    ?>
    <div class="hero">
      <a class="big" href="<?= url_post($feat['id']) ?>"><div class="im"><?= img($feat) ?></div>
        <div class="tx"><?= chapeu_tag($feat) ?><h1><?= e($feat['titulo']) ?></h1></div></a>
      <div class="side">
        <?php foreach ($rest as $p): ?>
          <a class="sm" href="<?= url_post($p['id']) ?>"><div class="im"><?= img($p) ?></div><div class="tx"><?= chapeu_tag($p) ?><h3><?= e($p['titulo']) ?></h3><p><?= e(resumo($p, 140)) ?></p></div></a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php
    // Sem anúncios na lateral dos tópicos da home (a Publicidade continua na página de cada notícia)
    $pubs = [];
    ultimas(array_map(fn($p) => (int)$p['id'], $capa));
    secao('Cidades', 'Cidades', 'row4', $pubs);
    secao('Política', 'Política', 'g3', $pubs);
    secao('Brasil', 'Brasil', 'g6', $pubs);
    secao('Destaque', 'Destaque', 'row4', $pubs);
}
rodape();
