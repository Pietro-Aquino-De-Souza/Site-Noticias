<?php
// Executor do Autopost — chamado pelo cron job da Locaweb
// Uso: curl "https://seusite.com/cron/autopost_run.php?token=SEU_TOKEN"

require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/autopost.php';

// Verificação de token
$tokenIn = $_GET['token'] ?? (isset($argv[1]) ? $argv[1] : '');
$tokenOk = cfg('autopost_token');

if (!$tokenOk || $tokenIn !== $tokenOk) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['erro' => 'Token inválido.']);
    exit;
}

ignore_user_abort(true); // continua mesmo se o chamador fechar a conexão
set_time_limit(600); // 10 minutos — multi-fonte pode demorar mais
autopost_tabelas();

// Busca slots que devem rodar agora:
// - ativos
// - dia da semana configurado
// - horário dentro dos últimos 10 minutos
// - não rodaram com sucesso hoje ainda
$agora = date('H:i:s');
$slots = q("
    SELECT s.* FROM autopost_slots s
    WHERE s.ativo = 1
      AND FIND_IN_SET(DAYOFWEEK(NOW()) - 1, s.dias) > 0
      AND TIME(s.horario) BETWEEN SUBTIME(?, '00:10:00') AND TIME(?)
      AND NOT EXISTS (
          SELECT 1 FROM autopost_log l
          WHERE l.slot_id = s.id
            AND DATE(l.executado_em) = CURDATE()
            AND l.status IN ('ok', 'vazio')
      )
", [$agora, $agora])->fetchAll();

$resultado = [];

if (!$slots) {
    $resultado[] = 'Nenhum slot para executar agora (' . date('H:i') . ').';
} else {
    foreach ($slots as $slot) {
        try {
            executar_slot($slot);
            $resultado[] = 'Slot #' . $slot['id'] . ' "' . $slot['nome'] . '" executado.';
        } catch (Throwable $e) {
            ap_log($slot['id'], 'erro', 'Exceção: ' . $e->getMessage());
            $resultado[] = 'Slot #' . $slot['id'] . ' erro: ' . $e->getMessage();
        }
    }
}

header('Content-Type: application/json');
echo json_encode(['ok' => true, 'hora' => date('d/m/Y H:i:s'), 'resultado' => $resultado], JSON_UNESCAPED_UNICODE);
