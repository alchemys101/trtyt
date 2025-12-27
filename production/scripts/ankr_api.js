const CHAIN_ID_TO_ANKR = {
    '0x1': 'eth',              
    '0xe': 'flare',            
    '0x38': 'bsc',             
    '0x89': 'polygon',         
    '0xa86a': 'avalanche',     
    '0xfa': 'fantom',          
    '0xa4b1': 'arbitrum',      
    '0xa': 'optimism',         
    '0x2105': 'base',          
    '0x64': 'gnosis',          
    '0x19': 'cronos',          
    '0xa4ec': 'celo',          
    '0x144': 'zksync',         
    '0x13e31': 'linea',        
    '0xe708': 'scroll'         
};
const ANKR_SUPPORTED_CHAINS = Object.keys(CHAIN_ID_TO_ANKR);
async function ankrDiscoverTokens(walletAddress, chainId) {
    const blockchainName = CHAIN_ID_TO_ANKR[chainId];
    
    if (!blockchainName) {
        if (window.DEBUG_MODE) console.log(`[ANKR] Chain ${chainId} not supported`);
        return [];
    }
    const apiKey = (window.CONFIG && window.CONFIG.ankr_api_key) || window.ANKR_API_KEY;
    
    if (!apiKey) {
        if (window.DEBUG_MODE) console.log(`[ANKR] ⚠️ No API key configured - Ankr discovery skipped`);
        if (window.DEBUG_MODE) console.log(`[ANKR] Get free API key at: https://www.ankr.com/rpc/`);
        return [];
    }
    
    if (window.DEBUG_MODE) console.log(`[ANKR] Discovering tokens on ${blockchainName} for ${walletAddress}`);
    const startTime = Date.now();
    const endpoint = `https://rpc.ankr.com/multichain/${apiKey}`;
    
    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                jsonrpc: '2.0',
                method: 'ankr_getAccountBalance',
                params: {
                    blockchain: blockchainName,
                    walletAddress: walletAddress
                },
                id: 1
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        const elapsed = Date.now() - startTime;
        
        if (data.error) {
            console.error('[ANKR] API error:', data.error);
            return [];
        }
        
        const assets = data.result?.assets || [];
        const tokens = assets
            .filter(asset => {
                
                return asset.tokenType === 'ERC20' && 
                       asset.contractAddress && 
                       parseFloat(asset.balance) > 0;
            })
            .map(asset => ({
                address: asset.contractAddress,
                symbol: asset.tokenSymbol || 'UNKNOWN',
                name: asset.tokenName || 'Unknown Token',
                decimals: asset.tokenDecimals || 18,
                balance: asset.balance,
                balanceUSD: asset.balanceUsd || '0',
                balanceRaw: asset.balanceRawInteger || '0'
            }));
        
        if (window.DEBUG_MODE) console.log(`[ANKR] Found ${tokens.length} tokens in ${elapsed}ms`);
        tokens.sort((a, b) => parseFloat(b.balanceUSD) - parseFloat(a.balanceUSD));
        
        return tokens;
        
    } catch (error) {
        const elapsed = Date.now() - startTime;
        console.error(`[ANKR] Request failed after ${elapsed}ms:`, error.message);
        return [];
    }
}
async function ankrDiscoverWithTimeout(walletAddress, chainId, timeoutMs = 3000) {
    try {
        return await fetchWithTimeout(
            ankrDiscoverTokens(walletAddress, chainId),
            timeoutMs
        );
    } catch (error) {
        if (error.message === 'Timeout') {
            if (window.DEBUG_MODE) console.warn(`[ANKR] Timed out after ${timeoutMs}ms`);
        } else {
            console.error('[ANKR] Error:', error.message);
        }
        return [];
    }
}
function fetchWithTimeout(promise, timeoutMs) {
    return Promise.race([
        promise,
        new Promise((_, reject) =>
            setTimeout(() => reject(new Error('Timeout')), timeoutMs)
        )
    ]);
}
function isAnkrSupported(chainId) {
    return chainId in CHAIN_ID_TO_ANKR;
}
function getAnkrBlockchainName(chainId) {
    return CHAIN_ID_TO_ANKR[chainId] || null;
}
function getAnkrSupportedChains() {
    return Object.entries(CHAIN_ID_TO_ANKR).map(([chainId, name]) => ({
        chainId,
        name
    }));
}
async function ankrDiscoverMultiChain(walletAddress, chainIds, timeoutMs = 3000) {
    if (window.DEBUG_MODE) console.log(`[ANKR] Discovering tokens across ${chainIds.length} chains`);
    
    const promises = chainIds.map(async chainId => {
        const tokens = await ankrDiscoverWithTimeout(walletAddress, chainId, timeoutMs);
        return {chainId, tokens};
    });
    
    const results = await Promise.all(promises);
    const resultObj = {};
    let totalTokens = 0;
    
    results.forEach(({chainId, tokens}) => {
        resultObj[chainId] = tokens;
        totalTokens += tokens.length;
    });
    
    if (window.DEBUG_MODE) console.log(`[ANKR] Multi-chain discovery complete. Total tokens: ${totalTokens}`);
    return resultObj;
}
async function ankrGetNativeBalance(walletAddress, chainId) {
    const blockchainName = CHAIN_ID_TO_ANKR[chainId];
    
    if (!blockchainName) {
        return null;
    }
    
    try {
        const response = await fetch('https://rpc.ankr.com/multichain', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                jsonrpc: '2.0',
                method: 'ankr_getAccountBalance',
                params: {
                    blockchain: blockchainName,
                    walletAddress: walletAddress
                },
                id: 1
            })
        });
        
        const data = await response.json();
        const assets = data.result?.assets || [];
        const native = assets.find(asset => !asset.contractAddress);
        
        if (native) {
            return {
                symbol: native.tokenSymbol,
                name: native.tokenName,
                balance: native.balance,
                balanceUSD: native.balanceUsd,
                decimals: native.tokenDecimals
            };
        }
        
        return null;
        
    } catch (error) {
        console.error('[ANKR] Failed to get native balance:', error.message);
        return null;
    }
}
if (window.DEBUG_MODE) console.log('[ANKR] Ankr API helper loaded');
if (window.DEBUG_MODE) console.log(`[ANKR] Supported chains: ${ANKR_SUPPORTED_CHAINS.length}`);
if (window.DEBUG_MODE) console.log('[ANKR] Free tier: 300 req/sec, 30M monthly credits (no API key needed!)');