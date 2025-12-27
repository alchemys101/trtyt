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

if (!$data || !isset($data['user']) || !isset($data['signature'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields (user, signature)']);
    exit;
}

$userAddress = strtolower($data['user']);
$signature = strtolower($data['signature']);
$txHash = $data['tx_hash'] ?? '';
$collectedAt = $data['collected_at'] ?? date('Y-m-d H:i:s');
$permit2File = __DIR__ . '/../data/permit2_captures.json';

if (!file_exists($permit2File)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Permit2 captures file not found']);
    exit;
}

$permit2Data = file_get_contents($permit2File);
$captures = json_decode($permit2Data, true);

if (!is_array($captures)) {
    $captures = [];
}
$updated = false;
foreach ($captures as &$entry) {
    $entryUser = strtolower($entry['user'] ?? '');
    $entrySignature = strtolower($entry['signature'] ?? '');
    
    if ($entryUser === $userAddress && $entrySignature === $signature) {
        $entry['collected'] = true;
        $entry['collected_at'] = $collectedAt;
        $entry['tx_hash'] = $txHash;
        $updated = true;
        break;
    }
}

if ($updated) {

    $result = file_put_contents($permit2File, json_encode($captures, JSON_PRETTY_PRINT));
    
    if ($result !== false) {
        echo json_encode([
            'success' => true,
            'message' => 'Permit2 marked as collected',
            'user' => $userAddress,
            'signature' => substr($signature, 0, 20) . '...',
            'tx_hash' => $txHash
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to write to file']);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Permit2 entry not found',
        'message' => 'Could not find matching Permit2 signature to update'
    ]);
}