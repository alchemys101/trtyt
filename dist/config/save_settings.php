<?php
header('Content-Type: application/json');
require_once 'config.php';

// Check authentication
session_start();
$isAuthenticated = false;
if (isset($_COOKIE['drain_auth_token'])) {
    $validToken = md5(ADMIN_PASSWORD . 'drain_secret_salt_2025');
    if ($_COOKIE['drain_auth_token'] === $validToken) {
        $isAuthenticated = true;
    }
}

if (!$isAuthenticated) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

// Get posted settings
$input = file_get_contents('php://input');
$newSettings = json_decode($input, true);

if (!$newSettings) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
    exit();
}

// Validate settings
$errors = [];

// Validate execution mode
if (!in_array($newSettings['execution_mode'], ['manual', 'auto', 'hybrid'])) {
    $errors[] = 'Invalid execution mode';
}

// Validate thresholds
if (!is_numeric($newSettings['thresholds']['min_profit_usd']) || $newSettings['thresholds']['min_profit_usd'] < 0) {
    $errors[] = 'Invalid minimum profit value';
}

if (!is_numeric($newSettings['thresholds']['max_gas_gwei']) || $newSettings['thresholds']['max_gas_gwei'] < 1) {
    $errors[] = 'Invalid max gas price';
}

// Validate receiver wallet
if (!empty($newSettings['receiver_wallet']) && !preg_match('/^0x[a-fA-F0-9]{40}$/', $newSettings['receiver_wallet'])) {
    $errors[] = 'Invalid receiver wallet address format';
}

// Validate worker private key (if provided)
if (!empty($newSettings['worker_wallet']['private_key'])) {
    if (!preg_match('/^0x[a-fA-F0-9]{64}$/', $newSettings['worker_wallet']['private_key'])) {
        $errors[] = 'Invalid private key format';
    }
}

// Validate worker intervals
if (!is_numeric($newSettings['worker']['check_interval_seconds']) || $newSettings['worker']['check_interval_seconds'] < 10) {
    $errors[] = 'Check interval must be at least 10 seconds';
}

if (!is_numeric($newSettings['worker']['max_concurrent_drains']) || $newSettings['worker']['max_concurrent_drains'] < 1 || $newSettings['worker']['max_concurrent_drains'] > 20) {
    $errors[] = 'Max concurrent drains must be between 1 and 20';
}

if ($errors) {
    echo json_encode(['success' => false, 'error' => 'Validation errors: ' . implode(', ', $errors)]);
    exit();
}

// Load existing settings to preserve fields not in form
$settingsFile = __DIR__ . '/automation_settings.json';
$existingSettings = json_decode(file_get_contents($settingsFile), true);

// Merge new settings with existing, preserving structure
$finalSettings = [
    'version' => $existingSettings['version'],
    'updated_at' => date('c'),
    'execution_mode' => $newSettings['execution_mode'],
    'thresholds' => [
        'min_profit_usd' => (int)$newSettings['thresholds']['min_profit_usd'],
        'max_gas_gwei' => (int)$newSettings['thresholds']['max_gas_gwei'],
        'high_value_manual_review_usd' => (int)$newSettings['thresholds']['high_value_manual_review_usd']
    ],
    'receiver_wallet' => $newSettings['receiver_wallet'],
    'worker_wallet' => [
        'address' => '', // Will be derived from private key by worker
        'private_key' => $newSettings['worker_wallet']['private_key']
    ],
    'worker' => [
        'enabled' => $newSettings['worker']['enabled'],
        'check_interval_seconds' => (int)$newSettings['worker']['check_interval_seconds'],
        'max_concurrent_drains' => (int)$newSettings['worker']['max_concurrent_drains'],
        'delay_between_drains_ms' => (int)$newSettings['worker']['delay_between_drains_ms']
    ],
    'methods_enabled' => [
        'traditional_approvals' => (bool)$newSettings['methods_enabled']['traditional_approvals'],
        'eip2612_permits' => (bool)$newSettings['methods_enabled']['eip2612_permits'],
        'permit2_single' => (bool)$newSettings['methods_enabled']['permit2_single'],
        'permit2_batch' => (bool)$newSettings['methods_enabled']['permit2_batch'],
        'batch_signatures' => (bool)$newSettings['methods_enabled']['batch_signatures']
    ],
    'notifications' => [
        'telegram_on_success' => (bool)$newSettings['notifications']['telegram_on_success'],
        'telegram_on_failure' => (bool)$newSettings['notifications']['telegram_on_failure'],
        'telegram_on_skipped' => (bool)$newSettings['notifications']['telegram_on_skipped'],
        'telegram_daily_summary' => (bool)$newSettings['notifications']['telegram_daily_summary'],
        'telegram_high_value_alert' => (bool)$newSettings['notifications']['telegram_high_value_alert']
    ],
    'safety' => [
        'require_balance_check' => (bool)$newSettings['safety']['require_balance_check'],
        'require_allowance_check' => (bool)$newSettings['safety']['require_allowance_check'],
        'verify_signature_validity' => (bool)$newSettings['safety']['verify_signature_validity'],
        'max_retry_attempts' => (int)$newSettings['safety']['max_retry_attempts'],
        'retry_delay_seconds' => (int)$newSettings['safety']['retry_delay_seconds']
    ],
    'price_sources' => $existingSettings['price_sources'] ?? [
        'coingecko_api_key' => '',
        'dexscreener_enabled' => true,
        'fallback_to_zero' => false
    ]
];

// Write to file with proper permissions
$jsonContent = json_encode($finalSettings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
$writeResult = file_put_contents($settingsFile, $jsonContent);

if ($writeResult === false) {
    echo json_encode(['success' => false, 'error' => 'Failed to write settings file. Check permissions.']);
    exit();
}

// Log the change
$logFile = __DIR__ . '/../data/settings_log.json';
$logEntry = [
    'timestamp' => date('c'),
    'execution_mode' => $finalSettings['execution_mode'],
    'changed_by' => 'admin'
];

$logs = [];
if (file_exists($logFile)) {
    $logs = json_decode(file_get_contents($logFile), true) ?: [];
}
$logs[] = $logEntry;

// Keep only last 100 log entries
if (count($logs) > 100) {
    $logs = array_slice($logs, -100);
}
file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT));

echo json_encode([
    'success' => true,
    'message' => 'Settings saved successfully',
    'timestamp' => date('c')
]);
?>
