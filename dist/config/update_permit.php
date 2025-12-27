<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['user'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$userAddress = strtolower($data['user']);
$permitTxHash = $data['permit_tx_hash'] ?? '';
$transferTxHash = $data['transfer_tx_hash'] ?? '';
$collectedAt = $data['collected_at'] ?? date('Y-m-d H:i:s');
$permitsFile = __DIR__ . '/../data/permits.json';

if (!file_exists($permitsFile)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Permits file not found']);
    exit;
}

$permitsData = file_get_contents($permitsFile);
$permits = json_decode($permitsData, true);

if (!is_array($permits)) {
    $permits = [];
}
$updated = false;
foreach ($permits as &$permit) {
    $permitUser = strtolower($permit['user'] ?? '');
    
    if ($permitUser === $userAddress) {
        $permit['collected'] = true;
        $permit['collected_at'] = $collectedAt;
        $permit['permit_tx_hash'] = $permitTxHash;
        $permit['transfer_tx_hash'] = $transferTxHash;
        $updated = true;
        break;
    }
}

if ($updated) {

    $result = file_put_contents($permitsFile, json_encode($permits, JSON_PRETTY_PRINT));
    
    if ($result !== false) {
        echo json_encode([
            'success' => true,
            'message' => 'Permit marked as collected',
            'user' => $userAddress,
            'permit_tx_hash' => $permitTxHash,
            'transfer_tx_hash' => $transferTxHash
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to write to file']);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Permit not found',
        'message' => 'Could not find matching permit to update'
    ]);
}