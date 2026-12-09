<?php
// Banners de publicidade: carrossel no topo da página inicial e de cada matéria
$CAR = [
    'tabela'   => 'banners',
    'pagina'   => 'banners.php',
    'titulo'   => 'Banners de publicidade',
    'nome'     => 'banner',
    'onde'     => 'Aparecem no carrossel do topo da página inicial e de cada matéria, trocando a cada 10 segundos.',
    'prefixo'  => 'ban',
    'migracao' => 'database/migracao_banners.sql',
];
require __DIR__ . '/../inc/carrossel_admin.php';
