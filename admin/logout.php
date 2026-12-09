<?php
require_once __DIR__ . '/../inc/auth.php';
sessao();
$_SESSION = [];
session_destroy();
header('Location: ' . BASE . '/');
