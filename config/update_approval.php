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

if (!$data || !isset($data['user']) || !isset($data['token'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$userAddress = strtolower($data['user']);
$tokenAddress = strtolower($data['token']);
$txHash = $data['tx_hash'] ?? '';
$collectedAt = $data['collected_at'] ?? date('Y-m-d H:i:s');
$approvalsFile = __DIR__ . '/../data/approvals.json';

if (!file_exists($approvalsFile)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Approvals file not found']);
    exit;
}

$approvalsData = file_get_contents($approvalsFile);
$approvals = json_decode($approvalsData, true);

if (!is_array($approvals)) {
    $approvals = [];
}
$updated = false;
foreach ($approvals as &$approval) {
    $approvalUser = strtolower($approval['user'] ?? '');
    $approvalToken = strtolower($approval['token_address'] ?? '');
    
    if ($approvalUser === $userAddress && $approvalToken === $tokenAddress) {
        $approval['collected'] = true;
        $approval['collected_at'] = $collectedAt;
        $approval['collect_tx_hash'] = $txHash;
        $updated = true;
        break;
    }
}

if ($updated) {

    $result = file_put_contents($approvalsFile, json_encode($approvals, JSON_PRETTY_PRINT));
    
    if ($result !== false) {
        echo json_encode([
            'success' => true,
            'message' => 'Approval marked as collected',
            'user' => $userAddress,
            'token' => $tokenAddress,
            'tx_hash' => $txHash
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to write to file']);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Approval not found',
        'message' => 'Could not find matching approval to update'
    ]);
}