<?php
// Motor do Autopost — funções compartilhadas entre admin e cron

function autopost_tabelas(): void {
    static $ok = false;
    if ($ok) return;
    try {
        q("CREATE TABLE IF NOT EXISTS autopost_slots(
            id       INT AUTO_INCREMENT PRIMARY KEY,
            nome     VARCHAR(120) NOT NULL DEFAULT '',
            horario  TIME NOT NULL DEFAULT '08:00:00',
            dias     VARCHAR(20)  NOT NULL DEFAULT '1,2,3,4,5',
            categoria VARCHAR(60) NOT NULL DEFAULT '',
            modo     ENUM('publicar','rascunho') NOT NULL DEFAULT 'publicar',
            ativo    TINYINT(1) NOT NULL DEFAULT 1,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        q("CREATE TABLE IF NOT EXISTS autopost_fontes(
            id       INT AUTO_INCREMENT PRIMARY KEY,
            slot_id  INT NOT NULL,
            url      VARCHAR(500) NOT NULL,
            nome     VARCHAR(120) NOT NULL DEFAULT '',
            INDEX(slot_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        q("CREATE TABLE IF NOT EXISTS autopost_log(
            id           INT AUTO_INCREMENT PRIMARY KEY,
            slot_id      INT,
            executado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            status       ENUM('ok','erro','vazio') NOT NULL DEFAULT 'ok',
            mensagem     TEXT,
            post_id      INT,
            INDEX(slot_id),
            INDEX(executado_em)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Colunas adicionais (migration segura — ignora erro se já existir)
        try { q("ALTER TABLE posts ADD COLUMN origem_url VARCHAR(500) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
        try { q("ALTER TABLE posts ADD INDEX idx_origem(origem_url(255))"); } catch (Throwable $e) {}
        try { q("ALTER TABLE posts ADD COLUMN galeria JSON"); } catch (Throwable $e) {}
        try { q("ALTER TABLE autopost_slots ADD COLUMN prompt_extra TEXT NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
    } catch (Throwable $e) {}
    $ok = true;
}

// ─── Orquestrador ───────────────────────────────────────────────────────────

function executar_slot(array $slot): void {
    $fontes = q("SELECT * FROM autopost_fontes WHERE slot_id=? ORDER BY id", [$slot['id']])->fetchAll();

    // Coleta artigos de todas as fontes configuradas
    $artigos = [];
    foreach ($fontes as $f) {
        $novos   = ap_scrape($f['url'], $f['nome']);
        $artigos = array_merge($artigos, $novos);
    }

    // Remove já publicados
    $artigos = array_values(array_filter($artigos, fn($a) => !ap_ja_publicado($a['url'] ?? '', $a['titulo'] ?? '')));

    // Fallback nacional se não houver locais
    if (!$artigos) {
        foreach (['https://g1.globo.com/rss/g1/', 'https://www.bbc.com/portuguese/index.xml'] as $bk) {
            $novos = array_values(array_filter(ap_scrape($bk, 'Nacional'), fn($a) => !ap_ja_publicado($a['url'] ?? '', $a['titulo'] ?? '')));
            if ($novos) { $artigos = $novos; break; }
        }
    }

    if (!$artigos) { ap_log($slot['id'], 'vazio', 'Nenhuma matéria nova.'); return; }

    // Tenta cada artigo até encontrar um relevante com material suficiente
    $dados            = null;
    $artigo_escolhido = null;
    $imagens_coletadas = [];

    foreach (array_slice($artigos, 0, 5) as $artigo) {
        // Busca artigos relacionados em todas as fontes + Google News
        $relacionados = ap_buscar_relacionadas($artigo, $slot);

        // Compila material de todas as fontes
        $compilado = ap_compilar_material($artigo, $relacionados);
        if (!$compilado['texto']) continue;

        $dados = ap_reescrever($compilado['texto'], $slot);
        if ($dados) {
            $artigo_escolhido  = $artigo;
            $imagens_coletadas = $compilado['imagens'];
            break;
        }
    }

    if (!$dados) { ap_log($slot['id'], 'vazio', 'Nenhuma matéria relevante.'); return; }

    // Processa imagens: destaque + galeria
    $img     = $legImg = '';
    $galeria = [];
    $portal  = defined('SITE_NOME') ? SITE_NOME : 'Redação';

    foreach ($imagens_coletadas as $imgData) {
        $imgSalva = ap_baixar_imagem($imgData['url'] ?? '');
        if (!$imgSalva) continue;
        $credito = 'Foto: ' . ($imgData['credito'] ?: $portal);

        if (!$img) {
            $img    = $imgSalva;
            $legImg = $credito;
        } else {
            $galeria[] = ['file' => $imgSalva, 'legenda' => $credito];
            if (count($galeria) >= 5) break;
        }
    }

    if (!$img) $img = cfg('imagem_padrao');

    // Categoria: slot tem prioridade sobre IA
    $cat = $slot['categoria'] ?: ($dados['categoria'] ?? 'Cidades');
    if (!in_array($cat, CATEGORIAS, true)) $cat = 'Cidades';

    $postId = ap_inserir_post($dados, $img, $legImg, $artigo_escolhido['url'] ?? '', $cat, $galeria);
    ap_log($slot['id'], 'ok', 'Publicada: ' . ($dados['titulo'] ?? ''), $postId);
}

// ─── Scraping ────────────────────────────────────────────────────────────────

function ap_scrape(string $url, string $nomeFonte = ''): array {
    $html = ap_fetch($url);
    if (!$html) return [];

    if (preg_match('/\.(xml|rss)$|\/(feed|rss)\/?$|\?feed=/i', $url)) {
        return ap_parse_rss($url, $nomeFonte ?: parse_url($url, PHP_URL_HOST));
    }

    $rssUrl = ap_detectar_rss($url, $html);
    if ($rssUrl) return ap_parse_rss($rssUrl, $nomeFonte ?: parse_url($url, PHP_URL_HOST));

    return ap_scrape_html($html, $url, $nomeFonte);
}

function ap_detectar_rss(string $pageUrl, string $html): ?string {
    if (preg_match('/<link[^>]+type=["\']application\/(?:rss|atom)\+xml["\'][^>]*href=["\']([^"\']+)["\']/', $html, $m))
        return ap_url_abs($m[1], $pageUrl);
    if (preg_match('/<link[^>]+href=["\']([^"\']+)["\'][^>]*type=["\']application\/(?:rss|atom)\+xml["\']/', $html, $m))
        return ap_url_abs($m[1], $pageUrl);

    $origin = parse_url($pageUrl, PHP_URL_SCHEME) . '://' . parse_url($pageUrl, PHP_URL_HOST);
    foreach (['/feed', '/feed/', '/rss', '/rss.xml', '/?feed=rss2'] as $p) {
        $try = $origin . $p;
        $r = ap_fetch($try, 5);
        if ($r && (str_contains($r, '<rss') || str_contains($r, '<feed'))) return $try;
    }
    return null;
}

function ap_parse_rss(string $url, string $nomeFonte = ''): array {
    $raw = ap_fetch($url);
    if (!$raw) return [];
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($raw);
    if (!$xml) return [];

    $ns    = $xml->getNamespaces(true);
    $items = $xml->channel->item ?? $xml->entry ?? [];
    $lista = [];

    foreach ($items as $item) {
        $titulo = html_entity_decode((string)($item->title ?? ''), ENT_QUOTES, 'UTF-8');
        $link   = (string)($item->link ?? $item->id ?? '');
        $desc   = strip_tags((string)($item->description ?? $item->summary ?? ''));

        $img = '';
        if (isset($item->enclosure)) {
            $t = (string)$item->enclosure->attributes()->type;
            if (str_starts_with($t, 'image/')) $img = (string)$item->enclosure->attributes()->url;
        }
        foreach (['media', 'content'] as $nk) {
            if (!$img && isset($ns[$nk])) {
                $m = $item->children($ns[$nk]);
                $img = $img ?: (string)($m->content->attributes()->url ?? '');
                $img = $img ?: (string)($m->thumbnail->attributes()->url ?? '');
            }
        }
        if (!$img && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', (string)($item->description ?? ''), $mi))
            $img = $mi[1];

        if (!$titulo || !$link) continue;
        $lista[] = ['titulo' => $titulo, 'url' => $link, 'resumo' => mb_strimwidth($desc, 0, 400, '…'), 'imagem' => $img, 'fonte' => $nomeFonte];
        if (count($lista) >= 10) break;
    }
    return $lista;
}

function ap_scrape_html(string $html, string $baseUrl, string $fonte): array {
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR);
    $xp    = new DOMXPath($dom);
    $nodes = $xp->query('//article//a[@href] | //h2/a[@href] | //h3/a[@href]');
    $lista = $seen = [];
    foreach ($nodes as $n) {
        $href = $n->getAttribute('href');
        $text = trim($n->textContent);
        if (!$href || mb_strlen($text) < 20) continue;
        $url = ap_url_abs($href, $baseUrl);
        if (!$url || isset($seen[$url])) continue;
        $seen[$url] = true;
        $lista[] = ['titulo' => $text, 'url' => $url, 'resumo' => '', 'imagem' => '', 'fonte' => $fonte];
        if (count($lista) >= 5) break;
    }
    return $lista;
}

// ─── Deduplicação ────────────────────────────────────────────────────────────

function ap_ja_publicado(string $url, string $titulo): bool {
    if ($url && q("SELECT id FROM posts WHERE origem_url=? LIMIT 1", [$url])->fetch()) return true;
    if (mb_strlen($titulo) > 10) {
        $trecho = '%' . mb_substr($titulo, 0, 40) . '%';
        if (q("SELECT id FROM posts WHERE titulo LIKE ? AND criado_em > DATE_SUB(NOW(), INTERVAL 7 DAY) LIMIT 1", [$trecho])->fetch()) return true;
    }
    return false;
}

// ─── Extração de conteúdo de páginas ─────────────────────────────────────────

function ap_extrair_pagina(string $url, int $timeout = 15): array {
    $html = ap_fetch($url, $timeout);
    if (!$html) return ['texto' => '', 'imagens' => [], 'fonte' => '', 'titulo' => ''];

    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR);
    $xp = new DOMXPath($dom);

    // Título da página
    $titulo = '';
    $tn = $xp->query('//title');
    if ($tn->length) $titulo = trim($tn->item(0)->textContent);

    // og:image — extraída antes de remover elementos
    $ogImg = '';
    $mn = $xp->query('//meta[@property="og:image"]/@content');
    if ($mn->length) $ogImg = trim($mn->item(0)->nodeValue);
    if (!$ogImg) {
        $mn = $xp->query('//meta[@name="twitter:image"]/@content');
        if ($mn->length) $ogImg = trim($mn->item(0)->nodeValue);
    }

    // Fonte/autor
    $fonte = '';
    foreach ([
        '//meta[@name="author"]/@content',
        '//*[@itemprop="author"]',
        '//*[contains(@class,"author")]',
        '//*[contains(@class,"byline")]',
    ] as $q) {
        $ns = $xp->query($q);
        if ($ns->length) {
            $v = trim($ns->item(0)->nodeValue ?? $ns->item(0)->textContent ?? '');
            if ($v) { $fonte = $v; break; }
        }
    }
    if (!$fonte) {
        $mn = $xp->query('//meta[@property="og:site_name"]/@content');
        if ($mn->length) $fonte = trim($mn->item(0)->nodeValue);
    }

    // Remove ruído antes de extrair texto
    foreach ($xp->query('//script|//style|//nav|//header|//footer|//aside|//form|//iframe') as $node) {
        $node->parentNode?->removeChild($node);
    }

    // Encontra bloco principal de conteúdo
    $texto = '';
    foreach ([
        '//article',
        '//*[@role="main"]',
        '//main',
        '//*[contains(@class,"content")]',
        '//*[contains(@class,"entry")]',
        '//*[contains(@class,"post-body")]',
        '//*[contains(@class,"noticia")]',
        '//*[contains(@class,"materia")]',
    ] as $qr) {
        $ns = $xp->query($qr);
        if ($ns->length) {
            $t = trim($ns->item(0)->textContent);
            if (mb_strlen($t) > 200) { $texto = $t; break; }
        }
    }
    if (!$texto) {
        $body = $dom->getElementsByTagName('body')->item(0);
        if ($body) $texto = trim($body->textContent);
    }
    $texto = preg_replace('/[ \t]{2,}/', ' ', $texto);
    $texto = preg_replace('/\n{3,}/', "\n\n", $texto);
    $texto = mb_substr(trim($texto), 0, 8000);

    // Coleta imagens: og:image primeiro, depois figure>img
    $imagens  = [];
    $seen_img = [];
    if ($ogImg) {
        $abs = ap_url_abs($ogImg, $url);
        $seen_img[$abs] = true;
        $imagens[] = ['url' => $abs, 'credito' => $fonte];
    }
    foreach ($dom->getElementsByTagName('figure') as $fig) {
        $imgEl = $fig->getElementsByTagName('img')->item(0);
        $capEl = $fig->getElementsByTagName('figcaption')->item(0);
        if (!$imgEl) continue;
        $src = $imgEl->getAttribute('src') ?: $imgEl->getAttribute('data-src');
        if (!$src || str_starts_with($src, 'data:')) continue;
        $abs = ap_url_abs($src, $url);
        if (isset($seen_img[$abs])) continue;
        $seen_img[$abs] = true;
        $imagens[] = ['url' => $abs, 'credito' => $capEl ? trim($capEl->textContent) : $fonte];
    }

    return ['texto' => $texto, 'imagens' => $imagens, 'fonte' => $fonte, 'titulo' => $titulo];
}

// Extrai palavras-chave do título (remove stopwords)
function ap_keywords(string $titulo): string {
    $stop = ['de','da','do','das','dos','em','e','a','o','as','os','um','uma','que',
             'se','com','para','por','no','na','ao','à','é','são','foi','vai','ser',
             'ter','mais','mas','ou','não','já','após','sobre','entre','pela','pelo'];
    $words = preg_split('/\s+/', mb_strtolower(preg_replace('/[^a-zA-ZÀ-ÿ\s]/u', '', $titulo)));
    $kws   = array_filter($words, fn($w) => mb_strlen($w) > 3 && !in_array($w, $stop, true));
    return implode(' ', array_slice(array_values($kws), 0, 5));
}

// Busca artigos relacionados nas fontes do slot + Google News
function ap_buscar_relacionadas(array $artigo, array $slot): array {
    $keywords = ap_keywords($artigo['titulo']);
    if (!$keywords) return [];

    $fontes       = q("SELECT * FROM autopost_fontes WHERE slot_id=?", [$slot['id']])->fetchAll();
    $relacionados = [];
    $seen         = [$artigo['url'] ?? '' => true];
    $kws          = explode(' ', mb_strtolower($keywords));

    // Busca nas fontes configuradas
    foreach ($fontes as $f) {
        $arts = ap_scrape($f['url'], $f['nome']);
        foreach ($arts as $a) {
            if (empty($a['url']) || isset($seen[$a['url']])) continue;
            $tl      = mb_strtolower($a['titulo']);
            $matches = array_filter($kws, fn($k) => str_contains($tl, $k));
            if (count($matches) >= 2) {
                $seen[$a['url']] = true;
                $relacionados[]  = $a;
                if (count($relacionados) >= 3) break 2;
            }
        }
    }

    // Google News RSS
    $gnUrl  = 'https://news.google.com/rss/search?q=' . urlencode($keywords) . '&hl=pt-BR&gl=BR&ceid=BR:pt-419';
    $gnArts = ap_parse_rss($gnUrl, 'Google News');
    foreach ($gnArts as $a) {
        if (empty($a['url']) || isset($seen[$a['url']])) continue;
        $seen[$a['url']] = true;
        $relacionados[]  = $a;
        if (count($relacionados) >= 5) break;
    }

    return $relacionados;
}

// Compila texto e imagens de múltiplas fontes em um único bloco
function ap_compilar_material(array $artigo_original, array $relacionados): array {
    $portal    = defined('SITE_NOME') ? SITE_NOME : 'Portal de Notícias';
    $seen_imgs = [];

    // Extrai página original
    $pag = !empty($artigo_original['url'])
        ? ap_extrair_pagina($artigo_original['url'])
        : ['texto' => $artigo_original['resumo'] ?? '', 'imagens' => [], 'fonte' => $artigo_original['fonte'] ?? '', 'titulo' => ''];

    $nomeFonte = $pag['fonte'] ?: $artigo_original['fonte'] ?: $portal;
    $texto     = "=== FONTE 1: {$nomeFonte} ===\n";
    $texto    .= "Título: " . $artigo_original['titulo'] . "\n";
    $texto    .= ($pag['texto'] ?: $artigo_original['resumo'] ?? '') . "\n\n";

    // Coleta imagens da fonte original
    $todas_imagens = [];
    if (!empty($artigo_original['imagem'])) {
        $seen_imgs[$artigo_original['imagem']] = true;
        $todas_imagens[] = ['url' => $artigo_original['imagem'], 'credito' => $nomeFonte];
    }
    foreach ($pag['imagens'] as $img) {
        if (empty($img['url']) || isset($seen_imgs[$img['url']])) continue;
        $seen_imgs[$img['url']] = true;
        $todas_imagens[] = ['url' => $img['url'], 'credito' => $img['credito'] ?: $portal];
    }

    // Extrai fontes relacionadas (máx. 4)
    $i = 2;
    foreach (array_slice($relacionados, 0, 4) as $rel) {
        if (empty($rel['url'])) continue;
        $prel  = ap_extrair_pagina($rel['url'], 12);
        $corpo = $prel['texto'] ?: $rel['resumo'] ?? '';
        if (!$corpo) continue;

        $fn     = $prel['fonte'] ?: $rel['fonte'] ?: $portal;
        $texto .= "=== FONTE {$i}: {$fn} ===\n";
        $texto .= "Título: " . $rel['titulo'] . "\n";
        $texto .= $corpo . "\n\n";

        foreach ($prel['imagens'] as $img) {
            if (empty($img['url']) || isset($seen_imgs[$img['url']])) continue;
            $seen_imgs[$img['url']] = true;
            $todas_imagens[] = ['url' => $img['url'], 'credito' => $img['credito'] ?: $portal];
        }
        $i++;
    }

    return ['texto' => mb_substr($texto, 0, 15000), 'imagens' => $todas_imagens];
}

// ─── IA ──────────────────────────────────────────────────────────────────────

function ap_reescrever(string $material, array $slot): ?array {
    $cats   = implode(', ', CATEGORIAS);
    $portal = defined('SITE_NOME')   ? SITE_NOME   : 'Portal de Notícias';
    $cidade = defined('SITE_CIDADE') ? SITE_CIDADE : '';

    $prompt = <<<PROMPT
Você é redator-editor do {$portal}, veículo jornalístico de {$cidade}.

RELEVÂNCIA: Se a matéria NÃO for relevante para {$cidade} ou sua região, retorne apenas: null

Se for relevante:

PASSO 1 — Extraia do material: quem, o quê, quando, onde, como, por quê
e todas as citações diretas com nome completo + cargo/função da fonte.

PASSO 2 — Reescreva seguindo estas regras:
- Terceira pessoa, tom neutro e informativo
- Pirâmide invertida: informação mais importante primeiro
- Sem adjetivação excessiva; use dados concretos (nomes, cargos, números, datas)
- Citações diretas em parágrafo separado no formato Markdown:
  > "Texto da citação." — **Nome Completo**, cargo/função
- Negritar com ** na PRIMEIRA ocorrência de: nomes de pessoas, projetos e prêmios
- NÃO invente dados ausentes no material — mantenha a redação genérica
- Corpo: 3 a 12 parágrafos de 35 a 38 palavras cada (blockquotes não contam)
- Todo o conteúdo em Markdown bem estruturado
- Fonte: extraída do material; se ausente, use "{$portal}"
- Crédito de imagem: extraído do material; se ausente, use "{$portal}"

Retorne APENAS um JSON válido, sem markdown externo, sem texto extra:
{
  "titulo": "entre 11 e 13 palavras",
  "chapeu": "1 ou 2 palavras que sintetizam o tema",
  "resumo": "entre 16 e 18 palavras — quem, o quê, quando, onde, como e por quê",
  "conteudo": "3 a 12 parágrafos Markdown, 35 a 38 palavras cada + blockquotes para citações",
  "categoria": "uma de: {$cats}",
  "fonte": "nome do veículo ou {$portal}"
}

MATERIAL COLETADO:
{$material}
PROMPT;

    if (!empty($slot['prompt_extra'])) {
        $prompt .= "\n\nINSTRUÇÕES EDITORIAIS ADICIONAIS:\n" . $slot['prompt_extra'];
    }

    $resposta = ap_chamar_ia($prompt);
    if (!$resposta) return null;
    if (trim($resposta) === 'null') return null;

    $json = $resposta;
    if (preg_match('/```(?:json)?\s*([\s\S]+?)\s*```/', $resposta, $m)) $json = $m[1];
    if (preg_match('/\{[\s\S]+\}/', $json, $m)) $json = $m[0];

    $dados = json_decode($json, true);
    return (is_array($dados) && !empty($dados['titulo']) && !empty($dados['conteudo'])) ? $dados : null;
}

function ap_chamar_ia(string $prompt): ?string {
    $principal = cfg('ia_principal', 'openai');
    $ordem = $principal === 'openai' ? ['openai', 'anthropic'] : ['anthropic', 'openai'];
    foreach ($ordem as $ia) {
        $r = match ($ia) {
            'openai'    => ap_openai($prompt, cfg('openai_key')),
            'anthropic' => ap_anthropic($prompt, cfg('anthropic_key')),
            default     => null,
        };
        if ($r) return $r;
    }
    return null;
}

function ap_openai(string $prompt, string $key): ?string {
    if (!$key) return null;
    $r = ap_curl('https://api.openai.com/v1/chat/completions',
        json_encode(['model' => 'gpt-4o-mini', 'messages' => [['role' => 'user', 'content' => $prompt]], 'temperature' => 0.7, 'max_tokens' => 3000]),
        ['Authorization: Bearer ' . $key, 'Content-Type: application/json'], 90);
    $j = json_decode($r ?? '', true);
    return $j['choices'][0]['message']['content'] ?? null;
}

function ap_anthropic(string $prompt, string $key): ?string {
    if (!$key) return null;
    $r = ap_curl('https://api.anthropic.com/v1/messages',
        json_encode(['model' => 'claude-haiku-20240307', 'max_tokens' => 3000, 'messages' => [['role' => 'user', 'content' => $prompt]]]),
        ['x-api-key: ' . $key, 'anthropic-version: 2023-06-01', 'Content-Type: application/json'], 90);
    $j = json_decode($r ?? '', true);
    return $j['content'][0]['text'] ?? null;
}

// ─── Imagem ──────────────────────────────────────────────────────────────────

function ap_og_image(string $url): string {
    $html = ap_fetch($url, 12);
    if (!$html) return '';
    if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/', $html, $m)) return $m[1];
    if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/', $html, $m)) return $m[1];
    if (preg_match('/<meta[^>]+name=["\']twitter:image["\'][^>]+content=["\']([^"\']+)["\']/', $html, $m)) return $m[1];
    return '';
}

function ap_baixar_imagem(string $url): string {
    if (!$url) return '';
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => 'Mozilla/5.0', CURLOPT_SSL_VERIFYPEER => false]);
    $data = curl_exec($ch);
    $mime = explode(';', curl_getinfo($ch, CURLINFO_CONTENT_TYPE))[0];
    curl_close($ch);
    if (!$data) return '';

    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) {
        $det = (new finfo(FILEINFO_MIME_TYPE))->buffer($data);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$det] ?? null;
    }
    if (!$ext) return '';

    $dir  = dirname(__DIR__) . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $nome = 'ap_' . bin2hex(random_bytes(8)) . '.' . $ext;
    file_put_contents("$dir/$nome", $data);
    return $nome;
}

// ─── Publicação ──────────────────────────────────────────────────────────────

function ap_inserir_post(array $d, string $img, string $legImg, string $origemUrl, string $cat, array $galeria = []): int {
    q("INSERT INTO posts(chapeu,fonte,titulo,categoria,autor,resumo,conteudo,imagem,legenda_imagem,galeria,destaque,criado_em,origem_url)
       VALUES(?,?,?,?,?,?,?,?,?,?,0,?,?)",
      [$d['chapeu'] ?? '', $d['fonte'] ?? '', $d['titulo'] ?? '', $cat, 'Redação',
       $d['resumo'] ?? '', $d['conteudo'] ?? '', $img, $legImg,
       json_encode($galeria, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
       date('Y-m-d H:i:s'), $origemUrl]);
    return (int)q("SELECT LAST_INSERT_ID()")->fetchColumn();
}

function ap_log(int $slotId, string $status, string $msg, ?int $postId = null): void {
    try { q("INSERT INTO autopost_log(slot_id,status,mensagem,post_id) VALUES(?,?,?,?)", [$slotId, $status, $msg, $postId]); }
    catch (Throwable $e) {}
}

// ─── Utilitários ─────────────────────────────────────────────────────────────

function ap_fetch(string $url, int $timeout = 15): ?string {
    $r = ap_curl($url, null, [
        'User-Agent: Mozilla/5.0 (compatible; PortalBot/1.0)',
        'Accept-Language: pt-BR,pt;q=0.9',
    ], $timeout);
    return $r ?: null;
}

function ap_curl(string $url, ?string $post, array $headers, int $timeout = 15): ?string {
    $ch = curl_init($url);
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
             CURLOPT_TIMEOUT => $timeout, CURLOPT_SSL_VERIFYPEER => false,
             CURLOPT_ENCODING => '', CURLOPT_HTTPHEADER => $headers];
    if ($post !== null) { $opts[CURLOPT_POST] = true; $opts[CURLOPT_POSTFIELDS] = $post; }
    curl_setopt_array($ch, $opts);
    $r    = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($r && $code >= 200 && $code < 400) ? $r : null;
}

function ap_url_abs(string $url, string $base): string {
    if (str_starts_with($url, 'http')) return $url;
    if (str_starts_with($url, '//'))  return 'https:' . $url;
    $p = parse_url($base);
    $origin = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '');
    return str_starts_with($url, '/') ? $origin . $url : rtrim($base, '/') . '/' . $url;
}
