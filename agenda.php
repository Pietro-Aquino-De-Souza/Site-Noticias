<?php
require_once __DIR__ . '/inc/layout.php';
track('agenda');

$meses = ['', 'JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ'];
$ev = q("SELECT * FROM eventos WHERE DATE(data_hora) >= CURDATE() ORDER BY data_hora ASC")->fetchAll();
topo('Agenda');
echo '<h1 class="page-h">Agenda</h1><div class="all">';
foreach ($ev as $x) {
    $t = strtotime($x['data_hora']);
    echo '<div class="ev"><div class="dia"><b>' . date('d', $t) . '</b><span>' . $meses[(int)date('n', $t)] . '</span></div><div><h3>' . e($x['titulo']) . '</h3><p class="meta">' . e($x['local']) . ' · ' . date('H:i', $t) . '</p><p>' . e($x['descricao']) . '</p></div></div>';
}
if (!$ev) echo '<p>Nenhum evento agendado.</p>';
echo '</div>';
rodape();
