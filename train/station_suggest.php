<?php
header('Content-Type: application/json; charset=utf-8');

$query = trim($_GET['q'] ?? '');
if (strlen($query) < 2) {
    echo json_encode(['ok' => true, 'stations' => []]);
    exit;
}

require_once "../config/train_api.php";

$result = railcore_search_stations($query, 10);
echo json_encode([
    'ok' => $result['ok'],
    'stations' => $result['stations'],
]);
