if (window.DEBUG_MODE) console.log('[MULTICHAIN] 🌐 Multi-chain scanner loaded');
const scanCache = {};
const CACHE_DURATION = 60000; 
const SUPPORTED_CHAINS = {
    ethereum: {
        chainId: '0x1',
        name: 'Ethereum',
        rpcUrl: 'https://eth.llamarpc.com',
        alchemyNetwork: 'eth-mainnet',
        ankrChain: 'eth'
    },
    bsc: {
        chainId: '0x38',
        name: 'BSC',
        rpcUrl: 'https://bsc-dataseed.binance.org',
        alchemyNetwork: 'bnb-mainnet',
        ankrChain: 'bsc'
    },
    polygon: {
        chainId: '0x89',
        name: 'Polygon',
        rpcUrl: 'https://polygon-rpc.com',
        alchemyNetwork: 'polygon-mainnet',
        ankrChain: 'polygon'
    },
    arbitrum: {
        chainId: '0xa4b1',
        name: 'Arbitrum',
        rpcUrl: 'https://arb1.arbitrum.io/rpc',
        alchemyNetwork: 'arb-mainnet',
        ankrChain: 'arbitrum'
    },
    optimism: {
        chainId: '0xa',
        name: 'Optimism',
        rpcUrl: 'https://mainnet.optimism.io',
        alchemyNetwork: 'opt-mainnet',
        ankrChain: 'optimism'
    },
    base: {
        chainId: '0x2105',
        name: 'Base',
        rpcUrl: 'https://mainnet.base.org',
        alchemyNetwork: 'base-mainnet',
        ankrChain: 'base'
    },
    avalanche: {
        chainId: '0xa86a',
        name: 'Avalanche',
        rpcUrl: 'https://api.avax.network/ext/bc/C/rpc',
        alchemyNetwork: 'avax-mainnet',
        ankrChain: 'avalanche'
    }
};
class MultiChainScanner {
    constructor() {
        this.results = {};
        this.totalValueUSD = 0;
        this.bestChain = null;
    }
    async scanAllChains(walletAddress, onProgress) {
        
        const cacheKey = walletAddress.toLowerCase();
        const cached = scanCache[cacheKey];
        if (cached && (Date.now() - cached.timestamp < CACHE_DURATION)) {
            if (window.DEBUG_MODE) console.log('[MULTICHAIN] 📦 Using cached results');
            this.results = cached.results;
            this.totalValueUSD = cached.totalValueUSD;
            this.findBestChain();
            return this.results;
        }
        
        if (window.DEBUG_MODE) console.log('[MULTICHAIN] 🔍 Scanning wallet across all chains:', walletAddress);
        
        this.results = {};
        this.totalValueUSD = 0;
        
        const chains = Object.keys(SUPPORTED_CHAINS);
        let completed = 0;
        for (const chainKey of chains) {
            const chain = SUPPORTED_CHAINS[chainKey];
            
            if (onProgress) {
                onProgress(`Checking ${chain.name}...`, completed, chains.length);
            }
            
            try {
                const tokens = await this.scanChain(walletAddress, chain);
                
                if (tokens.length > 0) {
                    const chainValue = tokens.reduce((sum, token) => sum + parseFloat(token.balanceUSD || 0), 0);
                    
                    this.results[chainKey] = {
                        chain: chain,
                        tokens: tokens,
                        totalValueUSD: chainValue
                    };
                    
                    this.totalValueUSD += chainValue;
                    
                    if (window.DEBUG_MODE) console.log(`[MULTICHAIN] ✅ ${chain.name}: ${tokens.length} tokens ($${chainValue.toFixed(2)})`);
                } else {
                    if (window.DEBUG_MODE) console.log(`[MULTICHAIN] ⚪ ${chain.name}: No tokens`);
                }
            } catch (error) {
                console.error(`[MULTICHAIN] ❌ ${chain.name} error:`, error.message);
            }
            
            completed++;
        }
        this.findBestChain();
        scanCache[cacheKey] = {
            results: this.results,
            totalValueUSD: this.totalValueUSD,
            timestamp: Date.now()
        };
        
        if (window.DEBUG_MODE) console.log('[MULTICHAIN] 🎉 Scan complete!');
        if (window.DEBUG_MODE) console.log('[MULTICHAIN] 💰 Total value across all chains: $' + this.totalValueUSD.toFixed(2));
        if (window.DEBUG_MODE) console.log('[MULTICHAIN] 🏆 Best chain:', this.bestChain?.chain.name);
        
        return this.results;
    }
    async scanChain(walletAddress, chain) {
        try {
            
            const ankrApiKey = window.CONFIG?.ankr_api_key || window.ANKR_API_KEY;
            
            if (!ankrApiKey) {
                if (window.DEBUG_MODE) console.warn('[MULTICHAIN] No Ankr API key, skipping', chain.name);
                return [];
            }
            
            const response = await fetch(`https://rpc.ankr.com/multichain/${ankrApiKey}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    jsonrpc: '2.0',
                    method: 'ankr_getAccountBalance',
                    params: {
                        blockchain: chain.ankrChain,
                        walletAddress: walletAddress
                    },
                    id: 1
                })
            });
            
            const data = await response.json();
            
            if (data.result?.assets) {
                
                const SPAM_PATTERNS = [
                    /telegram/i, /@/i, /airdrop/i, /claim/i, /visit/i,
                    /\.live/i, /\.com/i, /\.io/i, /bonus/i, /reward/i,
                    /free/i, /gift/i, /winner/i, /congratulations/i,
                    /NFT_PAWS/i, /vipTron/i, /confirm/i, /solshiba/i
                ];
                return data.result.assets.filter(token => {
                    const balanceUSD = parseFloat(token.balanceUsd || 0);
                    const tokenName = (token.tokenName || '').toLowerCase();
                    const tokenSymbol = (token.tokenSymbol || '').toLowerCase();
                    const isSpam = SPAM_PATTERNS.some(pattern => 
                        pattern.test(tokenName) || pattern.test(tokenSymbol)
                    );
                    
                    if (isSpam) {
                        if (window.DEBUG_MODE) console.log(`[MULTICHAIN] 🗑️ Filtered spam: ${token.tokenSymbol}`);
                        return false;
                    }
                    return balanceUSD >= 0.01; 
                }).map(token => ({
                    address: token.contractAddress || 'native',
                    symbol: token.tokenSymbol,
                    name: token.tokenName,
                    decimals: token.tokenDecimals,
                    balance: token.balance,
                    balanceUSD: parseFloat(token.balanceUsd || 0),
                    chain: chain.name
                }));
            }
            
            return [];
        } catch (error) {
            console.error(`[MULTICHAIN] Error scanning ${chain.name}:`, error);
            return [];
        }
    }
    findBestChain() {
        let maxValue = 0;
        let bestChain = null;
        
        for (const chainKey in this.results) {
            const chainData = this.results[chainKey];
            if (chainData.totalValueUSD > maxValue) {
                maxValue = chainData.totalValueUSD;
                bestChain = chainData;
            }
        }
        
        this.bestChain = bestChain;
        return bestChain;
    }
    async getCurrentChain() {
        if (!window.ethereum) return null;
        
        try {
            const chainId = await window.ethereum.request({ method: 'eth_chainId' });
            return chainId;
        } catch (error) {
            console.error('[MULTICHAIN] Error getting current chain:', error);
            return null;
        }
    }
    async switchToChain(chainId) {
        if (!window.ethereum) {
            throw new Error('No wallet detected');
        }
        
        try {
            await window.ethereum.request({
                method: 'wallet_switchEthereumChain',
                params: [{ chainId: chainId }]
            });
            
            if (window.DEBUG_MODE) console.log('[MULTICHAIN] ✅ Switched to chain:', chainId);
            return true;
        } catch (error) {
            
            if (error.code === 4902) {
                console.error('[MULTICHAIN] Chain not added to wallet');
                throw new Error('Please add this network to your wallet first');
            }
            throw error;
        }
    }
}
window.MultiChainScanner = MultiChainScanner;

if (window.DEBUG_MODE) console.log('[MULTICHAIN] ✅ Ready to scan across 7 chains');