<?php
// Destaques: carrossel na página inicial, logo abaixo de "Últimas notícias"
$CAR = [
    'tabela'   => 'destaques',
    'pagina'   => 'destaques.php',
    'titulo'   => 'Destaques',
    'nome'     => 'destaque',
    'onde'     => 'Aparecem na página inicial, abaixo de "Últimas notícias", em um carrossel que troca a cada 10 segundos.',
    'prefixo'  => 'dst',
    'migracao' => 'database/migracao_destaques.sql',
];
require __DIR__ . '/../inc/carrossel_admin.php';
