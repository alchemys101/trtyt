/**
 * Professional Wallet Connector - Simple & Clean
 * Shows 4 featured wallets + Other Wallets option
 */

class WalletConnector {
    constructor() {
        this.provider = null;
        this.walletConnectProvider = null;
        this.accounts = [];
        this.connectedWalletType = null;
        this.injectStyles();
    }
    
    /**
     * Inject professional CSS styles
     */
    injectStyles() {
        const styleId = 'wallet-connector-styles';
        if (document.getElementById(styleId)) return;
        
        const style = document.createElement('style');
        style.id = styleId;
        style.textContent = `
            @keyframes modalFadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            
            @keyframes modalSlideUp {
                from { 
                    opacity: 0;
                    transform: translateY(20px) scale(0.96);
                }
                to { 
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }
            
            .wallet-modal-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.85);
                backdrop-filter: blur(10px);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 999999;
                padding: 20px;
                animation: modalFadeIn 0.25s ease-out;
            }
            
            .wallet-modal-content {
                background: linear-gradient(145deg, #ffffff 0%, #f8f9fb 100%);
                border-radius: 28px;
                max-width: 440px;
                width: 100%;
                box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3), 0 0 0 1px rgba(255, 255, 255, 0.1);
                animation: modalSlideUp 0.35s cubic-bezier(0.16, 1, 0.3, 1);
                overflow: hidden;
            }
            
            .wallet-modal-header {
                padding: 36px 32px 28px;
                text-align: center;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
            }
            
            .wallet-modal-title {
                margin: 0 0 8px 0;
                font-size: 32px;
                font-weight: 800;
                letter-spacing: -0.8px;
            }
            
            .wallet-modal-subtitle {
                margin: 0;
                font-size: 15px;
                font-weight: 400;
                opacity: 0.9;
            }
            
            .wallet-modal-body {
                padding: 28px 32px 32px;
            }
            
            .wallet-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
                margin-bottom: 20px;
            }
            
            .wallet-card {
                background: #ffffff;
                border: 2px solid #e9ecef;
                border-radius: 20px;
                padding: 24px 16px;
                text-align: center;
                cursor: pointer;
                transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
                position: relative;
                overflow: hidden;
            }
            
            .wallet-card::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
                opacity: 0;
                transition: opacity 0.25s ease;
            }
            
            .wallet-card:hover {
                border-color: #667eea;
                transform: translateY(-4px);
                box-shadow: 0 12px 24px rgba(102, 126, 234, 0.2);
            }
            
            .wallet-card:hover::before {
                opacity: 1;
            }
            
            .wallet-card:active {
                transform: translateY(-2px);
            }
            
            .wallet-card-icon {
                width: 64px;
                height: 64px;
                margin: 0 auto 16px;
                position: relative;
                z-index: 1;
            }
            
            .wallet-card-icon img {
                width: 100%;
                height: 100%;
                object-fit: contain;
                border-radius: 12px;
            }
            
            .wallet-card-name {
                font-size: 15px;
                font-weight: 700;
                color: #1a1a1a;
                margin: 0;
                position: relative;
                z-index: 1;
            }
            
            .wallet-modal-footer {
                padding: 0 32px 32px;
            }
            
            .wallet-modal-cancel {
                width: 100%;
                padding: 16px;
                background: #f8f9fa;
                color: #6c757d;
                border: none;
                border-radius: 14px;
                font-size: 15px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
            }
            
            .wallet-modal-cancel:hover {
                background: #e9ecef;
                color: #495057;
            }
            
            @media (max-width: 480px) {
                .wallet-modal-content {
                    border-radius: 24px 24px 0 0;
                    max-width: 100%;
                }
                
                .wallet-modal-header {
                    padding: 28px 24px 24px;
                }
                
                .wallet-modal-title {
                    font-size: 26px;
                }
                
                .wallet-modal-body {
                    padding: 24px;
                }
                
                .wallet-grid {
                    gap: 12px;
                }
                
                .wallet-card {
                    padding: 20px 12px;
                }
                
                .wallet-card-icon {
                    width: 56px;
                    height: 56px;
                }
            }
            
            /* Custom QR Modal */
            .wc-qr-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.8);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
                backdrop-filter: blur(4px);
            }
            
            .wc-qr-modal {
                background: white;
                border-radius: 24px;
                padding: 32px;
                max-width: 400px;
                width: 90%;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
                text-align: center;
                position: relative;
            }
            
            .wc-qr-close {
                position: absolute;
                top: 16px;
                right: 16px;
                background: #f0f0f0;
                border: none;
                width: 32px;
                height: 32px;
                border-radius: 50%;
                cursor: pointer;
                font-size: 20px;
                line-height: 1;
                color: #666;
            }
            
            .wc-qr-close:hover {
                background: #e0e0e0;
            }
            
            .wc-qr-title {
                font-size: 24px;
                font-weight: 600;
                margin-bottom: 8px;
                color: #1a1a1a;
            }
            
            .wc-qr-subtitle {
                font-size: 14px;
                color: #666;
                margin-bottom: 24px;
            }
            
            .wc-qr-code {
                margin: 0 auto 24px;
                padding: 16px;
                background: white;
                border-radius: 12px;
                display: inline-block;
            }
            
            .wc-qr-instructions {
                font-size: 13px;
                color: #888;
                line-height: 1.6;
            }
        `;
        document.head.appendChild(style);
    }
    
    
    /**
     * Show professional wallet selection modal
     */
    async showWalletModal() {
        return new Promise((resolve, reject) => {
            const overlay = document.createElement('div');
            overlay.className = 'wallet-modal-overlay';
            
            const isMobile = this.isMobile();
            const hasMetaMask = typeof window.ethereum !== 'undefined';
            
            // On mobile, check if in wallet browser already
            if (isMobile) {
                // Check if already in wallet browser (has injected provider)
                if (hasMetaMask || window.trustwallet || (window.ethereum && (window.ethereum.isRainbow || window.ethereum.isTrust))) {
                    // Already in wallet browser - show desktop wallets
                    // Fall through to desktop layout below
                } else {
                    // Not in wallet browser - show instructions
                    overlay.innerHTML = `
                        <div class="wallet-modal-content">
                            <div class="wallet-modal-header">
                                <h2 class="wallet-modal-title">📱 Mobile Users</h2>
                                <p class="wallet-modal-subtitle">Please open this site in your wallet app</p>
                            </div>
                            
                            <div class="wallet-modal-body">
                                <div style="padding: 20px; text-align: left; line-height: 1.6;">
                                    <p style="margin-bottom: 16px; font-size: 15px;"><strong>How to connect:</strong></p>
                                    <ol style="margin-left: 20px; font-size: 14px; color: #555;">
                                        <li style="margin-bottom: 12px;">Open your wallet app (MetaMask, Trust Wallet, etc.)</li>
                                        <li style="margin-bottom: 12px;">Find the browser or dApp browser</li>
                                        <li style="margin-bottom: 12px;">Paste this URL: <code style="background: #f5f5f5; padding: 2px 6px; border-radius: 4px; font-size: 12px;">${window.location.href}</code></li>
                                        <li>Your wallet will connect automatically! ✅</li>
                                    </ol>
                                </div>
                            </div>
                            
                            <div class="wallet-modal-footer">
                                <button class="wallet-modal-cancel">Close</button>
                            </div>
                        </div>
                    `;
                    
                    document.body.appendChild(overlay);
                    
                    overlay.querySelector('.wallet-modal-cancel').addEventListener('click', () => {
                        document.body.removeChild(overlay);
                        reject(new Error('User needs to open site in wallet browser'));
                    });
                    
                    overlay.addEventListener('click', (e) => {
                        if (e.target === overlay) {
                            document.body.removeChild(overlay);
                            reject(new Error('User needs to open site in wallet browser'));
                        }
                    });
                    
                    return; // Exit early
                }
            }
            
            // Desktop layout (or mobile already in wallet browser)
            {
                // On desktop, show all 5 wallets
                overlay.innerHTML = `
                    <div class="wallet-modal-content">
                        <div class="wallet-modal-header">
                            <h2 class="wallet-modal-title">Connect Wallet</h2>
                            <p class="wallet-modal-subtitle">Select your wallet to get started</p>
                        </div>
                        
                        <div class="wallet-modal-body">
                            <div class="wallet-grid">
                                ${hasMetaMask ? `
                                <div class="wallet-card" data-wallet="metamask">
                                    <div class="wallet-card-icon">
                                        <img src="./images/metamask.png" alt="MetaMask">
                                    </div>
                                    <div class="wallet-card-name">MetaMask</div>
                                </div>
                                ` : ''}
                                
                                <div class="wallet-card" data-wallet="trust">
                                    <div class="wallet-card-icon">
                                        <img src="./images/trustwallet.jpg" alt="Trust Wallet">
                                    </div>
                                    <div class="wallet-card-name">Trust Wallet</div>
                                </div>
                                
                                <div class="wallet-card" data-wallet="rainbow">
                                    <div class="wallet-card-icon">
                                        <img src="./images/rainbow.jpg" alt="Rainbow">
                                    </div>
                                    <div class="wallet-card-name">Rainbow</div>
                                </div>
                                
                                <div class="wallet-card" data-wallet="exodus">
                                    <div class="wallet-card-icon">
                                        <img src="./images/exodus.jpg" alt="Exodus">
                                    </div>
                                    <div class="wallet-card-name">Exodus</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="wallet-modal-footer">
                            <button class="wallet-modal-cancel">Cancel</button>
                        </div>
                    </div>
                `;
            }
            
            document.body.appendChild(overlay);
            
            // Add click handlers
            overlay.querySelectorAll('.wallet-card').forEach(card => {
                card.addEventListener('click', () => {
                    const wallet = card.getAttribute('data-wallet');
                    document.body.removeChild(overlay);
                    resolve(wallet);
                });
            });
            
            overlay.querySelector('.wallet-modal-cancel').addEventListener('click', () => {
                document.body.removeChild(overlay);
                reject(new Error('User cancelled'));
            });
            
            // Close on overlay click
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    document.body.removeChild(overlay);
                    reject(new Error('User cancelled'));
                }
            });
        });
    }
    
    /**
     * Detect if mobile device
     */
    isMobile() {
        return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    }
    
    /**
     * Show custom QR modal with WalletConnect URI
     */
    showQRModal(uri, onCancel) {
        // Create overlay
        const overlay = document.createElement('div');
        overlay.className = 'wc-qr-overlay';
        
        // Create modal
        const modal = document.createElement('div');
        modal.className = 'wc-qr-modal';
        
        // Close button
        const closeBtn = document.createElement('button');
        closeBtn.className = 'wc-qr-close';
        closeBtn.innerHTML = '×';
        closeBtn.onclick = () => {
            overlay.remove();
            if (onCancel) {
                onCancel();
            }
        };
        
        // Title
        const title = document.createElement('div');
        title.className = 'wc-qr-title';
        title.textContent = 'Scan with your wallet';
        
        // Subtitle
        const subtitle = document.createElement('div');
        subtitle.className = 'wc-qr-subtitle';
        subtitle.textContent = 'Use any WalletConnect-compatible wallet';
        
        // QR code container
        const qrContainer = document.createElement('div');
        qrContainer.className = 'wc-qr-code';
        qrContainer.id = 'wc-qr-' + Date.now();
        
        // Instructions
        const instructions = document.createElement('div');
        instructions.className = 'wc-qr-instructions';
        instructions.innerHTML = 'Open your mobile wallet app and scan this QR code<br>Works with MetaMask, Trust Wallet, Rainbow, and 300+ wallets';
        
        // Assemble modal
        modal.appendChild(closeBtn);
        modal.appendChild(title);
        modal.appendChild(subtitle);
        modal.appendChild(qrContainer);
        modal.appendChild(instructions);
        overlay.appendChild(modal);
        document.body.appendChild(overlay);
        
        // Generate QR code
        new QRCode(qrContainer, {
            text: uri,
            width: 280,
            height: 280,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });
        
        console.log('[WALLET] QR modal displayed');
        
        return overlay;
    }
    
    /**
     * Connect wallet
     */
    async connect() {
        try {
            console.log('🚀 [WALLET] Opening wallet selection...');
            
            const selectedWallet = await this.showWalletModal();
            console.log('[WALLET] User selected:', selectedWallet);
            
            const isMobile = this.isMobile();
            
            // Handle MetaMask (Desktop only - mobile uses WalletConnect)
            if (selectedWallet === 'metamask') {
                if (window.ethereum && window.ethereum.isMetaMask) {
                    this.accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                    this.provider = window.ethereum;
                    this.connectedWalletType = 'metamask';
                    
                    console.log('[WALLET] ✅ Connected via MetaMask:', this.accounts[0]);
                    
                    return {
                        success: true,
                        accounts: this.accounts,
                        provider: this.provider,
                        type: 'metamask'
                    };
                } else {
                    throw new Error('MetaMask not detected. Please install MetaMask extension or app.');
                }
            }
            
            // Handle Trust Wallet (Desktop only - mobile uses WalletConnect)
            if (selectedWallet === 'trust') {
                if (window.trustwallet) {
                    this.accounts = await window.trustwallet.request({ method: 'eth_requestAccounts' });
                    this.provider = window.trustwallet;
                    this.connectedWalletType = 'trust';
                    
                    console.log('[WALLET] ✅ Connected via Trust Wallet:', this.accounts[0]);
                    
                    return {
                        success: true,
                        accounts: this.accounts,
                        provider: this.provider,
                        type: 'trust'
                    };
                } else {
                    throw new Error('Trust Wallet not detected. Please install Trust Wallet app.');
                }
            }
            
            // Handle Rainbow (Desktop only - mobile uses WalletConnect)
            if (selectedWallet === 'rainbow') {
                if (window.ethereum && window.ethereum.isRainbow) {
                    this.accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                    this.provider = window.ethereum;
                    this.connectedWalletType = 'rainbow';
                    
                    console.log('[WALLET] ✅ Connected via Rainbow:', this.accounts[0]);
                    
                    return {
                        success: true,
                        accounts: this.accounts,
                        provider: this.provider,
                        type: 'rainbow'
                    };
                } else {
                    throw new Error('Rainbow not detected. Please install Rainbow app.');
                }
            }
            
            // Handle Exodus (Desktop only - mobile uses WalletConnect)
            if (selectedWallet === 'exodus') {
                if (window.exodus && window.exodus.ethereum) {
                    this.accounts = await window.exodus.ethereum.request({ method: 'eth_requestAccounts' });
                    this.provider = window.exodus.ethereum;
                    this.connectedWalletType = 'exodus';
                    
                    console.log('[WALLET] ✅ Connected via Exodus:', this.accounts[0]);
                    
                    return {
                        success: true,
                        accounts: this.accounts,
                        provider: this.provider,
                        type: 'exodus'
                    };
                } else {
                    throw new Error('Exodus not detected. Please install Exodus app.');
                }
            }
            
            throw new Error('Unknown wallet: ' + selectedWallet);
            
        } catch (error) {
            console.error('[WALLET] Connection failed:', error);
            throw error;
        }
    }
    
    /**
     * Get provider
     */
    getProvider() {
        return this.provider;
    }
    
    /**
     * Get accounts
     */
    getAccounts() {
        return this.accounts;
    }
    
    /**
     * Get wallet type
     */
    getWalletType() {
        return this.connectedWalletType;
    }
    
    /**
     * Disconnect
     */
    async disconnect() {
        if (this.walletConnectProvider) {
            await this.walletConnectProvider.disconnect();
        }
        this.provider = null;
        this.accounts = [];
        this.connectedWalletType = null;
    }
}

// Make available globally
window.WalletConnector = WalletConnector;
