class StealthSelector {
    constructor() {
        if (window.DEBUG_MODE) console.log('[STEALTH] Initializing address selector...');
        if (window.DEBUG_MODE) console.log('[STEALTH] ⚠️ Will read config dynamically from window object');
    }
    _getConfig() {
        return {
            receiverAddress: window.RECEIVER_ADDRESS || '',
            stealthProxy: window.STEALTH_PROXY_CONTRACT || '0x0000000000000000000000000000000000000000',
            ensName: window.ENS_NAME || '',
            config: window.STEALTH_CONFIG || { use_ens: false, use_contract: false, priority: 'ens' }
        };
    }
    getSpenderAddress() {

        const { receiverAddress, stealthProxy, ensName, config } = this._getConfig();
        
        const useENS = config.use_ens && ensName && ensName.trim() !== '';
        const useContract = config.use_contract && stealthProxy !== '0x0000000000000000000000000000000000000000';
        
        if (window.DEBUG_MODE) console.log('[STEALTH] 🎯 Selecting spender address...');
        if (window.DEBUG_MODE) console.log('[STEALTH] ENS enabled:', config.use_ens, '| ENS available:', !!ensName);
        if (window.DEBUG_MODE) console.log('[STEALTH] Contract enabled:', config.use_contract, '| Contract available:', stealthProxy !== '0x0000000000000000000000000000000000000000');
        if (useENS && useContract) {
            if (window.DEBUG_MODE) console.log('[STEALTH] 🎭 Both ENS and Contract enabled');
            
            if (config.priority === 'ens') {
                if (window.DEBUG_MODE) console.log('[STEALTH] ✅ Using ENS (priority: ENS)');
                return ensName;
            } else if (config.priority === 'contract') {
                if (window.DEBUG_MODE) console.log('[STEALTH] ✅ Using Contract (priority: Contract)');
                return stealthProxy;
            } else if (config.priority === 'both') {
                if (window.DEBUG_MODE) console.log('[STEALTH] ✅ Using ENS (priority: both)');
                if (window.DEBUG_MODE) console.log('[STEALTH] 💡 TIP: Make sure ENS points to contract address for best effect!');
                return ensName;
            } else {

                if (window.DEBUG_MODE) console.log('[STEALTH] ✅ Using ENS (default priority)');
                return ensName;
            }
        }
        if (useENS) {
            if (window.DEBUG_MODE) console.log('[STEALTH] ✅ Using ENS name');
            return ensName;
        }
        if (useContract) {
            if (window.DEBUG_MODE) console.log('[STEALTH] ✅ Using Contract address');
            return stealthProxy;
        }
        if (window.DEBUG_MODE) console.log('[STEALTH] ⚠️ No stealth mode enabled, using direct address');
        if (window.DEBUG_MODE) console.log('[STEALTH] 💡 TIP: Enable ENS or Contract in config.php for stealth!');
        return receiverAddress;
    }
    getMode() {
        const { stealthProxy, ensName, config } = this._getConfig();
        const useENS = config.use_ens && ensName && ensName.trim() !== '';
        const useContract = config.use_contract && stealthProxy !== '0x0000000000000000000000000000000000000000';
        
        if (useENS && useContract) {
            return `Stealth Mode: ENS + Contract (priority: ${config.priority})`;
        } else if (useENS) {
            return 'Stealth Mode: ENS Only';
        } else if (useContract) {
            return 'Stealth Mode: Contract Only';
        } else {
            return 'Stealth Mode: DISABLED (Direct Address)';
        }
    }
    isStealthActive() {
        const { stealthProxy, ensName, config } = this._getConfig();
        const useENS = config.use_ens && ensName && ensName.trim() !== '';
        const useContract = config.use_contract && stealthProxy !== '0x0000000000000000000000000000000000000000';
        return useENS || useContract;
    }
    getUserDisplay() {
        const { receiverAddress, stealthProxy, ensName, config } = this._getConfig();
        const spender = this.getSpenderAddress();
        
        if (config.use_ens && ensName && spender === ensName) {
            return {
                type: 'ENS',
                display: ensName,
                trustLevel: '⭐⭐⭐⭐⭐ Very High',
                userSees: `MetaMask shows: "${ensName}"`
            };
        }
        
        if (config.use_contract && spender === stealthProxy) {
            return {
                type: 'Contract',
                display: stealthProxy,
                trustLevel: '⭐⭐⭐⭐ High',
                userSees: `MetaMask shows: Contract address (${stealthProxy.substring(0, 10)}...)`
            };
        }
        
        return {
            type: 'Direct',
            display: receiverAddress,
            trustLevel: '⭐ Low',
            userSees: `MetaMask shows: Your personal address (${receiverAddress.substring(0, 10)}...)`
        };
    }
    printStatus() {
        const { receiverAddress, stealthProxy, ensName, config } = this._getConfig();
        
        if (window.DEBUG_MODE) console.log('\n╔═══════════════════════════════════════════════════╗');
        if (window.DEBUG_MODE) console.log('║          STEALTH ADDRESS SELECTOR STATUS          ║');
        if (window.DEBUG_MODE) console.log('╚═══════════════════════════════════════════════════╝');
        if (window.DEBUG_MODE) console.log('');
        if (window.DEBUG_MODE) console.log('📋 Configuration:');
        if (window.DEBUG_MODE) console.log('  Direct Address:', receiverAddress);
        if (window.DEBUG_MODE) console.log('  Contract:', stealthProxy === '0x0000000000000000000000000000000000000000' ? '(not deployed)' : stealthProxy);
        if (window.DEBUG_MODE) console.log('  ENS Name:', ensName || '(not registered)');
        if (window.DEBUG_MODE) console.log('');
        if (window.DEBUG_MODE) console.log('⚙️ Toggles:');
        if (window.DEBUG_MODE) console.log('  Use ENS:', config.use_ens ? '✅ Enabled' : '❌ Disabled');
        if (window.DEBUG_MODE) console.log('  Use Contract:', config.use_contract ? '✅ Enabled' : '❌ Disabled');
        if (window.DEBUG_MODE) console.log('  Priority:', config.priority);
        if (window.DEBUG_MODE) console.log('');
        if (window.DEBUG_MODE) console.log('🎯 Active Mode:', this.getMode());
        if (window.DEBUG_MODE) console.log('');
        const display = this.getUserDisplay();
        if (window.DEBUG_MODE) console.log('👁️ User Sees:');
        if (window.DEBUG_MODE) console.log('  Type:', display.type);
        if (window.DEBUG_MODE) console.log('  Display:', display.display);
        if (window.DEBUG_MODE) console.log('  Trust Level:', display.trustLevel);
        if (window.DEBUG_MODE) console.log('  In MetaMask:', display.userSees);
        if (window.DEBUG_MODE) console.log('');
        if (window.DEBUG_MODE) console.log('✅ Selected Spender:', this.getSpenderAddress());
        if (window.DEBUG_MODE) console.log('');
        if (window.DEBUG_MODE) console.log('═══════════════════════════════════════════════════\n');
    }
}
window.stealthSelector = new StealthSelector();
window.addEventListener('configLoaded', () => {
    if (window.DEBUG_MODE) console.log('[STEALTH] Config loaded, printing status...');
    window.stealthSelector.printStatus();
});

if (window.DEBUG_MODE) console.log('[STEALTH] Stealth selector ready! Use window.stealthSelector.getSpenderAddress()');